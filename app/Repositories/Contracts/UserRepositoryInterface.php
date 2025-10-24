<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?User;

    /**
     * Find user by personal number
     */
    public function findByPersonalNumber(string $personalNumber): ?User;

    /**
     * Get users by role
     */
    public function getByRole(string $role): Collection;

    /**
     * Get active users
     */
    public function getActiveUsers(): Collection;

    /**
     * Get users by department
     */
    public function getByDepartment(string $department): Collection;

    /**
     * Search users by name or email
     */
    public function search(string $query): Collection;

    /**
     * Get users with expired sessions
     */
    public function getUsersWithExpiredSessions(): Collection;
}