<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\PropertyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private array $cleanupPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->cleanupPaths as $path) {
            if (File::isFile($path)) {
                File::delete($path);
            }
        }

        parent::tearDown();
    }

    public function test_1_path_traversal_via_thumbnail_path_is_blocked_and_never_deletes_outside_uploads(): void
    {
        $admin = User::create([
            'name' => 'Admin Path',
            'email' => 'admin-path@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'ADMIN',
        ]);

        $owner = User::create([
            'name' => 'Owner Path',
            'email' => 'owner-path@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'CLIENT',
        ]);

        // Canary file outside uploads/properties that must NEVER be deleted
        $canaryPath = public_path('security-canary-do-not-delete.txt');
        File::put($canaryPath, 'keep-me');
        $this->cleanupPaths[] = $canaryPath;

        $service = app(PropertyService::class);
        $service->deleteFileIfExists('/uploads/properties/../security-canary-do-not-delete.txt');
        $service->deleteFileIfExists('uploads/properties/..\\security-canary-do-not-delete.txt');
        $service->deleteFileIfExists('/uploads/properties/../../.env');

        $this->assertFileExists($canaryPath);

        // Request validation rejects traversal thumbnail_path
        $this->actingAs($admin)
            ->postJson('/api/properties', [
                'name' => 'Traversal Villa',
                'address' => 'Ubud',
                'owner_ids' => [$owner->id],
                'thumbnail_path' => '/uploads/properties/../security-canary-do-not-delete.txt',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('thumbnail_path');

        // Even if DB row directly holds a traversal path, thumbnailUrl() returns null and delete() keeps canary
        $property = Property::create([
            'name' => 'Direct Traversal Row',
            'address' => 'Ubud',
            'owner_id' => $owner->id,
            'thumbnail_path' => '/uploads/properties/../security-canary-do-not-delete.txt',
        ]);

        $this->assertNull($property->thumbnailUrl());

        $service->delete($property);
        $this->assertFileExists($canaryPath);
    }

    public function test_2_http_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_3_client_api_responses_hide_guest_pii_and_co_owner_details_while_admin_sees_them(): void
    {
        $admin = User::create([
            'name' => 'Admin Viewer',
            'email' => 'admin-pii@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'ADMIN',
        ]);

        $ownerA = User::create([
            'name' => 'Owner Alpha',
            'email' => 'alpha-secret@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'CLIENT',
        ]);

        $ownerB = User::create([
            'name' => 'Owner Beta',
            'email' => 'beta-secret@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'CLIENT',
        ]);

        $property = Property::create([
            'name' => 'Shared Luxury Villa',
            'address' => 'Canggu',
            'owner_id' => $ownerA->id,
        ]);
        $property->syncOwners([$ownerA->id, $ownerB->id]);

        $booking = Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'VIP Guest',
            'guest_email' => 'vip.guest@private.com',
            'guest_phone' => '+6281234567890',
            'check_in' => '2026-11-01',
            'check_out' => '2026-11-04',
            'price' => 5000000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        // CLIENT cannot see guest PII or co-owner emails/IDs
        $clientBookings = $this->actingAs($ownerA)->getJson('/api/bookings')->assertStatus(200)->json('data.0');
        $this->assertArrayNotHasKey('guestEmail', $clientBookings);
        $this->assertArrayNotHasKey('guestPhone', $clientBookings);

        $clientBookingShow = $this->actingAs($ownerA)->getJson("/api/bookings/{$booking->id}")->assertStatus(200)->json('data');
        $this->assertArrayNotHasKey('guestEmail', $clientBookingShow);
        $this->assertArrayNotHasKey('guestPhone', $clientBookingShow);

        $clientPropsContent = $this->actingAs($ownerA)->getJson('/api/properties')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('beta-secret@elite.com', $clientPropsContent);
        $this->assertStringNotContainsString($ownerB->id, $clientPropsContent);

        $clientPropShow = $this->actingAs($ownerA)->getJson("/api/properties/{$property->id}")->assertStatus(200)->json('data');
        $this->assertArrayNotHasKey('owner', $clientPropShow);
        $this->assertArrayNotHasKey('owners', $clientPropShow);
        $this->assertArrayNotHasKey('ownerIds', $clientPropShow);

        // ADMIN still sees full details
        $adminBookingShow = $this->actingAs($admin)->getJson("/api/bookings/{$booking->id}")->assertStatus(200)->json('data');
        $this->assertSame('vip.guest@private.com', $adminBookingShow['guestEmail']);
        $this->assertSame('+6281234567890', $adminBookingShow['guestPhone']);

        $adminPropShow = $this->actingAs($admin)->getJson("/api/properties/{$property->id}")->assertStatus(200)->json('data');
        $this->assertCount(2, $adminPropShow['owners']);
    }

    public function test_4_password_or_role_change_revokes_sessions_and_prevents_admin_self_or_last_demotion(): void
    {
        $admin1 = User::create([
            'name' => 'Primary Admin',
            'email' => 'primary-admin@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'ADMIN',
        ]);

        $client = User::create([
            'name' => 'Target Client',
            'email' => 'target-client@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'CLIENT',
        ]);

        DB::table('sessions')->insert([
            'id' => 'client-active-session-1',
            'user_id' => $client->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Admin cannot demote themselves (and as sole admin)
        $this->actingAs($admin1)
            ->putJson("/api/users/{$admin1->id}", ['role' => 'CLIENT'])
            ->assertStatus(400);
        $this->assertSame('ADMIN', $admin1->fresh()->role);

        // Changing client password invalidates active session rows
        $this->actingAs($admin1)
            ->putJson("/api/users/{$client->id}", ['password' => 'NewStrongPass99!'])
            ->assertStatus(200);

        $this->assertDatabaseMissing('sessions', ['id' => 'client-active-session-1']);

        // Re-insert session and test role change revocation
        DB::table('sessions')->insert([
            'id' => 'client-active-session-2',
            'user_id' => $client->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($admin1)
            ->putJson("/api/users/{$client->id}", ['role' => 'ADMIN'])
            ->assertStatus(200);

        $this->assertDatabaseMissing('sessions', ['id' => 'client-active-session-2']);
    }

    public function test_5_csv_export_neutralizes_formula_injection_payloads(): void
    {
        $admin = User::create([
            'name' => 'Report Admin',
            'email' => 'report-admin@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'ADMIN',
        ]);

        $owner = User::create([
            'name' => 'Report Owner',
            'email' => 'report-owner@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'CLIENT',
        ]);

        $property = Property::create([
            'name' => '=CMD|\' /C calc\'!A0',
            'address' => 'Seminyak',
            'owner_id' => $owner->id,
        ]);

        Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Formula Guest',
            'check_in' => '2026-07-10',
            'check_out' => '2026-07-12',
            'price' => 1500000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        $csv = $this->actingAs($admin)
            ->get('/admin/reports/sales/csv?year=2026')
            ->assertStatus(200)
            ->streamedContent();

        $this->assertStringContainsString("'=CMD|' /C calc'!A0", $csv);
    }

    public function test_6_login_rate_limiter_scopes_to_ip_and_email_and_api_has_throttle_headers(): void
    {
        $user = User::create([
            'name' => 'Login Target',
            'email' => 'login-target@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'CLIENT',
        ]);

        // Attacker from IP 10.0.0.10 fails 5 times
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
                ->post('/login', [
                    'email' => $user->email,
                    'password' => 'WrongPassword123!',
                ])
                ->assertRedirect();
        }

        // IP 10.0.0.10 is locked out even with valid password
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'StrongPass123!',
            ])
            ->assertSessionHas('lockout_seconds');
        $this->assertGuest();

        // Legitimate user from another IP 10.0.0.20 is NOT locked out
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.20'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'StrongPass123!',
            ])
            ->assertRedirect('/client/dashboard');
        $this->assertAuthenticatedAs($user);

        // API responses include throttle headers
        $apiResponse = $this->actingAs($user)->getJson('/api/properties');
        $apiResponse->assertStatus(200);
        $apiResponse->assertHeader('X-RateLimit-Limit', '60');
    }

    public function test_7_upload_directory_htaccess_exists_and_service_rejects_non_image_files(): void
    {
        $this->assertFileExists(public_path('uploads/.htaccess'));

        $fakePhp = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "pwned"; ?>');
        $service = app(PropertyService::class);

        $this->expectException(RuntimeException::class);
        $service->storeThumbnail($fakePhp);
    }

    public function test_8_validation_hardening_rejects_weak_passwords_admin_owners_and_invalid_report_years(): void
    {
        $admin = User::create([
            'name' => 'Hardening Admin',
            'email' => 'hardening-admin@elite.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'ADMIN',
        ]);

        // Weak password rejected
        $this->actingAs($admin)
            ->postJson('/api/users', [
                'name' => 'Weak User',
                'email' => 'weak@elite.com',
                'password' => '12345678',
                'role' => 'CLIENT',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        // Assigning ADMIN as property owner_ids rejected
        $this->actingAs($admin)
            ->postJson('/api/properties', [
                'name' => 'Admin Owned Villa',
                'address' => 'Ubud',
                'owner_ids' => [$admin->id],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('owner_ids.0');

        // Sales report API rejects out-of-range year
        $this->actingAs($admin)
            ->getJson('/api/reports/sales?year=99999')
            ->assertStatus(422)
            ->assertJsonValidationErrors('year');

        // Sales report web clamps out-of-range year safely & bookings ignores invalid date_from
        $this->actingAs($admin)->get('/admin/reports/sales?year=99999')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/bookings?date_from=not-a-date&date_to=2026-99-99')->assertStatus(200);
    }
}
