<?php

namespace Tests\Feature;

use App\Models\InsuranceClaim;
use App\Models\Incident;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InsuranceClaimControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $adminUser;
    protected $vehicle;
    protected $incident;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Skip problematic migrations in test environment
        $this->artisan('migrate:fresh', ['--path' => 'database/migrations/2014_10_12_000000_create_users_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2014_10_12_000001_create_roles_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2025_07_26_192044_create_vehicles_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2025_07_26_191634_create_drivers_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2025_09_08_125921_create_incidents_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2025_10_17_190000_create_insurance_claims_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2025_10_17_190001_create_insurance_claim_documents_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2025_10_17_190002_create_insurance_providers_table.php']);
        
        // Create test users
        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'personal_number' => 'TEST001',
            'department' => 'Test Department',
            'is_active' => true,
        ]);

        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'personal_number' => 'ADMIN001',
            'department' => 'Administration',
            'is_active' => true,
        ]);
        
        $this->vehicle = Vehicle::create([
            'registration_number' => 'TEST123',
            'make_model' => 'Test Vehicle',
            'year_of_purchase' => 2020,
            'asset_condition' => 'SERVICEABLE',
            'project_id' => null,
        ]);
        
        $this->incident = Incident::create([
            'user_id' => $this->user->id,
            'vehicle_id' => $this->vehicle->id,
            'type' => 'vehicle_accident',
            'category' => 'accident',
            'description' => 'Test accident for insurance claim',
            'location' => 'Test Location',
            'status' => 'reported',
            'priority' => 'high',
            'impact_level' => 'high',
            'estimated_cost' => 50000,
        ]);
    }

    /** @test */
    public function it_can_list_insurance_claims()
    {
        // Create test claims
        $claim1 = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/insurance-claims');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'claim_number',
                        'insurance_provider',
                        'status',
                        'priority',
                        'estimated_damage_cost',
                        'created_at'
                    ]
                ],
                'meta' => [
                    'current_page',
                    'total',
                    'per_page'
                ]
            ]);
    }

    /** @test */
    public function it_can_create_insurance_claim()
    {
        $claimData = [
            'incident_id' => $this->incident->id,
            'insurance_provider' => 'CIC Insurance',
            'policy_number' => 'CIC/2024/001',
            'policy_expiry_date' => now()->addYear()->format('Y-m-d'),
            'policy_excess' => 15000,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now()->format('Y-m-d H:i:s'),
            'incident_location' => 'Nairobi CBD',
            'incident_description' => 'Vehicle collision at intersection',
            'damage_description' => 'Front bumper and headlight damage',
            'estimated_damage_cost' => 75000,
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/insurance-claims', $claimData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'claim_number',
                    'insurance_provider',
                    'status',
                    'priority'
                ]
            ]);

        $this->assertDatabaseHas('insurance_claims', [
            'incident_id' => $this->incident->id,
            'insurance_provider' => 'CIC Insurance',
            'policy_number' => 'CIC/2024/001',
            'estimated_damage_cost' => 75000,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_claim()
    {
        $invalidData = [
            'incident_id' => $this->incident->id,
            // Missing required fields
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/insurance-claims', $invalidData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'insurance_provider',
                'policy_number',
                'claim_type',
                'incident_date',
                'incident_location',
                'damage_description'
            ]);
    }

    /** @test */
    public function it_can_show_specific_insurance_claim()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/insurance-claims/{$claim->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'claim_number',
                    'insurance_provider',
                    'status',
                    'priority',
                    'incident',
                    'vehicle',
                    'reported_by_user'
                ]
            ]);
    }

    /** @test */
    public function it_can_update_insurance_claim()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_MEDIUM,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
        ]);

        $updateData = [
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'estimated_damage_cost' => 65000,
            'damage_description' => 'Updated damage description with more details',
        ];

        $response = $this->actingAs($this->user)
            ->putJson("/api/insurance-claims/{$claim->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('insurance_claims', [
            'id' => $claim->id,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'estimated_damage_cost' => 65000,
        ]);
    }

    /** @test */
    public function it_can_submit_claim_for_review()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/insurance-claims/{$claim->id}/submit");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Insurance claim submitted successfully'
            ]);

        $this->assertDatabaseHas('insurance_claims', [
            'id' => $claim->id,
            'status' => InsuranceClaim::STATUS_SUBMITTED,
        ]);
    }

    /** @test */
    public function it_can_approve_claim_as_admin()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_SUBMITTED,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
            'submitted_at' => now(),
        ]);

        $approvalData = [
            'notes' => 'Claim approved for processing with insurance company'
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson("/api/insurance-claims/{$claim->id}/approve", $approvalData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Insurance claim approved successfully'
            ]);

        $this->assertDatabaseHas('insurance_claims', [
            'id' => $claim->id,
            'status' => InsuranceClaim::STATUS_APPROVED,
        ]);
    }

    /** @test */
    public function it_can_reject_claim_as_admin()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_SUBMITTED,
            'priority' => InsuranceClaim::PRIORITY_MEDIUM,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 30000,
            'submitted_at' => now(),
        ]);

        $rejectionData = [
            'reason' => 'Insufficient documentation provided'
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson("/api/insurance-claims/{$claim->id}/reject", $rejectionData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Insurance claim rejected'
            ]);

        $this->assertDatabaseHas('insurance_claims', [
            'id' => $claim->id,
            'status' => InsuranceClaim::STATUS_REJECTED,
            'rejection_reason' => 'Insufficient documentation provided',
        ]);
    }

    /** @test */
    public function it_can_record_settlement()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_APPROVED,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 60000,
            'deductible_amount' => 12000,
            'recovery_amount' => 5000,
        ]);

        $settlementData = [
            'settlement_amount' => 55000,
            'settlement_method' => 'bank_transfer',
            'settlement_notes' => 'Full settlement processed by insurance company'
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson("/api/insurance-claims/{$claim->id}/settle", $settlementData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Settlement recorded successfully'
            ]);

        $this->assertDatabaseHas('insurance_claims', [
            'id' => $claim->id,
            'status' => InsuranceClaim::STATUS_SETTLED,
            'settlement_amount' => 55000,
            'settlement_method' => 'bank_transfer',
        ]);
    }

    /** @test */
    public function it_can_upload_claim_documents()
    {
        Storage::fake('public');

        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
        ]);

        $file = UploadedFile::fake()->image('incident_photo.jpg');

        $response = $this->actingAs($this->user)
            ->postJson("/api/insurance-claims/{$claim->id}/documents", [
                'document_type' => 'incident_photos',
                'file' => $file,
                'description' => 'Photo of vehicle damage'
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'document_type',
                    'file_name',
                    'file_path'
                ]
            ]);

        Storage::disk('public')->assertExists('insurance-claims/' . $claim->id . '/' . $file->hashName());
    }

    /** @test */
    public function it_can_filter_claims_by_status()
    {
        // Create claims with different statuses
        $draftClaim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'status' => InsuranceClaim::STATUS_DRAFT,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'priority' => InsuranceClaim::PRIORITY_MEDIUM,
            'incident_date' => now(),
            'incident_location' => 'Location 1',
            'damage_description' => 'Damage 1',
            'estimated_damage_cost' => 30000,
        ]);

        $submittedClaim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'Jubilee',
            'status' => InsuranceClaim::STATUS_SUBMITTED,
            'claim_type' => InsuranceClaim::TYPE_COMPREHENSIVE,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Location 2',
            'damage_description' => 'Damage 2',
            'estimated_damage_cost' => 45000,
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/insurance-claims?status=submitted');

        $response->assertStatus(200);
        
        $claims = $response->json('data');
        $this->assertCount(1, $claims);
        $this->assertEquals(InsuranceClaim::STATUS_SUBMITTED, $claims[0]['status']);
    }

    /** @test */
    public function it_prevents_unauthorized_access_to_claims()
    {
        $otherUser = User::create([
            'name' => 'Other User',
            'email' => 'other@example.com',
            'password' => bcrypt('password'),
            'personal_number' => 'OTHER001',
            'department' => 'Other Department',
            'is_active' => true,
        ]);

        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'status' => InsuranceClaim::STATUS_DRAFT,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'priority' => InsuranceClaim::PRIORITY_MEDIUM,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 40000,
        ]);

        // Other user should not be able to access claim they didn't create
        $response = $this->actingAs($otherUser)
            ->getJson("/api/insurance-claims/{$claim->id}");

        $response->assertStatus(403);
    }

    /** @test */
    public function it_generates_claim_reports()
    {
        // Create test claims for reporting
        InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'status' => InsuranceClaim::STATUS_SETTLED,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now()->subDays(30),
            'incident_location' => 'Location 1',
            'damage_description' => 'Damage 1',
            'estimated_damage_cost' => 50000,
            'settlement_amount' => 45000,
            'settlement_date' => now()->subDays(5),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->getJson('/api/insurance-claims/reports');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'summary' => [
                    'total_claims',
                    'total_estimated_cost',
                    'total_settlement_amount',
                    'total_net_cost'
                ],
                'by_status',
                'by_provider',
                'by_claim_type',
                'financial_summary',
                'performance_metrics'
            ]);
    }
}