<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $map = [
            'propertyId' => 'property_id',
            'guestName' => 'guest_name',
            'bookingCode' => 'booking_code',
            'guestEmail' => 'guest_email',
            'guestPhone' => 'guest_phone',
            'checkIn' => 'check_in',
            'checkOut' => 'check_out',
        ];
        $merge = [];
        foreach ($map as $camel => $snake) {
            if ($this->has($camel) && ! $this->has($snake)) {
                $merge[$snake] = $this->input($camel);
            }
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'property_id' => ['sometimes', 'required', 'string', 'exists:properties,id'],
            'guest_name' => ['sometimes', 'required', 'string', 'max:255'],
            'booking_code' => ['nullable', 'string', 'max:100'],
            'guest_email' => ['nullable', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:255'],
            'check_in' => ['sometimes', 'required', 'date'],
            'check_out' => array_filter([
                'sometimes',
                'required',
                'date',
                $this->filled('check_in') ? 'after:check_in' : null,
            ]),
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', 'in:PENDING,COMPLETED,CANCELLED'],
        ];
    }
}
