<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Assignment;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ResourceAllocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a transport officer user for testing
        $this->user = User::factory()->create([
            'role' => 'transport_officer'
        ]);
    }

    /** @test */
    public function it_can_access_resource_allocation_page()
    {
        $response = $this->actingAs($this->user)
                         ->get('/assignments/allocation');
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_access_transport_resource_allocation_page()
    {
        $response = $this->actingAs($this->user)
                         ->get('/transport/assignments/allocation');
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_get_available_vehicles()
    {
        $response = $this->actingAs($this->user)
                         ->getJson('/assignments/allocation/vehicles/available?start_time=2023-01-01&end_time=2023-01-02');
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_get_available_drivers()
    {
        $response = $this->actingAs($this->user)
                         ->getJson('/assignments/allocation/drivers/available?start_time=2023-01-01&end_time=2023-01-02');
        
        $response->assertStatus(200);
    }
}