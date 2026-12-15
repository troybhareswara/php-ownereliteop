<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Hash;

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

    public function update(User $user, array $data): User
    {
        $payload = [
            'name' => array_key_exists('name', $data) ? trim($data['name']) : $user->name,
            'email' => array_key_exists('email', $data) ? strtolower(trim($data['email'])) : $user->email,
            'role' => $data['role'] ?? $user->role,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return $user->fresh()->loadCount('properties');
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
