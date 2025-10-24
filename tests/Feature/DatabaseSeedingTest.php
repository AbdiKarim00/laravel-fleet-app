<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Project;
use App\Models\Pool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeedingTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeding_creates_all_required_data(): void
    {
        // Run the seeders
        $this->seed();

        // Assert users were created
        $this->assertGreaterThan(0, User::count());
        $this->assertTrue(User::whereHas('role', function($q) { $q->where('name', 'system_admin'); })->exists());
        $this->assertTrue(User::whereHas('role', function($q) { $q->where('name', 'transport_officer'); })->exists());
        $this->assertTrue(User::whereHas('role', function($q) { $q->where('name', 'driver'); })->exists());

        // Assert projects were created
        $this->assertGreaterThan(0, Project::count());
        $this->assertTrue(Project::where('status', 'active')->exists());

        // Assert pools were created
        $this->assertGreaterThan(0, Pool::count());

        // Assert drivers were created
        $this->assertGreaterThan(0, Driver::count());
        $this->assertTrue(Driver::whereNotNull('user_id')->exists());

        // Assert vehicles were created
        $this->assertGreaterThan(0, Vehicle::count());
        $this->assertTrue(Vehicle::where('asset_condition', 'SERVICEABLE')->exists());
        $this->assertTrue(Vehicle::whereNotNull('driver_id')->exists());
    }

    public function test_data_relationships_are_properly_established(): void
    {
        $this->seed();

        // Test driver-user relationships
        $driverWithUser = Driver::whereNotNull('user_id')->first();
        $this->assertNotNull($driverWithUser->user);
        $this->assertEquals('driver', $driverWithUser->user->role);

        // Test vehicle-driver relationships
        $assignedVehicle = Vehicle::whereNotNull('driver_id')->first();
        $this->assertNotNull($assignedVehicle->driver);

        // Test vehicle-pool relationships
        $vehicleWithPool = Vehicle::whereNotNull('pool_id')->first();
        $this->assertNotNull($vehicleWithPool->pool);

        // Test project relationships
        $driverWithProject = Driver::whereNotNull('project_id')->first();
        $this->assertNotNull($driverWithProject->project);
    }

    public function test_factories_create_valid_data(): void
    {
        // Test User factory
        $user = User::factory()->create();
        $this->assertNotNull($user->name);
        $this->assertNotNull($user->email);
        $this->assertNotNull($user->personal_number);

        // Test Vehicle factory
        $vehicle = Vehicle::factory()->create();
        $this->assertNotNull($vehicle->registration_number);
        $this->assertNotNull($vehicle->make_model);
        $this->assertGreaterThan(0, $vehicle->amount);

        // Test Driver factory
        $driver = Driver::factory()->create();
        $this->assertNotNull($driver->name);
        $this->assertNotNull($driver->personal_number);
        $this->assertNotNull($driver->license_number);

        // Test Project factory
        $project = Project::factory()->create();
        $this->assertNotNull($project->name);
        $this->assertNotNull($project->code);
        $this->assertContains($project->status, ['active', 'completed', 'suspended']);
    }
}
