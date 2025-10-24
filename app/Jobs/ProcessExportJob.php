<?php

namespace App\Jobs;

use App\Models\Export;
use App\Services\ExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour timeout
    public $tries = 3;

    protected int $exportId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $exportId)
    {
        $this->exportId = $exportId;
    }

    /**
     * Execute the job.
     */
    public function handle(ExportService $exportService): void
    {
        $export = Export::find($this->exportId);
        
        if (!$export) {
            Log::error("Export job failed: Export {$this->exportId} not found");
            return;
        }

        try {
            Log::info("Starting export processing for export {$this->exportId}");
            
            $export->update([
                'status' => 'processing',
                'started_at' => now(),
            ]);

            // Get total records count
            $query = $exportService->buildServiceProviderQuery($export->criteria ?? []);
            $totalRecords = $query->count();
            
            $export->update(['total_records' => $totalRecords]);

            // Process export in chunks for large datasets
            $this->processExportInChunks($export, $exportService);

            Log::info("Export processing completed for export {$this->exportId}");

        } catch (\Exception $e) {
            Log::error("Export job failed for export {$this->exportId}: " . $e->getMessage());
            
            $export->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            throw $e;
        }
    }

    /**
     * Process export in chunks for better memory management
     */
    private function processExportInChunks(Export $export, ExportService $exportService): void
    {
        $chunkSize = 500;
        $processedRecords = 0;
        
        // For large exports, we'll generate the file directly
        $filePath = $exportService->generateExportFile($export);
        
        $export->update([
            'status' => 'completed',
            'file_path' => $filePath,
            'file_size' => \Storage::size($filePath),
            'processed_records' => $export->total_records,
            'completed_at' => now(),
        ]);
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        $export = Export::find($this->exportId);
        
        if ($export) {
            $export->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'completed_at' => now(),
            ]);
        }

        Log::error("Export job permanently failed for export {$this->exportId}: " . $exception->getMessage());
    }
}