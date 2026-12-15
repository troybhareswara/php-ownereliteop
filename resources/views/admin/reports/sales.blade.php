@extends('layouts.dashboard')

@section('title', 'Sales Report | Elite Operates')

@section('content')
@php
    use App\Support\Format;

    $totalBookings = $reportData['summary']['totalBookings'];
    $totalRevenue = $reportData['summary']['totalRevenue'];
    $totalRevenueUsd = Format::toUsd($totalRevenue, $usdRate);
    $avgValue = $reportData['summary']['avgBookingValue'];
    $completionRate = $reportData['summary']['completionRate'];

    $completedCount = $reportData['statusBreakdown']['completed'];
    $pendingCount = $reportData['statusBreakdown']['pending'];
    $cancelledCount = $reportData['statusBreakdown']['cancelled'];

    $completedPct = $totalBookings > 0 ? round(($completedCount / $totalBookings) * 100, 1) : 0;
    $pendingPct = $totalBookings > 0 ? round(($pendingCount / $totalBookings) * 100, 1) : 0;
    $cancelledPct = $totalBookings > 0 ? max(0, round(100 - $completedPct - $pendingPct, 1)) : 0;
@endphp

<div
    x-data="salesReportChart({
        byMonth: {{ \Illuminate\Support\Js::from($reportData['byMonth']) }},
        year: {{ (int) $selectedYear }}
    })"
    class="space-y-6 pb-16 lg:pb-10"
>
    {{-- Header + Export Toolbar --}}
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-stone-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-[#8B4513] transition-colors">Admin</a>
                <span aria-hidden="true">/</span>
                <span class="text-stone-800">Sales Report</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900">Sales Report</h1>
            <p class="text-sm text-stone-600 mt-0.5">Year {{ $selectedYear }} &middot; {{ $propertyName }}</p>
        </div>

        <div class="flex flex-wrap gap-2.5 self-start sm:self-auto">
            <a
                href="{{ route('admin.reports.sales.csv', ['year' => $selectedYear, 'propertyId' => $selectedProperty]) }}"
                class="inline-flex items-center gap-2 h-10 px-4 text-sm font-medium bg-white border border-stone-200 rounded-lg hover:bg-stone-50 hover:border-stone-300 transition-colors text-stone-700"
            >
                <i data-lucide="download" class="h-4 w-4 text-stone-500" aria-hidden="true"></i>
                <span>Export CSV</span>
            </a>
            <a
                href="{{ route('admin.reports.sales.print', ['year' => $selectedYear, 'propertyId' => $selectedProperty]) }}"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-2 h-10 px-4 text-sm font-semibold bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-white rounded-lg shadow-sm hover:shadow-md transition-all"
            >
                <i data-lucide="printer" class="h-4 w-4" aria-hidden="true"></i>
                <span>Export PDF</span>
            </a>
        </div>
    </header>

    {{-- Filter Card --}}
    <div class="rounded-xl bg-white border border-stone-200 p-4">
        <form method="GET" action="{{ route('admin.reports.sales') }}" class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-stone-500 mr-1">
                <i data-lucide="sliders-horizontal" class="h-4 w-4 text-[#8B4513]" aria-hidden="true"></i>
                <span>Filters</span>
            </div>

            <select
                name="year"
                onchange="this.form.submit()"
                aria-label="Filter by year"
                class="h-10 w-32 px-3 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40"
            >
                @foreach ($availableYears as $year)
                    <option value="{{ $year }}" @selected((int) $selectedYear === (int) $year)>Year {{ $year }}</option>
                @endforeach
            </select>

            <select
                name="propertyId"
                onchange="this.form.submit()"
                aria-label="Filter by property"
                class="h-10 w-64 px-3 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40"
            >
                <option value="all" @selected($selectedProperty === 'all')>All Properties</option>
                @foreach ($properties as $p)
                    <option value="{{ $p->id }}" @selected($selectedProperty === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>

            @if ($selectedProperty !== 'all')
                <a
                    href="{{ route('admin.reports.sales', ['year' => $selectedYear]) }}"
                    class="h-10 px-3 text-xs font-medium text-stone-600 hover:text-stone-900 bg-stone-100 rounded-lg inline-flex items-center gap-1"
                >
                    <i data-lucide="x" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>All Properties</span>
                </a>
            @endif
        </form>
    </div>

    {{-- 4-Card Summary KPI Strip --}}
    <section aria-label="Annual report summary" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border border-stone-200 border-t-[3px] border-t-[#8B4513] p-5">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Revenue</p>
                    <p class="text-2xl font-bold text-stone-900 mt-1.5 font-mono tabular-nums truncate">
                        {{ Format::currency($totalRevenue) }}
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-stone-500 tabular-nums">&approx; ${{ number_format($totalRevenueUsd, 0) }} USD</span>
                        @if ($yoyChangePercent !== null)
                            @php $yoyUp = $yoyChangePercent >= 0; @endphp
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded font-semibold tabular-nums {{ $yoyUp ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                {{ $yoyUp ? '+' : '' }}{{ number_format($yoyChangePercent, 1) }}% YoY
                            </span>
                        @endif
                    </div>
                </div>
                <div class="p-2 rounded-lg bg-[#8B4513]/10 text-[#8B4513] shrink-0">
                    <i data-lucide="wallet" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Bookings</p>
                    <p class="text-2xl font-bold text-stone-900 mt-1.5 font-mono tabular-nums">{{ $totalBookings }}</p>
                    <p class="mt-2 text-xs text-stone-500 tabular-nums">{{ $completedCount }} completed &bull; {{ $pendingCount }} pending</p>
                </div>
                <div class="p-2 rounded-lg bg-stone-100 text-[#8B4513] shrink-0">
                    <i data-lucide="calendar-days" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-5">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Avg. Booking Value</p>
                    <p class="text-2xl font-bold text-stone-900 mt-1.5 font-mono tabular-nums truncate">
                        {{ Format::currency($avgValue) }}
                    </p>
                    <p class="mt-2 text-xs text-stone-500">Per completed reservation</p>
                </div>
                <div class="p-2 rounded-lg bg-amber-50 text-[#A0522D] shrink-0">
                    <i data-lucide="trending-up" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-5">
            <div class="flex items-start justify-between gap-2">
                <div class="flex-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Completion Rate</p>
                    <p class="text-2xl font-bold text-stone-900 mt-1.5 font-mono tabular-nums">
                        {{ number_format($completionRate, 1) }}%
                    </p>
                    <div class="mt-2.5 h-1.5 w-full rounded-full bg-stone-100 overflow-hidden" aria-hidden="true">
                        <div class="h-full rounded-full bg-[#8B4513]" style="width: {{ min(100, max(0, $completionRate)) }}%"></div>
                    </div>
                </div>
                <div class="p-2 rounded-lg bg-emerald-50 text-emerald-700 shrink-0">
                    <i data-lucide="check-circle-2" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </section>

    {{-- Interactive Monthly Revenue Chart --}}
    <section aria-label="Monthly Revenue Chart" class="rounded-xl bg-white border border-stone-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-stone-900">Monthly Revenue Trend ({{ $selectedYear }})</h2>
                <p class="text-xs text-stone-500 mt-0.5">
                    Peak month: <strong class="text-[#8B4513]" x-text="peakMonth.monthName"></strong>
                    (<span class="tabular-nums" x-text="formatIdr(peakMonth.revenue)"></span>)
                </p>
            </div>

            <div class="inline-flex items-center bg-stone-100 rounded-lg p-1 self-start sm:self-auto" role="group" aria-label="Chart visualization type">
                <button
                    type="button"
                    @click="chartType = 'bar'"
                    :aria-pressed="chartType === 'bar'"
                    :class="chartType === 'bar' ? 'bg-white text-[#8B4513] shadow-xs' : 'text-stone-600 hover:text-stone-900'"
                    class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all cursor-pointer"
                >
                    Bar Chart
                </button>
                <button
                    type="button"
                    @click="chartType = 'area'"
                    :aria-pressed="chartType === 'area'"
                    :class="chartType === 'area' ? 'bg-white text-[#8B4513] shadow-xs' : 'text-stone-600 hover:text-stone-900'"
                    class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all cursor-pointer"
                >
                    Area Chart
                </button>
            </div>
        </div>

        <div class="p-4 sm:p-6">
            <div x-ref="salesChartEl" class="w-full min-h-[300px]" role="img" aria-label="Monthly sales revenue chart for {{ $selectedYear }}"></div>
        </div>
    </section>

    {{-- Breakdown Row: Revenue by Month Table + Revenue by Property Leaderboard --}}
    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Revenue by Month --}}
        <div class="rounded-xl bg-white border border-stone-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-stone-100">
                <h2 class="text-base font-semibold text-stone-900">Revenue by Month</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-100 bg-stone-50/80">
                            <th class="px-5 py-2.5 text-left text-xs font-semibold text-stone-500 uppercase tracking-wide">Month</th>
                            <th class="px-5 py-2.5 text-right text-xs font-semibold text-stone-500 uppercase tracking-wide">Bookings</th>
                            <th class="px-5 py-2.5 text-right text-xs font-semibold text-stone-500 uppercase tracking-wide">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($reportData['byMonth'] as $month)
                            <tr class="hover:bg-stone-50/70">
                                <td class="px-5 py-2.5 font-medium text-stone-800">{{ $month['monthName'] }}</td>
                                <td class="px-5 py-2.5 text-right text-stone-600 tabular-nums">{{ $month['bookings'] }}</td>
                                <td class="px-5 py-2.5 text-right font-mono tabular-nums {{ $month['revenue'] > 0 ? 'font-semibold text-stone-900' : 'text-stone-400' }}">
                                    {{ Format::currency($month['revenue']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Revenue by Property --}}
        <div class="rounded-xl bg-white border border-stone-200 overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-stone-100">
                <h2 class="text-base font-semibold text-stone-900">Revenue by Property</h2>
            </div>
            <div class="p-6 flex-1">
                @if (count($reportData['byProperty']) === 0)
                    <p class="text-sm text-stone-400 py-10 text-center">No bookings recorded for this period.</p>
                @else
                    <div class="space-y-4">
                        @foreach ($reportData['byProperty'] as $p)
                            <div>
                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <a
                                        href="{{ route('admin.reports.sales', ['year' => $selectedYear, 'propertyId' => $p['id']]) }}"
                                        class="font-semibold text-stone-900 hover:text-[#8B4513] transition-colors truncate"
                                    >
                                        {{ $p['name'] }}
                                    </a>
                                    <span class="font-semibold text-[#8B4513] font-mono tabular-nums shrink-0">
                                        {{ Format::currency($p['revenue']) }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-xs text-stone-500 mt-1">
                                    <span class="tabular-nums">{{ $p['bookings'] }} booking{{ $p['bookings'] > 1 ? 's' : '' }}</span>
                                    <span class="tabular-nums">{{ number_format($p['percentage'], 1) }}% share</span>
                                </div>
                                <div class="mt-1.5 h-2 w-full rounded-full bg-stone-100 overflow-hidden" aria-hidden="true">
                                    <div class="h-full rounded-full bg-[#8B4513]" style="width: {{ min(100, max(2, $p['percentage'])) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Booking Status Breakdown --}}
    <div class="rounded-xl bg-white border border-stone-200 p-6">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-semibold text-stone-900">Booking Status Breakdown</h2>
            <span class="text-xs text-stone-500 tabular-nums">{{ $totalBookings }} total</span>
        </div>

        <div class="h-2.5 w-full rounded-full bg-stone-100 overflow-hidden flex mb-4" aria-hidden="true">
            @if ($totalBookings > 0)
                <div class="bg-[#8B4513] h-full" style="width: {{ $completedPct }}%"></div>
                <div class="bg-amber-500 h-full" style="width: {{ $pendingPct }}%"></div>
                <div class="bg-red-400 h-full" style="width: {{ $cancelledPct }}%"></div>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-lg bg-stone-50 border border-stone-100 p-3.5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#8B4513]" aria-hidden="true"></span>
                    <span class="text-sm font-medium text-stone-700">Completed</span>
                </div>
                <span class="text-sm font-bold text-stone-900 tabular-nums">{{ $completedCount }} ({{ $completedPct }}%)</span>
            </div>
            <div class="rounded-lg bg-stone-50 border border-stone-100 p-3.5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                    <span class="text-sm font-medium text-stone-700">Pending</span>
                </div>
                <span class="text-sm font-bold text-stone-900 tabular-nums">{{ $pendingCount }} ({{ $pendingPct }}%)</span>
            </div>
            <div class="rounded-lg bg-stone-50 border border-stone-100 p-3.5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-red-400" aria-hidden="true"></span>
                    <span class="text-sm font-medium text-stone-700">Cancelled</span>
                </div>
                <span class="text-sm font-bold text-stone-900 tabular-nums">{{ $cancelledCount }} ({{ $cancelledPct }}%)</span>
            </div>
        </div>
    </div>
</div>
@endsection
