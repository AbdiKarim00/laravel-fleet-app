<?php

namespace App\Console\Commands;

use App\Services\PasswordResetService;
use Illuminate\Console\Command;

class CleanExpiredPasswordResetTokens extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'password-reset:clean-expired';

    /**
     * The console command description.
     */
    protected $description = 'Clean expired password reset tokens from the database';

    /**
     * Execute the console command.
     */
    public function handle(PasswordResetService $passwordResetService): int
    {
        $this->info('Cleaning expired password reset tokens...');

        $deletedCount = $passwordResetService->cleanExpiredTokens();

        if ($deletedCount > 0) {
            $this->info("Successfully deleted {$deletedCount} expired password reset tokens.");
        } else {
            $this->info('No expired password reset tokens found.');
        }

        // Show current statistics
        $stats = $passwordResetService->getResetTokenStats();
        $this->table(
            ['Status', 'Count'],
            [
                ['Active Tokens', $stats['active']],
                ['Expired Tokens', $stats['expired']],
                ['Total Tokens', $stats['total']],
            ]
        );

        return Command::SUCCESS;
    }
}