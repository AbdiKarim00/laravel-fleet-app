<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;
use App\Services\WorkOrderStatusWorkflow;
use Illuminate\Validation\ValidationException;

class WorkOrderStatusWorkflowTest extends TestCase
{
    protected WorkOrderStatusWorkflow $workflow;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workflow = new WorkOrderStatusWorkflow();
    }

    /** @test */
    public function it_has_correct_transition_rules()
    {
        // Test that the workflow has the expected transition structure
        $reflection = new \ReflectionClass($this->workflow);
        $transitionsProperty = $reflection->getProperty('transitions');
        $transitionsProperty->setAccessible(true);
        $transitions = $transitionsProperty->getValue($this->workflow);
        
        // Test assigned status transitions
        $this->assertArrayHasKey('assigned', $transitions);
        $this->assertEquals(['in_progress', 'cancelled'], $transitions['assigned']['allowed']);
        
        // Test in_progress status transitions
        $this->assertArrayHasKey('in_progress', $transitions);
        $this->assertEquals(['completed', 'on_hold', 'cancelled'], $transitions['in_progress']['allowed']);
        
        // Test completed status (terminal)
        $this->assertArrayHasKey('completed', $transitions);
        $this->assertEquals([], $transitions['completed']['allowed']);
    }

    /** @test */
    public function it_has_correct_business_rules()
    {
        $rules = $this->workflow->getBusinessRules();
        
        $this->assertArrayHasKey('completion_requires_documents', $rules);
        $this->assertArrayHasKey('completion_requires_quality_rating', $rules);
        $this->assertArrayHasKey('overdue_requires_explanation', $rules);
        $this->assertArrayHasKey('cancellation_requires_approval', $rules);
        $this->assertArrayHasKey('hold_max_duration_days', $rules);
        
        $this->assertTrue($rules['completion_requires_documents']);
        $this->assertTrue($rules['completion_requires_quality_rating']);
        $this->assertEquals(30, $rules['hold_max_duration_days']);
    }

    /** @test */
    public function it_can_update_business_rules()
    {
        $originalRules = $this->workflow->getBusinessRules();
        
        $this->workflow->updateBusinessRules([
            'completion_requires_documents' => false,
            'hold_max_duration_days' => 60
        ]);
        
        $updatedRules = $this->workflow->getBusinessRules();
        
        $this->assertFalse($updatedRules['completion_requires_documents']);
        $this->assertEquals(60, $updatedRules['hold_max_duration_days']);
        
        // Other rules should remain unchanged
        $this->assertEquals(
            $originalRules['completion_requires_quality_rating'], 
            $updatedRules['completion_requires_quality_rating']
        );
    }


}