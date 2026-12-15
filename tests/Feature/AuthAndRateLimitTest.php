<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_legacy_2b_converted_to_2y_bcrypt_hash_authenticates_successfully(): void
    {
        // Simulate a legacy Node bcrypt $2b$ hash converted by LegacyDatabaseSeeder to $2y$
        $realHash = Hash::make('SecretPass123!');
        $nodeHash = '$2b$'.substr($realHash, 4);
        $convertedHash = '$2y$'.substr($nodeHash, 4);

        DB::table('users')->insert([
            'id' => 'legacy-admin-1',
            'name' => 'Legacy Admin',
            'email' => 'legacy-admin@elite.com',
            'password' => $convertedHash,
            'role' => 'ADMIN',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => 'legacy-admin@elite.com',
            'password' => 'SecretPass123!',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
    }

    public function test_client_login_redirects_to_client_dashboard(): void
    {
        $client = User::create([
            'name' => 'Client Owner',
            'email' => 'client@elite.com',
            'password' => Hash::make('ClientPass123!'),
            'role' => 'CLIENT',
        ]);

        $response = $this->post('/login', [
            'email' => $client->email,
            'password' => 'ClientPass123!',
        ]);

        $response->assertRedirect('/client/dashboard');
        $this->assertAuthenticatedAs($client);
    }

    public function test_five_failed_login_attempts_trigger_rate_limit_lockout(): void
    {
        User::create([
            'name' => 'Locked User',
            'email' => 'locked@elite.com',
            'password' => Hash::make('CorrectPass123!'),
            'role' => 'CLIENT',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $resp = $this->post('/login', [
                'email' => 'locked@elite.com',
                'password' => 'WrongPass!',
            ]);
            $resp->assertRedirect();
        }

        // 5th attempt triggers lockout session key
        $resp->assertSessionHas('lockout_seconds');

        // 6th attempt even with correct password is blocked while locked out
        $blocked = $this->post('/login', [
            'email' => 'locked@elite.com',
            'password' => 'CorrectPass123!',
        ]);
        $blocked->assertSessionHas('lockout_seconds');
        $this->assertGuest();
    }

    public function test_role_middleware_blocks_mismatched_roles_on_web_and_api(): void
    {
        $client = User::create([
            'name' => 'Client User',
            'email' => 'c@elite.com',
            'password' => Hash::make('Password123!'),
            'role' => 'CLIENT',
        ]);

        $this->actingAs($client)->get('/admin/dashboard')->assertRedirect('/client/dashboard');
        $this->actingAs($client)->getJson('/api/users')->assertStatus(403);
        $this->actingAs($client)->postJson('/api/properties', [])->assertStatus(403);

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'a@elite.com',
            'password' => Hash::make('Password123!'),
            'role' => 'ADMIN',
        ]);

        $this->actingAs($admin)->get('/client/dashboard')->assertRedirect('/admin/dashboard');
    }
}
