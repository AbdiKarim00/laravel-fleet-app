<?php

namespace App\Traits;

use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

trait ExportsData
{
    /**
     * Get the export service instance
     */
    protected function getExportService(): ReportExportService
    {
        try {
            // Check if the controller already has an exportService property
            if (property_exists($this, 'exportService') && isset($this->exportService)) {
                return $this->exportService;
            }
            
            // Otherwise, resolve from the container
            return app(ReportExportService::class);
        } catch (\Exception $e) {
            Log::error('Failed to get export service', ['error' => $e->getMessage()]);
            throw new \RuntimeException('Export service not available: ' . $e->getMessage());
        }
    }

    /**
     * Handle data export with standardized response
     */
    protected function handleExport(
        Request $request,
        array $data,
        string $reportType,
        array $validationRules = [],
        array $options = []
    ) {
        // Default validation rules
        $defaultRules = [
            'format' => 'required|string|in:excel,pdf,csv,json',
            'sections' => 'sometimes|array',
            'date_range' => 'sometimes|string|in:7d,30d,90d,1y',
        ];

        // Merge with custom validation rules
        $rules = array_merge($defaultRules, $validationRules);
        $request->validate($rules);

        try {
            $exportService = $this->getExportService();
            
            $format = $request->get('format');
            $sections = $request->get('sections', []);
            $dateRange = $request->get('date_range', '30d');
            
            // Merge default options with custom options
            $exportOptions = array_merge([
                'sections' => $sections,
                'date_range' => $dateRange,
            ], $options);

            // Filter data based on requested sections if provided
            if (!empty($sections)) {
                $filteredData = [];
                foreach ($sections as $section) {
                    if (isset($data[$section])) {
                        $filteredData[$section] = $data[$section];
                    }
                }
                $data = $filteredData;
            }

            // Export based on format
            $downloadUrl = match($format) {
                'excel' => $exportService->exportToExcel($data, $reportType, $exportOptions),
                'pdf' => $exportService->exportToPdf($data, $reportType, $exportOptions),
                'csv' => $exportService->exportToCsv($data, $reportType, $exportOptions),
                'json' => $exportService->exportToJson($data, $reportType, $exportOptions),
            };

            return back()->with([
                'success' => true,
                'download_url' => $downloadUrl,
                'format' => $format,
                'timestamp' => now()->toISOString(),
                'filename' => basename(parse_url($downloadUrl, PHP_URL_PATH)),
            ]);
        } catch (\Exception $e) {
            Log::error("Export failed for {$reportType}", [
                'error' => $e->getMessage(),
                'format' => $request->get('format'),
                'sections' => $request->get('sections'),
            ]);

            return back()->withErrors([
                'export' => "Failed to export {$reportType}: " . $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle simple data export (for controllers without sections)
     */
    protected function handleSimpleExport(
        Request $request,
        array $data,
        string $reportType,
        array $options = []
    ) {
        $request->validate([
            'format' => 'required|string|in:excel,pdf,csv,json',
            'date_range' => 'sometimes|string|in:7d,30d,90d,1y',
        ]);

        try {
            $exportService = $this->getExportService();
            
            $format = $request->get('format');
            $dateRange = $request->get('date_range', '30d');
            
            $exportOptions = array_merge([
                'date_range' => $dateRange,
            ], $options);

            // Export based on format
            $downloadUrl = match($format) {
                'excel' => $exportService->exportToExcel($data, $reportType, $exportOptions),
                'pdf' => $exportService->exportToPdf($data, $reportType, $exportOptions),
                'csv' => $exportService->exportToCsv($data, $reportType, $exportOptions),
                'json' => $exportService->exportToJson($data, $reportType, $exportOptions),
            };

            return back()->with([
                'success' => true,
                'download_url' => $downloadUrl,
                'format' => $format,
                'timestamp' => now()->toISOString(),
                'filename' => basename(parse_url($downloadUrl, PHP_URL_PATH)),
            ]);
        } catch (\Exception $e) {
            Log::error("Export failed for {$reportType}", [
                'error' => $e->getMessage(),
                'format' => $request->get('format'),
            ]);

            return back()->withErrors([
                'export' => "Failed to export {$reportType}: " . $e->getMessage(),
            ]);
        }
    }
}