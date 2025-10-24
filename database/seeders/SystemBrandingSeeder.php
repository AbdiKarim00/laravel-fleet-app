<?php

namespace Database\Seeders;

use App\Models\SystemBranding;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class SystemBrandingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {
            // Check if system branding already exists
            if (SystemBranding::exists()) {
                $this->command->info('System branding configuration already exists. Skipping seeder.');
                return;
            }

            // Create default system branding configuration
            $branding = SystemBranding::createDefault();
            
            if ($branding) {
                $this->command->info('Default system branding configuration created successfully.');
                Log::info('SystemBrandingSeeder: Default branding configuration created', [
                    'branding_id' => $branding->id,
                    'primary_color' => $branding->primary_color,
                    'default_theme' => $branding->default_theme,
                ]);
            } else {
                $this->command->error('Failed to create default system branding configuration.');
                Log::error('SystemBrandingSeeder: Failed to create default branding configuration');
            }
            
        } catch (\Exception $e) {
            $this->command->error('Error creating system branding configuration: ' . $e->getMessage());
            Log::error('SystemBrandingSeeder: Exception occurred', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Re-throw the exception to ensure the seeder fails properly
            throw $e;
        }
    }
}
