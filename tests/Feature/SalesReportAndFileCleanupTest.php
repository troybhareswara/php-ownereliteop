<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SalesReportAndFileCleanupTest extends TestCase
{
    use RefreshDatabase;

    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            $full = public_path(ltrim($path, '/'));
            if (File::isFile($full)) {
                File::delete($full);
            }
        }

        parent::tearDown();
    }

    public function test_sales_report_avoids_nan_on_zero_completed_and_escapes_csv_and_xss(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@elite.com',
            'password' => Hash::make('Admin123!'),
            'role' => 'ADMIN',
        ]);

        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@elite.com',
            'password' => Hash::make('Owner123!'),
            'role' => 'CLIENT',
        ]);

        $property = Property::create([
            'name' => 'Villa, <script>alert(1)</script>',
            'address' => 'Ubud',
            'owner_id' => $owner->id,
        ]);

        // Only PENDING booking in 2028 -> completedCount = 0
        Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Pending Guest',
            'check_in' => '2028-05-10',
            'check_out' => '2028-05-12',
            'price' => 2000000,
            'status' => Booking::STATUS_PENDING,
        ]);

        $apiResp = $this->actingAs($admin)
            ->getJson('/api/reports/sales?year=2028')
            ->assertStatus(200)
            ->json('data');

        $this->assertSame(1, $apiResp['summary']['totalBookings']);
        $this->assertEquals(0, $apiResp['summary']['avgBookingValue']);
        $this->assertEquals(0, $apiResp['summary']['completionRate']);

        // CSV properly quotes comma in property name
        $csvResp = $this->actingAs($admin)
            ->get('/admin/reports/sales/csv?year=2028');
        $csvResp->assertStatus(200);
        $csvContent = $csvResp->streamedContent();
        $this->assertStringContainsString('"Villa, <script>alert(1)</script>"', $csvContent);

        // Print HTML escapes script tags (anti-XSS)
        $printResp = $this->actingAs($admin)
            ->get('/admin/reports/sales/print?year=2028');
        $printResp->assertStatus(200);
        $printResp->assertDontSee('<script>alert(1)</script>', false);
        $printResp->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_property_thumbnail_upload_replace_and_cascade_cleanup(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@elite.com',
            'password' => Hash::make('Admin123!'),
            'role' => 'ADMIN',
        ]);

        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@elite.com',
            'password' => Hash::make('Owner123!'),
            'role' => 'CLIENT',
        ]);

        $file1 = UploadedFile::fake()->image('villa1.png', 200, 200);

        $this->actingAs($admin)->post('/admin/properties', [
            'name' => 'Upload Villa',
            'address' => 'Sanur',
            'owner_id' => $owner->id,
            'thumbnail' => $file1,
        ])->assertRedirect('/admin/properties');

        $property = Property::query()->where('name', 'Upload Villa')->firstOrFail();
        $path1 = $property->thumbnail_path;
        $this->assertNotNull($path1);
        $this->createdFiles[] = $path1;
        $this->assertFileExists(public_path(ltrim($path1, '/')));

        // Replace thumbnail with JPG
        $file2 = UploadedFile::fake()->image('villa2.jpg', 200, 200);
        $this->actingAs($admin)->put("/admin/properties/{$property->id}", [
            'name' => 'Upload Villa Updated',
            'address' => 'Sanur',
            'owner_id' => $owner->id,
            'thumbnail' => $file2,
        ])->assertRedirect('/admin/properties');

        $property->refresh();
        $path2 = $property->thumbnail_path;
        $this->createdFiles[] = $path2;
        $this->assertNotSame($path1, $path2);
        $this->assertFileDoesNotExist(public_path(ltrim($path1, '/')));
        $this->assertFileExists(public_path(ltrim($path2, '/')));

        // Edit property WITHOUT uploading a new photo preserves existing thumbnail_path
        $this->actingAs($admin)->put("/admin/properties/{$property->id}", [
            'name' => 'Upload Villa Preserved',
            'address' => 'Sanur Beach',
            'owner_id' => $owner->id,
            'remove_thumbnail' => '0',
        ])->assertRedirect('/admin/properties');

        $property->refresh();
        $this->assertSame($path2, $property->thumbnail_path);
        $this->assertFileExists(public_path(ltrim($path2, '/')));

        // Non-image upload fails validation cleanly
        $badFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->actingAs($admin)->from("/admin/properties/{$property->id}/edit")
            ->put("/admin/properties/{$property->id}", [
                'name' => 'Upload Villa Bad',
                'address' => 'Sanur',
                'owner_id' => $owner->id,
                'thumbnail' => $badFile,
            ])
            ->assertRedirect("/admin/properties/{$property->id}/edit")
            ->assertSessionHasErrors('thumbnail');

        // Edit property WITH remove_thumbnail=1 deletes file & sets thumbnail_path=null
        $this->actingAs($admin)->put("/admin/properties/{$property->id}", [
            'name' => 'Upload Villa Removed',
            'address' => 'Sanur',
            'owner_id' => $owner->id,
            'remove_thumbnail' => '1',
        ])->assertRedirect('/admin/properties');

        $property->refresh();
        $this->assertNull($property->thumbnail_path);
        $this->assertFileDoesNotExist(public_path(ltrim($path2, '/')));

        // Upload another thumbnail then delete owner to verify cascade cleanup
        $file3 = UploadedFile::fake()->image('villa3.png', 200, 200);
        $this->actingAs($admin)->put("/admin/properties/{$property->id}", [
            'name' => 'Upload Villa Cascade',
            'address' => 'Sanur',
            'owner_id' => $owner->id,
            'thumbnail' => $file3,
        ])->assertRedirect('/admin/properties');

        $property->refresh();
        $path3 = $property->thumbnail_path;
        $this->createdFiles[] = $path3;
        $this->assertFileExists(public_path(ltrim($path3, '/')));

        $this->actingAs($admin)->delete("/admin/users/{$owner->id}")
            ->assertRedirect('/admin/users');

        $this->assertFileDoesNotExist(public_path(ltrim($path3, '/')));
    }

    public function test_calendar_and_notification_payouts_accuracy(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@elite.com',
            'password' => Hash::make('Owner123!'),
            'role' => 'CLIENT',
        ]);

        $property = Property::create([
            'name' => 'Calendar Villa',
            'address' => 'Canggu',
            'owner_id' => $owner->id,
        ]);

        Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Recent Completed',
            'check_in' => now()->subDays(5)->format('Y-m-d'),
            'check_out' => now()->subDays(2)->format('Y-m-d'),
            'price' => 4500000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Cancelled Guest',
            'check_in' => now()->addDays(2)->format('Y-m-d'),
            'check_out' => now()->addDays(4)->format('Y-m-d'),
            'price' => 3000000,
            'status' => Booking::STATUS_CANCELLED,
        ]);

        $calData = $this->actingAs($owner)
            ->getJson("/api/bookings/property/{$property->id}/calendar")
            ->assertStatus(200)
            ->json('data');

        $this->assertCount(1, $calData);
        $this->assertSame('Recent Completed', $calData[0]['guestName']);
        $this->assertSame(now()->subDays(5)->format('Y-m-d'), $calData[0]['checkIn']);

        // Future COMPLETED booking should not trigger a past payout notification
        Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Future Completed',
            'check_in' => now()->addDays(10)->format('Y-m-d'),
            'check_out' => now()->addDays(12)->format('Y-m-d'),
            'price' => 5200000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        // Older stay marked COMPLETED within last 30 days should appear
        Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Recently Completed Old Stay',
            'check_in' => now()->subDays(45)->format('Y-m-d'),
            'check_out' => now()->subDays(42)->format('Y-m-d'),
            'price' => 3800000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        // Truly old COMPLETED stay outside 30 days (both check_in & updated_at) should be excluded
        $oldBooking = Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Old Completed',
            'check_in' => now()->subDays(60)->format('Y-m-d'),
            'check_out' => now()->subDays(57)->format('Y-m-d'),
            'price' => 2900000,
            'status' => Booking::STATUS_COMPLETED,
        ]);
        DB::table('bookings')->where('id', $oldBooking->id)->update([
            'updated_at' => now()->subDays(60),
        ]);

        $payoutData = $this->actingAs($owner)
            ->getJson('/api/notifications/payouts')
            ->assertStatus(200)
            ->json();

        $this->assertSame(2, $payoutData['totalCount']);
        $returnedGuests = collect($payoutData['data'])->pluck('guestName')->all();
        $this->assertContains('Recent Completed', $returnedGuests);
        $this->assertContains('Recently Completed Old Stay', $returnedGuests);
        $this->assertNotContains('Future Completed', $returnedGuests);
        $this->assertNotContains('Old Completed', $returnedGuests);
    }

    public function test_all_admin_and_client_blade_pages_render_without_errors(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'pages-admin@elite.com',
            'password' => Hash::make('Admin123!'),
            'role' => 'ADMIN',
        ]);

        $owner = User::create([
            'name' => 'Owner',
            'email' => 'pages-owner@elite.com',
            'password' => Hash::make('Owner123!'),
            'role' => 'CLIENT',
        ]);

        $property = Property::create([
            'name' => 'Page Villa',
            'address' => 'Seminyak',
            'owner_id' => $owner->id,
        ]);

        $booking = Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Page Guest',
            'booking_code' => 'HM123456',
            'check_in' => '2026-10-01',
            'check_out' => '2026-10-04',
            'price' => 3000000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        $adminDash = $this->actingAs($admin)->get('/admin/dashboard');
        $adminDash->assertStatus(200);
        $adminDash->assertSee('Total Revenue');
        $adminDash->assertSee('Active Portfolio');
        $adminDash->assertSee('Booking Health');
        $adminDash->assertSee('Revenue Overview');
        $adminDash->assertSee('Booking Status Mix');
        $adminDash->assertSee('Top Properties');
        $adminDash->assertSee('Recent Bookings');
        $adminDash->assertSee('Upcoming Check-ins');
        $adminDash->assertSee('Quick Actions');
        $adminProperties = $this->actingAs($admin)->get('/admin/properties');
        $adminProperties->assertStatus(200);
        $adminProperties->assertSee('Portfolio Revenue');
        $this->actingAs($admin)->get('/admin/properties/create')->assertStatus(200);
        $this->actingAs($admin)->get("/admin/properties/{$property->id}/edit")->assertStatus(200);

        $adminBookings = $this->actingAs($admin)->get('/admin/bookings');
        $adminBookings->assertStatus(200);
        $adminBookings->assertSee('Completed Revenue');
        $adminBookings->assertSee('Pending Pipeline');
        $adminBookings->assertSee('Needs Review');
        $this->actingAs($admin)->get('/admin/bookings?status=PENDING&startDate=2026-01-01&endDate=2026-12-31')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/bookings/create')->assertStatus(200);
        $this->actingAs($admin)->get("/admin/bookings/{$booking->id}/edit")->assertStatus(200);

        $adminUsers = $this->actingAs($admin)->get('/admin/users');
        $adminUsers->assertStatus(200);
        $adminUsers->assertSee('Owner Revenue');
        $this->actingAs($admin)->get('/admin/users?role=CLIENT&search=Owner')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users/create')->assertStatus(200);
        $this->actingAs($admin)->get("/admin/users/{$owner->id}/edit")->assertStatus(200);

        $adminSales = $this->actingAs($admin)->get('/admin/reports/sales');
        $adminSales->assertStatus(200);
        $adminSales->assertSee('Monthly Revenue Trend');
        $adminSales->assertSee('Booking Status Breakdown');
        $adminSales->assertSee('Avg. Booking Value');
        $this->actingAs($admin)->get('/admin/reports/sales/print')->assertStatus(200);

        $clientDash = $this->actingAs($owner)->get('/client/dashboard');
        $clientDash->assertStatus(200);
        $clientDash->assertSee('Owner Portal');
        $clientDash->assertSee('Revenue Overview');
        $clientDash->assertSee('Pending Payouts');
        $clientDash->assertSee('Booked Nights');
        $clientDash->assertSee('Month Occupancy');
        $clientDash->assertSee('Booking Calendar');
        $clientDash->assertSee('Bookings & Payouts');
        $clientDash->assertSee('My Villas');
        $clientDash->assertSee('Mobile client navigation');
        $clientDash->assertSee('HM123456');
    }

    public function test_admin_can_update_usd_rate_setting_and_app_timezone_is_makassar(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));

        $admin = User::create([
            'name' => 'Settings Admin',
            'email' => 'settings-admin@elite.com',
            'password' => Hash::make('Admin123!'),
            'role' => 'ADMIN',
        ]);

        $client = User::create([
            'name' => 'Settings Client',
            'email' => 'settings-client@elite.com',
            'password' => Hash::make('Client123!'),
            'role' => 'CLIENT',
        ]);

        // Admin can view settings page and update usd_rate
        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertStatus(200)
            ->assertSee('USD Exchange Rate')
            ->assertSee('Asia/Makassar');

        $this->actingAs($admin)
            ->put('/admin/settings', ['usd_rate' => 16800])
            ->assertRedirect(route('admin.settings.index'));

        $this->assertSame(16800, \App\Models\Setting::usdRate());

        // Client portal reflects the updated USD rate
        $this->actingAs($client)
            ->get('/client/dashboard')
            ->assertStatus(200)
            ->assertSee('16.800');

        // Validation rejects invalid rate
        $this->actingAs($admin)
            ->put('/admin/settings', ['usd_rate' => 500])
            ->assertSessionHasErrors('usd_rate');

        // Client cannot access or update admin settings
        $this->actingAs($client)
            ->get('/admin/settings')
            ->assertRedirect('/client/dashboard');

        $this->actingAs($client)
            ->put('/admin/settings', ['usd_rate' => 15000])
            ->assertRedirect('/client/dashboard');
    }
}
