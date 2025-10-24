<?php

/**
 * Dashboard Role Verification Script
 * 
 * This script helps verify that the dashboard role system is working correctly
 * Run with: php artisan tinker < scripts/verify_dashboard_roles.php
 */

echo "=== Dashboard Role Verification Script ===\n\n";

// Check if we have users in the system
$userCount = App\Models\User::count();
echo "Total users in system: {$userCount}\n\n";

if ($userCount === 0) {
    echo "No users found. Please run database seeders first:\n";
    echo "php artisan db:seed\n\n";
    exit;
}

// Check role distribution
echo "=== Role Distribution ===\n";
$roleDistribution = App\Models\User::select('role')
    ->selectRaw('count(*) as count')
    ->groupBy('role')
    ->get();

foreach ($roleDistribution as $role) {
    echo "Role '{$role->role}': {$role->count} users\n";
}
echo "\n";

// Check role_id distribution if using relationship-based roles
echo "=== Role ID Distribution ===\n";
$roleIdDistribution = App\Models\User::select('role_id')
    ->selectRaw('count(*) as count')
    ->groupBy('role_id')
    ->get();

foreach ($roleIdDistribution as $roleId) {
    $roleName = 'Unknown';
    if ($roleId->role_id) {
        $role = App\Models\Role::find($roleId->role_id);
        $roleName = $role ? $role->name : 'Unknown';
    }
    echo "Role ID {$roleId->role_id} ({$roleName}): {$roleId->count} users\n";
}
echo "\n";

// Test dashboard data generation for each role type
echo "=== Dashboard Data Generation Test ===\n";
$dashboardService = app(App\Services\DashboardService::class);

$testRoles = ['system_admin', 'transport_officer', 'operational_admin', 'driver', 'employee'];

foreach ($testRoles as $testRole) {
    echo "Testing role: {$testRole}\n";
    
    // Find a user with this role
    $user = App\Models\User::whereHas('role', function($q) use ($testRole) { 
        $q->where('name', $testRole); 
    })->first();
    
    if (!$user) {
        // Try to find by role_id
        $role = App\Models\Role::where('name', $testRole)->first();
        if ($role) {
            $user = App\Models\User::where('role_id', $role->id)->first();
        }
    }
    
    if ($user) {
        try {
            $dashboardData = $dashboardService->getDashboardData($user);
            echo "  ✓ Dashboard data generated successfully\n";
            echo "  ✓ Role detected as: {$dashboardData['role']}\n";
            echo "  ✓ Data keys: " . implode(', ', array_keys($dashboardData)) . "\n";
        } catch (Exception $e) {
            echo "  ✗ Error generating dashboard data: {$e->getMessage()}\n";
        }
    } else {
        echo "  ⚠ No user found with role '{$testRole}'\n";
    }
    echo "\n";
}

// Test role detection methods
echo "=== Role Detection Method Test ===\n";
$testUser = App\Models\User::first();

if ($testUser) {
    echo "Testing with user: {$testUser->name} (ID: {$testUser->id})\n";
    echo "String role field: " . ($testUser->role ?? 'null') . "\n";
    echo "Role ID field: " . ($testUser->role_id ?? 'null') . "\n";
    
    // Test User model role methods
    echo "hasRole('system_admin'): " . ($testUser->hasRole('system_admin') ? 'true' : 'false') . "\n";
    echo "hasRole('employee'): " . ($testUser->hasRole('employee') ? 'true' : 'false') . "\n";
    echo "isSystemAdmin(): " . ($testUser->isSystemAdmin() ? 'true' : 'false') . "\n";
    echo "isTransportOfficer(): " . ($testUser->isTransportOfficer() ? 'true' : 'false') . "\n";
}

echo "\n=== Verification Complete ===\n";
echo "If you see errors above, check:\n";
echo "1. Database has been seeded with roles and users\n";
echo "2. Role relationships are properly configured\n";
echo "3. Dashboard service methods are working correctly\n";
echo "\nTo test the frontend, visit /dashboard while logged in as different role users.\n";
