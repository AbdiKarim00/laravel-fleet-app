<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateUser extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:create 
                            {name : The user\'s full name}
                            {email : The user\'s email address}
                            {personal_number : The user\'s personal number}
                            {--role=employee : The role to assign to the user}
                            {--password= : The user\'s password (will be prompted if not provided)}
                            {--department= : The user\'s department}
                            {--phone= : The user\'s phone number}
                            {--inactive : Create the user as inactive}';

    /**
     * The console command description.
     */
    protected $description = 'Create a new user with role assignment using the relationship system';

    public function handle(): int
    {
        $name = $this->argument('name');
        $email = $this->argument('email');
        $personalNumber = $this->argument('personal_number');
        $roleName = $this->option('role') ?: 'employee';
        $password = $this->option('password');
        $department = $this->option('department');
        $phone = $this->option('phone');
        $isActive = !$this->option('inactive');

        // Validate inputs
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'personal_number' => $personalNumber,
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'personal_number' => 'required|string|unique:users,personal_number',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        // Validate role exists
        $role = Role::where('name', $roleName)->first();
        if (!$role) {
            $this->error("Role '{$roleName}' not found. Available roles: " . 
                Role::pluck('name')->implode(', '));
            return self::FAILURE;
        }

        // Get password if not provided
        if (!$password) {
            $password = $this->secret('Enter password for the user');
            if (!$password) {
                $this->error('Password is required');
                return self::FAILURE;
            }
        }

        // Create user data
        $userData = [
            'name' => $name,
            'email' => $email,
            'personal_number' => $personalNumber,
            'role_id' => $role->id,
            'password' => Hash::make($password),
            'is_active' => $isActive,
            'email_verified_at' => now(),
        ];

        // Add optional fields
        if ($department) {
            $userData['department'] = $department;
        }
        
        if ($phone) {
            $userData['phone'] = $phone;
        }

        try {
            $user = User::create($userData);
            
            $this->info('✅ User created successfully!');
            $this->line('');
            $this->line("Name: {$user->name}");
            $this->line("Email: {$user->email}");
            $this->line("Personal Number: {$user->personal_number}");
            $this->line("Role: {$role->name} ({$role->description})");
            $this->line("Department: " . ($user->department ?? 'Not specified'));
            $this->line("Phone: " . ($user->phone ?? 'Not specified'));
            $this->line("Status: " . ($user->is_active ? 'Active' : 'Inactive'));
            
            if (!$isActive) {
                $this->warn('⚠️  User created as inactive. Use users:activate command to activate.');
            }
            
            return self::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Failed to create user: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}