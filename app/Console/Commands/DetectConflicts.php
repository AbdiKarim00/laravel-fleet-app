<?php

namespace App\Console\Commands;

use App\Services\ConflictResolutionService;
use Illuminate\Console\Command;

class DetectConflicts extends Command
{
    protected $signature = 'conflicts:detect {--auto-resolve : Attempt to automatically resolve conflicts}';
    protected $description = 'Detect conflicts across the fleet management system';

    public function __construct(
        private ConflictResolutionService $conflictService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Starting conflict detection...');

        // Detect all conflicts
        $detectionResult = $this->conflictService->detectAllConflicts();

        $this->info("Conflict detection completed:");
        $this->line("  - Total conflicts detected: {$detectionResult['total_detected']}");

        // Display breakdown by type
        foreach ($detectionResult['by_type'] as $type => $count) {
            if ($count > 0) {
                $this->line("  - " . ucwords(str_replace('_', ' ', $type)) . ": {$count}");
            }
        }

        // Auto-resolve if requested
        if ($this->option('auto-resolve')) {
            $this->info('Attempting automatic conflict resolution...');
            
            $resolutionResult = $this->conflictService->autoResolveConflicts();
            
            $this->info("Auto-resolution completed:");
            $this->line("  - Conflicts auto-resolved: {$resolutionResult['total_resolved']}");
            
            foreach ($resolutionResult['resolutions'] as $resolution) {
                $this->line("    ✓ Conflict #{$resolution['conflict_id']}: {$resolution['notes']}");
            }
        }

        return Command::SUCCESS;
    }
}