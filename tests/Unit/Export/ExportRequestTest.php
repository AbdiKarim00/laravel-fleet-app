<?php

namespace Tests\Unit\Export;

use Tests\TestCase;
use App\DataTransferObjects\Export\ExportRequest;
use Carbon\Carbon;

class ExportRequestTest extends TestCase
{
    public function test_can_create_export_request()
    {
        $request = new ExportRequest(
            userId: '123',
            reportType: 'performance',
            format: 'pdf',
            sections: ['summary', 'details'],
            filters: ['date_range' => '30d'],
            options: ['include_charts' => true],
            templateId: 'template-123',
            priority: 3
        );

        $this->assertEquals('123', $request->userId);
        $this->assertEquals('performance', $request->reportType);
        $this->assertEquals('pdf', $request->format);
        $this->assertEquals(['summary', 'details'], $request->sections);
        $this->assertEquals(['date_range' => '30d'], $request->filters);
        $this->assertEquals(['include_charts' => true], $request->options);
        $this->assertEquals('template-123', $request->templateId);
        $this->assertEquals(3, $request->priority);
        $this->assertInstanceOf(Carbon::class, $request->requestedAt);
        $this->assertIsString($request->id);
    }

    public function test_can_create_from_array()
    {
        $data = [
            'user_id' => '456',
            'report_type' => 'usage',
            'format' => 'excel',
            'sections' => ['metrics'],
            'filters' => ['status' => 'active'],
            'options' => ['include_metadata' => false],
            'priority' => 7,
        ];

        $request = ExportRequest::fromArray($data);

        $this->assertEquals('456', $request->userId);
        $this->assertEquals('usage', $request->reportType);
        $this->assertEquals('excel', $request->format);
        $this->assertEquals(['metrics'], $request->sections);
        $this->assertEquals(['status' => 'active'], $request->filters);
        $this->assertEquals(['include_metadata' => false], $request->options);
        $this->assertEquals(7, $request->priority);
    }

    public function test_priority_is_clamped_to_valid_range()
    {
        $lowPriority = new ExportRequest('123', 'test', 'pdf', priority: -5);
        $this->assertEquals(1, $lowPriority->priority);

        $highPriority = new ExportRequest('123', 'test', 'pdf', priority: 15);
        $this->assertEquals(10, $highPriority->priority);
    }

    public function test_can_convert_to_array()
    {
        $request = new ExportRequest(
            userId: '789',
            reportType: 'security',
            format: 'json',
            priority: 5
        );

        $array = $request->toArray();

        $this->assertArrayHasKey('id', $array);
        $this->assertEquals('789', $array['user_id']);
        $this->assertEquals('security', $array['report_type']);
        $this->assertEquals('json', $array['format']);
        $this->assertEquals(5, $array['priority']);
        $this->assertArrayHasKey('requested_at', $array);
    }

    public function test_complexity_score_calculation()
    {
        $simpleRequest = new ExportRequest('123', 'test', 'csv');
        $this->assertEquals(2, $simpleRequest->getComplexityScore()); // Base 1 + CSV 1

        $complexRequest = new ExportRequest(
            userId: '123',
            reportType: 'test',
            format: 'pdf',
            sections: ['a', 'b', 'c'],
            filters: ['x' => 1, 'y' => 2],
            templateId: 'template-1'
        );
        // Base 1 + sections 3 + filters 2 + PDF 3 + template 2 = 11, capped at 10
        $this->assertEquals(10, $complexRequest->getComplexityScore());
    }

    public function test_requires_branding_detection()
    {
        $pdfRequest = new ExportRequest('123', 'test', 'pdf');
        $this->assertTrue($pdfRequest->requiresBranding());

        $excelRequest = new ExportRequest('123', 'test', 'excel');
        $this->assertTrue($excelRequest->requiresBranding());

        $csvRequest = new ExportRequest('123', 'test', 'csv');
        $this->assertFalse($csvRequest->requiresBranding());

        $brandingRequest = new ExportRequest(
            userId: '123',
            reportType: 'test',
            format: 'csv',
            options: ['branding' => true]
        );
        $this->assertTrue($brandingRequest->requiresBranding());
    }

    public function test_cache_key_generation()
    {
        $request1 = new ExportRequest('123', 'test', 'pdf');
        $request2 = new ExportRequest('456', 'test', 'pdf'); // Different user
        $request3 = new ExportRequest('123', 'test', 'pdf'); // Same as request1

        $key1 = $request1->getCacheKey();
        $key2 = $request2->getCacheKey();
        $key3 = $request3->getCacheKey();

        $this->assertIsString($key1);
        $this->assertEquals($key1, $key2); // User ID not included in cache key
        $this->assertEquals($key1, $key3);
    }
}