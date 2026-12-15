@extends('layouts.dashboard')

@section('title', 'Client Dashboard | Elite Operates')

@section('content')
<div
    x-data="clientDashboard({
        properties: {{ \Illuminate\Support\Js::from($propertyPayload) }},
        bookings: {{ \Illuminate\Support\Js::from($bookingPayload) }},
        usdRate: {{ (int) $usdRate }}
    })"
    class="max-w-7xl mx-auto space-y-5 sm:space-y-7 pb-24 lg:pb-10"
>
    {{-- Greeting Header (Mobile: Overview tab only; Desktop: Always visible) --}}
    <header
        id="dashboard-header"
        :class="mobileTab === 'overview' ? 'flex items-end justify-between gap-4' : 'hidden lg:flex lg:items-end lg:justify-between lg:gap-4'"
    >
        <div class="min-w-0">
            <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#8B4513]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#8B4513]" aria-hidden="true"></span>
                <span>Owner Portal</span>
            </div>
            <h1 class="mt-1 text-xl sm:text-2xl font-semibold text-stone-900 tracking-tight truncate">
                Welcome back, {{ $userName ?: 'Client' }}
            </h1>
            <p class="mt-0.5 text-xs sm:text-sm text-stone-500">
                {{ $properties->count() }} {{ Str::plural('villa', $properties->count()) }} &middot; {{ now()->format('D, d M Y') }}
            </p>
        </div>

        <div class="hidden lg:flex items-center gap-2 shrink-0">
            @include('components.notification-dropdown', ['mobile' => false])
        </div>
    </header>

    {{-- Edge-to-Edge Villa Filter Chips (only shows when client owns > 1 property) --}}
    <div x-show="properties.length > 1" x-cloak>
        <div
            class="flex items-center gap-2 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 scrollbar-hide"
            role="group"
            aria-label="Filter by villa"
        >
            <button
                type="button"
                @click="selectedPropertyId = 'all'"
                :aria-pressed="selectedPropertyId === 'all'"
                :class="selectedPropertyId === 'all'
                    ? 'bg-[#8B4513] text-white border-[#8B4513] shadow-xs'
                    : 'bg-white text-stone-600 border-stone-200/80 hover:border-[#8B4513]/40 hover:text-[#8B4513]'"
                class="h-9 shrink-0 rounded-full border px-4 text-xs font-semibold transition-colors duration-200 cursor-pointer"
            >
                All Villas
            </button>
            <template x-for="prop in properties" :key="prop.id">
                <button
                    type="button"
                    @click="toggleProperty(prop.id)"
                    :aria-pressed="selectedPropertyId === prop.id"
                    :class="selectedPropertyId === prop.id
                        ? 'bg-[#8B4513] text-white border-[#8B4513] shadow-xs'
                        : 'bg-white text-stone-600 border-stone-200/80 hover:border-[#8B4513]/40 hover:text-[#8B4513]'"
                    class="h-9 shrink-0 rounded-full border px-4 text-xs font-semibold transition-colors duration-200 cursor-pointer"
                    x-text="prop.name"
                ></button>
            </template>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- EXECUTIVE GRID (Mobile: Tabbed 1-col; Desktop: 12-col Multi-Panel)    --}}
    {{-- ===================================================================== --}}
    <div class="space-y-4 lg:space-y-0 lg:grid lg:grid-cols-12 lg:gap-6 lg:items-start">
        {{-- ROW 1: OVERVIEW (Revenue Card 8 cols + Side Summary 4 cols on desktop) --}}
        <section
            id="overview"
            :class="mobileTab === 'overview' ? 'block space-y-4 lg:space-y-0 lg:grid' : 'hidden lg:grid'"
            class="scroll-mt-6 lg:col-span-12 lg:grid-cols-12 lg:gap-6 lg:items-stretch"
            aria-labelledby="revenue-heading"
        >
            {{-- Left 8 cols: Warm Editorial Revenue Card --}}
            <div class="lg:col-span-8 rounded-2xl bg-white border border-stone-200/80 shadow-[0_2px_8px_rgba(139,69,19,0.05)] overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="h-1 bg-gradient-to-r from-[#8B4513] via-[#B45309] to-[#D97706]" aria-hidden="true"></div>

                    <div class="bg-gradient-to-br from-[#FFFDF9] via-white to-[#FDF6EE]">
                        {{-- Period Toolbar --}}
                        <div class="px-4 pt-4 sm:px-7 sm:pt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <h2 id="revenue-heading" class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8B4513]">
                                Revenue Overview
                            </h2>

                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <div x-show="revenueView !== 'total'" x-cloak class="shrink-0">
                                    <label for="year-select" class="sr-only">Select year</label>
                                    <select
                                        id="year-select"
                                        x-model.number="selectedYear"
                                        class="h-10 sm:h-9 min-w-[84px] px-3 rounded-xl bg-white border border-stone-200 text-sm sm:text-[13px] font-semibold text-stone-800 shadow-2xs focus:outline-none focus:ring-2 focus:ring-[#8B4513]/30 focus:border-[#8B4513]/50 cursor-pointer transition-colors"
                                    >
                                        <template x-for="yr in availableYears" :key="yr">
                                            <option :value="yr" x-text="yr"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="h-10 sm:h-9 p-1 rounded-xl bg-stone-100 border border-stone-200/70 flex flex-1 sm:flex-initial items-center" role="group" aria-label="Revenue view">
                                    <template x-for="view in ['year', 'month', 'total']" :key="view">
                                        <button
                                            type="button"
                                            @click="revenueView = view"
                                            :aria-pressed="revenueView === view"
                                            :class="revenueView === view
                                                ? 'bg-[#8B4513] text-white shadow-xs'
                                                : 'text-stone-600 hover:text-stone-900'"
                                            class="flex-1 sm:flex-initial h-full px-3 sm:px-4 text-xs sm:text-[13px] font-semibold rounded-lg transition-all duration-200 cursor-pointer"
                                            x-text="view === 'year' ? 'Year' : (view === 'month' ? 'Month' : 'Total')"
                                        ></button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Month Selector Strip (only in Month mode) --}}
                        <div
                            x-show="revenueView === 'month'"
                            x-cloak
                            class="px-4 sm:px-7 pt-3 flex items-center gap-1.5 overflow-x-auto scrollbar-hide"
                            role="group"
                            aria-label="Select month"
                        >
                            <template x-for="(label, idx) in monthsShort" :key="idx">
                                <button
                                    type="button"
                                    @click="selectedMonth = idx"
                                    :aria-pressed="selectedMonth === idx"
                                    :class="selectedMonth === idx
                                        ? 'bg-[#8B4513] text-white shadow-xs border-[#8B4513]'
                                        : 'bg-white/80 border-stone-200/70 text-stone-600 hover:border-[#8B4513]/40 hover:text-[#8B4513]'"
                                    class="shrink-0 h-9 min-w-[48px] px-3 text-xs font-semibold rounded-xl border transition-colors duration-150 cursor-pointer"
                                    x-text="label"
                                ></button>
                            </template>
                        </div>

                        {{-- Hero Revenue Display --}}
                        <div class="px-4 py-5 sm:px-7 sm:py-6">
                            <p class="text-xs text-stone-500">
                                <span class="font-semibold text-stone-700" x-text="metricsTitle"></span>
                                <span> &middot; Completed Payouts</span>
                            </p>

                            <p class="mt-1.5 text-[26px] sm:text-4xl font-bold text-stone-900 tracking-tight font-mono tabular-nums whitespace-nowrap" x-text="formatIdr(currentRevenue)"></p>

                            <div class="mt-3 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 sm:gap-x-3 text-xs text-stone-500">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8B4513]/10 text-[#8B4513] border border-[#8B4513]/15 font-mono text-xs font-semibold tabular-nums" x-text="`≈ ${estimatedUsdFormatted} USD`"></span>
                                    <span>Rate Rp {{ number_format($usdRate, 0, ',', '.') }}/USD</span>
                                </div>

                                <template x-if="metricsDescription">
                                    <div class="flex items-center gap-2.5">
                                        <span class="hidden sm:inline text-stone-300" aria-hidden="true">&middot;</span>
                                        <span class="text-stone-500" x-text="metricsDescription"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Mobile 2+1 / Desktop 3-Col Semantic Metrics Footer --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 border-t border-stone-100 bg-white">
                    <div class="p-4 sm:px-6 sm:py-4 border-r border-stone-100 min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
                            <p class="text-xs sm:text-[11px] font-medium text-stone-500 truncate">Pending Payouts</p>
                        </div>
                        <p class="mt-1 text-base font-bold text-amber-700 font-mono tabular-nums truncate" x-text="formatIdrCompact(pendingRevenue)"></p>
                        <p class="mt-0.5 text-xs sm:text-[11px] text-stone-400 tabular-nums" x-text="`${pendingBookings.length} pending`"></p>
                    </div>

                    <div class="p-4 sm:px-6 sm:py-4 sm:border-r sm:border-stone-100 min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#8B4513] shrink-0" aria-hidden="true"></span>
                            <p class="text-xs sm:text-[11px] font-medium text-stone-500 truncate">Booked Nights</p>
                        </div>
                        <p class="mt-1 text-base font-bold text-stone-900 font-mono tabular-nums">
                            <span x-text="periodBookedNights"></span>
                            <span class="text-xs font-sans font-normal text-stone-400">nights</span>
                        </p>
                        <p class="mt-0.5 text-xs sm:text-[11px] font-medium text-[#8B4513] tabular-nums" x-text="`${periodBookings.length} completed stays`"></p>
                    </div>

                    <div class="col-span-2 sm:col-span-1 px-4 py-3.5 sm:px-6 sm:py-4 border-t sm:border-t-0 border-stone-100 bg-stone-50/40 sm:bg-white min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                                <p class="text-xs sm:text-[11px] font-medium text-stone-500 truncate">Month Occupancy</p>
                            </div>
                            <span class="sm:hidden text-xs font-semibold text-emerald-700 font-mono tabular-nums shrink-0" x-text="`${monthOccupancyRate}% · ${monthBookedDays}/${monthTotalDays} days`"></span>
                        </div>

                        <div class="hidden sm:block mt-1">
                            <p class="text-base font-bold text-emerald-700 font-mono tabular-nums" x-text="`${monthOccupancyRate}%`"></p>
                            <p class="mt-0.5 text-[11px] text-stone-400 tabular-nums" x-text="`${monthBookedDays}/${monthTotalDays} days`"></p>
                        </div>

                        <div class="mt-2 h-1.5 w-full rounded-full bg-emerald-100 overflow-hidden">
                            <div
                                class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                :style="`width: ${Math.min(100, monthOccupancyRate)}%`"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right 4 cols: Next Check-in + Desktop Portfolio Summary --}}
            <div
                :class="nextUpcomingBooking ? 'flex' : 'hidden lg:flex'"
                class="lg:col-span-4 flex-col gap-4"
            >
                {{-- Upcoming Check-in Card (Mobile + Desktop when present) --}}
                <div
                    x-show="nextUpcomingBooking"
                    x-cloak
                    @click="if (window.innerWidth < 1024) setMobileTab('calendar')"
                    class="rounded-2xl bg-gradient-to-r from-[#FDF8F3] to-white border border-[#8B4513]/20 shadow-[0_1px_2px_rgba(28,25,23,0.03)] px-4 py-3.5 sm:px-5 sm:py-4 lg:cursor-default cursor-pointer active:scale-[0.99] transition-transform"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-1 h-4 rounded-full bg-[#8B4513] shrink-0" aria-hidden="true"></span>
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#8B4513]">Next Check-in</span>
                            <span
                                :class="nextUpcomingBooking?.status === 'COMPLETED' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                x-text="nextUpcomingBooking?.status"
                            ></span>
                        </div>
                        <span class="text-sm font-bold text-[#8B4513] font-mono tabular-nums shrink-0" x-text="formatIdr(nextUpcomingBooking?.price || 0)"></span>
                    </div>

                    <div class="mt-2 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-stone-900 truncate">
                                <span x-text="nextUpcomingBooking?.guestName"></span>
                                <span class="font-normal text-stone-400"> at </span>
                                <span class="font-medium text-stone-700" x-text="nextUpcomingBooking?.propertyName"></span>
                            </p>
                            <p class="mt-0.5 text-xs text-stone-500">
                                <span x-text="`${formatShortDate(nextUpcomingBooking?.checkIn)} → ${formatShortDate(nextUpcomingBooking?.checkOut)}`"></span>
                                <span x-show="nextUpcomingBooking?.nights > 0" x-text="` · ${nextUpcomingBooking?.nights}n`"></span>
                            </p>
                        </div>

                        <span class="lg:hidden w-8 h-8 rounded-full inline-flex items-center justify-center text-[#8B4513] bg-[#8B4513]/10 shrink-0" aria-hidden="true">
                            <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        </span>
                    </div>
                </div>

                {{-- Desktop Empty Next Check-in Fallback --}}
                <div
                    x-show="!nextUpcomingBooking"
                    x-cloak
                    class="hidden lg:flex rounded-2xl bg-stone-50/70 border border-stone-200/70 px-5 py-4 items-center gap-3"
                >
                    <span class="w-1 h-8 rounded-full bg-stone-300 shrink-0" aria-hidden="true"></span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Next Check-in</p>
                        <p class="text-xs text-stone-500 mt-0.5">No upcoming stays scheduled</p>
                    </div>
                </div>

                {{-- Desktop-Only Portfolio Summary Card --}}
                <div class="hidden lg:flex flex-1 flex-col justify-between rounded-2xl bg-white border border-stone-200/80 shadow-[0_1px_2px_rgba(28,25,23,0.03)] p-5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-stone-400">Portfolio Summary</span>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#8B4513]/10 text-[#8B4513] truncate max-w-[160px]"
                                x-text="selectedPropertyId === 'all' ? 'All Villas' : (visibleProperties[0]?.name || 'Selected Villa')"
                            ></span>
                        </div>

                        <div class="mt-4 grid grid-cols-3 gap-2.5 text-center">
                            <div class="rounded-xl bg-stone-50 p-3">
                                <p class="text-[11px] font-medium text-stone-400">Total</p>
                                <p class="mt-1 text-lg font-bold text-stone-900 font-mono tabular-nums" x-text="bookingStatusCounts.ALL"></p>
                            </div>
                            <div class="rounded-xl bg-emerald-50/70 p-3">
                                <p class="text-[11px] font-medium text-emerald-700">Done</p>
                                <p class="mt-1 text-lg font-bold text-emerald-700 font-mono tabular-nums" x-text="bookingStatusCounts.COMPLETED"></p>
                            </div>
                            <div class="rounded-xl bg-amber-50/80 p-3">
                                <p class="text-[11px] font-medium text-amber-700">Pending</p>
                                <p class="mt-1 text-lg font-bold text-amber-700 font-mono tabular-nums" x-text="bookingStatusCounts.PENDING"></p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-stone-100 flex items-center gap-2">
                        <button
                            type="button"
                            @click="setMobileTab('bookings')"
                            class="flex-1 h-9 rounded-xl bg-stone-100 hover:bg-stone-200/70 text-xs font-semibold text-stone-700 transition-colors cursor-pointer"
                        >
                            View Ledger
                        </button>
                        <button
                            type="button"
                            @click="setMobileTab('villas')"
                            class="flex-1 h-9 rounded-xl bg-[#8B4513]/10 hover:bg-[#8B4513]/15 text-xs font-semibold text-[#8B4513] transition-colors cursor-pointer"
                        >
                            View Villas
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- ROW 2 LEFT (7 cols on desktop): REVENUE TREND CHART --}}
        <div
            :class="mobileTab === 'overview' ? 'block' : 'hidden lg:block'"
            class="lg:col-span-7"
        >
            <div class="rounded-2xl bg-white border border-stone-200/80 shadow-[0_1px_2px_rgba(28,25,23,0.03)] pt-4 pb-2 sm:p-6">
                <div class="px-4 sm:px-0">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-sm sm:text-base font-semibold text-stone-900">Revenue Trend</h3>

                        <div class="h-9 p-1 rounded-xl bg-stone-100 border border-stone-200/70 inline-flex items-center shrink-0" role="group" aria-label="Chart type">
                            <button
                                type="button"
                                @click="chartType = 'area'"
                                :class="chartType === 'area' ? 'bg-white text-[#8B4513] shadow-xs' : 'text-stone-500 hover:text-stone-800'"
                                class="h-full px-3 text-xs font-semibold rounded-lg transition-all cursor-pointer"
                            >
                                Area
                            </button>
                            <button
                                type="button"
                                @click="chartType = 'bar'"
                                :class="chartType === 'bar' ? 'bg-white text-[#8B4513] shadow-xs' : 'text-stone-500 hover:text-stone-800'"
                                class="h-full px-3 text-xs font-semibold rounded-lg transition-all cursor-pointer"
                            >
                                Bar
                            </button>
                        </div>
                    </div>

                    <div class="mt-2.5 mb-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-stone-500 tabular-nums">
                        <span>
                            Total: <span class="font-mono font-semibold text-stone-800" x-text="formatIdrCompact(chartTotal)"></span>
                        </span>
                        <span>
                            Peak: <span class="font-mono font-semibold text-[#8B4513]" x-text="formatIdrCompact(chartHighest)"></span>
                        </span>
                    </div>
                </div>

                <div class="px-2 sm:px-0">
                    <div x-ref="revenueChartEl" class="w-full min-h-[220px] sm:min-h-[280px] lg:min-h-[320px]"></div>
                </div>
            </div>
        </div>

        {{-- ROW 2 RIGHT (5 cols on desktop): BOOKING CALENDAR --}}
        <section
            id="calendar"
            :class="mobileTab === 'calendar' ? 'block' : 'hidden lg:block'"
            class="scroll-mt-6 lg:col-span-5"
            aria-labelledby="calendar-heading"
        >
            <div class="rounded-2xl bg-white border border-stone-200/80 shadow-[0_1px_2px_rgba(28,25,23,0.03)] overflow-hidden">
                {{-- 2-Row Calendar Header --}}
                <div class="px-4 py-4 sm:px-5 sm:py-4 border-b border-stone-100 bg-[#FCF9F5]/80">
                    <h2 id="calendar-heading" class="sr-only">Booking Calendar</h2>

                    <div class="flex items-center justify-between gap-2" role="group" aria-label="Navigate months">
                        <button
                            type="button"
                            @click="prevMonth()"
                            class="w-10 h-10 inline-flex items-center justify-center rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 active:bg-stone-200/60 transition-colors cursor-pointer shrink-0"
                            aria-label="Previous month"
                        >
                            <i data-lucide="chevron-left" class="h-5 w-5" aria-hidden="true"></i>
                        </button>

                        <p class="text-base sm:text-lg font-semibold text-stone-900 text-center flex-1 truncate" aria-live="polite" x-text="calendarMonthLabel"></p>

                        <button
                            type="button"
                            @click="nextMonth()"
                            class="w-10 h-10 inline-flex items-center justify-center rounded-xl text-stone-600 hover:text-stone-900 hover:bg-stone-100 active:bg-stone-200/60 transition-colors cursor-pointer shrink-0"
                            aria-label="Next month"
                        >
                            <i data-lucide="chevron-right" class="h-5 w-5" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="mt-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-xs font-medium text-stone-500">Booking Calendar</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#8B4513]/10 text-[#8B4513] tabular-nums" x-text="`${monthBookedDays} days booked`"></span>
                        </div>

                        <button
                            type="button"
                            @click="goToToday()"
                            class="h-8 px-3 rounded-lg text-xs font-semibold text-[#8B4513] bg-[#8B4513]/10 hover:bg-[#8B4513]/15 transition-colors cursor-pointer shrink-0"
                        >
                            Today
                        </button>
                    </div>
                </div>

                {{-- Calendar Grid --}}
                <div class="p-3.5 sm:p-5">
                    <div class="grid grid-cols-7 mb-2" role="row">
                        @foreach ([['S', 'Sun'], ['M', 'Mon'], ['T', 'Tue'], ['W', 'Wed'], ['T', 'Thu'], ['F', 'Fri'], ['S', 'Sat']] as [$shortDay, $fullDay])
                            <div class="text-center text-[11px] font-semibold text-stone-400 py-1" role="columnheader">
                                <span class="sm:hidden">{{ $shortDay }}</span>
                                <span class="hidden sm:inline">{{ $fullDay }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-7 gap-1 sm:gap-1.5" role="grid">
                        <template x-for="(_, padIdx) in calendarPaddingDays" :key="`pad-${padIdx}`">
                            <div class="h-11 sm:h-12" role="gridcell" aria-hidden="true"></div>
                        </template>

                        <template x-for="cell in calendarDays" :key="cell.dateKey">
                            <button
                                type="button"
                                @click="selectCalendarDay(cell.dateKey)"
                                :title="cell.tooltip || ''"
                                :aria-pressed="cell.isSelected"
                                :class="[
                                    cell.isSelected
                                        ? 'bg-[#8B4513] text-white shadow-sm shadow-[#8B4513]/25 font-semibold'
                                        : (cell.hasCompleted
                                            ? 'bg-[#8B4513]/15 text-[#7A3B10] border border-[#8B4513]/20 font-semibold hover:bg-[#8B4513]/20'
                                            : (cell.hasPending
                                                ? 'bg-amber-100/80 text-amber-800 border border-amber-200/80 font-semibold hover:bg-amber-100'
                                                : 'text-stone-700 hover:bg-stone-100/80')),
                                    cell.isToday && !cell.isSelected ? 'ring-1 ring-[#8B4513]/70' : ''
                                ]"
                                class="h-11 sm:h-12 px-1 flex flex-col items-center justify-center rounded-xl text-sm relative transition-all duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]/40"
                                role="gridcell"
                            >
                                <span class="tabular-nums leading-none" x-text="cell.day"></span>

                                <template x-if="cell.isBooked">
                                    <span
                                        :class="cell.isSelected ? 'text-white/90' : 'opacity-80'"
                                        class="hidden sm:block text-[9px] font-normal truncate max-w-full px-0.5 mt-1 leading-none"
                                        x-text="cell.guestFirstName"
                                    ></span>
                                </template>

                                <template x-if="cell.isBooked">
                                    <span
                                        :class="cell.isSelected
                                            ? 'bg-white'
                                            : (cell.hasCompleted ? 'bg-[#8B4513]' : 'bg-amber-500')"
                                        class="sm:hidden w-1 h-1 rounded-full mt-1"
                                        aria-hidden="true"
                                    ></span>
                                </template>
                            </button>
                        </template>
                    </div>

                    {{-- Legend --}}
                    <div class="mt-4 pt-3 border-t border-stone-100 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-stone-500">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-[#8B4513]/25 border border-[#8B4513]/40" aria-hidden="true"></span>
                            <span>Completed</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-amber-100 border border-amber-300" aria-hidden="true"></span>
                            <span>Pending</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full ring-1 ring-[#8B4513]" aria-hidden="true"></span>
                            <span>Today</span>
                        </div>
                    </div>
                </div>

                {{-- Selected Day Detail Panel --}}
                <div class="border-t border-stone-100 bg-stone-50/50 px-4 py-4 sm:px-5 sm:py-4">
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <h3 class="text-sm font-semibold text-stone-900" x-text="selectedDateFormatted"></h3>
                        <span
                            class="text-xs font-medium text-stone-500 tabular-nums"
                            x-text="`${selectedDayBookings.length} ${selectedDayBookings.length === 1 ? 'stay' : 'stays'}`"
                        ></span>
                    </div>

                    <template x-if="selectedDayBookings.length > 0">
                        <div class="divide-y divide-stone-200/60 bg-white rounded-xl border border-stone-200/70 max-h-60 overflow-y-auto">
                            <template x-for="b in selectedDayBookings" :key="b.id">
                                <div class="px-3.5 py-3 flex flex-col gap-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <p class="text-sm font-semibold text-stone-900 truncate" x-text="b.guestName"></p>
                                            <span
                                                :class="b.status === 'COMPLETED' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0"
                                            >
                                                <span
                                                    :class="b.status === 'COMPLETED' ? 'bg-emerald-500' : 'bg-amber-500'"
                                                    class="w-1.5 h-1.5 rounded-full"
                                                    aria-hidden="true"
                                                ></span>
                                                <span x-text="b.status"></span>
                                            </span>
                                        </div>
                                        <span class="text-sm font-bold text-[#8B4513] font-mono tabular-nums shrink-0" x-text="formatIdr(b.price)"></span>
                                    </div>
                                    <p class="text-xs text-stone-500 truncate">
                                        <span x-text="b.propertyName"></span>
                                        <span class="mx-1 text-stone-300" aria-hidden="true">&middot;</span>
                                        <span x-text="`${formatShortDate(b.checkIn)} → ${formatShortDate(b.checkOut)}`"></span>
                                        <span x-show="b.nights > 0" x-text="` (${b.nights}n)`"></span>
                                    </p>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="selectedDayBookings.length === 0">
                        <p class="text-xs sm:text-sm text-stone-400 py-1">Available — No bookings on this date</p>
                    </template>
                </div>
            </div>
        </section>
    </div>

    {{-- ===================================================================== --}}
    {{-- ROW 3: BOOKINGS & PAYOUTS (Mobile 3-Row Card + Desktop Ledger)        --}}
    {{-- ===================================================================== --}}
    <section
        id="bookings"
        :class="mobileTab === 'bookings' ? 'block' : 'hidden lg:block'"
        class="scroll-mt-6"
        aria-labelledby="bookings-heading"
    >
        <div class="rounded-2xl bg-white border border-stone-200/80 shadow-[0_1px_2px_rgba(28,25,23,0.03)] overflow-hidden">
            {{-- Header & Search --}}
            <div class="px-4 pt-4 pb-3 sm:px-6 sm:pt-6 space-y-3 md:space-y-0 md:flex md:items-center md:justify-between md:gap-4">
                <div class="flex items-center justify-between md:justify-start gap-2.5">
                    <h2 id="bookings-heading" class="text-base sm:text-lg font-semibold text-stone-900">Bookings &amp; Payouts</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-500 tabular-nums shrink-0" x-text="`${filteredBookingList.length} results`"></span>
                </div>

                <div class="relative w-full md:w-80 shrink-0">
                    <i data-lucide="search" class="h-4 w-4 text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                    <label for="client-booking-search" class="sr-only">Search guest, booking code, or villa</label>
                    <input
                        id="client-booking-search"
                        type="text"
                        x-model.debounce.200ms="bookingSearch"
                        placeholder="Search guest, booking code, or villa..."
                        class="w-full h-11 md:h-10 pl-10 pr-10 text-base sm:text-sm bg-stone-100/80 border border-transparent rounded-xl focus:outline-none focus:bg-white focus:border-[#8B4513]/40 placeholder:text-stone-400 transition-colors"
                    >
                    <button
                        type="button"
                        x-show="bookingSearch.length > 0"
                        x-cloak
                        @click="bookingSearch = ''"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 flex items-center justify-center rounded-lg text-stone-400 hover:text-stone-700 cursor-pointer"
                        aria-label="Clear search"
                    >
                        <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- Underline Status Tabs --}}
            <div
                class="px-4 sm:px-6 border-b border-stone-100 flex items-center gap-5 sm:gap-6 overflow-x-auto scrollbar-hide"
                role="group"
                aria-label="Filter booking status"
            >
                <template x-for="st in ['ALL', 'COMPLETED', 'PENDING', 'CANCELLED']" :key="st">
                    <button
                        type="button"
                        @click="bookingStatusFilter = st"
                        :aria-pressed="bookingStatusFilter === st"
                        :class="bookingStatusFilter === st
                            ? 'border-[#8B4513] text-[#8B4513] font-semibold'
                            : 'border-transparent text-stone-500 font-medium hover:text-stone-800'"
                        class="shrink-0 min-h-[44px] inline-flex items-center gap-1.5 border-b-2 text-xs sm:text-sm transition-colors cursor-pointer"
                    >
                        <span x-text="st === 'ALL' ? 'All' : (st === 'COMPLETED' ? 'Completed' : (st === 'PENDING' ? 'Pending' : 'Cancelled'))"></span>
                        <span class="text-xs font-normal text-stone-400 tabular-nums" x-text="bookingStatusCounts[st]"></span>
                    </button>
                </template>
            </div>

            {{-- Mobile Balanced 3-Row Card List (< md) --}}
            <div class="md:hidden divide-y divide-stone-100">
                <template x-for="b in visibleBookingList" :key="`m-${b.id}`">
                    <div class="px-4 py-4 space-y-1.5">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="text-sm font-semibold text-stone-900 truncate" x-text="b.guestName"></p>
                            <span class="text-sm font-bold text-stone-900 font-mono tabular-nums shrink-0" x-text="formatIdr(b.price)"></span>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs text-stone-600 truncate" x-text="b.propertyName"></p>
                            <span
                                :class="b.status === 'COMPLETED'
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : (b.status === 'CANCELLED' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700')"
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
                            >
                                <span
                                    :class="b.status === 'COMPLETED' ? 'bg-emerald-500' : (b.status === 'CANCELLED' ? 'bg-rose-500' : 'bg-amber-500')"
                                    class="w-1.5 h-1.5 rounded-full"
                                    aria-hidden="true"
                                ></span>
                                <span x-text="b.status === 'COMPLETED' ? 'Completed' : (b.status === 'CANCELLED' ? 'Cancelled' : 'Pending')"></span>
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-0.5 text-xs text-stone-400">
                            <span class="truncate">
                                <span x-text="`${formatShortDate(b.checkIn)} → ${formatShortDate(b.checkOut)}`"></span>
                                <span x-show="b.nights > 0" x-text="` · ${b.nights}n`"></span>
                            </span>
                            <span class="font-mono text-[11px] shrink-0" x-text="b.bookingCode || '—'"></span>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Desktop Ledger Table (>= md) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-100 bg-stone-50/50 text-[11px] font-semibold text-stone-400 uppercase tracking-wider">
                            <th class="py-3 px-6">Guest &amp; Code</th>
                            <th class="py-3 px-6">Villa</th>
                            <th class="py-3 px-6">Stay Dates</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-sm">
                        <template x-for="b in visibleBookingList" :key="`d-${b.id}`">
                            <tr class="hover:bg-[#FDF8F3]/50 transition-colors">
                                <td class="py-3.5 px-6">
                                    <p class="font-semibold text-stone-900" x-text="b.guestName"></p>
                                    <p x-show="b.bookingCode" class="text-xs font-mono text-stone-400 mt-0.5" x-text="b.bookingCode"></p>
                                </td>
                                <td class="py-3.5 px-6 text-stone-600" x-text="b.propertyName"></td>
                                <td class="py-3.5 px-6">
                                    <p class="text-stone-700" x-text="`${formatShortDate(b.checkIn)} → ${formatShortDate(b.checkOut)}`"></p>
                                    <p x-show="b.nights > 0" class="text-xs text-stone-400 mt-0.5" x-text="`${b.nights} ${b.nights === 1 ? 'night' : 'nights'}`"></p>
                                </td>
                                <td class="py-3.5 px-6">
                                    <span
                                        :class="b.status === 'COMPLETED'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : (b.status === 'CANCELLED' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700')"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    >
                                        <span
                                            :class="b.status === 'COMPLETED' ? 'bg-emerald-500' : (b.status === 'CANCELLED' ? 'bg-rose-500' : 'bg-amber-500')"
                                            class="w-1.5 h-1.5 rounded-full"
                                            aria-hidden="true"
                                        ></span>
                                        <span x-text="b.status === 'COMPLETED' ? 'Completed' : (b.status === 'CANCELLED' ? 'Cancelled' : 'Pending')"></span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-6 text-right font-mono font-semibold text-stone-900 tabular-nums" x-text="formatIdr(b.price)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Empty State --}}
            <template x-if="filteredBookingList.length === 0">
                <div class="py-12 px-5 text-center">
                    <i data-lucide="receipt" class="h-8 w-8 mx-auto mb-2.5 text-stone-300" aria-hidden="true"></i>
                    <p class="text-sm font-medium text-stone-700">No bookings found</p>
                    <p class="text-xs text-stone-400 mt-1">Try changing your search or status tab</p>
                </div>
            </template>

            {{-- Load More --}}
            <div x-show="hasMoreBookings" x-cloak class="p-4 border-t border-stone-100 text-center">
                <button
                    type="button"
                    @click="loadMoreBookings()"
                    class="h-10 inline-flex items-center justify-center gap-1.5 px-5 rounded-xl border border-stone-200 hover:border-[#8B4513]/40 text-xs font-semibold text-stone-600 hover:text-[#8B4513] transition-colors cursor-pointer"
                >
                    <span>Load more</span>
                    <span class="text-stone-400 tabular-nums" x-text="`(${filteredBookingList.length - visibleBookingList.length})`"></span>
                </button>
            </div>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- ROW 4: MY VILLAS (Responsive Gallery Cards)                           --}}
    {{-- ===================================================================== --}}
    <section
        id="properties"
        :class="mobileTab === 'villas' ? 'block' : 'hidden lg:block'"
        class="scroll-mt-6"
        aria-labelledby="properties-heading"
    >
        <div class="flex items-center justify-between gap-3 mb-4">
            <div>
                <h2
                    id="properties-heading"
                    class="text-base sm:text-lg font-semibold text-stone-900"
                    x-text="selectedPropertyId === 'all' ? 'My Villas' : 'Selected Villa'"
                ></h2>
                <p class="text-xs text-stone-500 mt-0.5" x-text="selectedPropertyId === 'all' ? 'Tap a villa to filter metrics' : 'Filtered · Tap card to show all'"></p>
            </div>

            <button
                type="button"
                x-show="selectedPropertyId !== 'all'"
                x-cloak
                @click="selectedPropertyId = 'all'"
                class="h-9 px-3.5 rounded-xl text-xs font-semibold text-[#8B4513] bg-[#8B4513]/10 hover:bg-[#8B4513]/15 transition-colors cursor-pointer shrink-0"
            >
                Show all
            </button>
        </div>

        <template x-if="visibleProperties.length > 0">
            <div class="grid gap-4 sm:gap-5 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="property in visibleProperties" :key="property.id">
                    <article
                        @click="toggleProperty(property.id)"
                        :class="selectedPropertyId === property.id
                            ? 'ring-2 ring-[#8B4513] border-[#8B4513]/40 shadow-md'
                            : 'border-stone-200/80 hover:border-[#8B4513]/35 hover:shadow-md'"
                        class="rounded-2xl bg-white border shadow-[0_1px_2px_rgba(28,25,23,0.03)] overflow-hidden transition-all duration-200 cursor-pointer flex flex-col group active:scale-[0.99]"
                    >
                        <div class="aspect-[16/9] relative bg-stone-100 overflow-hidden">
                            <template x-if="property.thumbnailUrl">
                                <img
                                    :src="property.thumbnailUrl"
                                    :alt="`${property.name} villa photo`"
                                    class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                >
                            </template>
                            <template x-if="!property.thumbnailUrl">
                                <div class="flex flex-col items-center justify-center h-full text-stone-300">
                                    <i data-lucide="building-2" class="h-9 w-9 mb-1.5" aria-hidden="true"></i>
                                    <span class="text-xs text-stone-400">No Image</span>
                                </div>
                            </template>

                            <span
                                x-show="selectedPropertyId === property.id"
                                x-cloak
                                class="absolute top-3 right-3 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#8B4513] text-white shadow-xs"
                            >
                                Selected
                            </span>
                        </div>

                        <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-4">
                            <div>
                                <h3 class="font-semibold text-stone-900 text-base" x-text="property.name"></h3>
                                <p class="mt-1 flex items-start gap-1.5 text-xs text-stone-500">
                                    <i data-lucide="map-pin" class="h-3.5 w-3.5 shrink-0 mt-0.5 text-[#8B4513]/70" aria-hidden="true"></i>
                                    <span class="line-clamp-2" x-text="property.address"></span>
                                </p>
                            </div>

                            <div class="pt-3 border-t border-stone-100 grid grid-cols-2 gap-3">
                                <div>
                                    <p class="text-[11px] text-stone-400">Completed Revenue</p>
                                    <p class="mt-0.5 text-sm font-bold text-[#8B4513] font-mono tabular-nums truncate" x-text="formatIdrCompact(propertyStats(property.id).revenue)"></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[11px] text-stone-400">Bookings</p>
                                    <p class="mt-0.5 text-sm font-bold text-stone-900 font-mono tabular-nums">
                                        <span x-text="propertyStats(property.id).totalBookings"></span>
                                        <span x-show="propertyStats(property.id).pendingCount > 0" class="text-xs font-sans font-semibold text-amber-600" x-text="` (${propertyStats(property.id).pendingCount} pending)`"></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </article>
                </template>
            </div>
        </template>

        <template x-if="visibleProperties.length === 0">
            <div class="rounded-2xl bg-white border border-stone-200/80 py-14 text-center px-4">
                <i data-lucide="building-2" class="h-10 w-10 mx-auto mb-3 text-stone-300" aria-hidden="true"></i>
                <p class="text-sm font-medium text-stone-700">No properties assigned yet</p>
                <p class="text-xs text-stone-400 mt-1">Contact admin to add properties to your account</p>
            </div>
        </template>
    </section>

    {{-- ===================================================================== --}}
    {{-- MOBILE BOTTOM NAVIGATION BAR WITH WARM ACTIVE CAPSULE (< lg)          --}}
    {{-- ===================================================================== --}}
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-stone-200/70 pb-safe shadow-[0_-4px_16px_rgba(139,69,19,0.04)]">
        <nav aria-label="Mobile client navigation" class="grid grid-cols-4 h-16 max-w-md mx-auto">
            <button
                type="button"
                @click="setMobileTab('overview')"
                :aria-current="mobileTab === 'overview' ? 'page' : false"
                :class="mobileTab === 'overview' ? 'text-[#8B4513]' : 'text-stone-400 hover:text-stone-700'"
                class="flex flex-col items-center justify-center gap-1 transition-colors cursor-pointer"
            >
                <span
                    :class="mobileTab === 'overview' ? 'bg-[#8B4513]/10 text-[#8B4513]' : ''"
                    class="px-3.5 py-1 rounded-full transition-colors"
                >
                    <i data-lucide="layout-dashboard" class="h-4.5 w-4.5" aria-hidden="true"></i>
                </span>
                <span class="text-[11px] font-semibold">Overview</span>
            </button>

            <button
                type="button"
                @click="setMobileTab('calendar')"
                :aria-current="mobileTab === 'calendar' ? 'page' : false"
                :class="mobileTab === 'calendar' ? 'text-[#8B4513]' : 'text-stone-400 hover:text-stone-700'"
                class="flex flex-col items-center justify-center gap-1 transition-colors cursor-pointer"
            >
                <span
                    :class="mobileTab === 'calendar' ? 'bg-[#8B4513]/10 text-[#8B4513]' : ''"
                    class="px-3.5 py-1 rounded-full transition-colors"
                >
                    <i data-lucide="calendar-days" class="h-4.5 w-4.5" aria-hidden="true"></i>
                </span>
                <span class="text-[11px] font-semibold">Calendar</span>
            </button>

            <button
                type="button"
                @click="setMobileTab('bookings')"
                :aria-current="mobileTab === 'bookings' ? 'page' : false"
                :class="mobileTab === 'bookings' ? 'text-[#8B4513]' : 'text-stone-400 hover:text-stone-700'"
                class="flex flex-col items-center justify-center gap-1 transition-colors cursor-pointer"
            >
                <span
                    :class="mobileTab === 'bookings' ? 'bg-[#8B4513]/10 text-[#8B4513]' : ''"
                    class="relative px-3.5 py-1 rounded-full transition-colors"
                >
                    <i data-lucide="receipt" class="h-4.5 w-4.5" aria-hidden="true"></i>
                    <span
                        x-show="pendingBookings.length > 0"
                        x-cloak
                        class="absolute top-0.5 right-2 w-1.5 h-1.5 rounded-full bg-amber-500"
                        aria-hidden="true"
                    ></span>
                </span>
                <span class="text-[11px] font-semibold">Bookings</span>
            </button>

            <button
                type="button"
                @click="setMobileTab('villas')"
                :aria-current="mobileTab === 'villas' ? 'page' : false"
                :class="mobileTab === 'villas' ? 'text-[#8B4513]' : 'text-stone-400 hover:text-stone-700'"
                class="flex flex-col items-center justify-center gap-1 transition-colors cursor-pointer"
            >
                <span
                    :class="mobileTab === 'villas' ? 'bg-[#8B4513]/10 text-[#8B4513]' : ''"
                    class="px-3.5 py-1 rounded-full transition-colors"
                >
                    <i data-lucide="building-2" class="h-4.5 w-4.5" aria-hidden="true"></i>
                </span>
                <span class="text-[11px] font-semibold">Villas</span>
            </button>
        </nav>
    </div>
</div>
@endsection
