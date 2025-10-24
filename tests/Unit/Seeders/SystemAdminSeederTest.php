<?php

namespace Tests\Unit\Seeders;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\SystemAdminSeeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class SystemAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create the system_admin role manually to avoid running all seeders
        Role::create([
            'name' => 'system_admin',
            'display_name' => 'System Administrator',
            'description' => 'Full system access',
            'permissions' => json_encode([
                'system.manage',
                'users.manage',
                'roles.manage',
                'settings.manage',
                'reports.manage',
                'exports.manage',
                'security.manage'
            ])
        ]);
    }

    public function test_creates_system_admin_user_without_tenant_context()
    {
        // Ensure no admin user exists initially
        $this->assertDatabaseMissing('users', [
            'email' => 'admin@system.local'
        ]);

        // Run the seeder
        $this->seed(SystemAdminSeeder::class);

        // Verify admin user was created
        $this->assertDatabaseHas('users', [
            'email' => 'admin@system.local',
            'name' => 'System Administrator',
            'is_active' => true,
            'department' => 'IT Administration',
            'phone' => '+1-555-0100',
            'personal_number' => 'SYS001'
        ]);

        // Verify user has correct role
        $adminUser = User::where('email', 'admin@system.local')->first();
        $this->assertNotNull($adminUser);
        
        $systemAdminRole = Role::where('name', 'system_admin')->first();
        $this->assertEquals($systemAdminRole->id, $adminUser->role_id);

        // Verify password is set correctly
        $this->assertTrue(Hash::check('admin123', $adminUser->password));

        // Verify permissions are set
        $permissions = json_decode($adminUser->permissions, true);
        $expectedPermissions = [
            'system.manage',
            'users.manage',
            'roles.manage',
            'settings.manage',
            'reports.manage',
            'exports.manage',
            'security.manage'
        ];
        
        foreach ($expectedPermissions as $permission) {
            $this->assertContains($permission, $permissions);
        }
    }

    public function test_does_not_duplicate_admin_user_on_multiple_runs()
    {
        // Run seeder twice
        $this->seed(SystemAdminSeeder::class);
        $this->seed(SystemAdminSeeder::class);

        // Verify only one admin user exists
        $adminUsers = User::where('email', 'admin@system.local')->get();
        $this->assertCount(1, $adminUsers);
    }

    public function test_handles_missing_system_admin_role_gracefully()
    {
        // Remove the system_admin role
        Role::where('name', 'system_admin')->delete();

        // Run seeder - should not create user without role
        $this->seed(SystemAdminSeeder::class);

        // Verify no admin user was created
        $this->assertDatabaseMissing('users', [
            'email' => 'admin@system.local'
        ]);
    }

    public function test_admin_user_has_no_tenant_references()
    {
        // Run the seeder
        $this->seed(SystemAdminSeeder::class);

        $adminUser = User::where('email', 'admin@system.local')->first();
        $this->assertNotNull($adminUser);

        // Verify no tenant-related fields exist or are set
        $userAttributes = $adminUser->getAttributes();
        $this->assertArrayNotHasKey('tenant_id', $userAttributes);
        
        // Verify user can be retrieved without tenant scoping
        $foundUser = User::find($adminUser->id);
        $this->assertNotNull($foundUser);
        $this->assertEquals('admin@system.local', $foundUser->email);
    }

    public function test_admin_user_authentication_works()
    {
        // Run the seeder
        $this->seed(SystemAdminSeeder::class);

        // Attempt to authenticate with the created admin user
        $credentials = [
            'email' => 'admin@system.local',
            'password' => 'admin123'
        ];

        $this->assertTrue(auth()->attempt($credentials));
        
        $authenticatedUser = auth()->user();
        $this->assertNotNull($authenticatedUser);
        $this->assertEquals('admin@system.local', $authenticatedUser->email);
        $this->assertEquals('System Administrator', $authenticatedUser->name);
    }
}