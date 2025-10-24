<?php

namespace App\Policies;

use App\Models\MaintenanceJob;
use App\Models\User;

class MaintenanceJobPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MaintenanceJob $maintenanceJob): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user != null;
    }

    public function update(User $user, MaintenanceJob $maintenanceJob): bool
    {
        return $user != null;
    }

    public function delete(User $user, MaintenanceJob $maintenanceJob): bool
    {
        return $user != null;
    }

    public function complete(User $user, MaintenanceJob $maintenanceJob): bool
    {
        return $user != null;
    }
}
