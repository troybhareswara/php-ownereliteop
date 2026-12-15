@extends('layouts.dashboard')

@section('title', 'Bookings | Elite Operates')

@section('content')
@php
    use App\Support\Format;
    $hasActiveFilters = $search !== ''
        || ($propertyFilter !== '' && $propertyFilter !== 'all')
        || ($statusFilter !== '' && $statusFilter !== 'all')
        || $dateFrom !== ''
        || $dateTo !== ''
        || $issuesOnly;
@endphp

<div class="space-y-6 pb-10">
    {{-- Breadcrumb + Header --}}
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-stone-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-[#8B4513] transition-colors">Admin</a>
                <span aria-hidden="true">/</span>
                <span class="text-stone-800">Bookings</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900">Bookings</h1>
            <p class="mt-0.5 text-sm text-stone-600">
                @if ($hasActiveFilters)
                    Showing {{ $filteredTotal }} of {{ $totalAllBookings }} reservations &bull; {{ $filteredPending }} pending &bull; {{ $filteredCompleted }} completed
                @else
                    {{ $totalAllBookings }} reservations &bull; {{ $filteredPending }} pending &bull; {{ $filteredCompleted }} completed &bull; {{ $filteredCancelled }} cancelled
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
            <a
                href="{{ route('admin.reports.sales') }}"
                class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-white border border-stone-200 text-sm font-medium text-stone-700 hover:bg-stone-50 hover:border-stone-300 transition-colors"
            >
                <i data-lucide="bar-chart-3" class="h-4 w-4 text-stone-500" aria-hidden="true"></i>
                <span>Sales Report</span>
            </a>
            <a
                href="{{ route('admin.bookings.create') }}"
                class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-sm font-semibold text-white shadow-sm hover:shadow-md hover:from-[#7a3c11] hover:to-[#8B4513] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513] focus-visible:ring-offset-2"
            >
                <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>
                <span>Add Booking</span>
            </a>
        </div>
    </header>

    {{-- 4-Card Reactive KPI Strip --}}
    <section aria-label="Booking summary metrics" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border border-stone-200 border-t-[3px] border-t-[#8B4513] p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                        {{ $hasActiveFilters ? 'Filtered Bookings' : 'Total Bookings' }}
                    </p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums">{{ $filteredTotal }}</p>
                    <p class="mt-1 text-xs text-stone-500 tabular-nums">{{ $filteredCompleted }} completed &bull; {{ $filteredCancelled }} cancelled</p>
                </div>
                <div class="p-2 rounded-lg bg-[#8B4513]/10 text-[#8B4513] shrink-0">
                    <i data-lucide="calendar-days" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Completed Revenue</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums truncate">{{ Format::currencyCompact($filteredRevenue) }}</p>
                    <p class="mt-1 text-xs text-stone-500 tabular-nums">{{ Format::currency($filteredRevenue) }}</p>
                </div>
                <div class="p-2 rounded-lg bg-emerald-50 text-emerald-700 shrink-0">
                    <i data-lucide="wallet" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Pending Pipeline</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums truncate">{{ Format::currencyCompact($filteredPendingRevenue) }}</p>
                    <p class="mt-1 text-xs text-stone-500 tabular-nums">{{ $filteredPending }} upcoming/pending stays</p>
                </div>
                <div class="p-2 rounded-lg bg-amber-50 text-[#A0522D] shrink-0">
                    <i data-lucide="clock" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <a
            href="{{ $issuesOnly ? route('admin.bookings.index') : route('admin.bookings.index', ['issues' => 1]) }}"
            class="rounded-xl border p-4 sm:p-5 transition-all {{ $issuesOnly ? 'bg-amber-50 border-amber-300 shadow-xs' : 'bg-white border-stone-200 hover:border-amber-300 hover:bg-amber-50/40' }}"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Needs Review</p>
                    <p class="mt-1.5 text-2xl font-bold font-mono tabular-nums {{ $flaggedCount > 0 ? 'text-amber-700' : 'text-stone-900' }}">
                        {{ $flaggedCount }}
                    </p>
                    <p class="mt-1 text-xs text-amber-800 font-medium">
                        {{ $issuesOnly ? 'Showing flagged only (click to reset)' : ($flaggedCount > 0 ? 'Click to filter anomalies' : 'All records clean') }}
                    </p>
                </div>
                <div class="p-2 rounded-lg {{ $flaggedCount > 0 ? 'bg-amber-100 text-amber-700' : 'bg-stone-100 text-stone-500' }} shrink-0">
                    <i data-lucide="alert-triangle" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </a>
    </section>

    {{-- Legacy Data Audit Banner (Option A) --}}
    @if ($flaggedCount > 0)
        <div role="status" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start gap-2.5 text-sm text-amber-900">
                <i data-lucide="alert-triangle" class="h-4 w-4 text-amber-700 mt-0.5 shrink-0" aria-hidden="true"></i>
                <div>
                    <span class="font-semibold">{{ $flaggedCount }} bookings need review</span>
                    <span class="text-amber-800"> &mdash; legacy records detected with inverted check-in/check-out dates or potential duplicates.</span>
                </div>
            </div>
            @if ($issuesOnly)
                <a
                    href="{{ route('admin.bookings.index') }}"
                    class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-amber-300 text-amber-800 hover:bg-amber-100 transition-colors shrink-0"
                >
                    Show All Bookings
                </a>
            @else
                <a
                    href="{{ route('admin.bookings.index', ['issues' => 1]) }}"
                    class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-lg bg-amber-700 text-white hover:bg-amber-800 transition-colors shrink-0"
                >
                    Review Flagged ({{ $flaggedCount }})
                </a>
            @endif
        </div>
    @endif

    {{-- Filter Bar Card --}}
    <div class="rounded-xl bg-white border border-stone-200 p-4">
        <form method="GET" action="{{ route('admin.bookings.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            @if ($issuesOnly)
                <input type="hidden" name="issues" value="1">
            @endif

            <div class="relative sm:col-span-2 lg:col-span-4">
                <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-stone-400" aria-hidden="true"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search guest, property, booking code, phone..."
                    class="w-full h-10 pl-10 pr-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                >
            </div>

            <div class="lg:col-span-2">
                <select
                    name="property"
                    onchange="this.form.submit()"
                    aria-label="Filter by property"
                    class="w-full h-10 px-3 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40"
                >
                    <option value="all">All Properties</option>
                    @foreach ($properties as $prop)
                        <option value="{{ $prop->id }}" @selected($propertyFilter === $prop->id)>{{ $prop->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <select
                    name="status"
                    onchange="this.form.submit()"
                    aria-label="Filter by status"
                    class="w-full h-10 px-3 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40"
                >
                    <option value="all">All Status</option>
                    <option value="PENDING" @selected($statusFilter === 'PENDING')>Pending</option>
                    <option value="COMPLETED" @selected($statusFilter === 'COMPLETED')>Completed</option>
                    <option value="CANCELLED" @selected($statusFilter === 'CANCELLED')>Cancelled</option>
                </select>
            </div>

            <div class="lg:col-span-3 grid grid-cols-2 gap-2">
                <input
                    type="date"
                    name="date_from"
                    value="{{ $dateFrom }}"
                    title="Check-in from"
                    aria-label="Check-in from"
                    class="w-full h-10 px-2.5 text-xs bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40"
                >
                <input
                    type="date"
                    name="date_to"
                    value="{{ $dateTo }}"
                    title="Check-in to"
                    aria-label="Check-in to"
                    class="w-full h-10 px-2.5 text-xs bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40"
                >
            </div>

            <div class="lg:col-span-1 flex items-center gap-2 justify-end">
                <button
                    type="submit"
                    class="h-10 px-4 text-sm font-medium bg-stone-900 text-white rounded-lg hover:bg-stone-800 transition-colors cursor-pointer w-full lg:w-auto"
                >
                    Filter
                </button>
                @if ($hasActiveFilters)
                    <a
                        href="{{ route('admin.bookings.index') }}"
                        title="Clear all filters"
                        class="h-10 px-2.5 text-xs text-stone-600 hover:text-stone-900 bg-stone-100 rounded-lg inline-flex items-center justify-center shrink-0"
                    >
                        <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Table --}}
    @if ($bookings->isEmpty())
        <div class="flex flex-col items-center justify-center py-16 text-stone-500 bg-white rounded-xl border border-stone-200">
            <div class="w-12 h-12 rounded-full bg-stone-100 flex items-center justify-center mb-3">
                <i data-lucide="calendar-days" class="h-6 w-6 text-stone-400" aria-hidden="true"></i>
            </div>
            <p class="font-semibold text-stone-800">No bookings found</p>
            <p class="text-sm text-stone-500 mt-1">Adjust your filters or create a new reservation</p>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-100 bg-stone-50/90">
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Property</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Guest</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Booking Code</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Stay Dates</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-stone-600 uppercase tracking-wide">Price</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-stone-600 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($bookings as $booking)
                            @php
                                $flags = $issuesMap[$booking->id] ?? ['inverted_dates' => false, 'duplicate' => false];
                                $nights = ($booking->check_in && $booking->check_out && $booking->check_out->greaterThan($booking->check_in))
                                    ? (int) $booking->check_in->diffInDays($booking->check_out)
                                    : 0;
                            @endphp
                            <tr class="hover:bg-stone-50/70 transition-colors {{ ($flags['inverted_dates'] || $flags['duplicate']) ? 'bg-amber-50/40' : '' }}">
                                <td class="px-4 py-3 font-medium text-stone-900 whitespace-nowrap">
                                    {{ $booking->property?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-stone-800">{{ $booking->guest_name }}</div>
                                    @if ($booking->guest_phone || $booking->guest_email)
                                        <div class="text-[11px] text-stone-500 mt-0.5 flex flex-wrap gap-2">
                                            @if ($booking->guest_phone)
                                                <span>{{ $booking->guest_phone }}</span>
                                            @endif
                                            @if ($booking->guest_email)
                                                <span>{{ $booking->guest_email }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if ($flags['inverted_dates'] || $flags['duplicate'])
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            @if ($flags['inverted_dates'])
                                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-red-100 text-red-700">
                                                    Inverted Dates
                                                </span>
                                            @endif
                                            @if ($flags['duplicate'])
                                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-amber-100 text-amber-800">
                                                    Possible Duplicate
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($booking->booking_code)
                                        <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 font-mono text-xs text-stone-700">
                                            {{ $booking->booking_code }}
                                        </span>
                                    @else
                                        <span class="text-stone-400 text-xs">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="text-xs font-medium text-stone-800 tabular-nums">
                                        {{ Format::date($booking->check_in) }} &rarr; {{ Format::date($booking->check_out) }}
                                    </div>
                                    @if ($nights > 0)
                                        <div class="text-[11px] text-stone-500 tabular-nums mt-0.5">{{ $nights }} night{{ $nights > 1 ? 's' : '' }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-stone-900 font-mono tabular-nums whitespace-nowrap">
                                    {{ Format::currency($booking->price) }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-status-badge :status="$booking->status" />
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a
                                            href="{{ route('admin.bookings.edit', $booking) }}"
                                            class="p-2 hover:bg-stone-100 rounded-lg transition-colors text-stone-500 hover:text-stone-900"
                                            title="Edit"
                                            aria-label="Edit booking"
                                        >
                                            <i data-lucide="edit" class="h-4 w-4" aria-hidden="true"></i>
                                        </a>
                                        <form id="delete-booking-{{ $booking->id }}" method="POST" action="{{ route('admin.bookings.destroy', $booking) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="button"
                                                x-data
                                                @click="$store.confirm.ask({
                                                    title: 'Delete Booking',
                                                    description: 'Are you sure you want to delete this booking? This action cannot be undone.',
                                                    confirmText: 'Delete',
                                                    formId: 'delete-booking-{{ $booking->id }}'
                                                })"
                                                class="p-2 hover:bg-red-50 rounded-lg transition-colors cursor-pointer text-red-500 hover:text-red-700"
                                                title="Delete"
                                                aria-label="Delete booking"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-1">
            {{ $bookings->links() }}
        </div>
    @endif
</div>
@endsection
