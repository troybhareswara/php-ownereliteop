@extends('layouts.dashboard')

@section('title', ($booking ? 'Edit Booking' : 'Add Booking') . ' | Elite Operates')

@section('content')
@php
    $propertiesMap = $properties->pluck('name', 'id')->all();
@endphp

<div
    x-data="bookingForm({
        propertyId: {{ \Illuminate\Support\Js::from(old('property_id', $booking?->property_id ?? '')) }},
        guestName: {{ \Illuminate\Support\Js::from(old('guest_name', $booking?->guest_name ?? '')) }},
        bookingCode: {{ \Illuminate\Support\Js::from(old('booking_code', $booking?->booking_code ?? '')) }},
        checkIn: {{ \Illuminate\Support\Js::from(old('check_in', $booking?->check_in?->format('Y-m-d') ?? '')) }},
        checkOut: {{ \Illuminate\Support\Js::from(old('check_out', $booking?->check_out?->format('Y-m-d') ?? '')) }},
        price: {{ \Illuminate\Support\Js::from((string) old('price', $booking ? (int) $booking->price : '')) }},
        status: {{ \Illuminate\Support\Js::from(old('status', $booking?->status ?? 'PENDING')) }},
        usdRate: {{ (int) ($usdRate ?? 17500) }},
        propertiesMap: {{ \Illuminate\Support\Js::from($propertiesMap) }}
    })"
    class="space-y-6 pb-10"
>
    {{-- Header --}}
    <header>
        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-stone-500 mb-2">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#8B4513] transition-colors">Admin</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('admin.bookings.index') }}" class="hover:text-[#8B4513] transition-colors">Bookings</a>
            <span aria-hidden="true">/</span>
            <span class="text-stone-800">{{ $booking ? 'Edit' : 'Add Booking' }}</span>
        </nav>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $booking ? 'Edit Booking' : 'Add Booking' }}</h1>
                <p class="text-sm text-stone-500 mt-0.5">{{ $booking ? 'Update reservation dates, pricing, or completion status' : 'Create a new reservation with automatic date overlap protection' }}</p>
            </div>
            <a
                href="{{ route('admin.bookings.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-medium rounded-lg border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 transition-colors self-start"
            >
                <i data-lucide="arrow-left" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Back to Bookings</span>
            </a>
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Form --}}
        <form
            method="POST"
            action="{{ $booking ? route('admin.bookings.update', $booking) : route('admin.bookings.store') }}"
            @submit="isSubmitting = true"
            class="lg:col-span-8 space-y-6"
        >
            @csrf
            @if ($booking)
                @method('PUT')
            @endif

            @if ($errors->any())
                <div class="p-3.5 text-sm text-red-700 bg-red-50 rounded-xl border border-red-200 flex items-start gap-2.5">
                    <i data-lucide="alert-triangle" class="h-4 w-4 text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if ($booking && $booking->hasInvertedDates())
                <div class="p-3.5 text-sm text-amber-900 bg-amber-50 rounded-xl border border-amber-200 flex items-start gap-2.5">
                    <i data-lucide="alert-triangle" class="h-4 w-4 text-amber-700 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>Legacy warning: This booking currently has Check-out on or before Check-in. Please ensure Check-out is after Check-in before saving.</span>
                </div>
            @endif

            {{-- Section 1: Property & Status --}}
            <div class="rounded-xl bg-white border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100">
                    <h2 class="text-base font-semibold text-stone-900">Property &amp; Status</h2>
                </div>
                <div class="p-6 grid gap-4 md:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="property_id" class="text-sm font-medium text-stone-700 block">
                            Property <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="property_id"
                            name="property_id"
                            x-model="propertyId"
                            required
                            class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors"
                        >
                            <option value="">Select property</option>
                            @foreach ($properties as $p)
                                <option value="{{ $p->id }}" @selected(old('property_id', $booking?->property_id) === $p->id)>
                                    {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="status" class="text-sm font-medium text-stone-700 block">
                            Status
                        </label>
                        <select
                            id="status"
                            name="status"
                            x-model="status"
                            class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors"
                        >
                            @foreach ($allowedStatuses as $st)
                                <option value="{{ $st }}" @selected(old('status', $booking?->status ?? 'PENDING') === $st)>
                                    {{ ucfirst(strtolower($st)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Section 2: Guest Details --}}
            <div class="rounded-xl bg-white border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100">
                    <h2 class="text-base font-semibold text-stone-900">Guest Details</h2>
                </div>
                <div class="p-6 grid gap-4 md:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="guest_name" class="text-sm font-medium text-stone-700 block">
                            Guest Name <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="guest_name"
                            name="guest_name"
                            type="text"
                            x-model="guestName"
                            required
                            class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                            placeholder="Guest full name"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <label for="booking_code" class="text-sm font-medium text-stone-700 block">
                            Booking Code
                        </label>
                        <input
                            id="booking_code"
                            name="booking_code"
                            type="text"
                            x-model="bookingCode"
                            class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400 font-mono"
                            placeholder="e.g., HM123456 or booking.com"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <label for="guest_phone" class="text-sm font-medium text-stone-700 block">
                            Guest Phone
                        </label>
                        <input
                            id="guest_phone"
                            name="guest_phone"
                            type="text"
                            value="{{ old('guest_phone', $booking?->guest_phone) }}"
                            class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                            placeholder="+62xxx"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <label for="guest_email" class="text-sm font-medium text-stone-700 block">
                            Guest Email (optional)
                        </label>
                        <input
                            id="guest_email"
                            name="guest_email"
                            type="email"
                            value="{{ old('guest_email', $booking?->guest_email) }}"
                            class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                            placeholder="guest@example.com"
                        >
                    </div>
                </div>
            </div>

            {{-- Section 3: Stay Dates & Pricing --}}
            <div class="rounded-xl bg-white border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100">
                    <h2 class="text-base font-semibold text-stone-900">Stay Dates &amp; Pricing</h2>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="space-y-1.5">
                            <label for="check_in" class="text-sm font-medium text-stone-700 block">
                                Check-in <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="check_in"
                                name="check_in"
                                type="date"
                                x-model="checkIn"
                                required
                                class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="check_out" class="text-sm font-medium text-stone-700 block">
                                Check-out <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="check_out"
                                name="check_out"
                                type="date"
                                x-model="checkOut"
                                required
                                class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="price" class="text-sm font-medium text-stone-700 block">
                                Price (IDR) <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="price"
                                name="price"
                                type="number"
                                step="1"
                                min="0"
                                x-model="price"
                                required
                                class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400 font-mono tabular-nums"
                                placeholder="500000"
                            >
                        </div>
                    </div>

                    <template x-if="hasDateError">
                        <div class="p-3 text-xs text-red-700 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2">
                            <i data-lucide="alert-circle" class="h-4 w-4 text-red-600 shrink-0" aria-hidden="true"></i>
                            <span>Check-out date must be after Check-in date.</span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Submit --}}
            <div class="flex gap-3">
                <button
                    type="submit"
                    :disabled="isSubmitting || hasDateError"
                    class="inline-flex items-center justify-center h-11 px-6 text-sm font-semibold bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-white rounded-lg shadow-sm hover:shadow-md transition-all disabled:opacity-60 cursor-pointer"
                >
                    <span x-show="isSubmitting" x-cloak>Saving...</span>
                    <span x-show="!isSubmitting">{{ $booking ? 'Update Booking' : 'Create Booking' }}</span>
                </button>
                <a
                    href="{{ route('admin.bookings.index') }}"
                    class="inline-flex items-center justify-center h-11 px-6 text-sm font-medium border border-stone-200 bg-white text-stone-700 rounded-lg hover:bg-stone-50 transition-colors"
                >
                    Cancel
                </a>
            </div>
        </form>

        {{-- Right Column: Live Summary + Status Rules --}}
        <aside class="lg:col-span-4 space-y-6">
            <div class="rounded-xl bg-white border border-stone-200 border-t-[3px] border-t-[#8B4513] p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Booking Summary</h2>
                    <span
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                        :class="{
                            'bg-amber-50 text-amber-800 border border-amber-200': status === 'PENDING',
                            'bg-emerald-50 text-emerald-800 border border-emerald-200': status === 'COMPLETED',
                            'bg-red-50 text-red-700 border border-red-200': status === 'CANCELLED'
                        }"
                        x-text="status"
                    ></span>
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-[11px] text-stone-500">Property</p>
                        <p class="font-semibold text-stone-900 truncate" x-text="selectedPropertyName"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-[11px] text-stone-500">Guest</p>
                            <p class="font-medium text-stone-800 truncate" x-text="guestName || '-'"></p>
                        </div>
                        <div>
                            <p class="text-[11px] text-stone-500">Code</p>
                            <p class="font-mono text-xs text-stone-700 truncate" x-text="bookingCode || '-'"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-2 border-t border-stone-100">
                        <div>
                            <p class="text-[11px] text-stone-500">Duration</p>
                            <p class="font-semibold text-stone-900 tabular-nums" x-text="nights > 0 ? `${nights} night${nights > 1 ? 's' : ''}` : '-'"></p>
                        </div>
                        <div>
                            <p class="text-[11px] text-stone-500">Avg / Night</p>
                            <p class="font-semibold text-stone-800 tabular-nums" x-text="pricePerNightFormatted"></p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-stone-100">
                        <p class="text-[11px] text-stone-500">Total Payout (IDR)</p>
                        <p class="text-xl font-bold text-[#8B4513] font-mono tabular-nums mt-0.5" x-text="formattedIdr"></p>
                        <p class="text-xs text-stone-500 tabular-nums mt-0.5" x-text="`≈ ${formattedUsd} USD`"></p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white border border-stone-200 p-5 space-y-2.5 text-xs text-stone-600">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Status &amp; Overlap Rules</h2>
                <ul class="space-y-1.5 list-disc list-inside">
                    <li><strong>Pending</strong> &amp; <strong>Completed</strong> bookings block overlapping dates on the same property.</li>
                    <li>Revenue reports &amp; client dashboards only count <strong>Completed</strong> bookings.</li>
                    <li><strong>Completed</strong> and <strong>Cancelled</strong> are final states.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
@endsection
