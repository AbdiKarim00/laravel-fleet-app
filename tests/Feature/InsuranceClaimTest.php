<?php

namespace Tests\Feature;

use App\Models\InsuranceClaim;
use App\Models\Incident;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InsuranceClaimTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $vehicle;
    protected $driver;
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
        
        // Create basic test data without factories
        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'personal_number' => 'TEST001',
            'department' => 'Test Department',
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
    public function it_can_create_insurance_claim_from_incident()
    {
        $claimData = [
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'policy_expiry_date' => now()->addYear(),
            'policy_excess' => 10000,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'damage_description' => 'Front bumper damage',
            'estimated_damage_cost' => 50000,
        ];

        $claim = $this->incident->createInsuranceClaim($this->user, $claimData);

        $this->assertInstanceOf(InsuranceClaim::class, $claim);
        $this->assertEquals($this->incident->id, $claim->incident_id);
        $this->assertEquals($this->vehicle->id, $claim->vehicle_id);
        $this->assertEquals($this->user->id, $claim->reported_by);
        $this->assertEquals('CIC', $claim->insurance_provider);
        $this->assertStringStartsWith('CLM', $claim->claim_number);
    }

    /** @test */
    public function it_generates_unique_claim_numbers()
    {
        $claimData = [
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'policy_expiry_date' => now()->addYear(),
            'policy_excess' => 10000,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
        ];

        $claim1 = $this->incident->createInsuranceClaim($this->user, $claimData);
        
        // Create another incident and claim
        $incident2 = Incident::create([
            'user_id' => $this->user->id,
            'vehicle_id' => $this->vehicle->id,
            'type' => 'vehicle_accident',
            'category' => 'accident',
            'description' => 'Second test accident',
            'location' => 'Test Location 2',
            'status' => 'reported',
            'priority' => 'medium',
            'impact_level' => 'medium',
            'estimated_cost' => 30000,
        ]);

        $claim2 = $incident2->createInsuranceClaim($this->user, $claimData);

        $this->assertNotEquals($claim1->claim_number, $claim2->claim_number);
        $this->assertStringStartsWith('CLM', $claim1->claim_number);
        $this->assertStringStartsWith('CLM', $claim2->claim_number);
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
            'policy_expiry_date' => now()->addYear(),
            'policy_excess' => 10000,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
        ]);

        // Mock that claim is ready for submission
        $this->assertTrue($claim->isReadyForSubmission());

        $claim->submit($this->user);

        $this->assertEquals(InsuranceClaim::STATUS_SUBMITTED, $claim->status);
        $this->assertNotNull($claim->submitted_at);
    }

    /** @test */
    public function it_can_approve_claim()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'policy_expiry_date' => now()->addYear(),
            'policy_excess' => 10000,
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

        $claim->approve($this->user, 'Approved for processing');

        $this->assertEquals(InsuranceClaim::STATUS_APPROVED, $claim->status);
        $this->assertNotNull($claim->approved_at);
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
            'policy_expiry_date' => now()->addYear(),
            'policy_excess' => 10000,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_APPROVED,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
            'deductible_amount' => 10000,
            'recovery_amount' => 5000,
        ]);

        $settlementAmount = 45000;
        $claim->recordSettlement($settlementAmount, 'bank_transfer', $this->user, 'Full settlement');

        $this->assertEquals(InsuranceClaim::STATUS_SETTLED, $claim->status);
        $this->assertEquals($settlementAmount, $claim->settlement_amount);
        $this->assertEquals('bank_transfer', $claim->settlement_method);
        $this->assertNotNull($claim->settlement_date);
        
        // Check net cost calculation
        $expectedNetCost = $settlementAmount - $claim->recovery_amount - $claim->deductible_amount;
        $this->assertEquals($expectedNetCost, $claim->net_cost_to_government);
    }

    /** @test */
    public function it_validates_incident_requires_insurance_claim()
    {
        // Accident should require insurance claim
        $this->assertTrue($this->incident->requiresInsuranceClaim());

        // Mechanical issue with low cost should not require insurance claim
        $mechanicalIncident = Incident::create([
            'user_id' => $this->user->id,
            'vehicle_id' => $this->vehicle->id,
            'type' => 'mechanical_failure',
            'category' => 'mechanical',
            'description' => 'Minor mechanical issue',
            'location' => 'Test Location',
            'status' => 'reported',
            'priority' => 'low',
            'impact_level' => 'low',
            'estimated_cost' => 5000,
        ]);

        $this->assertFalse($mechanicalIncident->requiresInsuranceClaim());
    }

    /** @test */
    public function it_prevents_duplicate_insurance_claims_for_incident()
    {
        $claimData = [
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'policy_expiry_date' => now()->addYear(),
            'policy_excess' => 10000,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 50000,
        ];

        // Create first claim
        $claim1 = $this->incident->createInsuranceClaim($this->user, $claimData);
        $this->assertInstanceOf(InsuranceClaim::class, $claim1);

        // Try to create second claim for same incident
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Insurance claim already exists for this incident');
        
        $this->incident->createInsuranceClaim($this->user, $claimData);
    }

    /** @test */
    public function it_validates_claim_submission_requirements()
    {
        $incompleteClaim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'status' => InsuranceClaim::STATUS_DRAFT,
            'incident_date' => null, // Missing required field
            'incident_location' => null, // Missing required field
            'damage_description' => null, // Missing required field
        ]);

        $this->assertFalse($incompleteClaim->isReadyForSubmission());

        // Complete the claim
        $incompleteClaim->update([
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident description',
            'damage_description' => 'Test damage description',
            'estimated_damage_cost' => 45000,
        ]);

        $this->assertTrue($incompleteClaim->isReadyForSubmission());
    }

    /** @test */
    public function it_handles_claim_rejection_workflow()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'status' => InsuranceClaim::STATUS_SUBMITTED,
            'priority' => InsuranceClaim::PRIORITY_MEDIUM,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 30000,
            'submitted_at' => now(),
        ]);

        $rejectionReason = 'Insufficient documentation provided';
        $claim->reject($this->user, $rejectionReason);

        $this->assertEquals(InsuranceClaim::STATUS_REJECTED, $claim->status);
        $this->assertNotNull($claim->rejected_at);
        $this->assertEquals($rejectionReason, $claim->rejection_reason);
    }

    /** @test */
    public function it_calculates_net_cost_correctly_after_settlement()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'status' => InsuranceClaim::STATUS_APPROVED,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'incident_date' => now(),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 80000,
            'deductible_amount' => 15000,
            'recovery_amount' => 8000,
        ]);

        $settlementAmount = 75000;
        $claim->recordSettlement($settlementAmount, 'bank_transfer', $this->user, 'Full settlement processed');

        // Net cost = settlement - deductible - recovery = 75000 - 15000 - 8000 = 52000
        $expectedNetCost = 52000;
        $this->assertEquals($expectedNetCost, $claim->net_cost_to_government);
        $this->assertEquals($settlementAmount, $claim->settlement_amount);
        $this->assertEquals('bank_transfer', $claim->settlement_method);
    }

    /** @test */
    public function it_tracks_claim_processing_timeline()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_MEDIUM,
            'incident_date' => now()->subDays(2),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 40000,
        ]);

        // Submit claim
        $claim->submit($this->user);
        $this->assertNotNull($claim->submitted_at);

        // Approve claim
        $claim->approve($this->user, 'Approved for processing');
        $this->assertNotNull($claim->approved_at);

        // Settle claim
        $claim->recordSettlement(38000, 'cheque', $this->user, 'Settlement completed');
        $this->assertNotNull($claim->settlement_date);

        // Verify timeline
        $this->assertTrue($claim->submitted_at <= $claim->approved_at);
        $this->assertTrue($claim->approved_at <= $claim->settlement_date);
    }

    /** @test */
    public function it_handles_third_party_claims_correctly()
    {
        $thirdPartyDetails = [
            'name' => 'John Doe',
            'contact_phone' => '0712345678',
            'id_number' => '12345678',
            'insurance_company' => 'Jubilee Insurance',
            'policy_number' => 'JUB/2024/001',
            'vehicle_registration' => 'KCA 123A',
        ];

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
            'incident_description' => 'Collision with third party vehicle',
            'damage_description' => 'Front end damage',
            'estimated_damage_cost' => 65000,
            'third_party_details' => $thirdPartyDetails,
        ]);

        $this->assertTrue($claim->hasThirdParty());
        $this->assertTrue($claim->hasThirdPartyInsurance());
        $this->assertTrue($claim->requiresLegalReview());
        $this->assertEquals('John Doe', $claim->third_party_details['name']);
        $this->assertEquals('Jubilee Insurance', $claim->third_party_details['insurance_company']);
    }

    /** @test */
    public function it_validates_document_upload_requirements()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_THEFT,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_URGENT,
            'incident_date' => now(),
            'incident_location' => 'Parking lot',
            'incident_description' => 'Vehicle stolen from parking',
            'damage_description' => 'Complete vehicle theft',
            'estimated_damage_cost' => 1200000,
        ]);

        $requiredDocs = $claim->getRequiredDocuments();
        
        // Theft claims should require specific documents
        $this->assertContains('police_report', $requiredDocs);
        $this->assertContains('theft_report', $requiredDocs);
        $this->assertContains('vehicle_registration', $requiredDocs);
        $this->assertContains('insurance_certificate', $requiredDocs);

        // Initially no documents uploaded
        $this->assertFalse($claim->isDocumentationComplete());
        $this->assertEquals(0, $claim->getDocumentCompletionPercentage());
    }

    /** @test */
    public function it_handles_high_value_claims_with_special_requirements()
    {
        $highValueClaim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'claim_type' => InsuranceClaim::TYPE_FIRE,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_URGENT,
            'incident_date' => now(),
            'incident_location' => 'Government garage',
            'incident_description' => 'Vehicle caught fire during maintenance',
            'damage_description' => 'Complete vehicle destruction by fire',
            'estimated_damage_cost' => 2500000, // High value
        ]);

        // High value claims should require legal review
        $this->assertTrue($highValueClaim->requiresLegalReview());
        
        // Should be urgent priority due to high cost
        $this->assertEquals(InsuranceClaim::PRIORITY_URGENT, $highValueClaim->priority);
        
        // Should require additional documentation
        $requiredDocs = $highValueClaim->getRequiredDocuments();
        $this->assertContains('fire_department_report', $requiredDocs);
        $this->assertContains('forensic_report', $requiredDocs);
        $this->assertContains('incident_photos', $requiredDocs);
    }

    /** @test */
    public function it_validates_claim_closure_process()
    {
        $claim = InsuranceClaim::create([
            'incident_id' => $this->incident->id,
            'vehicle_id' => $this->vehicle->id,
            'reported_by' => $this->user->id,
            'insurance_provider' => 'CIC',
            'policy_number' => 'TEST/2024/001',
            'status' => InsuranceClaim::STATUS_SETTLED,
            'priority' => InsuranceClaim::PRIORITY_MEDIUM,
            'incident_date' => now()->subDays(30),
            'incident_location' => 'Test Location',
            'incident_description' => 'Test incident',
            'damage_description' => 'Test damage',
            'estimated_damage_cost' => 45000,
            'settlement_amount' => 42000,
            'settlement_date' => now()->subDays(5),
        ]);

        $closureNotes = 'Claim successfully processed and settled. All documentation complete.';
        $claim->close($this->user, $closureNotes);

        $this->assertEquals(InsuranceClaim::STATUS_CLOSED, $claim->status);
        $this->assertNotNull($claim->closed_at);
        $this->assertEquals($closureNotes, $claim->closure_notes);
        $this->assertEquals($this->user->id, $claim->closed_by);
    }
}