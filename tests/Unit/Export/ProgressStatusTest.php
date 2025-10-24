<?php

namespace Tests\Unit\Export;

use Tests\TestCase;
use App\DataTransferObjects\Export\ProgressStatus;
use Carbon\Carbon;

class ProgressStatusTest extends TestCase
{
    public function test_can_create_progress_status()
    {
        $estimatedCompletion = Carbon::now()->addMinutes(5);
        $statistics = ['records_processed' => 100];

        $status = new ProgressStatus(
            exportId: 'export-123',
            stage: 'processing',
            percentage: 45,
            message: 'Processing data...',
            estimatedCompletion: $estimatedCompletion,
            statistics: $statistics
        );

        $this->assertEquals('export-123', $status->exportId);
        $this->assertEquals('processing', $status->stage);
        $this->assertEquals(45, $status->percentage);
        $this->assertEquals('Processing data...', $status->message);
        $this->assertEquals($estimatedCompletion, $status->estimatedCompletion);
        $this->assertEquals($statistics, $status->statistics);
        $this->assertInstanceOf(Carbon::class, $status->lastUpdated);
    }

    public function test_percentage_is_clamped_to_valid_range()
    {
        $lowPercentage = new ProgressStatus('test', 'stage', -10, 'message');
        $this->assertEquals(0, $lowPercentage->percentage);

        $highPercentage = new ProgressStatus('test', 'stage', 150, 'message');
        $this->assertEquals(100, $highPercentage->percentage);
    }

    public function test_can_create_from_array()
    {
        $data = [
            'export_id' => 'export-456',
            'stage' => 'generating',
            'percentage' => 75,
            'message' => 'Generating file...',
            'estimated_completion' => '2024-01-01T12:00:00Z',
            'statistics' => ['files_created' => 1],
        ];

        $status = ProgressStatus::fromArray($data);

        $this->assertEquals('export-456', $status->exportId);
        $this->assertEquals('generating', $status->stage);
        $this->assertEquals(75, $status->percentage);
        $this->assertEquals('Generating file...', $status->message);
        $this->assertInstanceOf(Carbon::class, $status->estimatedCompletion);
        $this->assertEquals(['files_created' => 1], $status->statistics);
    }

    public function test_status_detection_methods()
    {
        $completedStatus = new ProgressStatus('test', 'completed', 100, 'Done');
        $this->assertTrue($completedStatus->isCompleted());
        $this->assertFalse($completedStatus->hasFailed());
        $this->assertFalse($completedStatus->isInProgress());

        $failedStatus = new ProgressStatus('test', 'failed', 50, 'Error occurred');
        $this->assertFalse($failedStatus->isCompleted());
        $this->assertTrue($failedStatus->hasFailed());
        $this->assertFalse($failedStatus->isInProgress());

        $inProgressStatus = new ProgressStatus('test', 'processing', 50, 'Working...');
        $this->assertFalse($inProgressStatus->isCompleted());
        $this->assertFalse($inProgressStatus->hasFailed());
        $this->assertTrue($inProgressStatus->isInProgress());

        $cancelledStatus = new ProgressStatus('test', 'cancelled', 30, 'Cancelled');
        $this->assertFalse($cancelledStatus->isCompleted());
        $this->assertFalse($cancelledStatus->hasFailed());
        $this->assertFalse($cancelledStatus->isInProgress());
    }

    public function test_stage_display_names()
    {
        $testCases = [
            'queued' => 'Queued',
            'preparing' => 'Preparing Data',
            'extracting' => 'Extracting Data',
            'processing' => 'Processing Data',
            'generating' => 'Generating File',
            'applying_branding' => 'Applying Branding',
            'finalizing' => 'Finalizing',
            'completed' => 'Completed',
            'failed' => 'Failed',
            'custom_stage' => 'Custom_stage',
        ];

        foreach ($testCases as $stage => $expected) {
            $status = new ProgressStatus('test', $stage, 50, 'message');
            $this->assertEquals($expected, $status->getStageDisplayName());
        }
    }

    public function test_progress_colors()
    {
        $failedStatus = new ProgressStatus('test', 'failed', 50, 'Failed');
        $this->assertEquals('red', $failedStatus->getProgressColor());

        $completedStatus = new ProgressStatus('test', 'completed', 100, 'Done');
        $this->assertEquals('green', $completedStatus->getProgressColor());

        $lowProgress = new ProgressStatus('test', 'processing', 20, 'Starting');
        $this->assertEquals('blue', $lowProgress->getProgressColor());

        $mediumProgress = new ProgressStatus('test', 'processing', 50, 'Halfway');
        $this->assertEquals('yellow', $mediumProgress->getProgressColor());

        $highProgress = new ProgressStatus('test', 'processing', 80, 'Almost done');
        $this->assertEquals('green', $highProgress->getProgressColor());
    }

    public function test_time_remaining()
    {
        $futureTime = Carbon::now()->addMinutes(10);
        $status = new ProgressStatus('test', 'processing', 50, 'Working...', $futureTime);
        $timeRemaining = $status->getTimeRemaining();
        $this->assertStringContainsString('minute', $timeRemaining);

        $pastTime = Carbon::now()->subMinutes(5);
        $pastStatus = new ProgressStatus('test', 'processing', 90, 'Almost done', $pastTime);
        $this->assertEquals('Completing...', $pastStatus->getTimeRemaining());

        $noTimeStatus = new ProgressStatus('test', 'processing', 50, 'Working...');
        $this->assertNull($noTimeStatus->getTimeRemaining());
    }
}