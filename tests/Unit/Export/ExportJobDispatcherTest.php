<?php

namespace Tests\Unit\Export;

use Tests\TestCase;
use App\Services\Export\ExportJobDispatcher;
use App\DataTransferObjects\Export\ExportRequest;
use App\Models\Export;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

class ExportJobDispatcherTest extends TestCase
{
    use RefreshDatabase;

    protected ExportJobDispatcher $dispatcher;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->dispatcher = new ExportJobDispatcher();
        $this->user = User::factory()->create();
        
        Queue::fake();
    }

    public function test_can_dispatch_export_job()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'performance',
            format: 'pdf'
        );

        $exportId = $this->dispatcher->dispatch($request);

        $this->assertEquals($request->id, $exportId);
        
        // Verify export record was created
        $export = Export::find($exportId);
        $this->assertNotNull($export);
        $this->assertEquals('pending', $export->status);
        $this->assertEquals($request->userId, $export->user_id);
        $this->assertEquals($request->reportType, $export->report_type);
        $this->assertEquals($request->format, $export->format);
    }

    public function test_can_dispatch_batch_jobs()
    {
        $requests = [
            new ExportRequest(
                userId: (string) $this->user->id,
                reportType: 'performance',
                format: 'pdf'
            ),
            new ExportRequest(
                userId: (string) $this->user->id,
                reportType: 'usage',
                format: 'excel'
            ),
        ];

        $exportIds = $this->dispatcher->dispatchBatch($requests);

        $this->assertCount(2, $exportIds);
        
        // Verify both export records were created
        foreach ($exportIds as $exportId) {
            $export = Export::find($exportId);
            $this->assertNotNull($export);
            $this->assertEquals('pending', $export->status);
        }
    }

    public function test_duplicate_detection()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'performance',
            format: 'pdf'
        );

        // Create existing export
        Export::create([
            'id' => 'existing-export',
            'user_id' => $request->userId,
            'report_type' => $request->reportType,
            'format' => $request->format,
            'status' => 'processing',
            'options' => [],
            'priority' => 5,
            'requested_at' => now(),
        ]);

        $isDuplicate = $this->dispatcher->isDuplicate($request);
        $this->assertTrue($isDuplicate);

        // Test with different user - should not be duplicate
        $differentUserRequest = new ExportRequest(
            userId: (string) User::factory()->create()->id,
            reportType: 'performance',
            format: 'pdf'
        );

        $isDuplicate = $this->dispatcher->isDuplicate($differentUserRequest);
        $this->assertFalse($isDuplicate);
    }

    public function test_can_cancel_export()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'performance',
            format: 'pdf'
        );

        // Create export record
        Export::create([
            'id' => $request->id,
            'user_id' => $request->userId,
            'report_type' => $request->reportType,
            'format' => $request->format,
            'status' => 'pending',
            'options' => [],
            'priority' => 5,
            'requested_at' => now(),
        ]);

        $result = $this->dispatcher->cancel($request->id);
        $this->assertTrue($result);

        // Verify export was cancelled
        $export = Export::find($request->id);
        $this->assertEquals('cancelled', $export->status);
        $this->assertEquals('Cancelled by user', $export->error_message);
    }

    public function test_priority_configuration()
    {
        $config = $this->dispatcher->getPriorityConfiguration();

        $this->assertArrayHasKey('high', $config);
        $this->assertArrayHasKey('default', $config);
        $this->assertArrayHasKey('low', $config);

        // Verify high priority configuration
        $this->assertEquals('exports-high', $config['high']['queue']);
        $this->assertEquals([1, 3], $config['high']['priority_range']);
        $this->assertEquals(0, $config['high']['delay']);

        // Verify low priority configuration
        $this->assertEquals('exports-low', $config['low']['queue']);
        $this->assertEquals([7, 10], $config['low']['priority_range']);
        $this->assertEquals(30, $config['low']['delay']);
    }
}