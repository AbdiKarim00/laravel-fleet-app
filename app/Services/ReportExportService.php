<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ReportExportService
{
    /**
     * Export data to Excel format
     */
    public function exportToExcel(array $data, string $reportType, array $options = []): string
    {
        $this->validateExportData($data, $reportType);
        
        $filename = $this->generateFilename($reportType, 'xlsx');
        
        try {
            Excel::store(new \App\Exports\ReportExport($data, $reportType, $options), $filename, 'public');
            
            if (!Storage::exists('public/' . $filename)) {
                throw new \Exception('Failed to create Excel file');
            }
            
            return url(Storage::url($filename));
        } catch (\Exception $e) {
            throw new \Exception('Excel export failed: ' . $e->getMessage());
        }
    }

    /**
     * Export data to PDF format
     */
    public function exportToPdf(array $data, string $reportType, array $options = []): string
    {
        $this->validateExportData($data, $reportType);
        
        $filename = $this->generateFilename($reportType, 'pdf');
        
        try {
            $pdf = Pdf::loadView('exports.reports.pdf', [
                'data' => $data,
                'reportType' => $reportType,
                'options' => $options,
                'generatedAt' => now(),
            ]);
            
            $pdf->setPaper('A4', 'portrait');
            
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
     * Export data to CSV format
     */
    public function exportToCsv(array $data, string $reportType, array $options = []): string
    {
        $this->validateExportData($data, $reportType);
        
        $filename = $this->generateFilename($reportType, 'csv');
        
        try {
            Excel::store(new \App\Exports\ReportExport($data, $reportType, $options), $filename, 'public', \Maatwebsite\Excel\Excel::CSV);
            
            if (!Storage::exists('public/' . $filename)) {
                throw new \Exception('Failed to create CSV file');
            }
            
            return url(Storage::url($filename));
        } catch (\Exception $e) {
            throw new \Exception('CSV export failed: ' . $e->getMessage());
        }
    }

    /**
     * Export data to JSON format
     */
    public function exportToJson(array $data, string $reportType, array $options = []): string
    {
        $this->validateExportData($data, $reportType);
        
        $filename = $this->generateFilename($reportType, 'json');
        
        try {
            $exportData = [
                'report_type' => $reportType,
                'generated_at' => now()->toISOString(),
                'options' => $options,
                'data' => $data,
            ];
            
            $jsonContent = json_encode($exportData, JSON_PRETTY_PRINT);
            
            if ($jsonContent === false) {
                throw new \Exception('Failed to encode data to JSON');
            }
            
            Storage::put('public/' . $filename, $jsonContent);
            
            if (!Storage::exists('public/' . $filename)) {
                throw new \Exception('Failed to create JSON file');
            }
            
            return url(Storage::url($filename));
        } catch (\Exception $e) {
            throw new \Exception('JSON export failed: ' . $e->getMessage());
        }
    }

    /**
     * Generate a unique filename for the export
     */
    private function generateFilename(string $reportType, string $extension): string
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $sanitizedType = str_replace(' ', '_', strtolower($reportType));
        
        return "exports/reports/{$sanitizedType}_{$timestamp}.{$extension}";
    }

    /**
     * Clean up old export files (older than 24 hours)
     */
    public function cleanupOldExports(): int
    {
        $files = Storage::files('public/exports/reports');
        $deletedCount = 0;
        
        foreach ($files as $file) {
            $lastModified = Storage::lastModified($file);
            
            if ($lastModified < now()->subDay()->timestamp) {
                Storage::delete($file);
                $deletedCount++;
            }
        }
        
        return $deletedCount;
    }

    /**
     * Get available export formats
     */
    public function getAvailableFormats(): array
    {
        return [
            'excel' => [
                'label' => 'Excel (.xlsx)',
                'extension' => 'xlsx',
                'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'icon' => 'FileSpreadsheet',
            ],
            'pdf' => [
                'label' => 'PDF (.pdf)',
                'extension' => 'pdf',
                'mime_type' => 'application/pdf',
                'icon' => 'FileText',
            ],
            'csv' => [
                'label' => 'CSV (.csv)',
                'extension' => 'csv',
                'mime_type' => 'text/csv',
                'icon' => 'FileText',
            ],
            'json' => [
                'label' => 'JSON (.json)',
                'extension' => 'json',
                'mime_type' => 'application/json',
                'icon' => 'FileCode',
            ],
        ];
    }

    /**
     * Validate export data before processing
     */
    private function validateExportData(array $data, string $reportType): void
    {
        if (empty($data)) {
            throw new \Exception('No data available for export. Please ensure there is data to export.');
        }

        if (empty($reportType)) {
            throw new \Exception('Report type is required for export.');
        }

        // Check if data is too large (basic memory check)
        $dataSize = strlen(serialize($data));
        $maxSize = 50 * 1024 * 1024; // 50MB limit
        
        if ($dataSize > $maxSize) {
            throw new \Exception('Export data is too large. Please reduce the data size or use filters to limit the export.');
        }
    }

    /**
     * Get export statistics
     */
    public function getExportStatistics(): array
    {
        $files = Storage::files('public/exports/reports');
        $totalSize = 0;
        $fileCount = count($files);
        
        foreach ($files as $file) {
            $totalSize += Storage::size($file);
        }
        
        return [
            'total_files' => $fileCount,
            'total_size_mb' => round($totalSize / (1024 * 1024), 2),
            'oldest_file' => $fileCount > 0 ? Carbon::createFromTimestamp(min(array_map(fn($file) => Storage::lastModified($file), $files)))->diffForHumans() : null,
            'newest_file' => $fileCount > 0 ? Carbon::createFromTimestamp(max(array_map(fn($file) => Storage::lastModified($file), $files)))->diffForHumans() : null,
        ];
    }

    /**
     * Check if export directory has enough space
     */
    public function hasEnoughSpace(int $estimatedSizeMB = 10): bool
    {
        try {
            $freeSpace = disk_free_space(storage_path('app/public'));
            $requiredSpace = $estimatedSizeMB * 1024 * 1024; // Convert to bytes
            
            return $freeSpace > $requiredSpace;
        } catch (\Exception $e) {
            // If we can't determine space, assume we have enough
            return true;
        }
    }
}