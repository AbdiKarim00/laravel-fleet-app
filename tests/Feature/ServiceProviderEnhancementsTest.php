<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderDocument;
use App\Models\ServiceProviderWorkOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceProviderEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_provider_document_enhanced_fields(): void
    {
        $user = User::factory()->create();
        $serviceProvider = ServiceProvider::factory()->create(['created_by' => $user->id]);
        
        $document = ServiceProviderDocument::create([
            'service_provider_id' => $serviceProvider->id,
            'document_category' => 'certification',
            'document_name' => 'Test Certificate',
            'file_path' => 'documents/test.pdf',
            'file_name' => 'test.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'original_filename' => 'original_test.pdf',
            'storage_path' => 'storage/documents/test.pdf',
            'description' => 'Test document',
            'is_verified' => false,
            'expiry_date' => now()->addDays(30),
            'metadata' => ['test' => 'value'],
            'uploaded_by' => $user->id,
        ]);

        $this->assertDatabaseHas('service_provider_documents', [
            'id' => $document->id,
            'document_category' => 'certification',
            'is_verified' => false,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        $this->assertTrue($document->isExpiringSoon());
        $this->assertFalse($document->isExpired());
        $this->assertEquals('Certification', $document->document_category_label);
    }

    public function test_service_provider_work_order_status_transitions(): void
    {
        $user = User::factory()->create();
        $serviceProvider = ServiceProvider::factory()->create(['created_by' => $user->id]);
        $vehicle = Vehicle::factory()->create();
        
        $workOrder = ServiceProviderWorkOrder::create([
            'work_order_number' => 'WO-2025-0001',
            'service_provider_id' => $serviceProvider->id,
            'vehicle_id' => $vehicle->id,
            'work_description' => 'Test maintenance',
            'assigned_date' => now(),
            'expected_completion_date' => now()->addDays(5),
            'status' => 'assigned',
            'estimated_cost' => 100.00,
            'assigned_by' => $user->id,
        ]);

        // Test status transitions
        $this->assertTrue($workOrder->canTransitionTo('in_progress'));
        $this->assertTrue($workOrder->canTransitionTo('cancelled'));
        $this->assertFalse($workOrder->canTransitionTo('completed'));
        $this->assertFalse($workOrder->canTransitionTo('on_hold'));

        // Test status update with history
        $result = $workOrder->updateStatus('in_progress', $user);
        $this->assertTrue($result);
        
        $workOrder->refresh();
        $this->assertEquals('in_progress', $workOrder->status);
        $this->assertNotNull($workOrder->status_history);
        $this->assertCount(1, $workOrder->status_history);
        
        $statusChange = $workOrder->status_history[0];
        $this->assertEquals('assigned', $statusChange['from']);
        $this->assertEquals('in_progress', $statusChange['to']);
        $this->assertEquals($user->id, $statusChange['user_id']);
    }

    public function test_audit_log_enhanced_tracking(): void
    {
        $user = User::factory()->create();
        $serviceProvider = ServiceProvider::factory()->create(['created_by' => $user->id]);

        // Test audit log creation
        $auditLog = AuditLog::logCreated($serviceProvider, $user->id);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $auditLog->id,
            'user_id' => $user->id,
            'auditable_type' => ServiceProvider::class,
            'auditable_id' => $serviceProvider->id,
            'event' => 'created',
        ]);

        $this->assertEquals('Created', $auditLog->event_label);
        $this->assertEquals($serviceProvider->id, $auditLog->auditable_id);
        $this->assertEquals(ServiceProvider::class, $auditLog->auditable_type);
    }

    public function test_work_order_quality_rating_system(): void
    {
        $user = User::factory()->create();
        $serviceProvider = ServiceProvider::factory()->create(['created_by' => $user->id]);
        $vehicle = Vehicle::factory()->create();
        
        $workOrder = ServiceProviderWorkOrder::create([
            'work_order_number' => 'WO-2025-0002',
            'service_provider_id' => $serviceProvider->id,
            'vehicle_id' => $vehicle->id,
            'work_description' => 'Test maintenance',
            'assigned_date' => now(),
            'expected_completion_date' => now()->addDays(5),
            'status' => 'completed',
            'estimated_cost' => 100.00,
            'actual_cost' => 95.00,
            'quality_rating' => 4,
            'assigned_by' => $user->id,
            'completed_by' => $user->id,
            'completed_at' => now(),
        ]);

        $this->assertEquals('Good', $workOrder->quality_rating_label);
        $this->assertEquals(-5.00, $workOrder->cost_variance);
        $this->assertEquals(-5.0, $workOrder->cost_variance_percentage);
    }
}
