<?php

namespace Tests\Feature\Services;

use App\Models\SystemBranding;
use App\Services\BrandedExportService;
use App\Services\SystemBrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandedExportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected BrandedExportService $service;
    protected SystemBranding $branding;

    protected function setUp(): void
    {
        parent::setUp();
        
        Storage::fake('public');
        
        // Create system branding
        $this->branding = SystemBranding::create([
            'primary_color' => '#ff0000',
            'secondary_color' => '#00ff00',
            'accent_color' => '#0000ff',
            'success_color' => '#28a745',
            'warning_color' => '#ffc107',
            'error_color' => '#dc3545',
            'neutral_color' => '#6c757d',
            'primary_font' => 'Helvetica',
            'heading_font' => 'Helvetica Bold',
            'font_scale' => 1.2,
            'letterhead_config' => [
                'company_name' => 'Test Fleet Company',
                'address' => '123 Test Street',
                'phone' => '+1-555-0123',
                'email' => 'test@fleet.com',
            ],
            'watermark_config' => [
                'text' => 'TEST CONFIDENTIAL',
                'opacity' => 0.15,
            ],
        ]);
        
        $brandingService = new SystemBrandingService();
        $this->service = new BrandedExportService($brandingService);
    }

    public function test_export_to_pdf_with_branding()
    {
        $data = [
            'user_activity' => [
                'active_today' => 25,
                'active_this_week' => 150,
                'total_users' => 500,
            ],
            'system_health' => [
                'status' => 'healthy',
                'uptime' => '99.9%',
            ],
        ];

        $url = $this->service->exportToPdf($data, 'system_report');

        $this->assertIsString($url);
        $this->assertStringContainsString('system_report', $url);
        
        // Check that file was created
        $files = Storage::disk('public')->files('exports/reports');
        $this->assertCount(1, $files);
        
        $filename = basename($files[0]);
        $this->assertStringContainsString('system_report', $filename);
        $this->assertStringEndsWith('.pdf', $filename);
    }

    public function test_export_to_excel_with_branding()
    {
        $data = [
            'vehicles' => [
                ['id' => 1, 'make' => 'Toyota', 'model' => 'Camry', 'year' => 2020],
                ['id' => 2, 'make' => 'Honda', 'model' => 'Civic', 'year' => 2021],
            ],
        ];

        $url = $this->service->exportToExcel($data, 'vehicle_report');

        $this->assertIsString($url);
        $this->assertStringContainsString('vehicle_report', $url);
        
        // Check that file was created
        $files = Storage::disk('public')->files('exports/reports');
        $this->assertCount(1, $files);
        
        $filename = basename($files[0]);
        $this->assertStringContainsString('vehicle_report', $filename);
        $this->assertStringEndsWith('.xlsx', $filename);
    }

    public function test_generate_export_css_with_branding()
    {
        $css = $this->service->generateExportCSS();

        $this->assertIsString($css);
        $this->assertStringContainsString('font-family: \'Helvetica\'', $css);
        $this->assertStringContainsString('color: #ff0000', $css);
        $this->assertStringContainsString('border-left-color: #ff0000', $css);
    }

    public function test_generate_export_css_with_no_branding()
    {
        SystemBranding::truncate();
        
        $css = $this->service->generateExportCSS();

        $this->assertIsString($css);
        $this->assertStringContainsString('font-family: Arial', $css);
        $this->assertStringContainsString('color: #0066cc', $css);
    }

    public function test_create_branded_template_pdf()
    {
        $template = $this->service->createBrandedTemplate('pdf', [
            'paper_size' => 'A4',
            'orientation' => 'landscape',
        ]);

        $this->assertIsArray($template);
        $this->assertEquals('pdf', $template['type']);
        $this->assertArrayHasKey('branding', $template);
        $this->assertArrayHasKey('css', $template);
        $this->assertArrayHasKey('pdf_options', $template);
        
        $this->assertEquals('A4', $template['pdf_options']['paper_size']);
        $this->assertEquals('landscape', $template['pdf_options']['orientation']);
        
        $this->assertEquals('#ff0000', $template['branding']['colors']['primary']);
        $this->assertEquals('Helvetica', $template['branding']['fonts']['primary_font']);
    }

    public function test_create_branded_template_excel()
    {
        $template = $this->service->createBrandedTemplate('excel', [
            'include_charts' => false,
            'auto_width' => false,
        ]);

        $this->assertIsArray($template);
        $this->assertEquals('excel', $template['type']);
        $this->assertArrayHasKey('excel_options', $template);
        
        $this->assertFalse($template['excel_options']['include_charts']);
        $this->assertFalse($template['excel_options']['auto_width']);
    }

    public function test_validate_branding_for_export_with_valid_branding()
    {
        $errors = $this->service->validateBrandingForExport();

        $this->assertIsArray($errors);
        $this->assertEmpty($errors);
    }

    public function test_validate_branding_for_export_with_no_branding()
    {
        SystemBranding::truncate();
        
        $errors = $this->service->validateBrandingForExport();

        $this->assertIsArray($errors);
        $this->assertContains('No system branding configuration found', $errors);
    }

    public function test_get_available_formats_with_branding()
    {
        $formats = $this->service->getAvailableFormatsWithBranding();

        $this->assertIsArray($formats);
        $this->assertArrayHasKey('pdf', $formats);
        $this->assertArrayHasKey('excel', $formats);
        $this->assertArrayHasKey('csv', $formats);
        $this->assertArrayHasKey('json', $formats);
        
        // Check branding support information
        $this->assertTrue($formats['pdf']['branding_support']['letterhead']);
        $this->assertTrue($formats['pdf']['branding_support']['watermark']);
        $this->assertTrue($formats['pdf']['branding_support']['colors']);
        $this->assertTrue($formats['pdf']['branding_support']['fonts']);
        
        $this->assertTrue($formats['excel']['branding_support']['letterhead']);
        $this->assertFalse($formats['excel']['branding_support']['watermark']);
        $this->assertTrue($formats['excel']['branding_support']['colors']);
        $this->assertTrue($formats['excel']['branding_support']['fonts']);
        
        $this->assertFalse($formats['csv']['branding_support']['letterhead']);
        $this->assertFalse($formats['csv']['branding_support']['watermark']);
        $this->assertFalse($formats['csv']['branding_support']['colors']);
        $this->assertFalse($formats['csv']['branding_support']['fonts']);
    }

    public function test_export_handles_empty_data()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('No data available for export');

        $this->service->exportToPdf([], 'empty_report');
    }

    public function test_export_handles_invalid_report_type()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Report type is required for export');

        $this->service->exportToPdf(['data' => 'test'], '');
    }

    public function test_export_inherits_parent_functionality()
    {
        $data = ['test' => 'data'];
        
        // Test CSV export (should work from parent class)
        $url = $this->service->exportToCsv($data, 'test_report');
        $this->assertIsString($url);
        $this->assertStringContainsString('test_report', $url);
        
        // Test JSON export (should work from parent class)
        $url = $this->service->exportToJson($data, 'test_report');
        $this->assertIsString($url);
        $this->assertStringContainsString('test_report', $url);
    }

    public function test_cleanup_old_exports()
    {
        // Create some test files
        Storage::disk('public')->put('exports/reports/old_file.pdf', 'content');
        Storage::disk('public')->put('exports/reports/new_file.pdf', 'content');
        
        $deletedCount = $this->service->cleanupOldExports();
        
        // Since we just created the files, they shouldn't be deleted
        $this->assertEquals(0, $deletedCount);
        
        $files = Storage::disk('public')->files('exports/reports');
        $this->assertCount(2, $files);
    }

    public function test_get_export_statistics()
    {
        // Create some test files
        Storage::disk('public')->put('exports/reports/test1.pdf', 'test content 1');
        Storage::disk('public')->put('exports/reports/test2.xlsx', 'test content 2');
        
        $stats = $this->service->getExportStatistics();
        
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_files', $stats);
        $this->assertArrayHasKey('total_size_mb', $stats);
        $this->assertEquals(2, $stats['total_files']);
        $this->assertGreaterThan(0, $stats['total_size_mb']);
    }
}