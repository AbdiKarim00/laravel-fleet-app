<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class UserRoleMigrationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all roles from the new roles table
        $roles = Role::all()->keyBy('name');

        // Get all users
        $users = User::all();

        foreach ($users as $user) {
            // Find the corresponding role in the new roles table
            $role = $roles->get($user->role);

            if ($role) {
                // Update the user's role_id
                $user->role_id = $role->id;
                $user->save();
            } else {
                // Handle cases where the old role string doesn't have a corresponding new role
                // For example, log an error or assign a default role
                // If `role` column in users table is still present and you want to nullify it:
                // $user->role = null;
                // $user->save();
                
                // You might want to log this or assign a default role if a user's old role isn't found in the new roles table
                // Example: Assign 'employee' role if the old role is not found
                // $employeeRole = Role::where('name', 'employee')->first();
                // if ($employeeRole) {
                //     $user->role_id = $employeeRole->id;
                //     $user->save();
                // }
            }
        }
    }
}
