<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SystemBrandingSeeder::class, // Create default system branding
            SystemAdminSeeder::class, // Create system admin user
            UserSeeder::class,
            TestUsersSeeder::class, // Create test users for different roles
            // UserRoleMigrationSeeder::class, // Migrate existing users to new roles - no longer needed for fresh install
            ProjectSeeder::class,
            PoolSeeder::class,
            DriverSeeder::class,
            VehicleSeeder::class,
            MaintenanceConfigurationSeeder::class, // Seed maintenance configurations
            MaintenanceWorkflowSeeder::class, // Seed maintenance records and schedules
            VehicleDocumentsSeeder::class, // Seed vehicle documents after vehicles are created
            RequestSeeder::class,
            AlertSeeder::class,
            AccessRequestSeeder::class, // Seed access requests with notifications
            MailTemplateSeeder::class, // Seed mail templates
            FuelCardSeeder::class,
            // Demo data for end-to-end driver management workflow
            DriverManagementDemoSeeder::class,
            // Service Provider Management System
            ServiceProviderSeeder::class, // Create service providers with work orders
            SearchLogSeeder::class, // Create search analytics data
            // Assignment Management System
            PendingAllocationsSeeder::class, // Create pending allocations for testing
            AssignmentAllocationSeeder::class, // Create assignments awaiting resource allocation
            AssignmentSeeder::class, // Create comprehensive assignment test data
            AssignmentClosureSeeder::class, // Create assignment closures and quality feedback
            // Insurance Claims Management System
            InsuranceProviderSeeder::class, // Create insurance providers
            InsuranceClaimSeeder::class, // Create sample insurance claims
        ]);
    }
}