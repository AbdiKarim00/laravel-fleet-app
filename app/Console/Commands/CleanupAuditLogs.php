<?php

namespace App\Console\Commands;

use App\Services\AuditLogService;
use Illuminate\Console\Command;

class CleanupAuditLogs extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'audit:cleanup {--days=365 : Number of days to keep audit logs}';

    /**
     * The console command description.
     */
    protected $description = 'Clean up old audit logs to maintain database performance';

    /**
     * Execute the console command.
     */
    public function handle(AuditLogService $auditLogService): int
    {
        $days = (int) $this->option('days');
        
        $this->info("Cleaning up audit logs older than {$days} days...");
        
        $deletedCount = $auditLogService->cleanupOldLogs($days);
        
        $this->info("Successfully deleted {$deletedCount} old audit log entries.");
        
        return Command::SUCCESS;
    }
}
