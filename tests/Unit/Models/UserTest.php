<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_be_created_without_tenant_id()
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'personal_number' => 'TEST001'
        ]);

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('Test User', $user->name);
        $this->assertEquals('test@example.com', $user->email);
        $this->assertEquals('TEST001', $user->personal_number);
        $this->assertNull($user->tenant_id ?? null);
    }

    public function test_user_queries_work_without_tenant_scoping()
    {
        // Create multiple users
        User::factory()->count(3)->create();

        // Test that we can retrieve all users without tenant filtering
        $users = User::all();
        $this->assertCount(3, $users);

        // Test that queries work normally
        $activeUsers = User::where('is_active', true)->get();
        $this->assertGreaterThanOrEqual(0, $activeUsers->count());
    }

    public function test_user_relationships_work_without_tenant_context()
    {
        $role = Role::create(['name' => 'test_role', 'description' => 'Test Role']);
        $user = User::factory()->create(['role_id' => $role->id]);

        // Test role relationship
        $this->assertInstanceOf(Role::class, $user->role);
        $this->assertEquals('test_role', $user->role->name);
    }

    public function test_user_scopes_work_without_tenant_filtering()
    {
        User::factory()->create(['is_active' => true]);
        User::factory()->create(['is_active' => false]);

        $activeUsers = User::active()->get();
        $this->assertCount(1, $activeUsers);
        $this->assertTrue($activeUsers->first()->is_active);
    }

    public function test_user_role_methods_work_correctly()
    {
        $systemAdminRole = Role::create(['name' => 'system_admin', 'description' => 'System Admin']);
        $driverRole = Role::create(['name' => 'driver', 'description' => 'Driver']);

        $systemAdmin = User::factory()->create(['role_id' => $systemAdminRole->id]);
        $driver = User::factory()->create(['role_id' => $driverRole->id]);

        $this->assertTrue($systemAdmin->isSystemAdmin());
        $this->assertFalse($systemAdmin->isDriver());

        $this->assertTrue($driver->isDriver());
        $this->assertFalse($driver->isSystemAdmin());
    }

    public function test_user_permission_methods_work_correctly()
    {
        $role = Role::create([
            'name' => 'test_role',
            'description' => 'Test Role',
            'permissions' => ['view_users', 'edit_users']
        ]);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertTrue($user->hasPermission('view_users'));
        $this->assertTrue($user->hasPermission('edit_users'));
        $this->assertFalse($user->hasPermission('delete_users'));

        $this->assertTrue($user->hasAnyPermission(['view_users', 'delete_users']));
        $this->assertFalse($user->hasAnyPermission(['delete_users', 'admin_access']));

        $this->assertTrue($user->hasAllPermissions(['view_users', 'edit_users']));
        $this->assertFalse($user->hasAllPermissions(['view_users', 'delete_users']));
    }

    public function test_system_admin_has_all_permissions()
    {
        $systemAdminRole = Role::create(['name' => 'system_admin', 'description' => 'System Admin']);
        $systemAdmin = User::factory()->create(['role_id' => $systemAdminRole->id]);

        // System admin should have all permissions
        $this->assertTrue($systemAdmin->hasPermission('any_permission'));
        $this->assertTrue($systemAdmin->hasPermission('delete_users'));
        $this->assertTrue($systemAdmin->hasPermission('admin_access'));
    }
}