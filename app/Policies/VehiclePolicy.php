<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageVehicles() || $user->isDriver();
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        if ($user->canManageVehicles()) {
            return true;
        }
        
        return $user->isDriver() && $user->driver && $user->driver->vehicles->contains($vehicle);
    }

    public function create(User $user): bool
    {
        return $user->canManageVehicles();
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->canManageVehicles();
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $user->canManageVehicles();
    }

    public function assign(User $user): bool
    {
        return $user->canManageVehicles();
    }

    public function markForDisposal(User $user): bool
    {
        return $user->hasAnyRole(['system_admin', 'transport_officer']);
    }
}
