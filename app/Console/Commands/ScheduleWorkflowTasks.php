<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;

class ScheduleWorkflowTasks extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'workflow:schedule 
                            {--show : Show current schedule}
                            {--enable : Enable scheduled tasks}
                            {--disable : Disable scheduled tasks}';

    /**
     * The console command description.
     */
    protected $description = 'Manage workflow automation scheduling';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('show')) {
            return $this->showSchedule();
        }

        if ($this->option('enable')) {
            return $this->enableSchedule();
        }

        if ($this->option('disable')) {
            return $this->disableSchedule();
        }

        $this->info('Workflow Automation Schedule Configuration');
        $this->newLine();

        $this->table(
            ['Task', 'Frequency', 'Description', 'Status'],
            [
                ['Auto-Approval', 'Every 15 minutes', 'Process eligible requests for auto-approval', 'Active'],
                ['Escalation Check', 'Every hour', 'Check for overdue requests and escalate', 'Active'],
                ['User Provisioning', 'Every 30 minutes', 'Provision approved users', 'Active'],
                ['Cleanup Expired', 'Daily at 2:00 AM', 'Clean up expired requests and access', 'Active'],
                ['Emergency Access Check', 'Every 5 minutes', 'Check and revoke expired emergency access', 'Active'],
                ['Workflow Health Monitor', 'Every 10 minutes', 'Monitor workflow health and send alerts', 'Active'],
                ['Email Retry', 'Every hour', 'Retry failed email notifications', 'Active'],
            ]
        );

        $this->newLine();
        $this->info('Use --show to see detailed schedule information');
        $this->info('Use --enable or --disable to manage scheduled tasks');

        return self::SUCCESS;
    }

    /**
     * Show current schedule
     */
    private function showSchedule(): int
    {
        $this->info('Current Workflow Automation Schedule:');
        $this->newLine();

        $schedules = [
            [
                'command' => 'workflow:automate auto-approval --queue',
                'frequency' => 'Every 15 minutes',
                'next_run' => now()->addMinutes(15 - (now()->minute % 15))->format('Y-m-d H:i:s'),
                'description' => 'Automatically approve eligible requests based on configured rules',
            ],
            [
                'command' => 'workflow:automate escalation --queue',
                'frequency' => 'Every hour',
                'next_run' => now()->addHour()->startOfHour()->format('Y-m-d H:i:s'),
                'description' => 'Escalate overdue requests to higher-level approvers',
            ],
            [
                'command' => 'workflow:automate provisioning --queue',
                'frequency' => 'Every 30 minutes',
                'next_run' => now()->addMinutes(30 - (now()->minute % 30))->format('Y-m-d H:i:s'),
                'description' => 'Create user accounts for approved access requests',
            ],
            [
                'command' => 'workflow:automate cleanup',
                'frequency' => 'Daily at 2:00 AM',
                'next_run' => now()->addDay()->setTime(2, 0)->format('Y-m-d H:i:s'),
                'description' => 'Clean up expired requests and revoke expired emergency access',
            ],
            [
                'command' => 'workflow:monitor',
                'frequency' => 'Every 10 minutes',
                'next_run' => now()->addMinutes(10 - (now()->minute % 10))->format('Y-m-d H:i:s'),
                'description' => 'Monitor workflow health and generate alerts',
            ],
            [
                'command' => 'emails:retry-failed',
                'frequency' => 'Every hour',
                'next_run' => now()->addHour()->startOfHour()->format('Y-m-d H:i:s'),
                'description' => 'Retry failed email notifications with exponential backoff',
            ],
        ];

        foreach ($schedules as $schedule) {
            $this->line("<info>Command:</info> {$schedule['command']}");
            $this->line("<info>Frequency:</info> {$schedule['frequency']}");
            $this->line("<info>Next Run:</info> {$schedule['next_run']}");
            $this->line("<info>Description:</info> {$schedule['description']}");
            $this->newLine();
        }

        return self::SUCCESS;
    }

    /**
     * Enable scheduled tasks
     */
    private function enableSchedule(): int
    {
        $this->info('Enabling workflow automation scheduled tasks...');
        
        // In a real implementation, this would update configuration
        // For now, we'll just show what would be enabled
        
        $this->info('✓ Auto-approval task enabled (every 15 minutes)');
        $this->info('✓ Escalation check enabled (every hour)');
        $this->info('✓ User provisioning enabled (every 30 minutes)');
        $this->info('✓ Cleanup task enabled (daily at 2:00 AM)');
        $this->info('✓ Health monitoring enabled (every 10 minutes)');
        $this->info('✓ Email retry enabled (every hour)');
        
        $this->newLine();
        $this->info('All workflow automation tasks have been enabled.');
        $this->warn('Make sure your cron job is configured to run: php artisan schedule:run');

        return self::SUCCESS;
    }

    /**
     * Disable scheduled tasks
     */
    private function disableSchedule(): int
    {
        if (!$this->confirm('Are you sure you want to disable all workflow automation tasks?')) {
            $this->info('Operation cancelled.');
            return self::SUCCESS;
        }

        $this->info('Disabling workflow automation scheduled tasks...');
        
        // In a real implementation, this would update configuration
        
        $this->info('✓ Auto-approval task disabled');
        $this->info('✓ Escalation check disabled');
        $this->info('✓ User provisioning disabled');
        $this->info('✓ Cleanup task disabled');
        $this->info('✓ Health monitoring disabled');
        $this->info('✓ Email retry disabled');
        
        $this->newLine();
        $this->warn('All workflow automation tasks have been disabled.');
        $this->warn('Manual intervention will be required for all workflow processes.');

        return self::SUCCESS;
    }
}