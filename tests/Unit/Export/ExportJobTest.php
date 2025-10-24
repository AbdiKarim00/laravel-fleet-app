<?php

namespace Tests\Unit\Export;

use Tests\TestCase;
use App\Jobs\ExportJob;
use App\DataTransferObjects\Export\ExportRequest;
use App\DataTransferObjects\Export\ExportResult;
use App\Contracts\Export\ExportEngineInterface;
use App\Contracts\Export\ProgressTrackerInterface;
use App\Models\Export;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class ExportJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test user
        $this->user = User::factory()->create();
    }

    public function test_job_can_be_created()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'performance',
            format: 'pdf'
        );

        $job = new ExportJob($request);

        $this->assertInstanceOf(ExportJob::class, $job);
        $this->assertEquals(3, $job->tries);
        $this->assertEquals(3600, $job->timeout);
    }

    public function test_queue_determination_based_on_priority()
    {
        // High priority request
        $highPriorityRequest = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'test',
            format: 'pdf',
            priority: 2
        );
        
        $job = new ExportJob($highPriorityRequest);
        $this->assertEquals('exports-high', $job->queue);

        // Low priority request
        $lowPriorityRequest = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'test',
            format: 'pdf',
            priority: 8
        );
        
        $job = new ExportJob($lowPriorityRequest);
        $this->assertEquals('exports-low', $job->queue);
    }

    public function test_successful_job_execution()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'test',
            format: 'pdf'
        );

        // Create export record
        Export::create([
            'id' => $request->id,
            'user_id' => $request->userId,
            'report_type' => $request->reportType,
            'format' => $request->format,
            'status' => 'pending',
            'options' => $request->options,
            'priority' => $request->priority,
            'requested_at' => $request->requestedAt,
        ]);

        // Mock dependencies
        $exportEngine = Mockery::mock(ExportEngineInterface::class);
        $progressTracker = Mockery::mock(ProgressTrackerInterface::class);

        $successResult = ExportResult::success(
            id: $request->id,
            filePath: '/path/to/file.pdf',
            downloadUrl: 'https://example.com/file.pdf',
            fileSize: 1024,
            recordCount: 100
        );

        $exportEngine->shouldReceive('export')
            ->with(Mockery::type(ExportRequest::class))
            ->once()
            ->andReturn($successResult);

        $progressTracker->shouldReceive('start')
            ->with($request->id, Mockery::type('array'))
            ->once();

        $progressTracker->shouldReceive('complete')
            ->with($request->id, Mockery::type(ExportResult::class))
            ->once();

        // Execute job
        $job = new ExportJob($request);
        $job->handle($exportEngine, $progressTracker);

        // Verify export record was updated
        $export = Export::find($request->id);
        $this->assertNotNull($export);
        $this->assertEquals('completed', $export->status);
        $this->assertEquals('/path/to/file.pdf', $export->file_path);
        $this->assertEquals('https://example.com/file.pdf', $export->download_url);
        $this->assertEquals(1024, $export->file_size);
        $this->assertEquals(100, $export->record_count);
    }

    public function test_job_failure_handling()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'test',
            format: 'pdf'
        );

        // Create export record
        Export::create([
            'id' => $request->id,
            'user_id' => $request->userId,
            'report_type' => $request->reportType,
            'format' => $request->format,
            'status' => 'pending',
            'options' => $request->options,
            'priority' => $request->priority,
            'requested_at' => $request->requestedAt,
        ]);

        // Mock dependencies
        $exportEngine = Mockery::mock(ExportEngineInterface::class);
        $progressTracker = Mockery::mock(ProgressTrackerInterface::class);

        $exportEngine->shouldReceive('export')
            ->with(Mockery::type(ExportRequest::class))
            ->once()
            ->andThrow(new \Exception('Test failure'));

        $progressTracker->shouldReceive('start')
            ->with($request->id, Mockery::type('array'))
            ->once();

        $progressTracker->shouldReceive('update')
            ->with($request->id, 0, Mockery::type('string'), Mockery::type('array'))
            ->once();

        // Execute job and expect exception
        $job = new ExportJob($request);
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Test failure');
        
        $job->handle($exportEngine, $progressTracker);
    }

    public function test_backoff_strategy()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'test',
            format: 'pdf'
        );

        $job = new ExportJob($request);
        $backoffTimes = $job->backoff();

        $this->assertEquals([60, 300, 900], $backoffTimes);
    }

    public function test_unique_id_generation()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'test',
            format: 'pdf'
        );

        $job = new ExportJob($request);
        $uniqueId = $job->uniqueId();

        $this->assertEquals($request->id, $uniqueId);
    }

    public function test_job_tags()
    {
        $request = new ExportRequest(
            userId: (string) $this->user->id,
            reportType: 'performance',
            format: 'pdf',
            priority: 3
        );

        $job = new ExportJob($request);
        $tags = $job->tags();

        $expectedTags = [
            'export',
            'user:' . $request->userId,
            'type:performance',
            'format:pdf',
            'priority:3',
        ];

        $this->assertEquals($expectedTags, $tags);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}