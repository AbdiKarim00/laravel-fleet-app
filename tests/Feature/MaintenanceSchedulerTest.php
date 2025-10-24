<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\Maintenance;
use App\Models\MaintenanceSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class MaintenanceSchedulerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $transportOfficer;
    protected Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a transport officer user
        $this->transportOfficer = User::factory()->create([
            'personal_number' => 'T001',
            'role_id' => 2, // Assuming role_id 2 is transport officer
        ]);

        // Create a test vehicle
        $this->vehicle = Vehicle::factory()->create([
            'registration_number' => 'KCA 123A',
            'make_model' => 'Toyota Hilux',
            'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
            'current_mileage' => 50000,
        ]);
    }

    /** @test */
    public function transport_officer_can_access_maintenance_schedule_page()
    {
        $response = $this->actingAs($this->transportOfficer)
            ->get('/transport/maintenance/schedule');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('TransportOfficer/Maintenance/Schedule')
                ->has('vehicles')
                ->has('users')
                ->has('serviceProviders')
                ->has('maintenanceTypes')
                ->has('priorities')
        );
    }

    /** @test */
    public function maintenance_schedule_page_shows_vehicles_with_urgency_indicators()
    {
        // Create a maintenance schedule that's due soon
        MaintenanceSchedule::factory()->create([
            'vehicle_id' => $this->vehicle->id,
            'maintenance_type' => 'oil_change',
            'next_due_date' => now()->addDays(3), // Due in 3 days
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->transportOfficer)
            ->get('/transport/maintenance/schedule');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->has('vehicles.0', fn (Assert $vehicle) =>
                $vehicle->where('id', $this->vehicle->id)
                    ->where('registration_number', 'KCA 123A')
                    ->where('urgent_maintenance_count', 1)
                    ->has('next_maintenance')
            )
        );
    }

    /** @test */
    public function transport_officer_can_schedule_maintenance()
    {
        $maintenanceData = [
            'vehicle_id' => $this->vehicle->id,
            'maintenance_type' => 'oil_change',
            'title' => 'Oil Change - KCA 123A',
            'description' => 'Regular oil change service',
            'scheduled_date' => now()->addDays(7)->format('Y-m-d\TH:i'),
            'priority' => 'medium',
            'estimated_cost' => 5000,
            'estimated_duration' => 2,
            'service_provider' => 'Test Garage',
            'location' => 'Nairobi',
            'contact_person' => 'John Doe',
            'contact_phone' => '+254700000000',
        ];

        $response = $this->actingAs($this->transportOfficer)
            ->post('/transport/maintenance', $maintenanceData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('maintenances', [
            'vehicle_id' => $this->vehicle->id,
            'maintenance_type' => 'oil_change',
            'title' => 'Oil Change - KCA 123A',
            'status' => 'pending',
            'created_by' => $this->transportOfficer->id,
        ]);
    }

    /** @test */
    public function maintenance_schedule_validates_required_fields()
    {
        $response = $this->actingAs($this->transportOfficer)
            ->post('/transport/maintenance', []);

        $response->assertSessionHasErrors([
            'vehicle_id',
            'maintenance_type',
            'title',
            'scheduled_date',
            'priority'
        ]);
    }

    /** @test */
    public function transport_officer_can_view_scheduled_maintenance()
    {
        $maintenance = Maintenance::factory()->create([
            'vehicle_id' => $this->vehicle->id,
            'title' => 'Test Maintenance',
            'status' => 'pending',
            'created_by' => $this->transportOfficer->id,
        ]);

        $response = $this->actingAs($this->transportOfficer)
            ->get("/transport/maintenance/{$maintenance->id}");

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->component('TransportOfficer/Maintenance/Show')
                ->has('maintenance', fn (Assert $maintenanceData) =>
                    $maintenanceData->where('id', $maintenance->id)
                        ->where('title', 'Test Maintenance')
                        ->where('status', 'pending')
                )
        );
    }

    /** @test */
    public function transport_officer_can_mark_maintenance_as_completed()
    {
        $maintenance = Maintenance::factory()->create([
            'vehicle_id' => $this->vehicle->id,
            'status' => 'in_progress',
            'created_by' => $this->transportOfficer->id,
        ]);

        $response = $this->actingAs($this->transportOfficer)
            ->patch("/transport/maintenance/{$maintenance->id}", [
                'status' => 'completed',
                'completed_date' => now()->toISOString(),
                'actual_cost' => 4500,
                'actual_duration' => 1.5,
            ]);

        $response->assertRedirect();
        
        $maintenance->refresh();
        $this->assertEquals('completed', $maintenance->status);
        $this->assertNotNull($maintenance->completed_date);
        $this->assertEquals(4500, $maintenance->actual_cost);
    }

    /** @test */
    public function non_transport_officer_cannot_access_maintenance_scheduler()
    {
        $regularUser = User::factory()->create([
            'role_id' => 1, // Regular user role
        ]);

        $response = $this->actingAs($regularUser)
            ->get('/transport/maintenance/schedule');

        $response->assertStatus(403);
    }

    /** @test */
    public function maintenance_scheduler_handles_vehicles_without_schedules()
    {
        // Vehicle without any maintenance schedules
        $vehicleWithoutSchedules = Vehicle::factory()->create([
            'registration_number' => 'KCB 456B',
            'asset_condition' => Vehicle::CONDITION_SERVICEABLE,
        ]);

        $response = $this->actingAs($this->transportOfficer)
            ->get('/transport/maintenance/schedule');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->has('vehicles', fn (Assert $vehicles) =>
                $vehicles->where('1.id', $vehicleWithoutSchedules->id)
                    ->where('1.urgent_maintenance_count', 0)
            )
        );
    }

    /** @test */
    public function maintenance_scheduler_shows_service_providers_from_history()
    {
        // Create a maintenance record with a service provider
        Maintenance::factory()->create([
            'vehicle_id' => $this->vehicle->id,
            'service_provider' => 'Historical Garage',
            'contact_person' => 'Jane Smith',
            'contact_phone' => '+254711111111',
            'location' => 'Mombasa',
        ]);

        $response = $this->actingAs($this->transportOfficer)
            ->get('/transport/maintenance/schedule');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => 
            $page->has('serviceProviders.0', fn (Assert $provider) =>
                $provider->where('name', 'Historical Garage')
                    ->where('contact_person', 'Jane Smith')
                    ->where('contact_phone', '+254711111111')
                    ->where('location', 'Mombasa')
            )
        );
    }
}