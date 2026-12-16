<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserApiController extends Controller
{
    public function __construct(private readonly UserService $userService)
    {
    }

    public function index(): JsonResponse
    {
        $users = User::query()
            ->withCount('properties')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => UserResource::collection($users),
        ]);
    }

    public function show(User $user): JsonResponse
    {
        $user->loadCount('properties');

        return response()->json([
            'data' => UserResource::make($user),
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->create($request->validated());

        return response()->json([
            'data' => UserResource::make($user),
            'message' => 'User created',
        ], 201);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        try {
            $updated = $this->userService->update($user, $request->validated(), $request->user());
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return response()->json([
            'data' => UserResource::make($updated),
            'message' => 'User updated',
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        try {
            $this->userService->delete($user, $request->user());
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return response()->json([
            'message' => 'User deleted',
        ]);
    }
}
