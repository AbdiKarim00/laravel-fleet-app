<?php

namespace Tests\Unit\Export;

use Tests\TestCase;
use App\Services\Export\ProgressTracker;
use App\DataTransferObjects\Export\ExportResult;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Event;
use Carbon\Carbon;

class ProgressTrackerTest extends TestCase
{
    protected ProgressTracker $progressTracker;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->progressTracker = new ProgressTracker();
        
        // Mock Redis for testing
        Redis::shouldReceive('setex')->andReturn(true);
        Redis::shouldReceive('get')->andReturn(null);
        Redis::shouldReceive('del')->andReturn(1);
        Redis::shouldReceive('keys')->andReturn([]);
        
        Event::fake();
    }

    public function test_can_start_progress_tracking()
    {
        $exportId = 'test-export-123';
        $metadata = ['user_id' => '456', 'report_type' => 'performance'];

        Redis::shouldReceive('setex')
            ->once()
            ->with(
                'export_progress:' . $exportId,
                86400,
                \Mockery::type('string')
            );

        $this->progressTracker->start($exportId, $metadata);

        Event::assertDispatched('export.progress.updated');
    }

    public function test_can_update_progress()
    {
        $exportId = 'test-export-123';
        
        // Mock existing progress data
        $existingData = [
            'export_id' => $exportId,
            'stage' => 'queued',
            'percentage' => 0,
            'message' => 'Export queued',
            'statistics' => [],
            'started_at' => now()->toISOString(),
        ];

        Redis::shouldReceive('get')
            ->with('export_progress:' . $exportId)
            ->andReturn(json_encode($existingData));

        Redis::shouldReceive('setex')
            ->once()
            ->with(
                'export_progress:' . $exportId,
                86400,
                \Mockery::type('string')
            );

        $this->progressTracker->update($exportId, 50, 'Processing data...', ['records' => 100]);

        Event::assertDispatched('export.progress.updated');
    }

    public function test_can_complete_export()
    {
        $exportId = 'test-export-123';
        
        $result = ExportResult::success(
            id: $exportId,
            filePath: '/path/to/file.pdf',
            downloadUrl: 'https://example.com/file.pdf',
            fileSize: 1024,
            recordCount: 100
        );

        Redis::shouldReceive('get')
            ->with('export_progress:' . $exportId)
            ->andReturn(json_encode(['statistics' => []]));

        Redis::shouldReceive('setex')
            ->once()
            ->with(
                'export_progress:' . $exportId,
                86400,
                \Mockery::type('string')
            );

        $this->progressTracker->complete($exportId, $result);

        Event::assertDispatched('export.progress.updated');
    }

    public function test_can_fail_export()
    {
        $exportId = 'test-export-123';
        $error = 'Database connection failed';
        $context = ['retry_count' => 2];

        Redis::shouldReceive('get')
            ->with('export_progress:' . $exportId)
            ->andReturn(json_encode(['percentage' => 25, 'statistics' => []]));

        Redis::shouldReceive('setex')
            ->once()
            ->with(
                'export_progress:' . $exportId,
                86400,
                \Mockery::type('string')
            );

        $this->progressTracker->fail($exportId, $error, $context);

        Event::assertDispatched('export.progress.updated');
    }

    public function test_can_cancel_export()
    {
        $exportId = 'test-export-123';

        Redis::shouldReceive('get')
            ->with('export_progress:' . $exportId)
            ->andReturn(json_encode(['percentage' => 30]));

        Redis::shouldReceive('setex')
            ->once()
            ->with(
                'export_progress:' . $exportId,
                86400,
                \Mockery::type('string')
            );

        $this->progressTracker->cancel($exportId);

        Event::assertDispatched('export.progress.updated');
    }

    public function test_can_get_progress_status()
    {
        $exportId = 'test-export-123';
        
        $progressData = [
            'export_id' => $exportId,
            'stage' => 'processing',
            'percentage' => 75,
            'message' => 'Processing data...',
            'estimated_completion' => now()->addMinutes(5)->toISOString(),
            'statistics' => ['records_processed' => 750],
        ];

        Redis::shouldReceive('get')
            ->with('export_progress:' . $exportId)
            ->andReturn(json_encode($progressData));

        $status = $this->progressTracker->getStatus($exportId);

        $this->assertNotNull($status);
        $this->assertEquals($exportId, $status->exportId);
        $this->assertEquals('processing', $status->stage);
        $this->assertEquals(75, $status->percentage);
        $this->assertEquals('Processing data...', $status->message);
        $this->assertEquals(['records_processed' => 750], $status->statistics);
    }

    public function test_returns_null_for_non_existent_progress()
    {
        $exportId = 'non-existent-export';

        Redis::shouldReceive('get')
            ->with('export_progress:' . $exportId)
            ->andReturn(null);

        $status = $this->progressTracker->getStatus($exportId);

        $this->assertNull($status);
    }

    public function test_can_subscribe_to_progress_updates()
    {
        $exportId = 'test-export-123';
        $callbackCalled = false;
        
        $callback = function ($data) use (&$callbackCalled) {
            $callbackCalled = true;
        };

        $this->progressTracker->subscribe($exportId, $callback);

        // Mock existing data for update
        Redis::shouldReceive('get')
            ->with('export_progress:' . $exportId)
            ->andReturn(json_encode(['statistics' => []]));

        Redis::shouldReceive('setex')->once();

        $this->progressTracker->update($exportId, 50, 'Test update');

        $this->assertTrue($callbackCalled);
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}