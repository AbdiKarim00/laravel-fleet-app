<?php

namespace Tests\Unit\Export;

use Tests\TestCase;
use App\DataTransferObjects\Export\ExportResult;
use Carbon\Carbon;

class ExportResultTest extends TestCase
{
    public function test_can_create_successful_result()
    {
        $result = ExportResult::success(
            id: 'export-123',
            filePath: '/path/to/file.pdf',
            downloadUrl: 'https://example.com/download/file.pdf',
            fileSize: 1024000,
            recordCount: 500,
            metadata: ['processing_duration_ms' => 5000]
        );

        $this->assertTrue($result->success);
        $this->assertEquals('export-123', $result->id);
        $this->assertEquals('/path/to/file.pdf', $result->filePath);
        $this->assertEquals('https://example.com/download/file.pdf', $result->downloadUrl);
        $this->assertEquals(1024000, $result->fileSize);
        $this->assertEquals(500, $result->recordCount);
        $this->assertNull($result->error);
        $this->assertEquals(['processing_duration_ms' => 5000], $result->metadata);
        $this->assertInstanceOf(Carbon::class, $result->completedAt);
    }

    public function test_can_create_failed_result()
    {
        $result = ExportResult::failure(
            id: 'export-456',
            error: 'Database connection failed',
            metadata: ['retry_count' => 3]
        );

        $this->assertFalse($result->success);
        $this->assertEquals('export-456', $result->id);
        $this->assertNull($result->filePath);
        $this->assertNull($result->downloadUrl);
        $this->assertNull($result->fileSize);
        $this->assertNull($result->recordCount);
        $this->assertEquals('Database connection failed', $result->error);
        $this->assertEquals(['retry_count' => 3], $result->metadata);
    }

    public function test_can_convert_to_array()
    {
        $result = ExportResult::success(
            id: 'export-789',
            filePath: '/path/to/file.xlsx',
            downloadUrl: 'https://example.com/download/file.xlsx',
            fileSize: 2048000,
            recordCount: 1000
        );

        $array = $result->toArray();

        $this->assertEquals('export-789', $array['id']);
        $this->assertTrue($array['success']);
        $this->assertEquals('/path/to/file.xlsx', $array['file_path']);
        $this->assertEquals('https://example.com/download/file.xlsx', $array['download_url']);
        $this->assertEquals(2048000, $array['file_size']);
        $this->assertEquals(1000, $array['record_count']);
        $this->assertArrayHasKey('completed_at', $array);
        $this->assertNull($array['error']);
    }

    public function test_formatted_file_size()
    {
        $result1 = ExportResult::success('1', '/path', 'url', 1024, 100);
        $this->assertEquals('1 KB', $result1->getFormattedFileSize());

        $result2 = ExportResult::success('2', '/path', 'url', 1048576, 100);
        $this->assertEquals('1 MB', $result2->getFormattedFileSize());

        $result3 = ExportResult::success('3', '/path', 'url', 1536, 100);
        $this->assertEquals('1.5 KB', $result3->getFormattedFileSize());

        $resultNoSize = ExportResult::failure('4', 'error');
        $this->assertNull($resultNoSize->getFormattedFileSize());
    }

    public function test_processing_duration()
    {
        $result = ExportResult::success(
            id: 'test',
            filePath: '/path',
            downloadUrl: 'url',
            fileSize: 1000,
            recordCount: 100,
            metadata: ['processing_duration_ms' => 7500]
        );

        $this->assertEquals(7500, $result->getProcessingDuration());

        $resultNoDuration = ExportResult::success('test2', '/path', 'url', 1000, 100);
        $this->assertNull($resultNoDuration->getProcessingDuration());
    }

    public function test_statistics()
    {
        $result = ExportResult::success(
            id: 'test',
            filePath: '/path',
            downloadUrl: 'url',
            fileSize: 2048,
            recordCount: 250,
            metadata: ['processing_duration_ms' => 3000]
        );

        $stats = $result->getStatistics();

        $this->assertTrue($stats['success']);
        $this->assertEquals(2048, $stats['file_size']);
        $this->assertEquals('2 KB', $stats['formatted_file_size']);
        $this->assertEquals(250, $stats['record_count']);
        $this->assertEquals(3000, $stats['processing_duration_ms']);
        $this->assertArrayHasKey('completed_at', $stats);
    }
}