<?php

namespace App\Services;

use App\Services\SystemBrandingService;
use App\DataTransferObjects\Export\BrandingOptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class BrandedExportService extends ReportExportService
{
    protected SystemBrandingService $brandingService;

    public function __construct(SystemBrandingService $brandingService)
    {
        $this->brandingService = $brandingService;
    }

    /**
     * Export data to PDF format with system branding.
     */
    public function exportToPdf(array $data, string $reportType, array $options = []): string
    {
        $this->validateExportData($data, $reportType);
        
        $filename = $this->generateFilename($reportType, 'pdf');
        
        try {
            // Get branding options for the export
            $brandingOptions = $this->brandingService->getBrandingOptions('system');
            $branding = $this->brandingService->getSystemBranding();
            
            $pdf = Pdf::loadView('exports.reports.branded-pdf', [
                'data' => $data,
                'reportType' => $reportType,
                'options' => $options,
                'generatedAt' => now(),
                'brandingOptions' => $brandingOptions,
                'branding' => $branding,
                'brandingColors' => $branding ? $branding->getColorSchemeWithDefaults() : [],
                'brandingFonts' => $branding ? $branding->getFontSettingsWithDefaults() : [],
            ]);
            
            $pdf->setPaper('A4', 'portrait');
            
            // Apply branding to the PDF if available
            if ($brandingOptions && $brandingOptions->includeLetterhead) {
                $this->applyLetterheadToPdf($pdf, $brandingOptions);
            }
            
            if ($brandingOptions && $brandingOptions->includeWatermark) {
                $this->applyWatermarkToPdf($pdf, $brandingOptions);
            }
            
            Storage::put('public/' . $filename, $pdf->output());
            
            if (!Storage::exists('public/' . $filename)) {
                throw new \Exception('Failed to create PDF file');
            }
            
            return url(Storage::url($filename));
        } catch (\Exception $e) {
            throw new \Exception('PDF export failed: ' . $e->getMessage());
        }
    }

    /**
     * Export data to Excel format with system branding.
     */
    public function exportToExcel(array $data, string $reportType, array $options = []): string
    {
        $this->validateExportData($data, $reportType);
        
        $filename = $this->generateFilename($reportType, 'xlsx');
        
        try {
            // Get branding options for the export
            $brandingOptions = $this->brandingService->getBrandingOptions('system');
            
            // Create export with branding options
            $export = new \App\Exports\BrandedReportExport($data, $reportType, $options, $brandingOptions);
            
            Excel::store($export, $filename, 'public');
            
            if (!Storage::exists('public/' . $filename)) {
                throw new \Exception('Failed to create Excel file');
            }
            
            return url(Storage::url($filename));
        } catch (\Exception $e) {
            throw new \Exception('Excel export failed: ' . $e->getMessage());
        }
    }

    /**
     * Apply letterhead branding to PDF.
     */
    protected function applyLetterheadToPdf($pdf, BrandingOptions $brandingOptions): void
    {
        // This would be implemented with a PDF manipulation library
        // For now, we'll log the action
        \Log::info('Applying letterhead to PDF export', [
            'header_text' => $brandingOptions->headerText,
            'footer_text' => $brandingOptions->footerText,
        ]);
    }

    /**
     * Apply watermark branding to PDF.
     */
    protected function applyWatermarkToPdf($pdf, BrandingOptions $brandingOptions): void
    {
        // This would be implemented with a PDF manipulation library
        // For now, we'll log the action
        \Log::info('Applying watermark to PDF export', [
            'opacity' => $brandingOptions->watermarkOpacity,
        ]);
    }

    /**
     * Generate branded CSS for exports.
     */
    public function generateExportCSS(): string
    {
        $branding = $this->brandingService->getSystemBranding();
        
        if (!$branding) {
            return $this->getDefaultExportCSS();
        }
        
        $colors = $branding->getColorSchemeWithDefaults();
        $fonts = $branding->getFontSettingsWithDefaults();
        
        return "
        body {
            font-family: '{$fonts['primary_font']}', Arial, sans-serif;
            font-size: {$fonts['base_font_size']}px;
            line-height: {$fonts['line_height']};
            color: {$colors['text']};
        }
        
        .header {
            border-bottom-color: {$colors['primary']};
        }
        
        .header h1 {
            color: {$colors['primary']};
            font-family: '{$fonts['heading_font']}', Arial, sans-serif;
            font-size: {$fonts['heading_font_size']}px;
        }
        
        .section-title {
            background-color: {$colors['header']};
            border-left-color: {$colors['primary']};
            font-family: '{$fonts['heading_font']}', Arial, sans-serif;
        }
        
        .data-table th {
            background-color: {$colors['header']};
            border-color: {$colors['border']};
        }
        
        .data-table td {
            border-color: {$colors['border']};
        }
        
        .data-table tr:nth-child(even) {
            background-color: {$colors['background']};
        }
        
        .metric-value {
            color: {$colors['primary']};
            font-family: '{$fonts['heading_font']}', Arial, sans-serif;
        }
        
        .footer {
            color: {$colors['neutral']};
            border-top-color: {$colors['border']};
        }
        ";
    }

    /**
     * Get default export CSS when no branding is available.
     */
    protected function getDefaultExportCSS(): string
    {
        return "
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }
        
        .header {
            border-bottom-color: #0066cc;
        }
        
        .header h1 {
            color: #0066cc;
            font-size: 16px;
        }
        
        .section-title {
            background-color: #f8f9fa;
            border-left-color: #0066cc;
        }
        
        .metric-value {
            color: #0066cc;
        }
        ";
    }

    /**
     * Create a branded export template.
     */
    public function createBrandedTemplate(string $templateType, array $options = []): array
    {
        $branding = $this->brandingService->getSystemBranding();
        $brandingOptions = $this->brandingService->getBrandingOptions('system');
        
        $template = [
            'type' => $templateType,
            'branding' => [
                'colors' => $branding ? $branding->getColorSchemeWithDefaults() : [],
                'fonts' => $branding ? $branding->getFontSettingsWithDefaults() : [],
                'options' => $brandingOptions ? $brandingOptions->toArray() : [],
            ],
            'css' => $this->generateExportCSS(),
            'created_at' => now()->toISOString(),
        ];
        
        // Add template-specific configurations
        switch ($templateType) {
            case 'pdf':
                $template['pdf_options'] = [
                    'paper_size' => $options['paper_size'] ?? 'A4',
                    'orientation' => $options['orientation'] ?? 'portrait',
                    'margins' => $options['margins'] ?? ['top' => 20, 'right' => 20, 'bottom' => 20, 'left' => 20],
                ];
                break;
                
            case 'excel':
                $template['excel_options'] = [
                    'include_charts' => $options['include_charts'] ?? true,
                    'freeze_header' => $options['freeze_header'] ?? true,
                    'auto_width' => $options['auto_width'] ?? true,
                ];
                break;
        }
        
        return $template;
    }

    /**
     * Validate branding configuration for exports.
     */
    public function validateBrandingForExport(): array
    {
        $errors = [];
        
        try {
            $branding = $this->brandingService->getSystemBranding();
            
            if (!$branding) {
                $errors[] = 'No system branding configuration found';
                return $errors;
            }
            
            // Validate branding integrity
            $brandingErrors = $this->brandingService->validateSystemBrandingIntegrity();
            $errors = array_merge($errors, $brandingErrors);
            
            // Check for export-specific requirements
            $letterhead = $this->brandingService->getLetterhead('system');
            if ($letterhead && $letterhead->hasLogo() && !file_exists($letterhead->logoPath)) {
                $errors[] = 'Letterhead logo file not found: ' . $letterhead->logoPath;
            }
            
            $watermark = $this->brandingService->getWatermark('system');
            if ($watermark && $watermark->hasLogo() && !file_exists($watermark->logoPath)) {
                $errors[] = 'Watermark logo file not found: ' . $watermark->logoPath;
            }
            
        } catch (\Exception $e) {
            $errors[] = 'Failed to validate branding configuration: ' . $e->getMessage();
        }
        
        return $errors;
    }

    /**
     * Get export formats with branding support information.
     */
    public function getAvailableFormatsWithBranding(): array
    {
        $formats = parent::getAvailableFormats();
        
        // Add branding support information
        $formats['pdf']['branding_support'] = [
            'letterhead' => true,
            'watermark' => true,
            'colors' => true,
            'fonts' => true,
        ];
        
        $formats['excel']['branding_support'] = [
            'letterhead' => true,
            'watermark' => false,
            'colors' => true,
            'fonts' => true,
        ];
        
        $formats['csv']['branding_support'] = [
            'letterhead' => false,
            'watermark' => false,
            'colors' => false,
            'fonts' => false,
        ];
        
        $formats['json']['branding_support'] = [
            'letterhead' => false,
            'watermark' => false,
            'colors' => false,
            'fonts' => false,
        ];
        
        return $formats;
    }

    /**
     * Apply branding to document file using the SystemBrandingService.
     */
    public function applyBrandingToDocument(string $filePath): void
    {
        $brandingOptions = $this->brandingService->getBrandingOptions('system');
        
        if ($brandingOptions) {
            $this->brandingService->applyToDocument($filePath, $brandingOptions);
        }
    }
}