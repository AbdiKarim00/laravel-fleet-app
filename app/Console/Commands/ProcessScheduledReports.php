<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ProcessScheduledReports extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:process-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process scheduled reports and generate them automatically';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Processing scheduled reports...');

        $reportService = app(\App\Services\ReportGenerationService::class);
        
        try {
            $reportService->processScheduledReports();
            $this->info('Scheduled reports processed successfully.');
        } catch (\Exception $e) {
            $this->error('Failed to process scheduled reports: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
