<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Property;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingApiController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Booking::query()->with('property')->orderByDesc('created_at');
        if (! $user->isAdmin()) {
            $query->whereHas('property', fn ($q) => $q->ownedBy($user->id));
        }

        return response()->json([
            'data' => BookingResource::collection($query->get()),
        ]);
    }

    public function show(Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        $booking->load('property');

        return response()->json([
            'data' => BookingResource::make($booking),
        ]);
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->create($request->validated());
            $booking->load('property');
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return response()->json([
            'data' => BookingResource::make($booking),
            'message' => 'Booking created',
        ], 201);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): JsonResponse
    {
        try {
            $updated = $this->bookingService->update($booking, $request->validated());
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return response()->json([
            'data' => BookingResource::make($updated),
            'message' => 'Booking updated',
        ]);
    }

    public function destroy(Booking $booking): JsonResponse
    {
        $this->authorize('delete', $booking);

        $this->bookingService->delete($booking);

        return response()->json([
            'message' => 'Booking deleted',
        ]);
    }

    public function calendar(Property $property): JsonResponse
    {
        $this->authorize('view', $property);

        return response()->json([
            'data' => $this->bookingService->getCalendarDates($property->id),
        ]);
    }
}
