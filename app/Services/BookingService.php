<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Property;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public const VALID_TRANSITIONS = [
        Booking::STATUS_PENDING => [Booking::STATUS_COMPLETED, Booking::STATUS_CANCELLED],
        Booking::STATUS_COMPLETED => [],
        Booking::STATUS_CANCELLED => [],
    ];

    public function checkOverlap(
        string $propertyId,
        Carbon $checkIn,
        Carbon $checkOut,
        ?string $excludeId = null
    ): bool {
        $query = Booking::query()
            ->where('property_id', $propertyId)
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_COMPLETED])
            ->whereColumn('check_out', '>', 'check_in')
            ->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    public function create(array $data): Booking
    {
        $checkIn = Carbon::parse($data['check_in'])->startOfDay();
        $checkOut = Carbon::parse($data['check_out'])->startOfDay();

        if ($checkOut->lessThanOrEqualTo($checkIn)) {
            throw new DomainException('Check-out date must be after check-in date.');
        }

        $status = $data['status'] ?? Booking::STATUS_PENDING;

        return DB::transaction(function () use ($data, $checkIn, $checkOut, $status): Booking {
            Property::query()->whereKey($data['property_id'])->lockForUpdate()->first();

            if ($status !== Booking::STATUS_CANCELLED && $this->checkOverlap($data['property_id'], $checkIn, $checkOut)) {
                throw new DomainException('This property is already booked for the selected dates.');
            }

            return Booking::create([
                'property_id' => $data['property_id'],
                'guest_name' => trim($data['guest_name']),
                'booking_code' => $this->cleanNullable($data['booking_code'] ?? null),
                'guest_email' => $this->cleanNullable($data['guest_email'] ?? null),
                'guest_phone' => $this->cleanNullable($data['guest_phone'] ?? null),
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'price' => (float) $data['price'],
                'status' => $status,
            ]);
        });
    }

    public function update(Booking $booking, array $data): Booking
    {
        $newStatus = $data['status'] ?? $booking->status;
        if ($newStatus !== $booking->status) {
            $allowed = self::VALID_TRANSITIONS[$booking->status] ?? [];
            if (! in_array($newStatus, $allowed, true)) {
                throw new DomainException("Cannot change status from {$booking->status} to {$newStatus}");
            }
        }

        $propertyId = $data['property_id'] ?? $booking->property_id;
        $checkIn = isset($data['check_in']) ? Carbon::parse($data['check_in'])->startOfDay() : $booking->check_in->copy();
        $checkOut = isset($data['check_out']) ? Carbon::parse($data['check_out'])->startOfDay() : $booking->check_out->copy();

        if ($checkOut->lessThanOrEqualTo($checkIn)) {
            throw new DomainException('Check-out date must be after check-in date.');
        }

        return DB::transaction(function () use ($booking, $data, $propertyId, $checkIn, $checkOut, $newStatus): Booking {
            Property::query()->whereKey($propertyId)->lockForUpdate()->first();

            if ($newStatus !== Booking::STATUS_CANCELLED && $this->checkOverlap($propertyId, $checkIn, $checkOut, $booking->id)) {
                throw new DomainException('This property is already booked for the selected dates.');
            }

            $payload = [
                'property_id' => $propertyId,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'status' => $newStatus,
            ];

            if (array_key_exists('guest_name', $data)) {
                $payload['guest_name'] = trim((string) $data['guest_name']);
            }
            if (array_key_exists('booking_code', $data)) {
                $payload['booking_code'] = $this->cleanNullable($data['booking_code']);
            }
            if (array_key_exists('guest_email', $data)) {
                $payload['guest_email'] = $this->cleanNullable($data['guest_email']);
            }
            if (array_key_exists('guest_phone', $data)) {
                $payload['guest_phone'] = $this->cleanNullable($data['guest_phone']);
            }
            if (array_key_exists('price', $data)) {
                $payload['price'] = (float) $data['price'];
            }

            $booking->update($payload);

            return $booking->fresh('property');
        });
    }

    public function delete(Booking $booking): void
    {
        $booking->delete();
    }

    public function getCalendarDates(string $propertyId): array
    {
        return Booking::query()
            ->where('property_id', $propertyId)
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_COMPLETED])
            ->whereColumn('check_out', '>', 'check_in')
            ->orderBy('check_in')
            ->get(['check_in', 'check_out', 'guest_name', 'status'])
            ->map(fn (Booking $b) => [
                'checkIn' => $b->check_in->format('Y-m-d'),
                'checkOut' => $b->check_out->format('Y-m-d'),
                'guestName' => $b->guest_name,
                'status' => $b->status,
            ])
            ->values()
            ->all();
    }

    /**
     * Detect legacy data anomalies (Option A):
     * - inverted_dates: check_out <= check_in
     * - duplicate: same property + booking_code (excluding 'booking.com'), OR same property + dates + guest_name
     *
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, array{inverted_dates: bool, duplicate: bool}>
     */
    public function detectDataIssues(Collection $bookings): array
    {
        $issues = [];
        $codeGroups = [];
        $stayGroups = [];

        foreach ($bookings as $booking) {
            $inverted = $booking->hasInvertedDates();
            $issues[$booking->id] = [
                'inverted_dates' => $inverted,
                'duplicate' => false,
            ];

            if ($booking->status === Booking::STATUS_CANCELLED) {
                continue;
            }

            $code = strtolower(trim((string) ($booking->booking_code ?? '')));
            if ($code !== '' && $code !== 'booking.com') {
                $codeKey = $booking->property_id.'|'.$code;
                $codeGroups[$codeKey][] = $booking->id;
            }

            $stayKey = implode('|', [
                $booking->property_id,
                $booking->check_in->format('Y-m-d'),
                $booking->check_out->format('Y-m-d'),
                strtolower(trim((string) $booking->guest_name)),
            ]);
            $stayGroups[$stayKey][] = $booking->id;
        }

        foreach ([$codeGroups, $stayGroups] as $groups) {
            foreach ($groups as $ids) {
                if (count($ids) > 1) {
                    foreach ($ids as $id) {
                        $issues[$id]['duplicate'] = true;
                    }
                }
            }
        }

        return $issues;
    }

    private function cleanNullable(?string $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }
}
