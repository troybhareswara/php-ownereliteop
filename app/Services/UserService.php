<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserService
{
    public function __construct(private readonly PropertyService $propertyService)
    {
    }

    public function create(array $data): User
    {
        return User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? 'CLIENT',
        ]);
    }

    public function update(User $user, array $data, ?User $actor = null): User
    {
        $newRole = $data['role'] ?? $user->role;
        $roleChanged = $newRole !== $user->role;

        if ($roleChanged && $actor !== null && $user->id === $actor->id) {
            throw new DomainException('You cannot change your own role.');
        }

        if ($roleChanged && $user->isAdmin() && $newRole !== 'ADMIN') {
            $otherAdmins = User::query()
                ->where('role', 'ADMIN')
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherAdmins === 0) {
                throw new DomainException('Cannot demote the last administrator account.');
            }
        }

        $passwordChanged = ! empty($data['password']);

        $payload = [
            'name' => array_key_exists('name', $data) ? trim($data['name']) : $user->name,
            'email' => array_key_exists('email', $data) ? strtolower(trim($data['email'])) : $user->email,
            'role' => $newRole,
        ];

        if ($passwordChanged) {
            $payload['password'] = Hash::make($data['password']);
        }

        if ($passwordChanged || $roleChanged) {
            $payload['remember_token'] = Str::random(60);
        }

        $user->update($payload);

        if ($passwordChanged || $roleChanged) {
            $this->invalidateUserSessions($user, $actor, $roleChanged);
        }

        return $user->fresh()->loadCount('properties');
    }

    private function invalidateUserSessions(User $user, ?User $actor, bool $roleChanged): void
    {
        $sessionTable = (string) config('session.table', 'sessions');
        if (! Schema::hasTable($sessionTable)) {
            return;
        }

        $query = DB::table($sessionTable)->where('user_id', $user->id);

        if ($actor !== null && $actor->id === $user->id && ! $roleChanged && session()->isStarted()) {
            $currentSessionId = session()->getId();
            if ($currentSessionId !== '') {
                $query->where('id', '!=', $currentSessionId);
            }
        }

        $query->delete();
    }

    public function delete(User $target, User $actor): void
    {
        if ($target->id === $actor->id) {
            throw new DomainException('You cannot delete your own account.');
        }

        if ($target->isAdmin()) {
            throw new DomainException('Cannot delete an administrator account.');
        }

        $this->propertyService->deleteThumbnailsForOwner($target);
        $target->delete();
    }
}
