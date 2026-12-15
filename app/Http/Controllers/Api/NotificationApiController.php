<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function payouts(Request $request): JsonResponse
    {
        $user = $request->user();
        $now = now();
        $thirtyDaysAgo = $now->copy()->subDays(30)->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $query = Booking::query()
            ->where('status', Booking::STATUS_COMPLETED)
            ->where(function ($q) use ($thirtyDaysAgo, $todayEnd) {
                $q->whereBetween('check_in', [$thirtyDaysAgo, $todayEnd])
                    ->orWhere(function ($q2) use ($thirtyDaysAgo, $todayEnd) {
                        $q2->whereBetween('updated_at', [$thirtyDaysAgo, $todayEnd])
                            ->where('check_in', '<=', $todayEnd);
                    });
            })
            ->with('property:id,name,owner_id')
            ->orderByDesc('check_in')
            ->orderByDesc('updated_at');

        if (! $user->isAdmin()) {
            $query->whereHas('property', fn ($q) => $q->ownedBy($user->id));
        }

        $bookings = $query->get();

        return response()->json([
            'totalCount' => $bookings->count(),
            'data' => $bookings->take(10)->map(fn (Booking $b) => [
                'id' => $b->id,
                'propertyName' => $b->property?->name ?? 'Property',
                'guestName' => $b->guest_name,
                'checkInFormatted' => Format::date($b->check_in),
                'priceFormatted' => Format::currency((float) $b->price),
            ])->values()->all(),
        ]);
    }
}
