<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'property_id' => $this->input('property_id', $this->input('propertyId')),
            'guest_name' => $this->input('guest_name', $this->input('guestName')),
            'booking_code' => $this->input('booking_code', $this->input('bookingCode')),
            'guest_email' => $this->input('guest_email', $this->input('guestEmail')),
            'guest_phone' => $this->input('guest_phone', $this->input('guestPhone')),
            'check_in' => $this->input('check_in', $this->input('checkIn')),
            'check_out' => $this->input('check_out', $this->input('checkOut')),
        ]);
    }

    public function rules(): array
    {
        return [
            'property_id' => ['required', 'string', 'exists:properties,id'],
            'guest_name' => ['required', 'string', 'max:255'],
            'booking_code' => ['nullable', 'string', 'max:100'],
            'guest_email' => ['nullable', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:255'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:PENDING,COMPLETED,CANCELLED'],
        ];
    }
}
