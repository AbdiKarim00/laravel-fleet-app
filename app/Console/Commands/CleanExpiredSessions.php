<?php

namespace App\Console\Commands;

use App\Services\SessionManagementService;
use Illuminate\Console\Command;

class CleanExpiredSessions extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'sessions:clean-expired';

    /**
     * The console command description.
     */
    protected $description = 'Clean expired user sessions from the database';

    /**
     * Execute the console command.
     */
    public function handle(SessionManagementService $sessionService): int
    {
        $this->info('Cleaning expired sessions...');

        $expiredCount = $sessionService->cleanExpiredSessions();

        if ($expiredCount > 0) {
            $this->info("Successfully marked {$expiredCount} sessions as expired.");
        } else {
            $this->info('No expired sessions found.');
        }

        // Show current statistics
        $stats = $sessionService->getSessionStatistics();
        $this->table(
            ['Metric', 'Count'],
            [
                ['Active Sessions', $stats['active_sessions']],
                ['Total Sessions Today', $stats['total_sessions_today']],
                ['Unique Users Today', $stats['unique_users_today']],
                ['Expired Sessions Today', $stats['expired_sessions']],
            ]
        );

        return Command::SUCCESS;
    }
}