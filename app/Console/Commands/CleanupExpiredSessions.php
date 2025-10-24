<?php

namespace App\Console\Commands;

use App\Services\SessionManagementService;
use Illuminate\Console\Command;

class CleanupExpiredSessions extends Command
{
    protected $signature = 'sessions:cleanup';
    protected $description = 'Clean up expired user sessions';

    public function __construct(
        private SessionManagementService $sessionService
    ) {
        parent::__construct();
    }

    public function handle()
    {
        $this->info('Cleaning up expired sessions...');
        
        $cleaned = $this->sessionService->cleanExpiredSessions();
        
        $this->info("Cleaned up {$cleaned} expired sessions.");
        
        return 0;
    }
}