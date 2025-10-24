<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class FixAuthNullChecks extends Command
{
    protected $signature = 'fix:auth-null-checks';
    protected $description = 'Fix Auth::user() null check issues in TransportOfficer controllers';

    public function handle()
    {
        $this->info('Fixing Auth::user() null check issues...');

        $controllers = [
            'app/Http/Controllers/TransportOfficer/DriverTrainingController.php',
            'app/Http/Controllers/TransportOfficer/InventoryController.php',
            'app/Http/Controllers/TransportOfficer/DashboardController.php',
            'app/Http/Controllers/TransportOfficer/MaintenanceController.php',
            'app/Http/Controllers/TransportOfficer/SafetyController.php',
            'app/Http/Controllers/TransportOfficer/DisposalController.php',
            'app/Http/Controllers/TransportOfficer/ServiceProviderController.php',
        ];

        $fixedCount = 0;

        foreach ($controllers as $controllerPath) {
            if (File::exists($controllerPath)) {
                $content = File::get($controllerPath);
                
                // Fix the pattern: if (!$user->isTransportOfficer()) {
                $pattern = '/if\s*\(\s*!\s*\$user->isTransportOfficer\(\)\s*\)\s*\{/';
                $replacement = 'if (!$user || !$user->isTransportOfficer()) {';
                
                $newContent = preg_replace($pattern, $replacement, $content);
                
                if ($newContent !== $content) {
                    File::put($controllerPath, $newContent);
                    $fixedCount++;
                    $this->line("✓ Fixed: " . basename($controllerPath));
                }
            }
        }

        $this->info("✅ Fixed {$fixedCount} controller files");
        return Command::SUCCESS;
    }
}