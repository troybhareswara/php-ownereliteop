<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthorizationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_cannot_access_another_clients_property_booking_or_calendar(): void
    {
        $clientA = User::create([
            'name' => 'Client A',
            'email' => 'clienta@elite.com',
            'password' => Hash::make('Password123!'),
            'role' => 'CLIENT',
        ]);

        $clientB = User::create([
            'name' => 'Client B',
            'email' => 'clientb@elite.com',
            'password' => Hash::make('Password123!'),
            'role' => 'CLIENT',
        ]);

        $propB = Property::create([
            'name' => 'Villa B',
            'address' => 'Canggu',
            'owner_id' => $clientB->id,
        ]);

        $bookingB = Booking::create([
            'property_id' => $propB->id,
            'guest_name' => 'Secret Guest',
            'check_in' => '2026-10-01',
            'check_out' => '2026-10-05',
            'price' => 3000000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        $this->actingAs($clientA)->getJson("/api/properties/{$propB->id}")->assertStatus(403);
        $this->actingAs($clientA)->getJson("/api/bookings/{$bookingB->id}")->assertStatus(403);
        $this->actingAs($clientA)->getJson("/api/bookings/property/{$propB->id}/calendar")->assertStatus(403);

        // Client B CAN view their own resources
        $this->actingAs($clientB)->getJson("/api/properties/{$propB->id}")->assertStatus(200);
        $this->actingAs($clientB)->getJson("/api/bookings/{$bookingB->id}")->assertStatus(200);
        $this->actingAs($clientB)->getJson("/api/bookings/property/{$propB->id}/calendar")->assertStatus(200);
    }

    public function test_api_responses_never_leak_password_hashes(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@elite.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'ADMIN',
        ]);

        $client = User::create([
            'name' => 'Owner',
            'email' => 'owner@elite.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'CLIENT',
        ]);

        $prop = Property::create([
            'name' => 'Villa Secret',
            'address' => 'Seminyak',
            'owner_id' => $client->id,
        ]);

        $usersJson = $this->actingAs($admin)->getJson('/api/users')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('password', $usersJson);

        $userShowJson = $this->actingAs($admin)->getJson("/api/users/{$client->id}")->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('password', $userShowJson);

        $propsJson = $this->actingAs($admin)->getJson("/api/properties/{$prop->id}")->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('password', $propsJson);
    }

    public function test_admin_cannot_delete_self_or_other_admin(): void
    {
        $admin1 = User::create([
            'name' => 'Admin 1',
            'email' => 'admin1@elite.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'ADMIN',
        ]);

        $admin2 = User::create([
            'name' => 'Admin 2',
            'email' => 'admin2@elite.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'ADMIN',
        ]);

        $this->actingAs($admin1)->deleteJson("/api/users/{$admin1->id}")->assertStatus(400);
        $this->actingAs($admin1)->deleteJson("/api/users/{$admin2->id}")->assertStatus(400);

        $this->assertDatabaseHas('users', ['id' => $admin1->id]);
        $this->assertDatabaseHas('users', ['id' => $admin2->id]);
    }

    public function test_property_can_be_connected_to_multiple_owners_and_safely_preserves_property_when_primary_owner_deleted(): void
    {
        $admin = User::create([
            'name' => 'Admin Multi',
            'email' => 'admin-multi@elite.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'ADMIN',
        ]);

        $ownerA = User::create([
            'name' => 'Owner A',
            'email' => 'ownera@elite.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'CLIENT',
        ]);

        $ownerB = User::create([
            'name' => 'Owner B',
            'email' => 'ownerb@elite.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'CLIENT',
        ]);

        $ownerC = User::create([
            'name' => 'Owner C',
            'email' => 'ownerc@elite.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'CLIENT',
        ]);

        $property = Property::create([
            'name' => 'Shared Co-Owner Villa',
            'address' => 'Uluwatu',
            'owner_id' => $ownerA->id,
        ]);

        $booking = Booking::create([
            'property_id' => $property->id,
            'guest_name' => 'Co-Owner Guest',
            'check_in' => now()->subDays(3)->format('Y-m-d'),
            'check_out' => now()->subDays(1)->format('Y-m-d'),
            'price' => 4500000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        // Admin connects property to both Owner A and Owner B
        $this->actingAs($admin)
            ->put(route('admin.properties.update', $property), [
                'name' => 'Shared Co-Owner Villa',
                'address' => 'Uluwatu',
                'owner_ids' => [$ownerA->id, $ownerB->id],
            ])
            ->assertRedirect(route('admin.properties.index'));

        $this->assertDatabaseHas('property_owner', ['property_id' => $property->id, 'user_id' => $ownerA->id]);
        $this->assertDatabaseHas('property_owner', ['property_id' => $property->id, 'user_id' => $ownerB->id]);

        // Both Owner A and Owner B can access property, booking, calendar, client dashboard, and notifications
        foreach ([$ownerA, $ownerB] as $coOwner) {
            $this->actingAs($coOwner)->getJson("/api/properties/{$property->id}")->assertStatus(200);
            $this->actingAs($coOwner)->getJson("/api/bookings/{$booking->id}")->assertStatus(200);
            $this->actingAs($coOwner)->getJson("/api/bookings/property/{$property->id}/calendar")->assertStatus(200);
            $this->actingAs($coOwner)->get('/client/dashboard')->assertStatus(200)->assertSee('Shared Co-Owner Villa');

            $payouts = $this->actingAs($coOwner)->getJson('/api/notifications/payouts')->assertStatus(200)->json();
            $this->assertSame(1, $payouts['totalCount']);
        }

        // Unassigned Owner C still receives 403
        $this->actingAs($ownerC)->getJson("/api/properties/{$property->id}")->assertStatus(403);
        $this->actingAs($ownerC)->getJson("/api/bookings/{$booking->id}")->assertStatus(403);
        $this->actingAs($ownerC)->getJson("/api/bookings/property/{$property->id}/calendar")->assertStatus(403);

        // Removing Owner B revokes access cleanly
        $this->actingAs($admin)
            ->put(route('admin.properties.update', $property), [
                'name' => 'Shared Co-Owner Villa',
                'address' => 'Uluwatu',
                'owner_ids' => [$ownerA->id],
            ])
            ->assertRedirect(route('admin.properties.index'));

        $this->assertDatabaseMissing('property_owner', ['property_id' => $property->id, 'user_id' => $ownerB->id]);
        $this->actingAs($ownerB)->getJson("/api/properties/{$property->id}")->assertStatus(403);

        // Re-connect Owner B, then delete Primary Owner A -> property MUST survive & transfer owner_id to Owner B
        $this->actingAs($admin)
            ->put(route('admin.properties.update', $property), [
                'name' => 'Shared Co-Owner Villa',
                'address' => 'Uluwatu',
                'owner_ids' => [$ownerA->id, $ownerB->id],
            ])
            ->assertRedirect(route('admin.properties.index'));

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $ownerA))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $ownerA->id]);
        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'owner_id' => $ownerB->id,
        ]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
        $this->actingAs($ownerB)->getJson("/api/properties/{$property->id}")->assertStatus(200);
    }
}
