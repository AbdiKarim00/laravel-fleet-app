<?php

namespace Tests\Unit\Exports;

use App\DataTransferObjects\Export\BrandingOptions;
use App\Exports\BrandedReportExport;
use Tests\TestCase;

class BrandedReportExportTest extends TestCase
{
    protected BrandingOptions $brandingOptions;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->brandingOptions = new BrandingOptions(
            includeLetterhead: true,
            includeWatermark: true,
            logoPosition: 'top-left',
            watermarkOpacity: 0.15,
            headerText: 'Test Company',
            footerText: 'Test Footer',
            colors: [
                'primary' => '#ff0000',
                'secondary' => '#00ff00',
                'background' => '#f8f9fa',
            ],
            fonts: [
                'primary' => 'Helvetica',
                'heading' => 'Helvetica Bold',
                'size' => [
                    'body' => 12,
                    'heading' => 16,
                ],
            ]
        );
    }

    public function test_constructor_sets_properties()
    {
        $data = ['test' => 'data'];
        $reportType = 'test_report';
        $options = ['option1' => 'value1'];

        $export = new BrandedReportExport($data, $reportType, $options, $this->brandingOptions);

        $reflection = new \ReflectionClass($export);
        
        $dataProperty = $reflection->getProperty('data');
        $dataProperty->setAccessible(true);
        $this->assertEquals($data, $dataProperty->getValue($export));
        
        $reportTypeProperty = $reflection->getProperty('reportType');
        $reportTypeProperty->setAccessible(true);
        $this->assertEquals($reportType, $reportTypeProperty->getValue($export));
        
        $optionsProperty = $reflection->getProperty('options');
        $optionsProperty->setAccessible(true);
        $this->assertEquals($options, $optionsProperty->getValue($export));
        
        $brandingProperty = $reflection->getProperty('brandingOptions');
        $brandingProperty->setAccessible(true);
        $this->assertEquals($this->brandingOptions, $brandingProperty->getValue($export));
    }

    public function test_title_returns_formatted_report_type()
    {
        $export = new BrandedReportExport([], 'user_activity_report');
        
        $this->assertEquals('User Activity Report', $export->title());
    }

    public function test_headings_returns_no_data_for_empty_data()
    {
        $export = new BrandedReportExport([], 'test_report');
        
        $headings = $export->headings();
        
        $this->assertEquals(['No Data Available'], $headings);
    }

    public function test_headings_returns_column_names_for_valid_data()
    {
        $data = [
            'users' => [
                ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
                ['id' => 2, 'name' => 'Jane', 'email' => 'jane@example.com'],
            ],
        ];
        
        $export = new BrandedReportExport($data, 'user_report');
        
        $headings = $export->headings();
        
        $this->assertContains('Id', $headings);
        $this->assertContains('Name', $headings);
        $this->assertContains('Email', $headings);
        $this->assertContains('Section', $headings);
    }

    public function test_array_returns_flattened_data()
    {
        $data = [
            'users' => [
                ['id' => 1, 'name' => 'John'],
                ['id' => 2, 'name' => 'Jane'],
            ],
            'stats' => [
                'total_users' => 2,
                'active_users' => 1,
            ],
        ];
        
        $export = new BrandedReportExport($data, 'test_report');
        
        $array = $export->array();
        
        $this->assertIsArray($array);
        $this->assertGreaterThan(0, count($array));
        
        // Check that users data is flattened
        $userRows = array_filter($array, fn($row) => $row['Section'] === 'Users');
        $this->assertCount(2, $userRows);
        
        // Check that stats data is flattened
        $statsRows = array_filter($array, fn($row) => $row['Section'] === 'Stats');
        $this->assertCount(2, $statsRows);
    }

    public function test_column_widths_returns_appropriate_widths()
    {
        $data = [
            'test' => [
                ['short' => 'a', 'very_long_column_name' => 'value'],
            ],
        ];
        
        $export = new BrandedReportExport($data, 'test_report');
        
        $widths = $export->columnWidths();
        
        $this->assertIsArray($widths);
        $this->assertArrayHasKey('A', $widths);
        $this->assertArrayHasKey('B', $widths);
        $this->assertArrayHasKey('C', $widths);
        
        // Longer column names should have wider columns
        $this->assertGreaterThan($widths['A'], $widths['B']); // 'very_long_column_name' > 'short'
    }

    public function test_get_primary_color_returns_branding_color()
    {
        $export = new BrandedReportExport([], 'test_report', [], $this->brandingOptions);
        
        $reflection = new \ReflectionClass($export);
        $method = $reflection->getMethod('getPrimaryColor');
        $method->setAccessible(true);
        
        $color = $method->invoke($export);
        
        $this->assertEquals('#ff0000', $color);
    }

    public function test_get_primary_color_returns_default_without_branding()
    {
        $export = new BrandedReportExport([], 'test_report');
        
        $reflection = new \ReflectionClass($export);
        $method = $reflection->getMethod('getPrimaryColor');
        $method->setAccessible(true);
        
        $color = $method->invoke($export);
        
        $this->assertEquals('#0066cc', $color);
    }

    public function test_get_primary_font_returns_branding_font()
    {
        $export = new BrandedReportExport([], 'test_report', [], $this->brandingOptions);
        
        $reflection = new \ReflectionClass($export);
        $method = $reflection->getMethod('getPrimaryFont');
        $method->setAccessible(true);
        
        $font = $method->invoke($export);
        
        $this->assertEquals('Helvetica', $font);
    }

    public function test_get_primary_font_returns_default_without_branding()
    {
        $export = new BrandedReportExport([], 'test_report');
        
        $reflection = new \ReflectionClass($export);
        $method = $reflection->getMethod('getPrimaryFont');
        $method->setAccessible(true);
        
        $font = $method->invoke($export);
        
        $this->assertEquals('Arial', $font);
    }

    public function test_get_base_font_size_returns_branding_size()
    {
        $export = new BrandedReportExport([], 'test_report', [], $this->brandingOptions);
        
        $reflection = new \ReflectionClass($export);
        $method = $reflection->getMethod('getBaseFontSize');
        $method->setAccessible(true);
        
        $size = $method->invoke($export);
        
        $this->assertEquals(12, $size);
    }

    public function test_get_base_font_size_returns_default_without_branding()
    {
        $export = new BrandedReportExport([], 'test_report');
        
        $reflection = new \ReflectionClass($export);
        $method = $reflection->getMethod('getBaseFontSize');
        $method->setAccessible(true);
        
        $size = $method->invoke($export);
        
        $this->assertEquals(11, $size);
    }

    public function test_flatten_data_for_excel_handles_complex_data()
    {
        $data = [
            'simple_section' => [
                'key1' => 'value1',
                'key2' => 'value2',
            ],
            'array_section' => [
                ['id' => 1, 'name' => 'Item 1'],
                ['id' => 2, 'name' => 'Item 2'],
            ],
            'mixed_section' => [
                'scalar_value' => 'test',
                'array_value' => ['nested' => 'data'],
            ],
        ];
        
        $export = new BrandedReportExport($data, 'test_report');
        
        $reflection = new \ReflectionClass($export);
        $method = $reflection->getMethod('flattenDataForExcel');
        $method->setAccessible(true);
        
        $flattened = $method->invoke($export, $data);
        
        $this->assertIsArray($flattened);
        $this->assertGreaterThan(0, count($flattened));
        
        // Check that all sections are represented
        $sections = array_unique(array_column($flattened, 'Section'));
        $this->assertContains('Simple Section', $sections);
        $this->assertContains('Array Section', $sections);
        $this->assertContains('Mixed Section', $sections);
    }

    public function test_register_events_returns_array()
    {
        $export = new BrandedReportExport([], 'test_report');
        
        $events = $export->registerEvents();
        
        $this->assertIsArray($events);
        $this->assertArrayHasKey(\Maatwebsite\Excel\Events\AfterSheet::class, $events);
    }
}