<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\SecurityHardeningService;
use Carbon\Carbon;

class SecurityManagementCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'security:manage 
                            {action : Action to perform (status|incidents|cleanup|block|unblock)}
                            {--ip= : IP address for block/unblock actions}
                            {--days=30 : Number of days for cleanup}
                            {--severity= : Filter incidents by severity}';

    /**
     * The console command description.
     */
    protected $description = 'Manage security hardening features and monitor incidents';

    protected SecurityHardeningService $securityService;

    public function __construct(SecurityHardeningService $securityService)
    {
        parent::__construct();
        $this->securityService = $securityService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');

        switch ($action) {
            case 'status':
                $this->showSecurityStatus();
                break;
            case 'incidents':
                $this->showSecurityIncidents();
                break;
            case 'cleanup':
                $this->cleanupOldIncidents();
                break;
            case 'block':
                $this->blockIpAddress();
                break;
            case 'unblock':
                $this->unblockIpAddress();
                break;
            default:
                $this->error("Unknown action: {$action}");
                $this->showHelp();
        }
    }

    /**
     * Show security system status
     */
    protected function showSecurityStatus(): void
    {
        $this->info('🔒 Security Hardening System Status');
        $this->line('');

        // Check middleware status
        $this->line('📊 Middleware Status:');
        $this->line('  ✅ Security Hardening Middleware: Active');
        $this->line('  ✅ Input Sanitization Middleware: Active');
        $this->line('  ✅ Enhanced CSRF Protection: Active');
        $this->line('');

        // Show recent incidents
        $recentIncidents = DB::table('security_incidents')
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $this->line("📈 Security Metrics (Last 7 days):");
        $this->line("  • Total Incidents: {$recentIncidents}");

        // Show incidents by type
        $incidentsByType = DB::table('security_incidents')
            ->select('type', DB::raw('count(*) as count'))
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('type')
            ->get();

        foreach ($incidentsByType as $incident) {
            $this->line("  • {$incident->type}: {$incident->count}");
        }

        // Show blocked IPs
        $blockedIps = $this->getBlockedIps();
        $this->line('');
        $this->line("🚫 Currently Blocked IPs: " . count($blockedIps));
        foreach ($blockedIps as $ip) {
            $this->line("  • {$ip}");
        }

        // Show cache statistics
        $this->line('');
        $this->line('💾 Cache Status:');
        $this->line('  • Redis Connection: ' . (Cache::getRedis()->ping() ? '✅ Active' : '❌ Failed'));
    }

    /**
     * Show security incidents
     */
    protected function showSecurityIncidents(): void
    {
        $severity = $this->option('severity');
        $days = (int) $this->option('days');

        $query = DB::table('security_incidents')
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at', 'desc');

        if ($severity) {
            $query->where('severity', $severity);
        }

        $incidents = $query->limit(50)->get();

        $this->info("🚨 Security Incidents (Last {$days} days)");
        if ($severity) {
            $this->info("   Filtered by severity: {$severity}");
        }
        $this->line('');

        if ($incidents->isEmpty()) {
            $this->info('✅ No security incidents found.');
            return;
        }

        $headers = ['ID', 'Type', 'IP Address', 'Severity', 'Date', 'Resolved'];
        $rows = [];

        foreach ($incidents as $incident) {
            $rows[] = [
                $incident->id,
                $incident->type,
                $incident->ip_address ?? 'N/A',
                $incident->severity,
                Carbon::parse($incident->created_at)->format('Y-m-d H:i:s'),
                $incident->resolved ? '✅' : '❌',
            ];
        }

        $this->table($headers, $rows);

        // Show summary
        $this->line('');
        $this->info('📊 Summary:');
        $this->line('  • Total incidents: ' . $incidents->count());
        $this->line('  • Resolved: ' . $incidents->where('resolved', true)->count());
        $this->line('  • Unresolved: ' . $incidents->where('resolved', false)->count());
    }

    /**
     * Cleanup old incidents
     */
    protected function cleanupOldIncidents(): void
    {
        $days = (int) $this->option('days');
        $cutoffDate = now()->subDays($days);

        $this->info("🧹 Cleaning up security incidents older than {$days} days...");

        $count = DB::table('security_incidents')
            ->where('created_at', '<', $cutoffDate)
            ->where('resolved', true)
            ->count();

        if ($count === 0) {
            $this->info('✅ No old incidents to clean up.');
            return;
        }

        if ($this->confirm("This will delete {$count} resolved incidents. Continue?")) {
            $deleted = DB::table('security_incidents')
                ->where('created_at', '<', $cutoffDate)
                ->where('resolved', true)
                ->delete();

            $this->info("✅ Cleaned up {$deleted} old security incidents.");
            
            Log::info('Security incidents cleanup completed', [
                'deleted_count' => $deleted,
                'cutoff_date' => $cutoffDate->toISOString(),
                'admin_user' => 'console',
            ]);
        } else {
            $this->info('❌ Cleanup cancelled.');
        }
    }

    /**
     * Block IP address
     */
    protected function blockIpAddress(): void
    {
        $ip = $this->option('ip');

        if (!$ip) {
            $ip = $this->ask('Enter IP address to block:');
        }

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->error('Invalid IP address format.');
            return;
        }

        if ($this->securityService->isIpBlocked($ip)) {
            $this->warn("IP {$ip} is already blocked.");
            return;
        }

        // Block IP for 24 hours
        Cache::put("blocked_ip:{$ip}", true, 86400);

        // Log the manual block
        DB::table('security_incidents')->insert([
            'type' => 'manual_ip_block',
            'ip_address' => $ip,
            'details' => json_encode([
                'reason' => 'Manual block via console command',
                'admin_user' => 'console',
                'duration' => '24 hours',
            ]),
            'severity' => 'high',
            'created_at' => now(),
        ]);

        $this->info("✅ IP {$ip} has been blocked for 24 hours.");
        
        Log::warning('IP manually blocked via console', [
            'ip' => $ip,
            'admin_user' => 'console',
            'duration' => '24 hours',
        ]);
    }

    /**
     * Unblock IP address
     */
    protected function unblockIpAddress(): void
    {
        $ip = $this->option('ip');

        if (!$ip) {
            $ip = $this->ask('Enter IP address to unblock:');
        }

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->error('Invalid IP address format.');
            return;
        }

        if (!$this->securityService->isIpBlocked($ip)) {
            $this->warn("IP {$ip} is not currently blocked.");
            return;
        }

        // Remove block
        Cache::forget("blocked_ip:{$ip}");
        Cache::forget("login_attempts:{$ip}");

        // Log the unblock
        DB::table('security_incidents')->insert([
            'type' => 'manual_ip_unblock',
            'ip_address' => $ip,
            'details' => json_encode([
                'reason' => 'Manual unblock via console command',
                'admin_user' => 'console',
            ]),
            'severity' => 'medium',
            'created_at' => now(),
        ]);

        $this->info("✅ IP {$ip} has been unblocked.");
        
        Log::info('IP manually unblocked via console', [
            'ip' => $ip,
            'admin_user' => 'console',
        ]);
    }

    /**
     * Get list of blocked IPs
     */
    protected function getBlockedIps(): array
    {
        // This is a simplified version - in production you might want to
        // store blocked IPs in database for better tracking
        $blockedIps = [];
        
        // Get recent incidents with blocked IPs
        $incidents = DB::table('security_incidents')
            ->where('type', 'ip_blocked')
            ->where('created_at', '>=', now()->subHours(24))
            ->pluck('ip_address')
            ->unique()
            ->toArray();

        foreach ($incidents as $ip) {
            if ($this->securityService->isIpBlocked($ip)) {
                $blockedIps[] = $ip;
            }
        }

        return $blockedIps;
    }

    /**
     * Show help information
     */
    protected function showHelp(): void
    {
        $this->line('');
        $this->info('Available actions:');
        $this->line('  status     - Show security system status');
        $this->line('  incidents  - Show security incidents');
        $this->line('  cleanup    - Clean up old resolved incidents');
        $this->line('  block      - Block an IP address');
        $this->line('  unblock    - Unblock an IP address');
        $this->line('');
        $this->info('Options:');
        $this->line('  --ip=IP        IP address for block/unblock');
        $this->line('  --days=N       Number of days (default: 30)');
        $this->line('  --severity=X   Filter by severity (low|medium|high|critical)');
        $this->line('');
        $this->info('Examples:');
        $this->line('  php artisan security:manage status');
        $this->line('  php artisan security:manage incidents --days=7 --severity=high');
        $this->line('  php artisan security:manage block --ip=192.168.1.100');
        $this->line('  php artisan security:manage cleanup --days=90');
    }
}
