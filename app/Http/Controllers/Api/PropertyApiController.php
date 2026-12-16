<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyApiController extends Controller
{
    public function __construct(private readonly PropertyService $propertyService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Property::query()->orderByDesc('created_at');
        if ($user->isAdmin()) {
            $query->with(['owner', 'owners']);
        } else {
            $query->ownedBy($user->id);
        }

        $properties = $query->get();

        return response()->json([
            'data' => PropertyResource::collection($properties),
        ]);
    }

    public function show(Request $request, Property $property): JsonResponse
    {
        $this->authorize('view', $property);

        if ($request->user()->isAdmin()) {
            $property->load(['owner', 'owners']);
        }

        return response()->json([
            'data' => PropertyResource::make($property),
        ]);
    }

    public function store(StorePropertyRequest $request): JsonResponse
    {
        $property = $this->propertyService->create(
            $request->validated(),
            $request->file('thumbnail')
        );
        $property->load(['owner', 'owners']);

        return response()->json([
            'data' => PropertyResource::make($property),
            'message' => 'Property created',
        ], 201);
    }

    public function update(UpdatePropertyRequest $request, Property $property): JsonResponse
    {
        $updated = $this->propertyService->update(
            $property,
            $request->validated(),
            $request->file('thumbnail'),
            $request->boolean('remove_thumbnail')
        );

        return response()->json([
            'data' => PropertyResource::make($updated),
            'message' => 'Property updated',
        ]);
    }

    public function destroy(Property $property): JsonResponse
    {
        $this->authorize('delete', $property);

        $this->propertyService->delete($property);

        return response()->json([
            'message' => 'Property deleted',
        ]);
    }
}
