<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Models\Permission;
use App\Models\PermissionAuditTrail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class UserProvisioningService
{
    public function assignRole(User $user, Role $role): void
    {
        $user->roles()->attach($role->id, [
            'granted_by' => Auth::id(),
        ]);

        Log::info("Role [{$role->name}] assigned to user [{$user->id}] by admin [" . Auth::id() . "]");
    }

    public function revokeRole(User $user, Role $role): void
    {
        $user->roles()->detach($role->id);

        Log::info("Role [{$role->name}] revoked from user [{$user->id}] by admin [" . Auth::id() . "]");
    }

    public function grantPermission(User $user, Permission $permission): void
    {
        DB::transaction(function () use ($user, $permission) {
            $user->permissions()->attach($permission->id, [
                'granted_by' => Auth::id(),
            ]);

            PermissionAuditTrail::create([
                'user_id'       => $user->id,
                'permission_id' => $permission->id,
                'action'        => 'granted',
                'granted_by'    => Auth::id(),
            ]);
        });

        Log::info("Permission [{$permission->name}] granted to user [{$user->id}] by admin [" . Auth::id() . "]");
    }

    public function revokePermission(User $user, Permission $permission): void
    {
        DB::transaction(function () use ($user, $permission) {
            $user->permissions()->detach($permission->id);

            PermissionAuditTrail::create([
                'user_id'       => $user->id,
                'permission_id' => $permission->id,
                'action'        => 'revoked',
                'granted_by'    => Auth::id(),
            ]);
        });

        Log::info("Permission [{$permission->name}] revoked from user [{$user->id}] by admin [" . Auth::id() . "]");
    }
}
