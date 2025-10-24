<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderWorkOrder;
use App\Models\Vehicle;
use App\Models\User;

class TestServiceProviders extends Command
{
    protected $signature = 'test:service-providers';
    protected $description = 'Test Service Provider Management System';

    public function handle()
    {
        $this->info('🧪 Testing Service Provider Management System...');
        
        // Test 1: Create Service Provider
        $this->info("\n🧪 Testing Service Provider Creation...");
        try {
            $provider = ServiceProvider::create([
                'name' => 'Test Auto Garage ' . now()->timestamp,
                'contact_person' => 'John Test',
                'phone' => '+254 700 000 000',
                'email' => 'test@garage.com',
                'address' => 'Test Address, Nairobi',
                'location' => 'Test Area, Nairobi',
                'services_offered' => ['oil_change', 'brake_service'],
                'created_by' => User::first()->id ?? 1,
            ]);
            $this->info("✅ Service Provider created: {$provider->name} (ID: {$provider->id})");
        } catch (\Exception $e) {
            $this->error("❌ Failed to create service provider: " . $e->getMessage());
        }

        // Test 2: Test Spending Policy
        $this->info("\n🧪 Testing Spending Policy...");
        try {
            $provider = ServiceProvider::first();
            if ($provider) {
                // Test normal amount
                $result = $provider->canReceiveWorkOrder(10000);
                if ($result['allowed']) {
                    $this->info("✅ Normal amount (KES 10,000) allowed");
                } else {
                    $this->error("❌ Normal amount rejected: {$result['reason']}");
                }
                
                // Test excessive amount
                $result = $provider->canReceiveWorkOrder(60000);
                if (!$result['allowed']) {
                    $this->info("✅ Excessive amount (KES 60,000) correctly rejected: {$result['reason']}");
                } else {
                    $this->error("❌ Excessive amount incorrectly allowed");
                }
            }
        } catch (\Exception $e) {
            $this->error("❌ Policy test failed: " . $e->getMessage());
        }

        // Test 3: Test Performance Ranking
        $this->info("\n🧪 Testing Performance Ranking...");
        try {
            $providers = ServiceProvider::getProvidersForAssignment('oil_change');
            $this->info("✅ Found " . $providers->count() . " providers for oil_change service");
            foreach ($providers->take(3) as $provider) {
                $rating = $provider->average_rating ?? 'No rating';
                $this->line("  - {$provider->name} (Rating: {$rating})");
            }
        } catch (\Exception $e) {
            $this->error("❌ Performance ranking test failed: " . $e->getMessage());
        }

        // Test 4: Test Work Order Timeline Suggestions
        $this->info("\n🧪 Testing Work Order Timeline Suggestions...");
        try {
            $emergencyDate = ServiceProviderWorkOrder::getSuggestedCompletionDate('Emergency brake repair');
            $standardDate = ServiceProviderWorkOrder::getSuggestedCompletionDate('Oil change service');
            $majorDate = ServiceProviderWorkOrder::getSuggestedCompletionDate('Engine overhaul');
            
            $this->info("✅ Emergency repair suggested: " . $emergencyDate->format('Y-m-d H:i'));
            $this->info("✅ Standard repair suggested: " . $standardDate->format('Y-m-d'));
            $this->info("✅ Major repair suggested: " . $majorDate->format('Y-m-d'));
        } catch (\Exception $e) {
            $this->error("❌ Timeline suggestion test failed: " . $e->getMessage());
        }

        // Test 5: Test Model Relationships
        $this->info("\n🧪 Testing Model Relationships...");
        try {
            $provider = ServiceProvider::with(['workOrders', 'createdBy'])->first();
            if ($provider) {
                $this->info("✅ Provider relationships loaded:");
                $this->line("  - Work Orders: " . $provider->workOrders->count());
                $this->line("  - Created By: " . ($provider->createdBy->name ?? 'Unknown'));
                $this->line("  - Monthly Spending: KES " . number_format($provider->getMonthlySpending()));
                $this->line("  - Needs Review: " . ($provider->needsPerformanceReview() ? 'Yes' : 'No'));
            }
        } catch (\Exception $e) {
            $this->error("❌ Relationship test failed: " . $e->getMessage());
        }

        // Test 6: Test Work Order Creation
        $this->info("\n🧪 Testing Work Order Creation...");
        try {
            $provider = ServiceProvider::first();
            $vehicle = Vehicle::first();
            $user = User::first();
            
            if ($provider && $vehicle && $user) {
                $workOrder = ServiceProviderWorkOrder::create([
                    'service_provider_id' => $provider->id,
                    'vehicle_id' => $vehicle->id,
                    'work_description' => 'Test oil change service',
                    'assigned_date' => now()->toDateString(),
                    'expected_completion_date' => now()->addDays(3)->toDateString(),
                    'estimated_cost' => 5000,
                    'assigned_by' => $user->id,
                ]);
                $this->info("✅ Work Order created: {$workOrder->work_order_number}");
                
                // Test completion
                $workOrder->markAsCompleted($user, [
                    'actual_completion_date' => now()->toDateString(),
                    'actual_cost' => 4500,
                    'quality_rating' => 'good',
                    'completion_notes' => 'Work completed successfully'
                ]);
                $this->info("✅ Work Order completed and rated");
                
                // Update provider calculated fields
                $provider->updateCalculatedFields();
                $this->info("✅ Provider metrics updated");
            }
        } catch (\Exception $e) {
            $this->error("❌ Work Order test failed: " . $e->getMessage());
        }

        $this->info("\n🎉 Service Provider System Tests Complete!");
        $this->info("📊 Summary:");
        $this->line("  - Total Providers: " . ServiceProvider::count());
        $this->line("  - Total Work Orders: " . ServiceProviderWorkOrder::count());
        $this->line("  - Active Providers: " . ServiceProvider::active()->count());
        $this->line("  - Completed Orders: " . ServiceProviderWorkOrder::completed()->count());
    }
}
