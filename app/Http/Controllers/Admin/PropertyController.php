<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function __construct(private readonly PropertyService $propertyService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $ownerFilter = (string) $request->query('owner', 'all');

        $query = Property::query()
            ->with(['owner:id,name,email', 'owners:id,name,email'])
            ->withCount('bookings')
            ->withSum(['bookings as completed_revenue' => fn ($q) => $q->where('status', Booking::STATUS_COMPLETED)], 'price')
            ->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhereHas('owners', function ($oq) use ($search) {
                        $oq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($ownerFilter !== '' && $ownerFilter !== 'all') {
            $query->ownedBy($ownerFilter);
        }

        $totalCount = Property::query()->count();
        $totalOwnersCount = DB::table('property_owner')->distinct('user_id')->count('user_id');
        $totalPropertyBookings = Booking::query()->count();
        $totalPortfolioRevenue = (float) Booking::query()
            ->where('status', Booking::STATUS_COMPLETED)
            ->sum('price');

        $properties = $query->paginate(15)->withQueryString();

        $owners = User::query()
            ->where('role', 'CLIENT')
            ->whereHas('properties')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.properties.index', compact(
            'properties',
            'owners',
            'search',
            'ownerFilter',
            'totalCount',
            'totalOwnersCount',
            'totalPropertyBookings',
            'totalPortfolioRevenue'
        ));
    }

    public function create(): View
    {
        $users = User::query()
            ->where('role', 'CLIENT')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.properties.form', [
            'property' => null,
            'users' => $users,
            'propertyRevenue' => 0.0,
        ]);
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        try {
            $this->propertyService->create(
                $request->validated(),
                $request->file('thumbnail')
            );
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['thumbnail' => 'Failed to save property photo. Please ensure the file is a valid image and try again.']);
        }

        return redirect()
            ->route('admin.properties.index')
            ->with('toast', ['type' => 'success', 'message' => 'Property created successfully']);
    }

    public function edit(Property $property): View
    {
        $property->load('owners:id,name,email')->loadCount('bookings');
        $propertyRevenue = (float) $property->bookings()
            ->where('status', Booking::STATUS_COMPLETED)
            ->sum('price');

        $users = User::query()
            ->where('role', 'CLIENT')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.properties.form', compact('property', 'users', 'propertyRevenue'));
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        try {
            $this->propertyService->update(
                $property,
                $request->validated(),
                $request->file('thumbnail'),
                $request->boolean('remove_thumbnail')
            );
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['thumbnail' => 'Failed to update property photo. Please ensure the file is a valid image and try again.']);
        }

        return redirect()
            ->route('admin.properties.index')
            ->with('toast', ['type' => 'success', 'message' => 'Property updated successfully']);
    }

    public function destroy(Property $property): RedirectResponse
    {
        $this->propertyService->delete($property);

        return redirect()
            ->route('admin.properties.index')
            ->with('toast', ['type' => 'success', 'message' => 'Property deleted successfully']);
    }
}
