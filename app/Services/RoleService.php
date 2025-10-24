<?php

namespace App\Services;

use App\Models\Role;

class RoleService
{
    public function createRole(array $data): Role
    {
        // Ensure permissions is always an array
        $permissions = $data['permissions'] ?? [];
        
        // Create the role with the validated data
        $role = new Role();
        $role->name = $data['name'];
        $role->description = $data['description'] ?? null;
        
        // Set permissions as JSON string
        $role->permissions = is_array($permissions) ? $permissions : [];
        
        $role->save();

        return $role->fresh();
    }
}