<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Export;
use App\Models\ExportTemplate;
use App\Models\ExportSchedule;
use App\Models\ExportAuditLog;
use App\Models\SystemBranding;
use App\Models\User;

class ExportSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding Export System data...');

        // Create some users if they don't exist
        $users = User::count() > 0 ? User::limit(5)->get() : User::factory(5)->create();
        
        // Create or update system branding configuration
        $this->command->info('Creating system branding configuration...');
        $existingBranding = SystemBranding::first();
        
        if (!$existingBranding) {
            SystemBranding::factory()
                ->withFullBranding()
                ->create();
        } else {
            // Update existing branding with export-specific fields if not already set
            if (!$existingBranding->export_logo_path) {
                $existingBranding->update([
                    'export_logo_path' => 'branding/export-logos/' . fake()->uuid() . '.png',
                    'export_watermark_path' => 'branding/export-watermarks/' . fake()->uuid() . '.png',
                    'letterhead_config' => [
                        'company_name' => fake()->company(),
                        'address' => fake()->address(),
                        'phone' => fake()->phoneNumber(),
                        'email' => fake()->companyEmail(),
                        'website' => fake()->url(),
                        'logo_position' => 'top-left',
                        'logo_width' => 150,
                        'logo_height' => 50,
                        'header_height' => 80,
                        'include_border' => false,
                        'text_color' => '#000000',
                        'background_color' => '#ffffff',
                    ],
                    'watermark_config' => [
                        'text' => fake()->company(),
                        'opacity' => 0.12,
                        'position' => 'center',
                        'rotation' => 45,
                        'font_size' => 48,
                        'font_family' => 'Arial',
                        'color' => '#cccccc',
                    ],
                    'export_font_settings' => [
                        'monospace_font' => 'Courier New',
                        'base_font_size' => 12,
                        'heading_font_size' => 16,
                        'small_font_size' => 10,
                        'line_height' => 1.4,
                    ],
                ]);
            }
        }

        // Create export templates
        $this->command->info('Creating export templates...');
        $templates = collect();
        
        // Public templates
        $publicTemplates = ExportTemplate::factory(10)
            ->public()
            ->create([
                'created_by' => $users->random()->id,
            ]);
        $templates = $templates->merge($publicTemplates);

        // Private templates
        $privateTemplates = ExportTemplate::factory(15)
            ->private()
            ->create([
                'created_by' => $users->random()->id,
            ]);
        $templates = $templates->merge($privateTemplates);

        // Create specific report type templates
        $reportTypes = ['vehicle_report', 'driver_report', 'maintenance_report', 'utilization_report', 'financial_report'];
        foreach ($reportTypes as $reportType) {
            ExportTemplate::factory(2)
                ->forReportType($reportType)
                ->withBranding()
                ->create([
                    'created_by' => $users->random()->id,
                    'name' => ucfirst(str_replace('_', ' ', $reportType)) . ' Template',
                ]);
        }

        // Create export schedules
        $this->command->info('Creating export schedules...');
        ExportSchedule::factory(8)
            ->active()
            ->daily()
            ->emailDelivery()
            ->create([
                'template_id' => $templates->random()->id,
                'created_by' => $users->random()->id,
            ]);

        ExportSchedule::factory(5)
            ->active()
            ->weekly()
            ->create([
                'template_id' => $templates->random()->id,
                'created_by' => $users->random()->id,
            ]);

        ExportSchedule::factory(3)
            ->monthly()
            ->s3Delivery()
            ->create([
                'template_id' => $templates->random()->id,
                'created_by' => $users->random()->id,
            ]);

        // Create some schedules due to run
        ExportSchedule::factory(2)
            ->dueToRun()
            ->create([
                'template_id' => $templates->random()->id,
                'created_by' => $users->random()->id,
            ]);

        // Create exports with various statuses
        $this->command->info('Creating exports...');
        
        // Completed exports
        $completedExports = Export::factory(30)
            ->completed()
            ->create([
                'user_id' => $users->random()->id,
                'template_id' => $templates->random()->id,
            ]);

        // Processing exports
        Export::factory(5)
            ->processing()
            ->create([
                'user_id' => $users->random()->id,
                'template_id' => $templates->random()->id,
            ]);

        // Pending exports
        Export::factory(8)
            ->pending()
            ->create([
                'user_id' => $users->random()->id,
                'template_id' => $templates->random()->id,
            ]);

        // Failed exports
        Export::factory(12)
            ->failed()
            ->create([
                'user_id' => $users->random()->id,
                'template_id' => $templates->random()->id,
            ]);

        // High priority exports
        Export::factory(3)
            ->highPriority()
            ->pending()
            ->create([
                'user_id' => $users->random()->id,
                'template_id' => $templates->random()->id,
            ]);

        // Create audit logs for completed exports
        $this->command->info('Creating audit logs...');
        foreach ($completedExports->take(20) as $export) {
            // Create a sequence of audit logs for each export
            ExportAuditLog::factory()
                ->created()
                ->create([
                    'export_id' => $export->id,
                    'user_id' => $export->user_id,
                    'created_at' => $export->requested_at,
                ]);

            ExportAuditLog::factory()
                ->started()
                ->create([
                    'export_id' => $export->id,
                    'user_id' => $export->user_id,
                    'created_at' => $export->started_at,
                ]);

            // Add some progress updates
            for ($i = 1; $i <= 3; $i++) {
                ExportAuditLog::factory()
                    ->forAction(ExportAuditLog::ACTION_PROGRESS_UPDATED)
                    ->create([
                        'export_id' => $export->id,
                        'user_id' => $export->user_id,
                        'created_at' => $export->started_at->addMinutes($i * 2),
                        'details' => [
                            'progress_percentage' => $i * 25,
                            'stage' => ['extracting', 'processing', 'formatting'][$i - 1] ?? 'finalizing',
                            'records_processed' => $i * 1000,
                        ],
                    ]);
            }

            ExportAuditLog::factory()
                ->completed()
                ->create([
                    'export_id' => $export->id,
                    'user_id' => $export->user_id,
                    'created_at' => $export->completed_at,
                ]);

            // Add some download logs
            if (rand(1, 100) <= 70) { // 70% chance of being downloaded
                ExportAuditLog::factory()
                    ->downloaded()
                    ->create([
                        'export_id' => $export->id,
                        'user_id' => $export->user_id,
                        'created_at' => $export->completed_at->addMinutes(rand(5, 120)),
                    ]);
            }
        }

        // Create audit logs for failed exports
        $failedExports = Export::where('status', Export::STATUS_FAILED)->limit(10)->get();
        foreach ($failedExports as $export) {
            ExportAuditLog::factory()
                ->created()
                ->create([
                    'export_id' => $export->id,
                    'user_id' => $export->user_id,
                    'created_at' => $export->requested_at,
                ]);

            ExportAuditLog::factory()
                ->started()
                ->create([
                    'export_id' => $export->id,
                    'user_id' => $export->user_id,
                    'created_at' => $export->started_at,
                ]);

            // Add retry attempts if any
            for ($i = 0; $i < $export->retry_count; $i++) {
                ExportAuditLog::factory()
                    ->forAction(ExportAuditLog::ACTION_RETRIED)
                    ->create([
                        'export_id' => $export->id,
                        'user_id' => $export->user_id,
                        'created_at' => $export->started_at->addMinutes(($i + 1) * 10),
                    ]);
            }

            ExportAuditLog::factory()
                ->failed()
                ->create([
                    'export_id' => $export->id,
                    'user_id' => $export->user_id,
                    'created_at' => $export->completed_at,
                ]);
        }

        $this->command->info('Export System seeding completed!');
        $this->command->info('Created:');
        $this->command->info('- ' . SystemBranding::count() . ' system branding configuration');
        $this->command->info('- ' . ExportTemplate::count() . ' export templates');
        $this->command->info('- ' . ExportSchedule::count() . ' export schedules');
        $this->command->info('- ' . Export::count() . ' exports');
        $this->command->info('- ' . ExportAuditLog::count() . ' audit log entries');
    }
}