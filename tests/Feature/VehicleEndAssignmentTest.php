<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Assignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class VehicleEndAssignmentTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $transportOfficer;
    protected $vehicle;
    protected $driver;
    protected $assignment;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a transport officer user
        $this->transportOfficer = User::factory()->create([
            'role' => 'transport_officer',
            'name' => 'Transport Officer',
            'email' => 'transport@test.com'
        ]);

        // Create a vehicle
        $this->vehicle = Vehicle::factory()->create([
            'registration_number' => 'KAA-001A',
            'make_model' => 'Toyota Hilux',
            'asset_condition' => 'SERVICEABLE',
            'original_location' => 'Nairobi Office',
            'current_location' => 'Nairobi Office'
        ]);

        // Create a driver
        $this->driver = Driver::factory()->create([
            'name' => 'John Doe',
            'personal_number' => 'EMP001',
            'license_number' => 'DL123456'
        ]);

        // Create an active assignment
        $this->assignment = Assignment::factory()->create([
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
            'status' => Assignment::STATUS_ACTIVE,
            'start_date' => now()->subDays(5),
            'assigned_by' => $this->transportOfficer->id,
            'initial_mileage' => 10000,
            'purpose' => 'Official duties'
        ]);

        // Update vehicle to reflect current assignment
        $this->vehicle->update(['driver_id' => $this->driver->id]);
    }

    /** @test */
    public function transport_officer_can_end_vehicle_assignment_successfully()
    {
        $this->actingAs($this->transportOfficer);

        $endData = [
            'assignment_id' => $this->assignment->id,
            'end_date' => now()->format('Y-m-d'),
            'end_reason' => 'assignment_completed',
            'end_notes' => 'Assignment completed successfully',
            'final_mileage' => 10500,
            'fuel_level_end' => '1/2',
            'condition_notes' => 'Vehicle in good condition'
        ];

        $response = $this->post("/transport/vehicles/{$this->vehicle->id}/end-assignment", $endData);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify assignment was updated
        $this->assignment->refresh();
        $this->assertEquals(Assignment::STATUS_COMPLETED, $this->assignment->status);
        $this->assertEquals($endData['end_date'], $this->assignment->end_date->format('Y-m-d'));
        $this->assertEquals($endData['end_reason'], $this->assignment->end_reason);
        $this->assertEquals($endData['final_mileage'], $this->assignment->final_mileage);

        // Verify vehicle driver was cleared
        $this->vehicle->refresh();
        $this->assertNull($this->vehicle->driver_id);
    }

    /** @test */
    public function end_assignment_requires_valid_assignment_id()
    {
        $this->actingAs($this->transportOfficer);

        $endData = [
            'assignment_id' => 999999, // Non-existent assignment
            'end_date' => now()->format('Y-m-d'),
            'end_reason' => 'assignment_completed'
        ];

        $response = $this->post("/transport/vehicles/{$this->vehicle->id}/end-assignment", $endData);

        $response->assertSessionHasErrors(['assignment_id']);
    }

    /** @test */
    public function end_assignment_requires_end_reason()
    {
        $this->actingAs($this->transportOfficer);

        $endData = [
            'assignment_id' => $this->assignment->id,
            'end_date' => now()->format('Y-m-d'),
            // Missing end_reason
        ];

        $response = $this->post("/transport/vehicles/{$this->vehicle->id}/end-assignment", $endData);

        $response->assertSessionHasErrors(['end_reason']);
    }

    /** @test */
    public function end_assignment_validates_final_mileage_not_less_than_initial()
    {
        $this->actingAs($this->transportOfficer);

        $endData = [
            'assignment_id' => $this->assignment->id,
            'end_date' => now()->format('Y-m-d'),
            'end_reason' => 'assignment_completed',
            'final_mileage' => 9000 // Less than initial mileage of 10000
        ];

        $response = $this->post("/transport/vehicles/{$this->vehicle->id}/end-assignment", $endData);

        $response->assertSessionHasErrors(['error']);
        $this->assertStringContains('Final mileage cannot be less than initial mileage', session('errors')->first('error'));
    }

    /** @test */
    public function end_assignment_validates_end_date_not_before_start_date()
    {
        $this->actingAs($this->transportOfficer);

        $endData = [
            'assignment_id' => $this->assignment->id,
            'end_date' => now()->subDays(10)->format('Y-m-d'), // Before start date
            'end_reason' => 'assignment_completed'
        ];

        $response = $this->post("/transport/vehicles/{$this->vehicle->id}/end-assignment", $endData);

        $response->assertSessionHasErrors(['error']);
        $this->assertStringContains('End date cannot be before start date', session('errors')->first('error'));
    }

    /** @test */
    public function cannot_end_assignment_that_belongs_to_different_vehicle()
    {
        $this->actingAs($this->transportOfficer);

        // Create another vehicle
        $otherVehicle = Vehicle::factory()->create([
            'registration_number' => 'KAB-002B'
        ]);

        $endData = [
            'assignment_id' => $this->assignment->id,
            'end_date' => now()->format('Y-m-d'),
            'end_reason' => 'assignment_completed'
        ];

        $response = $this->post("/transport/vehicles/{$otherVehicle->id}/end-assignment", $endData);

        $response->assertSessionHasErrors(['error']);
        $this->assertStringContains('Assignment does not belong to this vehicle', session('errors')->first('error'));
    }

    /** @test */
    public function cannot_end_assignment_that_is_not_active()
    {
        $this->actingAs($this->transportOfficer);

        // Mark assignment as already completed
        $this->assignment->update(['status' => Assignment::STATUS_COMPLETED]);

        $endData = [
            'assignment_id' => $this->assignment->id,
            'end_date' => now()->format('Y-m-d'),
            'end_reason' => 'assignment_completed'
        ];

        $response = $this->post("/transport/vehicles/{$this->vehicle->id}/end-assignment", $endData);

        $response->assertSessionHasErrors(['error']);
        $this->assertStringContains('Assignment is not currently active', session('errors')->first('error'));
    }

    /** @test */
    public function sap_button_components_are_used_in_modal()
    {
        // This test verifies that the modal uses SAPButton components
        // by checking the component file content
        $modalContent = file_get_contents(resource_path('js/components/sap/modals/SAPEndAssignmentModal.tsx'));
        
        $this->assertStringContains('import { SAPInputField, SAPSelectField, SAPTextareaField, SAPButton }', $modalContent);
        $this->assertStringContains('<SAPButton', $modalContent);
        $this->assertStringContains('variant="secondary"', $modalContent);
        $this->assertStringContains('variant="warning"', $modalContent);
    }

    /** @test */
    public function error_handling_is_implemented_in_show_page()
    {
        // This test verifies that proper error handling is implemented
        $showPageContent = file_get_contents(resource_path('js/Pages/Vehicles/Show.tsx'));
        
        $this->assertStringContains('onError: (errors)', $showPageContent);
        $this->assertStringContains('if (errors.error)', $showPageContent);
        $this->assertStringContains('if (errors.assignment_id)', $showPageContent);
        $this->assertStringContains('alert(', $showPageContent);
    }
}