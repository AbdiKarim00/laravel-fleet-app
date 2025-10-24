<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?User
    {
        return $this->model->where('email', $email)->first();
    }

    /**
     * Find user by personal number
     */
    public function findByPersonalNumber(string $personalNumber): ?User
    {
        return $this->model->where('personal_number', $personalNumber)->first();
    }

    /**
     * Get users by role
     */
    public function getByRole(string $role): Collection
    {
        return $this->model->byRole($role)->get();
    }

    /**
     * Get active users
     */
    public function getActiveUsers(): Collection
    {
        return $this->model->active()->get();
    }

    /**
     * Get users by department
     */
    public function getByDepartment(string $department): Collection
    {
        return $this->model->byDepartment($department)->get();
    }

    /**
     * Search users by name or email
     */
    public function search(string $query): Collection
    {
        return $this->model
            ->where('name', 'ILIKE', "%{$query}%")
            ->orWhere('email', 'ILIKE', "%{$query}%")
            ->orWhere('personal_number', 'ILIKE', "%{$query}%")
            ->get();
    }

    /**
     * Get users with expired sessions
     */
    public function getUsersWithExpiredSessions(): Collection
    {
        return $this->model
            ->whereHas('sessions', function ($query) {
                $query->where('expires_at', '<', now());
            })
            ->get();
    }
}