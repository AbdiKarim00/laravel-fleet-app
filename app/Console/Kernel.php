<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Run license checks weekly on Mondays at 8 AM
        $schedule->command('licenses:check')->weeklyOn(1, '08:00');
        
        // Run compliance checks weekly on Tuesdays at 9 AM
        $schedule->command('compliance:check --generate-alerts')->weeklyOn(2, '09:00');
        
        // Run vehicle condition monitoring daily at 6 AM
        $schedule->command('vehicles:monitor-conditions')->dailyAt('06:00');
        
        // Run vehicle assignment monitoring every hour
        $schedule->command('vehicles:monitor-assignments')->hourly();
        
        // Update vehicle financials daily at midnight
        $schedule->command('vehicles:update-financials')->dailyAt('00:00');
        
        // Monitor pool utilization and generate alerts hourly
        $schedule->command('pools:monitor-utilization')->hourly();
        
        // Process workflow escalations every 4 hours
        $schedule->command('workflows:process-escalations')->cron('0 */4 * * *');
        
        // Detect conflicts every 2 hours
        $schedule->command('conflicts:detect')->cron('0 */2 * * *');
        
        // Auto-resolve conflicts daily at 2 AM
        $schedule->command('conflicts:detect --auto-resolve')->dailyAt('02:00');
        
        // Send scheduled notifications every hour
        $schedule->command('notifications:send-scheduled')->hourly();
        
        // Clean up expired sessions every hour
        $schedule->command('sessions:cleanup')->hourly();
        
        // === ACCESS REQUEST WORKFLOW AUTOMATION ===
        
        // Auto-approve eligible requests every 15 minutes
        $schedule->command('workflow:automate auto-approval --queue')
                 ->everyFifteenMinutes()
                 ->withoutOverlapping()
                 ->runInBackground();
        
        // Check for escalations every hour
        $schedule->command('workflow:automate escalation --queue')
                 ->hourly()
                 ->withoutOverlapping()
                 ->runInBackground();
        
        // Provision approved users every 30 minutes
        $schedule->command('workflow:automate provisioning --queue')
                 ->everyThirtyMinutes()
                 ->withoutOverlapping()
                 ->runInBackground();
        
        // Clean up expired requests and emergency access daily at 2 AM
        $schedule->command('workflow:automate cleanup')
                 ->dailyAt('02:00')
                 ->withoutOverlapping();
        
        // Monitor workflow health every 10 minutes
        $schedule->command('workflow:monitor')
                 ->everyTenMinutes()
                 ->withoutOverlapping()
                 ->runInBackground();
        
        // Retry failed emails every hour
        $schedule->command('emails:retry-failed')
                 ->hourly()
                 ->withoutOverlapping()
                 ->runInBackground();
        
        // === DOCUMENT MANAGEMENT AUTOMATION ===
        
        // Check document expiry daily at 7 AM
        $schedule->command('documents:check-expiry')
                 ->dailyAt('07:00')
                 ->withoutOverlapping();
        
        // Check training certificate renewals weekly on Wednesdays at 9 AM
        $schedule->command('documents:check-training')
                 ->weeklyOn(3, '09:00')
                 ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}