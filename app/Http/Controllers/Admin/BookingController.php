<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Setting;
use App\Services\BookingService;
use DateTimeImmutable;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $propertyFilter = (string) $request->query('property', 'all');
        $statusFilter = (string) $request->query('status', 'all');
        $dateFrom = $this->sanitizeDateFilter($request->query('date_from', ''));
        $dateTo = $this->sanitizeDateFilter($request->query('date_to', ''));
        $issuesOnly = $request->boolean('issues');

        // Compute data issues across all bookings once so duplicate detection is accurate
        $allForAudit = Booking::query()->get(['id', 'property_id', 'guest_name', 'booking_code', 'check_in', 'check_out', 'status']);
        $issuesMap = $this->bookingService->detectDataIssues($allForAudit);
        $flaggedIds = collect($issuesMap)
            ->filter(fn (array $flags) => $flags['inverted_dates'] || $flags['duplicate'])
            ->keys()
            ->all();

        $query = Booking::query()->with('property:id,name')->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('guest_name', 'like', "%{$search}%")
                    ->orWhere('booking_code', 'like', "%{$search}%")
                    ->orWhere('guest_email', 'like', "%{$search}%")
                    ->orWhere('guest_phone', 'like', "%{$search}%")
                    ->orWhereHas('property', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($propertyFilter !== '' && $propertyFilter !== 'all') {
            $query->where('property_id', $propertyFilter);
        }

        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($dateFrom !== '') {
            $query->whereDate('check_in', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('check_in', '<=', $dateTo);
        }

        if ($issuesOnly) {
            $query->whereIn('id', $flaggedIds !== [] ? $flaggedIds : ['__none__']);
        }

        $filteredTotal = (clone $query)->count();
        $filteredPending = (clone $query)->where('status', Booking::STATUS_PENDING)->count();
        $filteredCompleted = (clone $query)->where('status', Booking::STATUS_COMPLETED)->count();
        $filteredCancelled = (clone $query)->where('status', Booking::STATUS_CANCELLED)->count();
        $filteredRevenue = (float) (clone $query)->where('status', Booking::STATUS_COMPLETED)->sum('price');
        $filteredPendingRevenue = (float) (clone $query)->where('status', Booking::STATUS_PENDING)->sum('price');
        $totalAllBookings = Booking::query()->count();

        $bookings = $query->paginate(20)->withQueryString();
        $properties = Property::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'properties' => $properties,
            'issuesMap' => $issuesMap,
            'flaggedCount' => count($flaggedIds),
            'search' => $search,
            'propertyFilter' => $propertyFilter,
            'statusFilter' => $statusFilter,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'issuesOnly' => $issuesOnly,
            'filteredTotal' => $filteredTotal,
            'filteredPending' => $filteredPending,
            'filteredCompleted' => $filteredCompleted,
            'filteredCancelled' => $filteredCancelled,
            'filteredRevenue' => $filteredRevenue,
            'filteredPendingRevenue' => $filteredPendingRevenue,
            'totalAllBookings' => $totalAllBookings,
        ]);
    }

    public function create(): View
    {
        $properties = Property::query()->orderBy('name')->get(['id', 'name']);
        $usdRate = Setting::usdRate();

        return view('admin.bookings.form', [
            'booking' => null,
            'properties' => $properties,
            'allowedStatuses' => Booking::STATUSES,
            'usdRate' => $usdRate,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        try {
            $this->bookingService->create($request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.bookings.index')
            ->with('toast', ['type' => 'success', 'message' => 'Booking created successfully']);
    }

    public function edit(Booking $booking): View
    {
        $properties = Property::query()->orderBy('name')->get(['id', 'name']);
        $allowedNext = BookingService::VALID_TRANSITIONS[$booking->status] ?? [];
        $allowedStatuses = array_values(array_unique(array_merge([$booking->status], $allowedNext)));
        $usdRate = Setting::usdRate();

        return view('admin.bookings.form', compact('booking', 'properties', 'allowedStatuses', 'usdRate'));
    }

    public function update(UpdateBookingRequest $request, Booking $booking): RedirectResponse
    {
        try {
            $this->bookingService->update($booking, $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.bookings.index')
            ->with('toast', ['type' => 'success', 'message' => 'Booking updated successfully']);
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $this->bookingService->delete($booking);

        return redirect()
            ->route('admin.bookings.index')
            ->with('toast', ['type' => 'success', 'message' => 'Booking deleted successfully']);
    }

    private function sanitizeDateFilter(mixed $raw): string
    {
        $value = trim((string) $raw);
        if ($value === '') {
            return '';
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            return '';
        }

        return $value;
    }
}
