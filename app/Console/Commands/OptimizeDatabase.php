<?php

namespace App\Console\Commands;

use App\Services\DatabaseOptimizationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class OptimizeDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:optimize {--analyze} {--vacuum} {--indexes} {--recommendations}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Analyze and optimize database performance';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $optimizationService = new DatabaseOptimizationService();

        $this->info('🔍 Database Performance Analysis');
        $this->newLine();

        if ($this->option('analyze')) {
            $this->info('📊 Updating table statistics...');
            DB::statement('ANALYZE');
            $this->info('✅ Table statistics updated successfully');
            $this->newLine();
        }

        if ($this->option('vacuum')) {
            $this->info('🧹 Checking tables that need VACUUM...');
            $maintenance = $optimizationService->performMaintenance();
            
            if (isset($maintenance['vacuum_needed'])) {
                $this->warn('Tables needing VACUUM:');
                foreach ($maintenance['vacuum_needed'] as $table) {
                    $this->line("  - {$table}");
                }
                $this->info('Run: VACUUM ANALYZE table_name; for each table');
            } else {
                $this->info('✅ No tables require immediate vacuuming');
            }
            $this->newLine();
        }

        if ($this->option('indexes')) {
            $this->info('📈 Analyzing index usage...');
            $analysis = $optimizationService->analyzeSlowQueries();
            
            if (!empty($analysis['missing_indexes'])) {
                $this->warn('Tables with high sequential scan ratio:');
                foreach ($analysis['missing_indexes'] as $recommendation) {
                    $this->line("  - {$recommendation['table']}: {$recommendation['recommendation']}");
                    $this->line("    Sequential scans: {$recommendation['seq_scans']}, Index scans: {$recommendation['index_scans']}");
                }
            }

            if (!empty($analysis['unused_indexes'])) {
                $this->warn('Unused indexes (consider dropping):');
                foreach ($analysis['unused_indexes'] as $index) {
                    $this->line("  - {$index['table']}.{$index['index']} (used {$index['scans']} times)");
                }
            }
            $this->newLine();
        }

        if ($this->option('recommendations')) {
            $this->info('💡 Optimization Recommendations:');
            $recommendations = $optimizationService->getOptimizationRecommendations();
            
            $this->warn('Immediate Actions:');
            foreach ($recommendations['immediate_actions'] as $action) {
                $this->line("  • {$action}");
            }
            
            $this->newLine();
            $this->warn('Laravel Optimizations:');
            foreach ($recommendations['laravel_optimizations'] as $optimization) {
                $this->line("  • {$optimization}");
            }
            
            $this->newLine();
            $this->warn('Database Maintenance:');
            foreach ($recommendations['database_maintenance'] as $maintenance) {
                $this->line("  • {$maintenance}");
            }
        }

        if (!$this->option('analyze') && !$this->option('vacuum') && !$this->option('indexes') && !$this->option('recommendations')) {
            $this->info('Use --help to see available options');
            $this->info('Quick start: php artisan db:optimize --recommendations');
        }

        return Command::SUCCESS;
    }
}
