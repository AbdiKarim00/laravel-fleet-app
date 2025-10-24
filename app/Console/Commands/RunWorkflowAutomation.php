<?php

namespace App\Console\Commands;

use App\Jobs\ProcessWorkflowAutomation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RunWorkflowAutomation extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'workflow:automate 
                            {type? : Type of automation to run (auto-approval, escalation, provisioning, cleanup, all)}
                            {--queue : Run automation jobs in queue}
                            {--force : Force run even if conditions are not met}';

    /**
     * The console command description.
     */
    protected $description = 'Run workflow automation processes';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $type = $this->argument('type') ?? 'all';
        $useQueue = $this->option('queue');
        $force = $this->option('force');

        $this->info('Starting workflow automation...');
        $this->newLine();

        $automationTypes = $type === 'all' 
            ? ['auto-approval', 'escalation', 'provisioning', 'cleanup']
            : [$type];

        $successCount = 0;
        $failureCount = 0;

        foreach ($automationTypes as $automationType) {
            try {
                $this->line("Running {$automationType} automation...");

                if ($useQueue) {
                    // Dispatch to queue
                    ProcessWorkflowAutomation::dispatch($automationType);
                    $this->info("  ✓ {$automationType} automation queued");
                } else {
                    // Run synchronously
                    ProcessWorkflowAutomation::dispatchSync($automationType);
                    $this->info("  ✓ {$automationType} automation completed");
                }

                $successCount++;

            } catch (\Exception $e) {
                $this->error("  ✗ {$automationType} automation failed: {$e->getMessage()}");
                $failureCount++;

                Log::error('Workflow automation command failed', [
                    'type' => $automationType,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->newLine();
        $this->info("Workflow automation summary:");
        $this->table(
            ['Status', 'Count'],
            [
                ['Successful', $successCount],
                ['Failed', $failureCount],
                ['Total', $successCount + $failureCount],
            ]
        );

        if ($failureCount > 0) {
            $this->warn("Some automation processes failed. Check logs for details.");
            return self::FAILURE;
        }

        $this->info("All automation processes completed successfully.");
        return self::SUCCESS;
    }
}