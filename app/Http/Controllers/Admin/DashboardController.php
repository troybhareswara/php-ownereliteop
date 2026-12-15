<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function index(): View
    {
        $nowWita = Carbon::now(Format::timezone());
        $currentYear = (int) $nowWita->format('Y');

        // 1. KPI Metrics
        $totalRevenue = (float) Booking::query()
            ->where('status', Booking::STATUS_COMPLETED)
            ->sum('price');

        $usdRate = Setting::usdRate();
        $totalRevenueUsd = Format::toUsd($totalRevenue, $usdRate);

        $thisMonthStart = $nowWita->copy()->startOfMonth()->utc();
        $thisMonthEnd = $nowWita->copy()->endOfMonth()->utc();
        $lastMonthStart = $nowWita->copy()->subMonthNoOverflow()->startOfMonth()->utc();
        $lastMonthEnd = $nowWita->copy()->subMonthNoOverflow()->endOfMonth()->utc();

        $thisMonthRevenue = (float) Booking::query()
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereBetween('check_in', [$thisMonthStart, $thisMonthEnd])
            ->sum('price');

        $lastMonthRevenue = (float) Booking::query()
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereBetween('check_in', [$lastMonthStart, $lastMonthEnd])
            ->sum('price');

        $momChangePercent = $lastMonthRevenue > 0
            ? (($thisMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100
            : null;

        $pendingRevenue = (float) Booking::query()
            ->where('status', Booking::STATUS_PENDING)
            ->sum('price');

        $activeProperties = Property::query()->count();
        $totalClients = User::query()->where('role', 'CLIENT')->count();

        $totalBookings = Booking::query()->count();
        $completedBookings = Booking::query()->where('status', Booking::STATUS_COMPLETED)->count();
        $pendingBookings = Booking::query()->where('status', Booking::STATUS_PENDING)->count();
        $cancelledBookings = Booking::query()->where('status', Booking::STATUS_CANCELLED)->count();
        $completionRate = $totalBookings > 0 ? ($completedBookings / $totalBookings) * 100 : 0.0;

        // Data hygiene audit count
        $allForAudit = Booking::query()->get(['id', 'property_id', 'guest_name', 'booking_code', 'check_in', 'check_out', 'status']);
        $issuesMap = $this->bookingService->detectDataIssues($allForAudit);
        $flaggedIssuesCount = collect($issuesMap)
            ->filter(fn (array $flags) => $flags['inverted_dates'] || $flags['duplicate'])
            ->count();

        // 2. Chart Series (Current Year + Rolling Last 12 Months)
        $rollingStart = $nowWita->copy()->subMonthsNoOverflow(11)->startOfMonth()->utc();
        $yearStart = Carbon::create($currentYear, 1, 1, 0, 0, 0, 'UTC');
        $rangeStart = $rollingStart->lessThan($yearStart) ? $rollingStart : $yearStart;
        $rangeEnd = Carbon::create($currentYear, 12, 31, 23, 59, 59, 'UTC');
        if ($nowWita->copy()->endOfMonth()->utc()->greaterThan($rangeEnd)) {
            $rangeEnd = $nowWita->copy()->endOfMonth()->utc();
        }

        $chartBookings = Booking::query()
            ->whereBetween('check_in', [$rangeStart, $rangeEnd])
            ->get(['check_in', 'price', 'status']);

        $currentYearSeries = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthKey = sprintf('%04d-%02d', $currentYear, $m);
            $monthItems = $chartBookings->filter(fn (Booking $b) => $b->check_in->format('Y-m') === $monthKey);
            $currentYearSeries[] = [
                'label' => Carbon::create($currentYear, $m, 1)->format('M'),
                'revenue' => (float) $monthItems->where('status', Booking::STATUS_COMPLETED)->sum(fn (Booking $b) => (float) $b->price),
                'bookings' => $monthItems->count(),
            ];
        }

        $last12MonthsSeries = [];
        for ($i = 11; $i >= 0; $i--) {
            $dt = $nowWita->copy()->subMonthsNoOverflow($i);
            $monthKey = $dt->format('Y-m');
            $monthItems = $chartBookings->filter(fn (Booking $b) => $b->check_in->format('Y-m') === $monthKey);
            $last12MonthsSeries[] = [
                'label' => $dt->format('M y'),
                'revenue' => (float) $monthItems->where('status', Booking::STATUS_COMPLETED)->sum(fn (Booking $b) => (float) $b->price),
                'bookings' => $monthItems->count(),
            ];
        }

        $chartData = [
            'currentYearLabel' => (string) $currentYear,
            'currentYear' => $currentYearSeries,
            'last12Months' => $last12MonthsSeries,
        ];

        // 3. Top Properties by Completed Revenue (Top 5)
        $topProperties = Property::query()
            ->with(['owner:id,name', 'owners:id,name'])
            ->withCount('bookings')
            ->withSum(['bookings as completed_revenue' => fn ($q) => $q->where('status', Booking::STATUS_COMPLETED)], 'price')
            ->get()
            ->map(function (Property $p) use ($totalRevenue) {
                $rev = (float) ($p->completed_revenue ?? 0);
                $ownerNames = $p->owners->pluck('name')->implode(', ');

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'owner_name' => $ownerNames !== '' ? $ownerNames : ($p->owner?->name ?? '-'),
                    'bookings_count' => (int) $p->bookings_count,
                    'revenue' => $rev,
                    'share_percent' => $totalRevenue > 0 ? ($rev / $totalRevenue) * 100 : 0.0,
                ];
            })
            ->sortByDesc('revenue')
            ->take(5)
            ->values()
            ->all();

        // 4. Recent Bookings (latest 12 for client-side All/Pending/Completed tabs)
        $recentBookings = Booking::query()
            ->with('property:id,name')
            ->orderByDesc('created_at')
            ->limit(12)
            ->get();

        $recentBookingsPayload = $recentBookings->map(function (Booking $b) {
            $nights = ($b->check_in && $b->check_out && $b->check_out->greaterThan($b->check_in))
                ? (int) $b->check_in->diffInDays($b->check_out)
                : 0;

            return [
                'id' => $b->id,
                'propertyName' => $b->property?->name ?? '-',
                'guestName' => $b->guest_name,
                'bookingCode' => $b->booking_code,
                'guestPhone' => $b->guest_phone,
                'priceFormatted' => Format::currency($b->price),
                'checkInFormatted' => Format::date($b->check_in),
                'checkOutFormatted' => Format::date($b->check_out),
                'nights' => $nights,
                'status' => $b->status,
                'editUrl' => route('admin.bookings.edit', $b),
            ];
        })->values()->all();

        // 5. Upcoming Check-ins (next 5 PENDING with valid check_out > check_in)
        $upcomingCheckIns = Booking::query()
            ->where('status', Booking::STATUS_PENDING)
            ->where('check_in', '>=', Carbon::now()->startOfDay())
            ->whereColumn('check_out', '>', 'check_in')
            ->with('property:id,name')
            ->orderBy('check_in')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'nowWita',
            'totalRevenue',
            'usdRate',
            'totalRevenueUsd',
            'thisMonthRevenue',
            'lastMonthRevenue',
            'momChangePercent',
            'pendingRevenue',
            'activeProperties',
            'totalClients',
            'totalBookings',
            'completedBookings',
            'pendingBookings',
            'cancelledBookings',
            'completionRate',
            'flaggedIssuesCount',
            'chartData',
            'topProperties',
            'recentBookingsPayload',
            'upcomingCheckIns'
        ));
    }
}
