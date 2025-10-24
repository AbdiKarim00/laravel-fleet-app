<?php

namespace App\Services;

use App\Models\Export;
use App\Models\ExportTemplate;
use App\Models\ServiceProvider;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;

class ExportService
{
    private const SUPPORTED_FORMATS = ['excel', 'csv', 'pdf'];
    private const MAX_RECORDS_SYNC = 1000;
    private const CHUNK_SIZE = 500;

    /**
     * Export service providers with search criteria
     */
    public function exportServiceProviders(
        array $searchCriteria = [],
        string $format = 'excel',
        ?string $templateId = null,
        ?int $userId = null
    ): array {
        if (!in_array($format, self::SUPPORTED_FORMATS)) {
            throw new \InvalidArgumentException("Unsupported export format: {$format}");
        }

        // Create export record
        $export = Export::create([
            'user_id' => $userId,
            'type' => 'service_providers',
            'format' => $format,
            'criteria' => $searchCriteria,
            'template_id' => $templateId,
            'status' => 'pending',
            'file_name' => $this->generateFileName('service_providers', $format),
        ]);

        // Get data count to determine sync vs async processing
        $query = $this->buildServiceProviderQuery($searchCriteria);
        $totalRecords = $query->count();

        if ($totalRecords > self::MAX_RECORDS_SYNC) {
            // Queue for background processing
            Queue::push('App\Jobs\ProcessExportJob', [
                'export_id' => $export->id,
            ]);

            return [
                'export_id' => $export->id,
                'status' => 'queued',
                'estimated_records' => $totalRecords,
                'message' => 'Export queued for background processing',
            ];
        } else {
            // Process synchronously
            return $this->processExportSync($export, $totalRecords);
        }
    }

    /**
     * Process export synchronously
     */
    private function processExportSync(Export $export, int $totalRecords): array
    {
        try {
            $export->update([
                'status' => 'processing',
                'total_records' => $totalRecords,
                'started_at' => now(),
            ]);

            $filePath = $this->generateExportFile($export);

            $export->update([
                'status' => 'completed',
                'file_path' => $filePath,
                'file_size' => Storage::size($filePath),
                'processed_records' => $totalRecords,
                'completed_at' => now(),
            ]);

            return [
                'export_id' => $export->id,
                'status' => 'completed',
                'file_path' => $filePath,
                'download_url' => route('exports.download', $export->id),
                'total_records' => $totalRecords,
            ];
        } catch (\Exception $e) {
            $export->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            throw $e;
        }
    }

    /**
     * Generate export file based on format
     */
    public function generateExportFile(Export $export): string
    {
        $query = $this->buildServiceProviderQuery($export->criteria ?? []);
        $data = $query->with(['workOrders', 'documents', 'createdBy'])->get();

        switch ($export->format) {
            case 'excel':
                return $this->generateExcelFile($export, $data);
            case 'csv':
                return $this->generateCsvFile($export, $data);
            case 'pdf':
                return $this->generatePdfFile($export, $data);
            default:
                throw new \InvalidArgumentException("Unsupported format: {$export->format}");
        }
    }

    /**
     * Generate Excel file
     */
    private function generateExcelFile(Export $export, Collection $data): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Get template or use default
        $template = $export->template_id ? 
            ExportTemplate::find($export->template_id) : 
            $this->getDefaultTemplate('service_providers', 'excel');

        $columns = $template ? $template->columns : $this->getDefaultColumns();
        
        // Set headers
        $this->setExcelHeaders($sheet, $columns);
        
        // Add data
        $row = 2;
        foreach ($data as $provider) {
            $this->addExcelRow($sheet, $row, $provider, $columns);
            $row++;
        }

        // Apply styling
        $this->applyExcelStyling($sheet, $row - 1, count($columns));

        // Save file
        $fileName = $export->file_name;
        $filePath = "exports/{$fileName}";
        
        $writer = new Xlsx($spreadsheet);
        $tempPath = storage_path("app/{$filePath}");
        
        // Ensure directory exists
        Storage::makeDirectory('exports');
        
        $writer->save($tempPath);

        return $filePath;
    }

    /**
     * Generate CSV file
     */
    private function generateCsvFile(Export $export, Collection $data): string
    {
        $template = $export->template_id ? 
            ExportTemplate::find($export->template_id) : 
            $this->getDefaultTemplate('service_providers', 'csv');

        $columns = $template ? $template->columns : $this->getDefaultColumns();
        
        $fileName = $export->file_name;
        $filePath = "exports/{$fileName}";
        
        // Ensure directory exists
        Storage::makeDirectory('exports');
        
        $handle = fopen(storage_path("app/{$filePath}"), 'w');
        
        // Write headers
        fputcsv($handle, array_values($columns));
        
        // Write data
        foreach ($data as $provider) {
            $row = [];
            foreach ($columns as $key => $label) {
                $row[] = $this->getProviderFieldValue($provider, $key);
            }
            fputcsv($handle, $row);
        }
        
        fclose($handle);

        return $filePath;
    }

    /**
     * Generate PDF file
     */
    private function generatePdfFile(Export $export, Collection $data): string
    {
        $template = $export->template_id ? 
            ExportTemplate::find($export->template_id) : 
            $this->getDefaultTemplate('service_providers', 'pdf');

        $columns = $template ? $template->columns : $this->getDefaultColumns();
        
        $fileName = $export->file_name;
        $filePath = "exports/{$fileName}";
        
        // Ensure directory exists
        Storage::makeDirectory('exports');
        
        $pdf = Pdf::loadView('exports.service-providers-pdf', [
            'providers' => $data,
            'columns' => $columns,
            'export' => $export,
            'generatedAt' => now(),
        ]);

        $pdf->save(storage_path("app/{$filePath}"));

        return $filePath;
    }

    /**
     * Set Excel headers with styling
     */
    private function setExcelHeaders($sheet, array $columns): void
    {
        $col = 1;
        foreach ($columns as $key => $label) {
            $sheet->setCellValueByColumnAndRow($col, 1, $label);
            $col++;
        }

        // Style headers
        $headerRange = 'A1:' . chr(64 + count($columns)) . '1';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0070F3'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);
    }

    /**
     * Add Excel row data
     */
    private function addExcelRow($sheet, int $row, ServiceProvider $provider, array $columns): void
    {
        $col = 1;
        foreach ($columns as $key => $label) {
            $value = $this->getProviderFieldValue($provider, $key);
            $sheet->setCellValueByColumnAndRow($col, $row, $value);
            $col++;
        }
    }

    /**
     * Apply Excel styling
     */
    private function applyExcelStyling($sheet, int $lastRow, int $columnCount): void
    {
        // Auto-size columns
        for ($col = 1; $col <= $columnCount; $col++) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        // Add borders
        $dataRange = 'A1:' . chr(64 + $columnCount) . $lastRow;
        $sheet->getStyle($dataRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC'],
                ],
            ],
        ]);

        // Alternate row colors
        for ($row = 2; $row <= $lastRow; $row += 2) {
            $rowRange = 'A' . $row . ':' . chr(64 + $columnCount) . $row;
            $sheet->getStyle($rowRange)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F8F9FA'],
                ],
            ]);
        }
    }

    /**
     * Get provider field value for export
     */
    private function getProviderFieldValue(ServiceProvider $provider, string $field): string
    {
        switch ($field) {
            case 'name':
                return $provider->name ?? '';
            case 'contact_person':
                return $provider->contact_person ?? '';
            case 'phone':
                return $provider->phone ?? '';
            case 'email':
                return $provider->email ?? '';
            case 'location':
                return $provider->location ?? '';
            case 'address':
                return $provider->address ?? '';
            case 'status':
                return $provider->status_label ?? '';
            case 'services_offered':
                return implode(', ', $provider->services_offered_labels ?? []);
            case 'average_rating':
                return $provider->average_rating ? number_format($provider->average_rating, 2) : 'N/A';
            case 'total_jobs':
                return (string) ($provider->total_jobs ?? 0);
            case 'total_spent':
                return 'KES ' . number_format($provider->total_spent ?? 0, 2);
            case 'active_work_orders':
                return (string) $provider->activeWorkOrders()->count();
            case 'completed_work_orders':
                return (string) $provider->completedWorkOrders()->count();
            case 'documents_count':
                return (string) $provider->documents()->count();
            case 'expired_documents':
                return (string) $provider->documents()->where('expiry_date', '<', now())->count();
            case 'expiring_documents':
                return (string) $provider->documents()
                    ->where('expiry_date', '<=', now()->addDays(30))
                    ->where('expiry_date', '>', now())
                    ->count();
            case 'created_by':
                return $provider->createdBy->name ?? 'N/A';
            case 'created_at':
                return $provider->created_at->format('Y-m-d H:i:s');
            case 'updated_at':
                return $provider->updated_at->format('Y-m-d H:i:s');
            case 'monthly_spending':
                return 'KES ' . number_format($provider->getMonthlySpending(), 2);
            case 'needs_review':
                return $provider->needsPerformanceReview() ? 'Yes' : 'No';
            default:
                return '';
        }
    }

    /**
     * Build service provider query from search criteria
     */
    private function buildServiceProviderQuery(array $criteria): \Illuminate\Database\Eloquent\Builder
    {
        $query = ServiceProvider::query();
        
        // Apply basic search criteria
        if (!empty($criteria['searchTerm'])) {
            $searchTerm = $criteria['searchTerm'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('contact_person', 'like', "%{$searchTerm}%")
                  ->orWhere('email', 'like', "%{$searchTerm}%")
                  ->orWhere('phone', 'like', "%{$searchTerm}%")
                  ->orWhere('location', 'like', "%{$searchTerm}%");
            });
        }

        if (!empty($criteria['status'])) {
            $query->where('status', $criteria['status']);
        }

        if (!empty($criteria['location'])) {
            $query->where('location', 'like', "%{$criteria['location']}%");
        }

        if (!empty($criteria['servicesOffered'])) {
            foreach ($criteria['servicesOffered'] as $service) {
                $query->whereJsonContains('services_offered', $service);
            }
        }

        return $query;
    }

    /**
     * Get default export columns
     */
    private function getDefaultColumns(): array
    {
        return [
            'name' => 'Provider Name',
            'contact_person' => 'Contact Person',
            'phone' => 'Phone',
            'email' => 'Email',
            'location' => 'Location',
            'status' => 'Status',
            'services_offered' => 'Services Offered',
            'average_rating' => 'Average Rating',
            'total_jobs' => 'Total Jobs',
            'total_spent' => 'Total Spent',
            'active_work_orders' => 'Active Orders',
            'completed_work_orders' => 'Completed Orders',
            'documents_count' => 'Documents',
            'created_at' => 'Created Date',
        ];
    }

    /**
     * Get default template for export type
     */
    private function getDefaultTemplate(string $type, string $format): ?ExportTemplate
    {
        return ExportTemplate::where('type', $type)
            ->where('format', $format)
            ->where('is_default', true)
            ->first();
    }

    /**
     * Generate unique file name
     */
    private function generateFileName(string $type, string $format): string
    {
        $extension = $format === 'excel' ? 'xlsx' : $format;
        $timestamp = now()->format('Y-m-d_H-i-s');
        $uuid = Str::uuid()->toString();
        
        return "{$type}_export_{$timestamp}_{$uuid}.{$extension}";
    }

    /**
     * Get export progress
     */
    public function getExportProgress(int $exportId): array
    {
        $export = Export::findOrFail($exportId);
        
        $progress = 0;
        if ($export->total_records > 0) {
            $progress = ($export->processed_records / $export->total_records) * 100;
        }

        return [
            'id' => $export->id,
            'status' => $export->status,
            'progress' => round($progress, 2),
            'total_records' => $export->total_records,
            'processed_records' => $export->processed_records,
            'file_name' => $export->file_name,
            'file_size' => $export->file_size,
            'download_url' => $export->status === 'completed' ? 
                route('exports.download', $export->id) : null,
            'error_message' => $export->error_message,
            'started_at' => $export->started_at,
            'completed_at' => $export->completed_at,
        ];
    }

    /**
     * Download export file
     */
    public function downloadExport(int $exportId): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $export = Export::findOrFail($exportId);
        
        if ($export->status !== 'completed' || !$export->file_path) {
            throw new \Exception('Export file not available');
        }

        if (!Storage::exists($export->file_path)) {
            throw new \Exception('Export file not found');
        }

        // Update download count
        $export->increment('download_count');
        $export->update(['last_downloaded_at' => now()]);

        return Storage::download($export->file_path, $export->file_name);
    }

    /**
     * Clean up old export files
     */
    public function cleanupOldExports(int $daysOld = 7): int
    {
        $cutoffDate = now()->subDays($daysOld);
        
        $oldExports = Export::where('created_at', '<', $cutoffDate)
            ->where('status', 'completed')
            ->get();

        $deletedCount = 0;
        foreach ($oldExports as $export) {
            if ($export->file_path && Storage::exists($export->file_path)) {
                Storage::delete($export->file_path);
            }
            $export->delete();
            $deletedCount++;
        }

        return $deletedCount;
    }

    /**
     * Get user's export history
     */
    public function getUserExports(int $userId, int $limit = 20): Collection
    {
        return Export::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
}