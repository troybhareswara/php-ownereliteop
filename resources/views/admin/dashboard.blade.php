@extends('layouts.dashboard')

@section('title', 'Admin Dashboard | Elite Operates')

@section('content')
@php
    use App\Support\Format;

    $completedPct = $totalBookings > 0 ? round(($completedBookings / $totalBookings) * 100, 1) : 0;
    $pendingPct = $totalBookings > 0 ? round(($pendingBookings / $totalBookings) * 100, 1) : 0;
    $cancelledPct = $totalBookings > 0 ? max(0, round(100 - $completedPct - $pendingPct, 1)) : 0;
@endphp

<div
    x-data="adminDashboard({
        chartData: {{ \Illuminate\Support\Js::from($chartData) }},
        recentBookings: {{ \Illuminate\Support\Js::from($recentBookingsPayload) }}
    })"
    class="space-y-6 pb-10"
>
    {{-- Executive Command Header & Toolbar --}}
    <header class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-stone-500 mb-1">
                <span>Operations Overview</span>
                <span aria-hidden="true">&bull;</span>
                <span>{{ $nowWita->format('D, d M Y') }} (WITA)</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900">Dashboard</h1>
            <p class="text-sm text-stone-600 mt-0.5">
                Welcome back, <span class="font-medium text-stone-900">{{ auth()->user()->name }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('admin.reports.sales') }}"
                class="inline-flex items-center gap-2 h-10 px-4 text-sm font-medium rounded-lg bg-white border border-stone-200 text-stone-700 hover:bg-stone-50 hover:border-stone-300 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513] focus-visible:ring-offset-2"
            >
                <i data-lucide="bar-chart-3" class="h-4 w-4 text-stone-500" aria-hidden="true"></i>
                <span>Sales Report</span>
            </a>
            <a
                href="{{ route('admin.properties.create') }}"
                class="inline-flex items-center gap-2 h-10 px-4 text-sm font-medium rounded-lg bg-white border border-stone-200 text-stone-700 hover:bg-stone-50 hover:border-stone-300 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513] focus-visible:ring-offset-2"
            >
                <i data-lucide="building-2" class="h-4 w-4 text-[#8B4513]" aria-hidden="true"></i>
                <span>Add Property</span>
            </a>
            <a
                href="{{ route('admin.bookings.create') }}"
                class="inline-flex items-center gap-2 h-10 px-4 text-sm font-semibold rounded-lg bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-white shadow-sm hover:shadow-md hover:from-[#7a3c11] hover:to-[#8B4513] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513] focus-visible:ring-offset-2"
            >
                <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>
                <span>Add Booking</span>
            </a>
        </div>
    </header>

    {{-- Conditional Legacy Data Hygiene Strip --}}
    @if ($flaggedIssuesCount > 0)
        <div
            role="status"
            class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
        >
            <div class="flex items-start sm:items-center gap-2.5 text-sm text-amber-900">
                <i data-lucide="alert-triangle" class="h-4 w-4 text-amber-700 mt-0.5 sm:mt-0 shrink-0" aria-hidden="true"></i>
                <span>
                    <strong class="font-semibold">{{ $flaggedIssuesCount }} legacy booking{{ $flaggedIssuesCount > 1 ? 's' : '' }}</strong>
                    flagged for review (inverted check-in/out dates or potential duplicates).
                </span>
            </div>
            <a
                href="{{ route('admin.bookings.index', ['issues' => 1]) }}"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-amber-700 text-white hover:bg-amber-800 transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-700 focus-visible:ring-offset-2"
            >
                <span>Review Flagged</span>
                <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
            </a>
        </div>
    @endif

    {{-- 4-Card Executive KPI Bento Row --}}
    <section aria-label="Key Performance Metrics" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- 1. Total Revenue (Hero Card) --}}
        <div class="relative rounded-xl bg-white border border-stone-200 border-t-[3px] border-t-[#8B4513] p-5 transition-all duration-200 hover:shadow-md hover:border-stone-300">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Revenue</p>
                    <p class="mt-2 text-2xl font-bold text-stone-900 font-mono tabular-nums truncate">
                        {{ Format::currency($totalRevenue) }}
                    </p>
                    <div class="mt-2 flex items-center gap-2 text-xs text-stone-600">
                        <span class="font-medium tabular-nums">&approx; ${{ number_format($totalRevenueUsd, 0) }} USD</span>
                        <span class="text-stone-300" aria-hidden="true">&bull;</span>
                        <span>All-time completed</span>
                    </div>
                </div>
                <div class="p-2.5 rounded-lg bg-[#8B4513]/10 text-[#8B4513] shrink-0">
                    <i data-lucide="wallet" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        {{-- 2. Monthly Revenue + MoM Trend + Pending Pipeline --}}
        <div class="rounded-xl bg-white border border-stone-200 p-5 transition-all duration-200 hover:shadow-md hover:border-stone-300">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                        {{ $nowWita->format('M Y') }} Revenue
                    </p>
                    <p class="mt-2 text-2xl font-bold text-stone-900 font-mono tabular-nums truncate">
                        {{ Format::currency($thisMonthRevenue) }}
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                        @if ($momChangePercent !== null)
                            @php $isPositive = $momChangePercent >= 0; @endphp
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded font-semibold tabular-nums {{ $isPositive ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                <i data-lucide="{{ $isPositive ? 'arrow-up-right' : 'arrow-down-right' }}" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                {{ $isPositive ? '+' : '' }}{{ number_format($momChangePercent, 1) }}% vs last mo
                            </span>
                        @else
                            <span class="text-stone-500">Pending pipeline: <strong class="text-stone-700 tabular-nums">{{ Format::currencyCompact($pendingRevenue) }}</strong></span>
                        @endif
                    </div>
                </div>
                <div class="p-2.5 rounded-lg bg-amber-50 text-[#A0522D] shrink-0">
                    <i data-lucide="trending-up" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        {{-- 3. Portfolio (Properties + Client Owners) --}}
        <div class="rounded-xl bg-white border border-stone-200 p-5 transition-all duration-200 hover:shadow-md hover:border-stone-300">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Active Portfolio</p>
                    <p class="mt-2 text-2xl font-bold text-stone-900 font-mono tabular-nums">
                        {{ $activeProperties }} <span class="text-sm font-sans font-medium text-stone-500">Properties</span>
                    </p>
                    <div class="mt-2 flex items-center justify-between text-xs text-stone-600">
                        <span>{{ $totalClients }} Client Owner{{ $totalClients === 1 ? '' : 's' }}</span>
                        <a href="{{ route('admin.properties.index') }}" class="font-medium text-[#8B4513] hover:underline inline-flex items-center gap-0.5">
                            Manage <i data-lucide="chevron-right" class="h-3 w-3" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <div class="p-2.5 rounded-lg bg-stone-100 text-[#8B4513] shrink-0">
                    <i data-lucide="building-2" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        {{-- 4. Booking Health & Completion Rate --}}
        <div class="rounded-xl bg-white border border-stone-200 p-5 transition-all duration-200 hover:shadow-md hover:border-stone-300">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Booking Health</p>
                    <div class="mt-2 flex items-baseline gap-2">
                        <p class="text-2xl font-bold text-stone-900 font-mono tabular-nums">{{ $totalBookings }}</p>
                        <span class="text-xs font-medium text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full tabular-nums">
                            {{ $pendingBookings }} pending
                        </span>
                    </div>
                    <div class="mt-2.5">
                        <div class="flex items-center justify-between text-[11px] text-stone-600 mb-1">
                            <span>Completion rate</span>
                            <span class="font-semibold text-stone-900 tabular-nums">{{ number_format($completionRate, 1) }}%</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-stone-100 overflow-hidden" aria-hidden="true">
                            <div class="h-full rounded-full bg-[#8B4513]" style="width: {{ min(100, max(0, $completionRate)) }}%"></div>
                        </div>
                    </div>
                </div>
                <div class="p-2.5 rounded-lg bg-emerald-50 text-emerald-700 shrink-0">
                    <i data-lucide="calendar-days" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </section>

    {{-- Analytics Bento Row: Revenue Chart + Portfolio Breakdown --}}
    <section aria-label="Revenue and Portfolio Analytics" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Revenue Overview Area Chart --}}
        <div class="xl:col-span-8 rounded-xl bg-white border border-stone-200 overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-stone-900">Revenue Overview</h2>
                    <p class="text-xs text-stone-500 mt-0.5">
                        Completed booking revenue &bull;
                        <span x-text="chartRange === 'year' ? `Year ${chartData.currentYearLabel}` : 'Rolling 12 Months'"></span>
                    </p>
                </div>

                <div class="flex items-center gap-3 self-start sm:self-auto">
                    <div class="inline-flex items-center bg-stone-100 rounded-lg p-1" role="group" aria-label="Chart time range">
                        <button
                            type="button"
                            @click="chartRange = 'year'"
                            :aria-pressed="chartRange === 'year'"
                            :class="chartRange === 'year' ? 'bg-white text-[#8B4513] shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                            class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]"
                        >
                            Year {{ $chartData['currentYearLabel'] }}
                        </button>
                        <button
                            type="button"
                            @click="chartRange = 'rolling'"
                            :aria-pressed="chartRange === 'rolling'"
                            :class="chartRange === 'rolling' ? 'bg-white text-[#8B4513] shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                            class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]"
                        >
                            Last 12 Months
                        </button>
                    </div>
                </div>
            </div>

            <div class="px-6 pt-4 pb-2 flex flex-wrap items-center gap-6 border-b border-stone-50 bg-stone-50/40">
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wide text-stone-500">Period Total</p>
                    <p class="text-base font-bold text-stone-900 tabular-nums" x-text="formatIdr(chartTotal)"></p>
                </div>
                <div class="h-7 w-px bg-stone-200 hidden sm:block" aria-hidden="true"></div>
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wide text-stone-500">Peak Month</p>
                    <p class="text-base font-bold text-[#8B4513] tabular-nums">
                        <span x-text="chartPeak.label"></span>
                        <span class="text-stone-400 font-normal mx-1">&middot;</span>
                        <span x-text="formatIdrCompact(chartPeak.revenue)"></span>
                    </p>
                </div>
                <div class="h-7 w-px bg-stone-200 hidden sm:block" aria-hidden="true"></div>
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wide text-stone-500">Bookings in Period</p>
                    <p class="text-base font-bold text-stone-900 tabular-nums" x-text="chartBookingsTotal"></p>
                </div>
            </div>

            <div class="p-4 sm:p-6 flex-1">
                <div
                    x-ref="adminRevenueChart"
                    role="img"
                    :aria-label="`Revenue trend chart totaling ${formatIdr(chartTotal)} across ${chartBookingsTotal} bookings.`"
                    class="w-full min-h-[290px]"
                ></div>
                <p class="sr-only" x-text="`Total period revenue ${formatIdr(chartTotal)}, peak in ${chartPeak.label} at ${formatIdr(chartPeak.revenue)}.`"></p>
            </div>
        </div>

        {{-- Right Column: Booking Status Breakdown + Top Properties --}}
        <div class="xl:col-span-4 space-y-6">
            {{-- Booking Status Mix --}}
            <div class="rounded-xl bg-white border border-stone-200 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold text-stone-900">Booking Status Mix</h2>
                    <span class="text-xs text-stone-500 tabular-nums">{{ $totalBookings }} total</span>
                </div>

                {{-- Stacked Progress Bar --}}
                <div class="h-2.5 w-full rounded-full bg-stone-100 overflow-hidden flex" aria-hidden="true">
                    @if ($totalBookings > 0)
                        <div class="bg-[#8B4513] h-full" style="width: {{ $completedPct }}%"></div>
                        <div class="bg-amber-500 h-full" style="width: {{ $pendingPct }}%"></div>
                        <div class="bg-red-400 h-full" style="width: {{ $cancelledPct }}%"></div>
                    @endif
                </div>

                <div class="mt-4 grid grid-cols-3 gap-2 text-xs">
                    <div class="rounded-lg bg-stone-50 p-2.5 border border-stone-100">
                        <div class="flex items-center gap-1.5 text-stone-600">
                            <span class="w-2 h-2 rounded-full bg-[#8B4513] shrink-0" aria-hidden="true"></span>
                            <span>Completed</span>
                        </div>
                        <p class="mt-1 text-sm font-bold text-stone-900 tabular-nums">{{ $completedBookings }}</p>
                        <p class="text-[11px] text-stone-500 tabular-nums">{{ $completedPct }}%</p>
                    </div>
                    <div class="rounded-lg bg-stone-50 p-2.5 border border-stone-100">
                        <div class="flex items-center gap-1.5 text-stone-600">
                            <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
                            <span>Pending</span>
                        </div>
                        <p class="mt-1 text-sm font-bold text-stone-900 tabular-nums">{{ $pendingBookings }}</p>
                        <p class="text-[11px] text-stone-500 tabular-nums">{{ $pendingPct }}%</p>
                    </div>
                    <div class="rounded-lg bg-stone-50 p-2.5 border border-stone-100">
                        <div class="flex items-center gap-1.5 text-stone-600">
                            <span class="w-2 h-2 rounded-full bg-red-400 shrink-0" aria-hidden="true"></span>
                            <span>Cancelled</span>
                        </div>
                        <p class="mt-1 text-sm font-bold text-stone-900 tabular-nums">{{ $cancelledBookings }}</p>
                        <p class="text-[11px] text-stone-500 tabular-nums">{{ $cancelledPct }}%</p>
                    </div>
                </div>
            </div>

            {{-- Top Performing Properties --}}
            <div class="rounded-xl bg-white border border-stone-200 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-stone-900">Top Properties</h2>
                    <a href="{{ route('admin.properties.index') }}" class="text-xs font-medium text-[#8B4513] hover:underline">
                        All Properties
                    </a>
                </div>

                @if (count($topProperties) === 0)
                    <p class="text-xs text-stone-500 py-6 text-center">No property revenue recorded yet.</p>
                @else
                    <div class="space-y-3.5">
                        @foreach ($topProperties as $prop)
                            <div>
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.properties.edit', $prop['id']) }}" class="font-semibold text-stone-900 hover:text-[#8B4513] truncate block">
                                            {{ $prop['name'] }}
                                        </a>
                                        <p class="text-[11px] text-stone-500 truncate">
                                            {{ $prop['owner_name'] }} &bull; {{ $prop['bookings_count'] }} bookings
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="font-semibold text-stone-900 tabular-nums">{{ Format::currencyCompact($prop['revenue']) }}</p>
                                        <p class="text-[11px] text-stone-500 tabular-nums">{{ number_format($prop['share_percent'], 1) }}%</p>
                                    </div>
                                </div>
                                <div class="mt-1.5 h-1.5 w-full rounded-full bg-stone-100 overflow-hidden" aria-hidden="true">
                                    <div class="h-full rounded-full bg-[#8B4513]" style="width: {{ min(100, max(2, $prop['share_percent'])) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Operations Split Row: Recent Bookings + Upcoming Check-ins & Quick Actions --}}
    <section aria-label="Recent Activity and Upcoming Check-ins" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Recent Bookings Card with Live Filter Tabs --}}
        <div class="xl:col-span-8 rounded-xl bg-white border border-stone-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-stone-900">Recent Bookings</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Latest reservations across all properties</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center bg-stone-100 rounded-lg p-1" role="group" aria-label="Filter recent bookings by status">
                        <template x-for="tab in [
                            { key: 'all', label: 'All' },
                            { key: 'PENDING', label: 'Pending' },
                            { key: 'COMPLETED', label: 'Completed' }
                        ]" :key="tab.key">
                            <button
                                type="button"
                                @click="recentTab = tab.key"
                                :aria-pressed="recentTab === tab.key"
                                :class="recentTab === tab.key ? 'bg-white text-[#8B4513] shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                                class="px-2.5 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]"
                                x-text="tab.label"
                            ></button>
                        </template>
                    </div>

                    <a
                        href="{{ route('admin.bookings.index') }}"
                        class="inline-flex h-8 items-center gap-1 rounded-md border border-stone-200 bg-white px-3 text-xs font-medium text-stone-700 hover:bg-stone-50 transition-colors"
                    >
                        <span>View All</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <template x-if="visibleRecentBookings.length === 0">
                <div class="py-12 px-6 text-center text-sm text-stone-500">
                    No bookings found for this filter.
                    <a href="{{ route('admin.bookings.create') }}" class="text-[#8B4513] hover:underline font-medium ml-1">
                        Create a booking
                    </a>
                </div>
            </template>

            <template x-if="visibleRecentBookings.length > 0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-stone-100 bg-stone-50/80">
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-stone-600">Property</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-stone-600">Guest</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-stone-600">Stay</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-stone-600">Price</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-stone-600">Status</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-stone-600">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <template x-for="b in visibleRecentBookings" :key="b.id">
                                <tr class="hover:bg-stone-50/70 transition-colors">
                                    <td class="px-4 py-3 font-medium text-stone-900 whitespace-nowrap" x-text="b.propertyName"></td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-stone-800" x-text="b.guestName"></div>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <template x-if="b.bookingCode">
                                                <span class="text-[11px] font-mono text-stone-500 bg-stone-100 px-1.5 py-0.5 rounded" x-text="b.bookingCode"></span>
                                            </template>
                                            <template x-if="b.guestPhone">
                                                <span class="text-[11px] text-stone-500" x-text="b.guestPhone"></span>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="text-xs text-stone-700" x-text="`${b.checkInFormatted} → ${b.checkOutFormatted}`"></div>
                                        <template x-if="b.nights > 0">
                                            <div class="text-[11px] text-stone-500" x-text="`${b.nights} night${b.nights > 1 ? 's' : ''}`"></div>
                                        </template>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-stone-800 font-mono tabular-nums whitespace-nowrap" x-text="b.priceFormatted"></td>
                                    <td class="px-4 py-3">
                                        <span
                                            :class="statusBadgeClass(b.status)"
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                            x-text="b.status"
                                        ></span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a
                                            :href="b.editUrl"
                                            class="inline-flex p-2 rounded-lg text-stone-500 hover:bg-stone-100 hover:text-stone-900 transition-colors"
                                            title="Edit booking"
                                            aria-label="Edit booking"
                                        >
                                            <i data-lucide="edit" class="h-4 w-4" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>

        {{-- Right Column: Upcoming Check-ins + Quick Actions --}}
        <div class="xl:col-span-4 space-y-6">
            {{-- Upcoming Check-ins --}}
            <div class="rounded-xl bg-white border border-stone-200 p-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <i data-lucide="clock" class="h-4 w-4 text-[#8B4513]" aria-hidden="true"></i>
                        <h2 class="text-sm font-semibold text-stone-900">Upcoming Check-ins</h2>
                    </div>
                    <span class="text-xs text-stone-500">Pending</span>
                </div>

                @if ($upcomingCheckIns->isEmpty())
                    <div class="py-6 text-center text-xs text-stone-500">
                        No upcoming pending check-ins scheduled.
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($upcomingCheckIns as $upcoming)
                            <a
                                href="{{ route('admin.bookings.edit', $upcoming) }}"
                                class="flex items-center gap-3 p-2.5 rounded-lg border border-stone-100 bg-stone-50/60 hover:bg-amber-50/50 hover:border-[#8B4513]/30 transition-colors"
                            >
                                <div class="w-11 h-11 rounded-lg bg-[#8B4513]/10 text-[#8B4513] flex flex-col items-center justify-center shrink-0 leading-tight">
                                    <span class="text-[10px] font-semibold uppercase">{{ $upcoming->check_in->format('M') }}</span>
                                    <span class="text-sm font-bold tabular-nums">{{ $upcoming->check_in->format('d') }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-stone-900 truncate">{{ $upcoming->guest_name }}</p>
                                    <p class="text-[11px] text-stone-600 truncate">{{ $upcoming->property?->name ?? '-' }}</p>
                                    @if ($upcoming->booking_code)
                                        <span class="text-[10px] font-mono text-stone-500">{{ $upcoming->booking_code }}</span>
                                    @endif
                                </div>
                                <span class="text-xs font-semibold text-stone-700 tabular-nums shrink-0">
                                    {{ Format::currencyCompact($upcoming->price) }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Quick Actions 2x2 Grid --}}
            <div class="rounded-xl bg-white border border-stone-200 p-5">
                <h2 class="text-sm font-semibold text-stone-900 mb-3">Quick Actions</h2>
                <div class="grid grid-cols-2 gap-2.5">
                    <a
                        href="{{ route('admin.bookings.create') }}"
                        class="flex flex-col gap-1.5 p-3 rounded-lg border border-stone-200 bg-stone-50/50 hover:bg-amber-50/60 hover:border-[#8B4513]/40 transition-all"
                    >
                        <i data-lucide="calendar-days" class="h-4 w-4 text-[#8B4513]" aria-hidden="true"></i>
                        <span class="text-xs font-semibold text-stone-900">New Booking</span>
                    </a>
                    <a
                        href="{{ route('admin.properties.create') }}"
                        class="flex flex-col gap-1.5 p-3 rounded-lg border border-stone-200 bg-stone-50/50 hover:bg-amber-50/60 hover:border-[#8B4513]/40 transition-all"
                    >
                        <i data-lucide="building-2" class="h-4 w-4 text-[#8B4513]" aria-hidden="true"></i>
                        <span class="text-xs font-semibold text-stone-900">New Property</span>
                    </a>
                    <a
                        href="{{ route('admin.users.create') }}"
                        class="flex flex-col gap-1.5 p-3 rounded-lg border border-stone-200 bg-stone-50/50 hover:bg-amber-50/60 hover:border-[#8B4513]/40 transition-all"
                    >
                        <i data-lucide="users" class="h-4 w-4 text-[#8B4513]" aria-hidden="true"></i>
                        <span class="text-xs font-semibold text-stone-900">New Client</span>
                    </a>
                    <a
                        href="{{ route('admin.reports.sales.csv') }}"
                        class="flex flex-col gap-1.5 p-3 rounded-lg border border-stone-200 bg-stone-50/50 hover:bg-amber-50/60 hover:border-[#8B4513]/40 transition-all"
                    >
                        <i data-lucide="download" class="h-4 w-4 text-[#8B4513]" aria-hidden="true"></i>
                        <span class="text-xs font-semibold text-stone-900">Export CSV</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
