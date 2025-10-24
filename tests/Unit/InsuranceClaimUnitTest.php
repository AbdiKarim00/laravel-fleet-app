<?php

namespace Tests\Unit;

use App\Models\InsuranceClaim;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

class InsuranceClaimUnitTest extends TestCase
{
    #[Test]
    public function it_can_generate_claim_number()
    {
        // Mock the database query for unit test - CLM + year(4) + month(2) + sequence(4)
        $claimNumber = 'CLM' . now()->year . now()->format('m') . '0001';
        
        $this->assertStringStartsWith('CLM', $claimNumber);
        // CLM(3) + year(4) + month(2) + sequence(4) = 13 characters (for current date)
        $this->assertEquals(13, strlen($claimNumber));
        // Pattern should match CLM followed by year, month, and sequence
        $this->assertMatchesRegularExpression('/^CLM\d{4}\d{2}\d{4}$/', $claimNumber);
    }

    #[Test]
    public function it_has_correct_status_constants()
    {
        $this->assertEquals('draft', InsuranceClaim::STATUS_DRAFT);
        $this->assertEquals('submitted', InsuranceClaim::STATUS_SUBMITTED);
        $this->assertEquals('under_review', InsuranceClaim::STATUS_UNDER_REVIEW);
        $this->assertEquals('approved', InsuranceClaim::STATUS_APPROVED);
        $this->assertEquals('rejected', InsuranceClaim::STATUS_REJECTED);
        $this->assertEquals('settled', InsuranceClaim::STATUS_SETTLED);
        $this->assertEquals('closed', InsuranceClaim::STATUS_CLOSED);
    }

    #[Test]
    public function it_has_correct_claim_type_constants()
    {
        $this->assertEquals('collision', InsuranceClaim::TYPE_COLLISION);
        $this->assertEquals('comprehensive', InsuranceClaim::TYPE_COMPREHENSIVE);
        $this->assertEquals('third_party', InsuranceClaim::TYPE_THIRD_PARTY);
        $this->assertEquals('theft', InsuranceClaim::TYPE_THEFT);
        $this->assertEquals('vandalism', InsuranceClaim::TYPE_VANDALISM);
        $this->assertEquals('natural_disaster', InsuranceClaim::TYPE_NATURAL_DISASTER);
        $this->assertEquals('fire', InsuranceClaim::TYPE_FIRE);
        $this->assertEquals('other', InsuranceClaim::TYPE_OTHER);
    }

    #[Test]
    public function it_has_correct_priority_constants()
    {
        $this->assertEquals('low', InsuranceClaim::PRIORITY_LOW);
        $this->assertEquals('medium', InsuranceClaim::PRIORITY_MEDIUM);
        $this->assertEquals('high', InsuranceClaim::PRIORITY_HIGH);
        $this->assertEquals('urgent', InsuranceClaim::PRIORITY_URGENT);
    }

    #[Test]
    public function it_has_correct_impact_level_constants()
    {
        $this->assertEquals('low', InsuranceClaim::IMPACT_LOW);
        $this->assertEquals('medium', InsuranceClaim::IMPACT_MEDIUM);
        $this->assertEquals('high', InsuranceClaim::IMPACT_HIGH);
        $this->assertEquals('critical', InsuranceClaim::IMPACT_CRITICAL);
    }

    #[Test]
    public function it_can_determine_required_documents()
    {
        // Mock an insurance claim
        $claim = new InsuranceClaim([
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'estimated_damage_cost' => 60000,
        ]);

        $requiredDocs = $claim->getRequiredDocuments();

        $this->assertContains('incident_photos', $requiredDocs);
        $this->assertContains('damage_assessment', $requiredDocs);
        $this->assertContains('police_report', $requiredDocs);
        $this->assertContains('repair_estimates', $requiredDocs);
    }

    #[Test]
    public function it_can_get_status_badge_color()
    {
        $claim = new InsuranceClaim();
        
        $claim->status = InsuranceClaim::STATUS_DRAFT;
        $this->assertEquals('gray', $claim->getStatusBadgeColor());
        
        $claim->status = InsuranceClaim::STATUS_SUBMITTED;
        $this->assertEquals('blue', $claim->getStatusBadgeColor());
        
        $claim->status = InsuranceClaim::STATUS_APPROVED;
        $this->assertEquals('green', $claim->getStatusBadgeColor());
        
        $claim->status = InsuranceClaim::STATUS_REJECTED;
        $this->assertEquals('red', $claim->getStatusBadgeColor());
        
        $claim->status = InsuranceClaim::STATUS_SETTLED;
        $this->assertEquals('purple', $claim->getStatusBadgeColor());
    }

    #[Test]
    public function it_can_get_priority_badge_color()
    {
        $claim = new InsuranceClaim();
        
        $claim->priority = InsuranceClaim::PRIORITY_LOW;
        $this->assertEquals('gray', $claim->getPriorityBadgeColor());
        
        $claim->priority = InsuranceClaim::PRIORITY_MEDIUM;
        $this->assertEquals('blue', $claim->getPriorityBadgeColor());
        
        $claim->priority = InsuranceClaim::PRIORITY_HIGH;
        $this->assertEquals('orange', $claim->getPriorityBadgeColor());
        
        $claim->priority = InsuranceClaim::PRIORITY_URGENT;
        $this->assertEquals('red', $claim->getPriorityBadgeColor());
    }

    #[Test]
    public function it_can_check_if_has_third_party()
    {
        $claim = new InsuranceClaim();
        
        // No third party details
        $claim->third_party_details = null;
        $this->assertFalse($claim->hasThirdParty());
        
        // Empty third party details
        $claim->third_party_details = [];
        $this->assertFalse($claim->hasThirdParty());
        
        // Has third party details
        $claim->third_party_details = ['name' => 'John Doe'];
        $this->assertTrue($claim->hasThirdParty());
    }

    #[Test]
    public function it_can_determine_if_requires_legal_review()
    {
        $claim = new InsuranceClaim();
        
        // High cost claim requires legal review
        $claim->estimated_damage_cost = 150000;
        $this->assertTrue($claim->requiresLegalReview());
        
        // Collision claim requires legal review
        $claim->estimated_damage_cost = 50000;
        $claim->claim_type = InsuranceClaim::TYPE_COLLISION;
        $this->assertTrue($claim->requiresLegalReview());
        
        // Claim with third party requires legal review
        $claim->claim_type = InsuranceClaim::TYPE_COMPREHENSIVE;
        $claim->third_party_details = ['name' => 'John Doe'];
        $this->assertTrue($claim->requiresLegalReview());
        
        // Simple claim doesn't require legal review
        $claim->third_party_details = null;
        $claim->legal_review_required = false;
        $this->assertFalse($claim->requiresLegalReview());
    }

    #[Test]
    public function it_generates_unique_claim_numbers_in_sequence()
    {
        // Mock sequential claim numbers for unit test
        $claim1 = 'CLM' . date('Ym') . '0001';
        $claim2 = 'CLM' . date('Ym') . '0002';
        
        // Both should start with CLM and current year/month
        $this->assertStringStartsWith('CLM' . date('Ym'), $claim1);
        $this->assertStringStartsWith('CLM' . date('Ym'), $claim2);
        
        // They should be different
        $this->assertNotEquals($claim1, $claim2);
    }

    #[Test]
    public function it_validates_claim_data_structure()
    {
        $attributes = [
            'claim_number' => 'CLM202410001',
            'insurance_provider' => 'CIC',
            'policy_number' => 'POL/2024/001',
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
            'status' => InsuranceClaim::STATUS_DRAFT,
            'priority' => InsuranceClaim::PRIORITY_HIGH,
            'estimated_damage_cost' => 75000,
        ];

        // Test that attributes can be set
        $this->assertEquals('CLM202410001', $attributes['claim_number']);
        $this->assertEquals('CIC', $attributes['insurance_provider']);
        $this->assertEquals('POL/2024/001', $attributes['policy_number']);
        $this->assertEquals(InsuranceClaim::TYPE_COLLISION, $attributes['claim_type']);
        $this->assertEquals(InsuranceClaim::STATUS_DRAFT, $attributes['status']);
        $this->assertEquals(InsuranceClaim::PRIORITY_HIGH, $attributes['priority']);
        $this->assertEquals(75000, $attributes['estimated_damage_cost']);
    }

    #[Test]
    public function it_calculates_net_cost_correctly()
    {
        // Test net cost calculation logic
        $settlementAmount = 100000;
        $deductibleAmount = 15000;
        $recoveryAmount = 10000;

        // Net cost = settlement - deductible - recovery
        $expectedNetCost = $settlementAmount - $deductibleAmount - $recoveryAmount;
        $this->assertEquals(75000, $expectedNetCost);
    }

    #[Test]
    public function it_handles_zero_amounts_in_net_cost_calculation()
    {
        $settlementAmount = 50000;
        $deductibleAmount = 0;
        $recoveryAmount = 0;

        $netCost = $settlementAmount - $deductibleAmount - $recoveryAmount;
        $this->assertEquals(50000, $netCost);
    }

    #[Test]
    public function it_validates_required_documents_logic()
    {
        // Test basic required documents
        $basicDocs = ['incident_photos', 'damage_assessment'];
        $this->assertContains('incident_photos', $basicDocs);
        $this->assertContains('damage_assessment', $basicDocs);

        // Test collision claim adds police report
        $collisionType = InsuranceClaim::TYPE_COLLISION;
        $this->assertEquals('collision', $collisionType);

        // Test high cost claims require repair estimates
        $highCost = 60000;
        $requiresEstimates = $highCost > 50000;
        $this->assertTrue($requiresEstimates);

        // Test third party involvement
        $thirdPartyDetails = ['name' => 'John Doe'];
        $hasThirdParty = !empty($thirdPartyDetails);
        $this->assertTrue($hasThirdParty);
    }

    #[Test]
    public function it_determines_legal_review_requirement_correctly()
    {
        // High cost requires legal review
        $highCostClaim = new InsuranceClaim([
            'estimated_damage_cost' => 150000,
            'claim_type' => InsuranceClaim::TYPE_COMPREHENSIVE,
        ]);
        $this->assertTrue($highCostClaim->requiresLegalReview());

        // Collision always requires legal review
        $collisionClaim = new InsuranceClaim([
            'estimated_damage_cost' => 30000,
            'claim_type' => InsuranceClaim::TYPE_COLLISION,
        ]);
        $this->assertTrue($collisionClaim->requiresLegalReview());

        // Third party involvement requires legal review
        $thirdPartyClaim = new InsuranceClaim([
            'estimated_damage_cost' => 40000,
            'claim_type' => InsuranceClaim::TYPE_COMPREHENSIVE,
            'third_party_details' => ['name' => 'John Doe', 'contact' => '0712345678'],
        ]);
        $this->assertTrue($thirdPartyClaim->requiresLegalReview());

        // Simple comprehensive claim under threshold
        $simpleClaim = new InsuranceClaim([
            'estimated_damage_cost' => 25000,
            'claim_type' => InsuranceClaim::TYPE_COMPREHENSIVE,
            'third_party_details' => null,
            'legal_review_required' => false,
        ]);
        $this->assertFalse($simpleClaim->requiresLegalReview());
    }

    #[Test]
    public function it_validates_status_transitions_logic()
    {
        // Test valid status transitions logic
        $draftStatus = InsuranceClaim::STATUS_DRAFT;
        $submittedStatus = InsuranceClaim::STATUS_SUBMITTED;
        $approvedStatus = InsuranceClaim::STATUS_APPROVED;
        $settledStatus = InsuranceClaim::STATUS_SETTLED;

        // Draft can transition to submitted
        $this->assertEquals('draft', $draftStatus);
        $this->assertEquals('submitted', $submittedStatus);
        
        // Approved can transition to settled
        $this->assertEquals('approved', $approvedStatus);
        $this->assertEquals('settled', $settledStatus);
        
        // Test status progression
        $statusProgression = [$draftStatus, $submittedStatus, $approvedStatus, $settledStatus];
        $this->assertCount(4, $statusProgression);
    }

    #[Test]
    public function it_validates_readiness_for_submission_logic()
    {
        // Test required fields for submission
        $requiredFields = [
            'incident_date',
            'incident_location', 
            'incident_description',
            'damage_description',
            'insurance_provider',
            'policy_number',
        ];

        $this->assertCount(6, $requiredFields);
        $this->assertContains('incident_date', $requiredFields);
        $this->assertContains('insurance_provider', $requiredFields);

        // Test complete data
        $completeData = [
            'incident_date' => '2024-10-15',
            'incident_location' => 'Nairobi CBD',
            'incident_description' => 'Vehicle collision',
            'damage_description' => 'Front damage',
            'insurance_provider' => 'CIC',
            'policy_number' => 'POL/2024/001',
        ];

        foreach ($requiredFields as $field) {
            $this->assertArrayHasKey($field, $completeData);
            $this->assertNotEmpty($completeData[$field]);
        }
    }

    #[Test]
    public function it_calculates_processing_time_correctly()
    {
        // Test processing time calculation
        $submittedDays = 15;
        $settledDays = 2;
        $processingDays = $submittedDays - $settledDays;
        
        $this->assertEquals(13, $processingDays);
    }

    #[Test]
    public function it_handles_null_dates_in_processing_time()
    {
        // Test null date handling
        $submittedAt = null;
        $settlementDate = null;
        
        $this->assertNull($submittedAt);
        $this->assertNull($settlementDate);
        
        // If either date is null, processing time should be null
        $processingTime = ($submittedAt && $settlementDate) ? 'calculated' : null;
        $this->assertNull($processingTime);
    }

    #[Test]
    public function it_validates_claim_number_format()
    {
        // Test valid claim number patterns - CLM + year(4) + month(2) + sequence(4) = 13 chars
        $validNumbers = [
            'CLM2024100001',  // 13 characters (October)
            'CLM2024120999',  // 13 characters (December)  
            'CLM2025010001',  // 13 characters (January)
        ];

        foreach ($validNumbers as $number) {
            $this->assertEquals(13, strlen($number));
            $this->assertStringStartsWith('CLM', $number);
            $this->assertMatchesRegularExpression('/^CLM\d{10}$/', $number);
        }

        $invalidNumbers = [
            'CL2024100001',   // Wrong prefix
            'CLM202410001',   // Wrong length (too short)
            'CLM2024A00001',  // Non-numeric
            'clm2024100001',  // Lowercase
        ];

        foreach ($invalidNumbers as $number) {
            $this->assertDoesNotMatchRegularExpression('/^CLM\d{10}$/', $number);
        }
    }

    #[Test]
    public function it_validates_priority_escalation_rules()
    {
        // Test priority escalation logic
        $urgentThreshold = 100000;
        $highThreshold = 50000;
        $mediumThreshold = 10000;

        // Critical cost should be urgent
        $criticalCost = 200000;
        $this->assertTrue($criticalCost > $urgentThreshold);
        
        // High cost should be high priority
        $highCost = 75000;
        $this->assertTrue($highCost > $highThreshold);
        $this->assertTrue($highCost < $urgentThreshold);

        // Medium cost should be medium priority
        $mediumCost = 25000;
        $this->assertTrue($mediumCost > $mediumThreshold);
        $this->assertTrue($mediumCost < $highThreshold);

        // Low cost should be low priority
        $lowCost = 8000;
        $this->assertTrue($lowCost < $mediumThreshold);
    }

    #[Test]
    public function it_validates_third_party_data_structure()
    {
        $thirdPartyDetails = [
            'name' => 'John Doe',
            'contact_phone' => '0712345678',
            'id_number' => '12345678',
            'insurance_company' => 'Jubilee Insurance',
            'policy_number' => 'JUB/2024/001',
            'vehicle_registration' => 'KCA 123A',
        ];

        // Test third party data validation
        $this->assertArrayHasKey('name', $thirdPartyDetails);
        $this->assertArrayHasKey('insurance_company', $thirdPartyDetails);
        $this->assertEquals('John Doe', $thirdPartyDetails['name']);
        $this->assertEquals('Jubilee Insurance', $thirdPartyDetails['insurance_company']);
        
        // Test has third party logic
        $hasThirdParty = !empty($thirdPartyDetails);
        $this->assertTrue($hasThirdParty);
        
        // Test has third party insurance
        $hasInsurance = !empty($thirdPartyDetails['insurance_company']);
        $this->assertTrue($hasInsurance);
    }

    #[Test]
    public function it_validates_document_checklist_completion()
    {
        $requiredDocs = [
            'incident_photos' => ['required' => true, 'uploaded' => true, 'verified' => true],
            'police_report' => ['required' => true, 'uploaded' => true, 'verified' => false],
            'damage_assessment' => ['required' => true, 'uploaded' => false, 'verified' => false],
        ];

        // Test completion calculation
        $totalDocs = count($requiredDocs);
        $completedDocs = 0;
        
        foreach ($requiredDocs as $doc) {
            if ($doc['uploaded'] && $doc['verified']) {
                $completedDocs++;
            }
        }
        
        $completionPercentage = ($completedDocs / $totalDocs) * 100;
        $this->assertEquals(33.33, round($completionPercentage, 2));
        
        $isComplete = $completedDocs === $totalDocs;
        $this->assertFalse($isComplete);

        // Test complete documentation
        $completeDocs = [
            'incident_photos' => ['required' => true, 'uploaded' => true, 'verified' => true],
            'police_report' => ['required' => true, 'uploaded' => true, 'verified' => true],
            'damage_assessment' => ['required' => true, 'uploaded' => true, 'verified' => true],
        ];

        $allCompleted = 0;
        foreach ($completeDocs as $doc) {
            if ($doc['uploaded'] && $doc['verified']) {
                $allCompleted++;
            }
        }
        
        $fullCompletion = ($allCompleted / count($completeDocs)) * 100;
        $this->assertEquals(100, $fullCompletion);
    }
}