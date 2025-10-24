<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ReportExportService;

class CleanupExports extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'exports:cleanup {--days=1 : Number of days to keep exports}';

    /**
     * The console command description.
     */
    protected $description = 'Clean up old export files to free up storage space';

    /**
     * Execute the console command.
     */
    public function handle(ReportExportService $exportService): int
    {
        $this->info('Starting export cleanup...');
        
        $deletedCount = $exportService->cleanupOldExports();
        
        $this->info("Cleanup completed. Deleted {$deletedCount} old export files.");
        
        return Command::SUCCESS;
    }
}