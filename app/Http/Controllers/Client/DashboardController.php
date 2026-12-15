<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $properties = Property::query()
            ->ownedBy($user->id)
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'address', 'thumbnail_path']);

        $propertyPayload = $properties->map(fn (Property $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'address' => $p->address,
            'thumbnailUrl' => $p->thumbnailUrl(),
        ])->values()->all();

        $bookings = Booking::query()
            ->whereHas('property', fn ($q) => $q->ownedBy($user->id))
            ->with('property:id,name')
            ->orderByDesc('created_at')
            ->get();

        $bookingPayload = $bookings->map(fn (Booking $b) => [
            'id' => $b->id,
            'propertyId' => $b->property_id,
            'propertyName' => $b->property?->name ?? '',
            'guestName' => $b->guest_name,
            'bookingCode' => $b->booking_code,
            'checkIn' => $b->check_in->format('Y-m-d'),
            'checkOut' => $b->check_out->format('Y-m-d'),
            'nights' => $b->hasInvertedDates() ? 0 : max(0, (int) $b->check_in->diffInDays($b->check_out)),
            'price' => (float) $b->price,
            'status' => $b->status,
            'hasInvertedDates' => $b->hasInvertedDates(),
        ])->values()->all();

        $usdRate = Setting::usdRate();

        return view('client.dashboard', [
            'userName' => $user->name,
            'properties' => $properties,
            'propertyPayload' => $propertyPayload,
            'bookingPayload' => $bookingPayload,
            'usdRate' => $usdRate,
        ]);
    }
}
