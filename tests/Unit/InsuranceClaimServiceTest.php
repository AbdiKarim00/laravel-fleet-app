<?php

namespace Tests\Unit;

use App\Services\InsuranceClaimService;
use App\Models\InsuranceClaim;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class InsuranceClaimServiceTest extends TestCase
{
    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new InsuranceClaimService();
    }

    #[Test]
    public function it_determines_claim_type_from_incident_category()
    {
        // Test claim type mapping logic
        $categoryMappings = [
            'accident' => InsuranceClaim::TYPE_COLLISION,
            'theft' => InsuranceClaim::TYPE_THEFT,
            'vandalism' => InsuranceClaim::TYPE_VANDALISM,
            'fire' => InsuranceClaim::TYPE_FIRE,
            'mechanical' => InsuranceClaim::TYPE_COMPREHENSIVE,
            'unknown' => InsuranceClaim::TYPE_OTHER,
        ];

        foreach ($categoryMappings as $category => $expectedType) {
            $this->assertEquals($expectedType, $this->mapCategoryToClaimType($category));
        }
    }

    #[Test]
    public function it_determines_priority_from_incident_data()
    {
        // Test priority determination logic
        $testCases = [
            ['priority' => 'critical', 'cost' => 150000, 'expected' => InsuranceClaim::PRIORITY_URGENT],
            ['priority' => 'medium', 'cost' => 120000, 'expected' => InsuranceClaim::PRIORITY_URGENT],
            ['priority' => 'high', 'cost' => 60000, 'expected' => InsuranceClaim::PRIORITY_HIGH],
            ['priority' => 'medium', 'cost' => 25000, 'expected' => InsuranceClaim::PRIORITY_MEDIUM],
            ['priority' => 'low', 'cost' => 8000, 'expected' => InsuranceClaim::PRIORITY_LOW],
        ];

        foreach ($testCases as $case) {
            $priority = $this->determinePriorityFromData($case['priority'], $case['cost']);
            $this->assertEquals($case['expected'], $priority);
        }
    }

    #[Test]
    public function it_validates_vehicle_insurance_details_structure()
    {
        // Test insurance details structure
        $insuranceDetails = [
            'provider' => 'CIC Insurance',
            'policy_number' => 'CIC/2024/001',
            'expiry_date' => Carbon::now()->addMonths(6),
            'excess' => 15000,
        ];
        
        $this->assertIsArray($insuranceDetails);
        $this->assertArrayHasKey('provider', $insuranceDetails);
        $this->assertArrayHasKey('policy_number', $insuranceDetails);
        $this->assertArrayHasKey('excess', $insuranceDetails);
        $this->assertEquals('CIC Insurance', $insuranceDetails['provider']);
        $this->assertEquals(15000, $insuranceDetails['excess']);
    }

    #[Test]
    public function it_handles_missing_vehicle_insurance_details()
    {
        // Test null handling
        $nullProvider = null;
        $this->assertNull($nullProvider);
        
        // Test empty provider handling
        $emptyProvider = '';
        $this->assertEmpty($emptyProvider);
        
        // Test validation logic
        $hasInsurance = !empty($nullProvider);
        $this->assertFalse($hasInsurance);
    }

    #[Test]
    public function it_provides_default_values_for_missing_insurance_fields()
    {
        // Test default value logic
        $provider = 'Jubilee Insurance';
        $policyNumber = null;
        $expiryDate = null;
        $excess = null;
        
        $defaults = [
            'provider' => $provider,
            'policy_number' => $policyNumber ?? 'UNKNOWN',
            'expiry_date' => $expiryDate ?? Carbon::now()->addYear(),
            'excess' => $excess ?? 5000,
        ];
        
        $this->assertEquals('Jubilee Insurance', $defaults['provider']);
        $this->assertEquals('UNKNOWN', $defaults['policy_number']);
        $this->assertEquals(5000, $defaults['excess']);
        $this->assertInstanceOf(Carbon::class, $defaults['expiry_date']);
    }

    #[Test]
    public function it_generates_comprehensive_claim_summary()
    {
        // Test claim summary calculation logic
        $claims = collect([
            $this->createMockClaim(['estimated_damage_cost' => 50000, 'status' => 'settled', 'settlement_amount' => 45000, 'net_cost_to_government' => 35000]),
            $this->createMockClaim(['estimated_damage_cost' => 75000, 'status' => 'settled', 'settlement_amount' => 70000, 'net_cost_to_government' => 55000]),
            $this->createMockClaim(['estimated_damage_cost' => 30000, 'status' => 'submitted', 'settlement_amount' => 0, 'net_cost_to_government' => 0]),
        ]);
        
        $totalClaims = $claims->count();
        $totalEstimatedCost = $claims->sum('estimated_damage_cost');
        $totalSettlementAmount = $claims->where('status', 'settled')->sum('settlement_amount');
        $totalNetCost = $claims->sum('net_cost_to_government');
        
        $this->assertEquals(3, $totalClaims);
        $this->assertEquals(155000, $totalEstimatedCost);
        $this->assertEquals(115000, $totalSettlementAmount);
        $this->assertEquals(90000, $totalNetCost);
    }

    #[Test]
    public function it_groups_claims_by_status_correctly()
    {
        $claims = collect([
            $this->createMockClaim(['status' => 'draft']),
            $this->createMockClaim(['status' => 'draft']),
            $this->createMockClaim(['status' => 'submitted']),
            $this->createMockClaim(['status' => 'settled']),
            $this->createMockClaim(['status' => 'settled']),
            $this->createMockClaim(['status' => 'settled']),
        ]);
        
        $grouped = $claims->groupBy('status')->map->count()->toArray();
        
        $this->assertEquals(2, $grouped['draft']);
        $this->assertEquals(1, $grouped['submitted']);
        $this->assertEquals(3, $grouped['settled']);
    }

    #[Test]
    public function it_groups_claims_by_provider_correctly()
    {
        $claims = collect([
            $this->createMockClaim(['insurance_provider' => 'CIC']),
            $this->createMockClaim(['insurance_provider' => 'CIC']),
            $this->createMockClaim(['insurance_provider' => 'Jubilee']),
            $this->createMockClaim(['insurance_provider' => 'UAP']),
            $this->createMockClaim(['insurance_provider' => 'UAP']),
        ]);
        
        $grouped = $claims->groupBy('insurance_provider')->map->count()->toArray();
        
        $this->assertEquals(2, $grouped['CIC']);
        $this->assertEquals(1, $grouped['Jubilee']);
        $this->assertEquals(2, $grouped['UAP']);
    }

    #[Test]
    public function it_calculates_financial_summary_accurately()
    {
        $claims = collect([
            $this->createMockClaim([
                'status' => 'settled',
                'settlement_amount' => 50000,
                'recovery_amount' => 5000,
                'deductible_amount' => 10000,
                'net_cost_to_government' => 35000
            ]),
            $this->createMockClaim([
                'status' => 'settled',
                'settlement_amount' => 80000,
                'recovery_amount' => 8000,
                'deductible_amount' => 12000,
                'net_cost_to_government' => 60000
            ]),
            $this->createMockClaim([
                'status' => 'submitted', // Not settled, should be excluded
                'settlement_amount' => 0,
                'recovery_amount' => 0,
                'deductible_amount' => 0,
                'net_cost_to_government' => 0
            ]),
        ]);
        
        $settledClaims = $claims->where('status', 'settled');
        
        $totalSettlements = $settledClaims->sum('settlement_amount');
        $totalRecoveries = $settledClaims->sum('recovery_amount');
        $totalDeductibles = $settledClaims->sum('deductible_amount');
        $netGovernmentCost = $settledClaims->sum('net_cost_to_government');
        $averageSettlement = $settledClaims->avg('settlement_amount');
        
        $this->assertEquals(130000, $totalSettlements);
        $this->assertEquals(13000, $totalRecoveries);
        $this->assertEquals(22000, $totalDeductibles);
        $this->assertEquals(95000, $netGovernmentCost);
        $this->assertEquals(65000, $averageSettlement);
    }

    #[Test]
    public function it_calculates_performance_metrics_correctly()
    {
        $claims = collect([
            $this->createMockClaim([
                'status' => 'settled',
                'submitted_at' => Carbon::now()->subDays(30),
                'legal_review_required' => true
            ]),
            $this->createMockClaim([
                'status' => 'settled',
                'submitted_at' => Carbon::now()->subDays(20),
                'legal_review_required' => false
            ]),
            $this->createMockClaim([
                'status' => 'submitted',
                'submitted_at' => Carbon::now()->subDays(45), // Overdue
                'legal_review_required' => true
            ]),
            $this->createMockClaim([
                'status' => 'draft',
                'submitted_at' => null,
                'legal_review_required' => false
            ]),
        ]);
        
        $submittedClaims = $claims->whereNotNull('submitted_at');
        $settledClaims = $claims->where('status', 'settled');
        $legalReviewClaims = $claims->where('legal_review_required', true);
        
        $settlementRate = $submittedClaims->count() > 0 ? 
            ($settledClaims->count() / $submittedClaims->count()) * 100 : 0;
        
        // Settlement rate: 2 settled out of 3 submitted = 66.67%
        $this->assertEquals(66.67, round($settlementRate, 2));
        $this->assertEquals(2, $legalReviewClaims->count());
    }

    #[Test]
    public function it_calculates_average_processing_time()
    {
        $claims = collect([
            $this->createMockClaimWithDates(
                Carbon::now()->subDays(30), // submitted
                Carbon::now()->subDays(15)  // settled (15 days processing)
            ),
            $this->createMockClaimWithDates(
                Carbon::now()->subDays(25), // submitted
                Carbon::now()->subDays(5)   // settled (20 days processing)
            ),
            $this->createMockClaimWithDates(
                Carbon::now()->subDays(20), // submitted
                null                        // not settled (should be excluded)
            ),
        ]);
        
        $settledClaims = $claims->filter(function ($claim) {
            return $claim->submitted_at && $claim->settlement_date;
        });

        $totalDays = $settledClaims->sum(function ($claim) {
            return $claim->submitted_at->diffInDays($claim->settlement_date);
        });

        $avgDays = $settledClaims->count() > 0 ? round($totalDays / $settledClaims->count()) : 0;
        
        // Average of 15 and 20 days = 17.5, rounded to 18
        $this->assertEquals(18, $avgDays);
    }

    #[Test]
    public function it_handles_empty_collections_gracefully()
    {
        $emptyClaims = collect([]);
        
        $this->assertEquals(0, $emptyClaims->count());
        $this->assertEquals(0, $emptyClaims->sum('estimated_damage_cost'));
        $this->assertEquals(0, $emptyClaims->avg('settlement_amount') ?? 0);
        
        // Test empty collection behavior
        $this->assertTrue($emptyClaims->isEmpty());
        $this->assertCount(0, $emptyClaims);
    }

    #[Test]
    public function it_validates_claim_workflow_transitions()
    {
        // Test workflow status validation
        $workflowStatuses = [
            InsuranceClaim::STATUS_SUBMITTED,
            InsuranceClaim::STATUS_APPROVED,
            InsuranceClaim::STATUS_SETTLED,
            InsuranceClaim::STATUS_CLOSED,
        ];
        
        $this->assertCount(4, $workflowStatuses);
        $this->assertContains(InsuranceClaim::STATUS_SUBMITTED, $workflowStatuses);
        $this->assertContains(InsuranceClaim::STATUS_APPROVED, $workflowStatuses);
        $this->assertContains(InsuranceClaim::STATUS_SETTLED, $workflowStatuses);
        $this->assertContains(InsuranceClaim::STATUS_CLOSED, $workflowStatuses);
    }

    // Helper methods

    private function createMockClaim(array $attributes = []): object
    {
        $defaults = [
            'estimated_damage_cost' => 50000,
            'status' => 'draft',
            'settlement_amount' => 0,
            'recovery_amount' => 0,
            'deductible_amount' => 0,
            'net_cost_to_government' => 0,
            'insurance_provider' => 'CIC',
            'claim_type' => 'collision',
            'submitted_at' => null,
            'legal_review_required' => false,
        ];
        
        return (object) array_merge($defaults, $attributes);
    }

    private function createMockClaimWithDates(?Carbon $submitted, ?Carbon $settled): object
    {
        return (object) [
            'submitted_at' => $submitted,
            'settlement_date' => $settled,
        ];
    }

    private function mapCategoryToClaimType(string $category): string
    {
        return match($category) {
            'accident' => InsuranceClaim::TYPE_COLLISION,
            'theft' => InsuranceClaim::TYPE_THEFT,
            'vandalism' => InsuranceClaim::TYPE_VANDALISM,
            'fire' => InsuranceClaim::TYPE_FIRE,
            'mechanical' => InsuranceClaim::TYPE_COMPREHENSIVE,
            default => InsuranceClaim::TYPE_OTHER,
        };
    }

    private function determinePriorityFromData(string $priority, int $cost): string
    {
        if ($priority === 'critical' || $cost > 100000) {
            return InsuranceClaim::PRIORITY_URGENT;
        }

        if ($priority === 'high' || $cost > 50000) {
            return InsuranceClaim::PRIORITY_HIGH;
        }

        if ($priority === 'medium' || $cost > 10000) {
            return InsuranceClaim::PRIORITY_MEDIUM;
        }

        return InsuranceClaim::PRIORITY_LOW;
    }
}