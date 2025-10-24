<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\ReportExportService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;

class ExportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $exportService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->exportService = new ReportExportService();
    }

    /** @test */
    public function it_validates_export_format()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $this->exportService->export(
            collect([]),
            'invalid_format',
            'test-export'
        );
    }

    /** @test */
    public function it_generates_csv_export()
    {
        $data = collect([
            ['name' => 'John Doe', 'email' => 'john@example.com'],
            ['name' => 'Jane Smith', 'email' => 'jane@example.com']
        ]);

        $result = $this->exportService->export($data, 'csv', 'users-export');

        $this->assertArrayHasKey('success', $result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('download_url', $result);
        $this->assertStringContains('csv', $result['filename']);
    }

    /** @test */
    public function it_generates_excel_export()
    {
        $data = collect([
            ['name' => 'John Doe', 'email' => 'john@example.com'],
            ['name' => 'Jane Smith', 'email' => 'jane@example.com']
        ]);

        $result = $this->exportService->export($data, 'excel', 'users-export');

        $this->assertArrayHasKey('success', $result);
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('download_url', $result);
        $this->assertStringContains('xlsx', $result['filename']);
    }

    /** @test */
    public function it_handles_empty_data_gracefully()
    {
        $data = collect([]);

        $result = $this->exportService->export($data, 'csv', 'empty-export');

        $this->assertArrayHasKey('success', $result);
        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('message', $result);
        $this->assertStringContains('No data', $result['message']);
    }

    /** @test */
    public function it_validates_data_size_limits()
    {
        // Create a large dataset
        $largeData = collect();
        for ($i = 0; $i < 100000; $i++) {
            $largeData->push([
                'id' => $i,
                'name' => "User {$i}",
                'email' => "user{$i}@example.com",
                'data' => str_repeat('x', 1000) // Large text field
            ]);
        }

        $result = $this->exportService->export($largeData, 'excel', 'large-export');

        // Should either succeed with chunking or fail gracefully
        $this->assertArrayHasKey('success', $result);
        if (!$result['success']) {
            $this->assertStringContains('too large', $result['message']);
        }
    }

    /** @test */
    public function it_sanitizes_filenames()
    {
        $data = collect([['test' => 'data']]);

        $result = $this->exportService->export(
            $data, 
            'csv', 
            'test/file<>name:with|invalid*chars?.csv'
        );

        $this->assertArrayHasKey('filename', $result);
        $this->assertStringNotContainsString('/', $result['filename']);
        $this->assertStringNotContainsString('<', $result['filename']);
        $this->assertStringNotContainsString('>', $result['filename']);
    }

    /** @test */
    public function it_handles_special_characters_in_data()
    {
        $data = collect([
            ['name' => 'José María', 'notes' => 'Special chars: àáâãäåæçèéêë'],
            ['name' => 'Test "Quotes"', 'notes' => 'Comma, separated, values'],
            ['name' => 'Line\nBreaks', 'notes' => 'Tab\tCharacters']
        ]);

        $result = $this->exportService->export($data, 'csv', 'special-chars');

        $this->assertArrayHasKey('success', $result);
        $this->assertTrue($result['success']);
    }

    /** @test */
    public function it_generates_unique_filenames()
    {
        $data = collect([['test' => 'data']]);

        $result1 = $this->exportService->export($data, 'csv', 'test-export');
        $result2 = $this->exportService->export($data, 'csv', 'test-export');

        $this->assertNotEquals($result1['filename'], $result2['filename']);
    }

    /** @test */
    public function it_tracks_export_metadata()
    {
        $data = collect([
            ['name' => 'John', 'email' => 'john@example.com'],
            ['name' => 'Jane', 'email' => 'jane@example.com']
        ]);

        $result = $this->exportService->export($data, 'excel', 'metadata-test');

        $this->assertArrayHasKey('timestamp', $result);
        $this->assertArrayHasKey('format', $result);
        $this->assertArrayHasKey('record_count', $result);
        $this->assertEquals('excel', $result['format']);
        $this->assertEquals(2, $result['record_count']);
    }

    /** @test */
    public function it_handles_memory_efficiently()
    {
        // Test memory usage with moderately large dataset
        $initialMemory = memory_get_usage();
        
        $data = collect();
        for ($i = 0; $i < 10000; $i++) {
            $data->push([
                'id' => $i,
                'name' => "User {$i}",
                'email' => "user{$i}@example.com"
            ]);
        }

        $result = $this->exportService->export($data, 'csv', 'memory-test');
        
        $finalMemory = memory_get_usage();
        $memoryIncrease = $finalMemory - $initialMemory;
        
        // Memory increase should be reasonable (less than 50MB for this test)
        $this->assertLessThan(50 * 1024 * 1024, $memoryIncrease);
    }

    /** @test */
    public function it_validates_column_headers()
    {
        $data = collect([
            ['valid_column' => 'data1', 'another-valid' => 'data2'],
            ['valid_column' => 'data3', 'another-valid' => 'data4']
        ]);

        $result = $this->exportService->export($data, 'excel', 'headers-test');

        $this->assertTrue($result['success']);
        
        // Verify the exported file has proper headers
        $this->assertArrayHasKey('columns', $result);
        $this->assertContains('valid_column', $result['columns']);
        $this->assertContains('another-valid', $result['columns']);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}