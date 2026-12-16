<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;

        return [
            'id' => $this->id,
            'propertyId' => $this->property_id,
            'property' => PropertyResource::make($this->whenLoaded('property')),
            'guestName' => $this->guest_name,
            'bookingCode' => $this->booking_code,
            'guestEmail' => $this->when($isAdmin, $this->guest_email),
            'guestPhone' => $this->when($isAdmin, $this->guest_phone),
            'checkIn' => $this->check_in?->toISOString(),
            'checkOut' => $this->check_out?->toISOString(),
            'price' => (float) $this->price,
            'status' => $this->status,
            'hasInvertedDates' => $this->hasInvertedDates(),
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
