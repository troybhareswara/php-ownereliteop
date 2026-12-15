<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\BookingService;
use Database\Seeders\LegacyDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingValidationAndIssuesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'test-admin@elite.com',
            'password' => Hash::make('Admin123!'),
            'role' => 'ADMIN',
        ]);

        $owner = User::create([
            'name' => 'Owner',
            'email' => 'test-owner@elite.com',
            'password' => Hash::make('Owner123!'),
            'role' => 'CLIENT',
        ]);

        $this->property = Property::create([
            'name' => 'Test Villa',
            'address' => 'Uluwatu',
            'owner_id' => $owner->id,
        ]);
    }

    public function test_rejects_checkout_before_or_equal_to_checkin(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/bookings', [
                'property_id' => $this->property->id,
                'guest_name' => 'Bad Dates Guest',
                'check_in' => '2026-10-10',
                'check_out' => '2026-10-08',
                'price' => 1000000,
                'status' => 'PENDING',
            ])
            ->assertStatus(422);
    }

    public function test_rejects_overlap_against_pending_and_completed_bookings(): void
    {
        Booking::create([
            'property_id' => $this->property->id,
            'guest_name' => 'Completed Guest',
            'check_in' => '2026-11-01',
            'check_out' => '2026-11-05',
            'price' => 4000000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        // Overlaps Completed booking
        $this->actingAs($this->admin)
            ->postJson('/api/bookings', [
                'property_id' => $this->property->id,
                'guest_name' => 'Overlap Guest',
                'check_in' => '2026-11-03',
                'check_out' => '2026-11-07',
                'price' => 2500000,
                'status' => 'PENDING',
            ])
            ->assertStatus(400)
            ->assertJson(['error' => 'This property is already booked for the selected dates.']);

        // Adjacent check-in on previous check-out day IS allowed
        $this->actingAs($this->admin)
            ->postJson('/api/bookings', [
                'property_id' => $this->property->id,
                'guest_name' => 'Next Guest',
                'check_in' => '2026-11-05',
                'check_out' => '2026-11-08',
                'price' => 2500000,
                'status' => 'PENDING',
            ])
            ->assertStatus(201);
    }

    public function test_enforces_completed_booking_status_is_final(): void
    {
        $booking = Booking::create([
            'property_id' => $this->property->id,
            'guest_name' => 'Done Guest',
            'check_in' => '2026-12-01',
            'check_out' => '2026-12-04',
            'price' => 3000000,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        $this->actingAs($this->admin)
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'PENDING'])
            ->assertStatus(400)
            ->assertJson(['error' => 'Cannot change status from COMPLETED to PENDING']);

        $this->actingAs($this->admin)
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'CANCELLED'])
            ->assertStatus(400);
    }

    public function test_legacy_seeder_imports_all_rows_and_flags_all_inverted_and_duplicate_issues(): void
    {
        Booking::query()->delete();
        Property::query()->delete();
        User::query()->delete();

        $this->seed(LegacyDatabaseSeeder::class);

        $this->assertSame(14, User::query()->count());
        $this->assertSame(15, Property::query()->count());
        $this->assertSame(383, Booking::query()->count());

        $service = app(BookingService::class);
        $issues = $service->detectDataIssues(Booking::all());

        $invertedIds = collect($issues)->filter(fn ($f) => $f['inverted_dates'])->keys()->all();
        $this->assertCount(8, $invertedIds);
        $this->assertContains('cms2vem0p001dh4sxdrax6wee', $invertedIds);
        $this->assertContains('cmxicj7s4000313d9vtlb6wpp', $invertedIds);

        // Check known duplicates are flagged
        $this->assertTrue($issues['cmschd1s80006lgjw49dsualr']['duplicate']); // HM9CXA248Q
        $this->assertTrue($issues['cmsfeuhvr00051eduoh260rh9']['duplicate']); // HM9CXA248Q
        $this->assertTrue($issues['cmuw9qf0p0008dy0hro31kwn2']['duplicate']); // HMCQY2RE5J
        $this->assertTrue($issues['cmvbu28de0001xvbbkeplnb53']['duplicate']); // HMCQY2RE5J
        $this->assertTrue($issues['cmvt3onoa000hlza0tr01qd2t']['duplicate']); // HMS5DXCDSK
        $this->assertTrue($issues['cmwehba3z000n2ppjulma2b1g']['duplicate']); // HMS5DXCDSK
        $this->assertTrue($issues['cmspieek2000paisr114hk72n']['duplicate']); // Aleksandr Leonenko
        $this->assertTrue($issues['cmsxzra7o0007tacbnwmifbb6']['duplicate']); // Aleksandr leonenko
    }
}
