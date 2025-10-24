<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * Create a new user
     */
    public function createUser(array $data): User
    {
        // Validate unique constraints
        if (isset($data['email']) && User::where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Email already exists.'
            ]);
        }

        if (isset($data['personal_number']) && User::where('personal_number', $data['personal_number'])->exists()) {
            throw ValidationException::withMessages([
                'personal_number' => 'Personal number already exists.'
            ]);
        }

        // Hash password if provided
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        // Set default role if not provided
        if (!isset($data['role_id'])) {
            $employeeRole = \App\Models\Role::where('name', 'employee')->first();
            $data['role_id'] = $employeeRole ? $employeeRole->id : null;
        }

        // Set default active status
        if (!isset($data['is_active'])) {
            $data['is_active'] = true;
        }

        return User::create($data);
    }

    /**
     * Update user
     */
    public function updateUser(int $id, array $data): User
    {
        $user = User::findOrFail($id);

        // Validate unique constraints (excluding current user)
        if (isset($data['email']) && $data['email'] !== $user->email) {
            if (User::where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'Email already exists.'
                ]);
            }
        }

        if (isset($data['personal_number']) && $data['personal_number'] !== $user->personal_number) {
            if (User::where('personal_number', $data['personal_number'])->exists()) {
                throw ValidationException::withMessages([
                    'personal_number' => 'Personal number already exists.'
                ]);
            }
        }

        // Hash password if provided
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);
        return $user->fresh();
    }

    /**
     * Deactivate user
     */
    public function deactivateUser(int $id): User
    {
        $user = User::findOrFail($id);
        $user->update(['is_active' => false]);
        return $user->fresh();
    }

    /**
     * Activate user
     */
    public function activateUser(int $id): User
    {
        $user = User::findOrFail($id);
        $user->update(['is_active' => true]);
        return $user->fresh();
    }

    /**
     * Get users by role with pagination
     */
    public function getUsersByRole(string $role, int $perPage = 15)
    {
        return User::whereHas('role', function ($query) use ($role) {
                $query->where('name', $role);
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * Search users
     */
    public function searchUsers(string $query): Collection
    {
        return User::where('name', 'ILIKE', "%{$query}%")
            ->orWhere('email', 'ILIKE', "%{$query}%")
            ->orWhere('personal_number', 'ILIKE', "%{$query}%")
            ->orderBy('name')
            ->get();
    }

    /**
     * Get user statistics
     */
    public function getUserStatistics(): array
    {
        return [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'by_role' => [
                'system_admin' => User::whereHas('role', fn($q) => $q->where('name', 'system_admin'))->count(),
                'transport_officer' => User::whereHas('role', fn($q) => $q->where('name', 'transport_officer'))->count(),
                'operational_admin' => User::whereHas('role', fn($q) => $q->where('name', 'operational_admin'))->count(),
                'driver' => User::whereHas('role', fn($q) => $q->where('name', 'driver'))->count(),
                'employee' => User::whereHas('role', fn($q) => $q->where('name', 'employee'))->count(),
            ]
        ];
    }

    /**
     * Assign permissions to user
     */
    public function assignPermissions(int $id, array $permissions): User
    {
        $user = User::findOrFail($id);
        $currentPermissions = $user->permissions ?? [];
        $newPermissions = array_unique(array_merge($currentPermissions, $permissions));
        
        $user->update(['permissions' => $newPermissions]);
        return $user->fresh();
    }

    /**
     * Remove permissions from user
     */
    public function removePermissions(int $id, array $permissions): User
    {
        $user = User::findOrFail($id);
        $currentPermissions = $user->permissions ?? [];
        $newPermissions = array_diff($currentPermissions, $permissions);
        
        $user->update(['permissions' => array_values($newPermissions)]);
        return $user->fresh();
    }
}