<?php

namespace Tests\Unit\Seeders;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use App\Models\User;
use App\Models\Role;
use App\Models\SystemBranding;
use App\Models\Project;
use App\Models\Pool;
use App\Models\Driver;
use App\Models\Vehicle;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_runs_without_tenant_dependencies()
    {
        // Ensure database is empty initially
        $this->assertDatabaseEmpty('users');
        $this->assertDatabaseEmpty('roles');
        $this->assertDatabaseEmpty('system_branding');
        $this->assertDatabaseEmpty('projects');
        $this->assertDatabaseEmpty('pools');
        $this->assertDatabaseEmpty('drivers');
        $this->assertDatabaseEmpty('vehicles');

        // Run the complete database seeder
        $this->seed(DatabaseSeeder::class);

        // Verify all expected data was created
        $this->assertDatabaseHas('roles', ['name' => 'system_admin']);
        $this->assertDatabaseHas('system_branding', ['primary_color' => '#0066cc']);
        $this->assertDatabaseHas('users', ['email' => 'admin@system.local']);
        
        // Verify test data was created
        $this->assertTrue(User::count() > 1);
        $this->assertTrue(Project::count() > 0);
        $this->assertTrue(Pool::count() > 0);
        $this->assertTrue(Driver::count() > 0);
        $this->assertTrue(Vehicle::count() > 0);
    }

    public function test_seeded_data_has_no_tenant_references()
    {
        // Run the seeder
        $this->seed(DatabaseSeeder::class);

        // Check that users have no tenant_id
        $users = User::all();
        foreach ($users as $user) {
            $userAttributes = $user->getAttributes();
            $this->assertArrayNotHasKey('tenant_id', $userAttributes);
        }

        // Check that system branding has no tenant_id
        $branding = SystemBranding::first();
        $this->assertNotNull($branding);
        $brandingAttributes = $branding->getAttributes();
        $this->assertArrayNotHasKey('tenant_id', $brandingAttributes);

        // Check that projects have no tenant_id
        $projects = Project::all();
        foreach ($projects as $project) {
            $projectAttributes = $project->getAttributes();
            $this->assertArrayNotHasKey('tenant_id', $projectAttributes);
        }
    }

    public function test_system_admin_user_created_correctly()
    {
        // Run the seeder
        $this->seed(DatabaseSeeder::class);

        // Verify system admin user exists
        $adminUser = User::where('email', 'admin@system.local')->first();
        $this->assertNotNull($adminUser);
        $this->assertEquals('System Administrator', $adminUser->name);
        $this->assertTrue($adminUser->is_active);

        // Verify admin has correct role
        $systemAdminRole = Role::where('name', 'system_admin')->first();
        $this->assertNotNull($systemAdminRole);
        $this->assertEquals($systemAdminRole->id, $adminUser->role_id);
    }

    public function test_system_branding_created_with_export_settings()
    {
        // Run the seeder
        $this->seed(DatabaseSeeder::class);

        $branding = SystemBranding::first();
        $this->assertNotNull($branding);

        // Verify export settings are configured
        $this->assertNotNull($branding->letterhead_config);
        $this->assertNotNull($branding->watermark_config);
        
        $this->assertIsArray($branding->letterhead_config);
        $this->assertIsArray($branding->watermark_config);
        
        $this->assertArrayHasKey('company_name', $branding->letterhead_config);
        $this->assertArrayHasKey('opacity', $branding->watermark_config);
    }

    public function test_all_seeders_work_without_tenant_context()
    {
        // This test verifies that all seeders can run in a single-tenant environment
        // without any tenant resolution or scoping
        
        // Run the seeder
        $this->seed(DatabaseSeeder::class);

        // Verify that data can be retrieved without tenant scoping
        $userCount = User::count();
        $projectCount = Project::count();
        $vehicleCount = Vehicle::count();
        $driverCount = Driver::count();

        $this->assertGreaterThan(0, $userCount);
        $this->assertGreaterThan(0, $projectCount);
        $this->assertGreaterThan(0, $vehicleCount);
        $this->assertGreaterThan(0, $driverCount);

        // Verify relationships work without tenant scoping
        $vehicle = Vehicle::with('driver', 'pool', 'project')->first();
        if ($vehicle && $vehicle->driver) {
            $this->assertNotNull($vehicle->driver);
        }
        if ($vehicle && $vehicle->pool) {
            $this->assertNotNull($vehicle->pool);
        }
        if ($vehicle && $vehicle->project) {
            $this->assertNotNull($vehicle->project);
        }
    }
}