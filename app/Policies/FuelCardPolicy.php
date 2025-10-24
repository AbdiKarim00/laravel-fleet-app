<?php

namespace App\Policies;

use App\Models\FuelCard;
use App\Models\User;

class FuelCardPolicy
{
    private function isTransportOfficerOrAdmin(User $user): bool
    {
        return $user->hasRole('transport_officer') || $user->hasRole('system_admin');
    }

    public function viewAny(User $user): bool
    {
        return $this->isTransportOfficerOrAdmin($user);
    }

    public function view(User $user, FuelCard $fuelCard): bool
    {
        return $this->isTransportOfficerOrAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isTransportOfficerOrAdmin($user);
    }

    public function update(User $user, FuelCard $fuelCard): bool
    {
        return $this->isTransportOfficerOrAdmin($user);
    }

    public function delete(User $user, FuelCard $fuelCard): bool
    {
        return $this->isTransportOfficerOrAdmin($user);
    }
}
