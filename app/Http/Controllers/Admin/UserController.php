<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\UserService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserService $userService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = (string) $request->query('role', 'all');

        $query = User::query()
            ->withCount('properties')
            ->with([
                'properties' => fn ($q) => $q->select('properties.id', 'properties.owner_id', 'properties.name')
                    ->withSum(['bookings as completed_revenue' => fn ($bq) => $bq->where('status', Booking::STATUS_COMPLETED)], 'price'),
            ])
            ->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (in_array($roleFilter, ['ADMIN', 'CLIENT'], true)) {
            $query->where('role', $roleFilter);
        }

        $users = $query->get();

        $totalUsers = User::query()->count();
        $adminCount = User::query()->where('role', 'ADMIN')->count();
        $clientCount = User::query()->where('role', 'CLIENT')->count();
        $totalAssignedProperties = Property::query()->count();

        return view('admin.users.index', compact(
            'users',
            'search',
            'roleFilter',
            'totalUsers',
            'adminCount',
            'clientCount',
            'totalAssignedProperties'
        ));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => null]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->create($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('toast', ['type' => 'success', 'message' => 'User created successfully']);
    }

    public function edit(User $user): View
    {
        $user->load(['properties' => fn ($q) => $q->withCount('bookings')->orderBy('name')]);

        return view('admin.users.form', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        try {
            $this->userService->update($user, $request->validated(), $request->user());
        } catch (DomainException $e) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['role' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('toast', ['type' => 'success', 'message' => 'User updated successfully']);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        try {
            $this->userService->delete($user, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.users.index')
                ->with('toast', ['type' => 'error', 'message' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('toast', ['type' => 'success', 'message' => 'User deleted successfully']);
    }
}
