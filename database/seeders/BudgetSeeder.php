<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Budget;
use App\Models\BudgetAllocation;
use App\Models\BudgetTransaction;
use App\Models\Department;
use App\Models\Pool;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;

class BudgetSeeder extends Seeder
{
    /**
     * Run the database seeds for Kenyan State Department Budget
     */
    public function run(): void
    {
        // Get or create a user for budget creation
        $user = User::first() ?? User::factory()->create([
            'name' => 'Budget Administrator',
            'email' => 'budget.admin@state.go.ke',
            'personal_number' => 'BUD001',
        ]);

        // Get or create departments
        $departments = [
            ['name' => 'Transport Department'],
            ['name' => 'Administration'],
            ['name' => 'Operations'],
        ];

        $createdDepartments = [];
        foreach ($departments as $dept) {
            $createdDepartments[] = Department::firstOrCreate(
                ['name' => $dept['name']],
                $dept
            );
        }

        // Get or create pools
        $pools = [
            ['name' => 'Executive Pool', 'pool_type' => 'executive'],
            ['name' => 'General Pool', 'pool_type' => 'general'],
            ['name' => 'Emergency Pool', 'pool_type' => 'emergency'],
        ];

        $createdPools = [];
        foreach ($pools as $pool) {
            $createdPools[] = Pool::firstOrCreate(
                ['name' => $pool['name']],
                $pool
            );
        }

        // Get or create projects
        $projects = [
            ['name' => 'Fleet Modernization Project', 'code' => 'FMP2025'],
            ['name' => 'Operational Efficiency Initiative', 'code' => 'OEI2025'],
            ['name' => 'Maintenance Optimization', 'code' => 'MO2025'],
        ];

        $createdProjects = [];
        foreach ($projects as $project) {
            $createdProjects[] = Project::firstOrCreate(
                ['code' => $project['code']],
                $project
            );
        }

        // Create FY 2024/2025 Budget for Kenyan State Department
        $budget = Budget::create([
            'name' => 'State Department Fleet Budget FY 2024/2025',
            'fiscal_year' => 2025,
            'total_amount' => 150000000.00, // KES 150 Million
            'currency' => 'KES',
            'start_date' => Carbon::create(2024, 7, 1), // Kenyan fiscal year starts July 1
            'end_date' => Carbon::create(2025, 6, 30),   // Ends June 30
            'status' => 'active',
            'budget_type' => 'operational',
            'ministry_code' => 'STATE-DEPT',
            'vote_head' => 'VH-1001',
            'program_code' => 'PROG-FLEET-001',
            'description' => 'Annual budget for State Department fleet operations including fuel, maintenance, vehicle acquisition, and operational costs.',
            'created_by' => $user->id,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        // Create budget allocations with Kenyan government context
        $allocations = [
            // Fuel allocation - largest expense
            [
                'category' => 'fuel',
                'subcategory' => 'petrol_diesel',
                'allocated_amount' => 45000000.00, // KES 45M (30%)
                'department_id' => $createdDepartments[0]->id,
                'pool_id' => null,
                'project_id' => null,
                'vehicle_type' => null,
                'economic_code' => '22010101', // GoK code for fuel
                'item_code' => 'FUEL-001',
                'funding_source' => 'exchequer',
                'quarter_1_amount' => 10000000.00,
                'quarter_2_amount' => 12000000.00,
                'quarter_3_amount' => 11000000.00,
                'quarter_4_amount' => 12000000.00,
            ],
            // Vehicle maintenance
            [
                'category' => 'maintenance',
                'subcategory' => 'routine_maintenance',
                'allocated_amount' => 30000000.00, // KES 30M (20%)
                'department_id' => $createdDepartments[0]->id,
                'pool_id' => $createdPools[1]->id,
                'project_id' => $createdProjects[2]->id,
                'vehicle_type' => null,
                'economic_code' => '22020201',
                'item_code' => 'MAINT-001',
                'funding_source' => 'exchequer',
                'quarter_1_amount' => 8000000.00,
                'quarter_2_amount' => 7000000.00,
                'quarter_3_amount' => 8000000.00,
                'quarter_4_amount' => 7000000.00,
            ],
            // Vehicle acquisition
            [
                'category' => 'vehicle_acquisition',
                'subcategory' => 'new_vehicles',
                'allocated_amount' => 40000000.00, // KES 40M (26.7%)
                'department_id' => $createdDepartments[0]->id,
                'pool_id' => null,
                'project_id' => $createdProjects[0]->id,
                'vehicle_type' => 'sedan',
                'economic_code' => '31010101', // Capital expenditure
                'item_code' => 'VEH-ACQ-001',
                'funding_source' => 'exchequer',
                'quarter_1_amount' => 15000000.00,
                'quarter_2_amount' => 10000000.00,
                'quarter_3_amount' => 10000000.00,
                'quarter_4_amount' => 5000000.00,
            ],
            // Insurance
            [
                'category' => 'insurance',
                'subcategory' => 'comprehensive_cover',
                'allocated_amount' => 12000000.00, // KES 12M (8%)
                'department_id' => $createdDepartments[1]->id,
                'pool_id' => null,
                'project_id' => null,
                'vehicle_type' => null,
                'economic_code' => '22030301',
                'item_code' => 'INS-001',
                'funding_source' => 'exchequer',
                'quarter_1_amount' => 6000000.00,
                'quarter_2_amount' => 2000000.00,
                'quarter_3_amount' => 2000000.00,
                'quarter_4_amount' => 2000000.00,
            ],
            // Driver allowances and training
            [
                'category' => 'personnel_costs',
                'subcategory' => 'driver_allowances',
                'allocated_amount' => 15000000.00, // KES 15M (10%)
                'department_id' => $createdDepartments[2]->id,
                'pool_id' => null,
                'project_id' => null,
                'vehicle_type' => null,
                'economic_code' => '21010101',
                'item_code' => 'PERS-001',
                'funding_source' => 'exchequer',
                'quarter_1_amount' => 3750000.00,
                'quarter_2_amount' => 3750000.00,
                'quarter_3_amount' => 3750000.00,
                'quarter_4_amount' => 3750000.00,
            ],
            // Emergency repairs and contingency
            [
                'category' => 'emergency_repairs',
                'subcategory' => 'urgent_repairs',
                'allocated_amount' => 8000000.00, // KES 8M (5.3%)
                'department_id' => $createdDepartments[0]->id,
                'pool_id' => $createdPools[2]->id,
                'project_id' => null,
                'vehicle_type' => null,
                'economic_code' => '22020202',
                'item_code' => 'EMRG-001',
                'funding_source' => 'exchequer',
                'quarter_1_amount' => 2000000.00,
                'quarter_2_amount' => 2000000.00,
                'quarter_3_amount' => 2000000.00,
                'quarter_4_amount' => 2000000.00,
            ],
        ];

        foreach ($allocations as $allocation) {
            BudgetAllocation::create(array_merge($allocation, ['budget_id' => $budget->id]));
        }

        // Create sample transactions to show spending patterns
        $this->createSampleTransactions($budget, $user);

        $this->command->info('Budget seeder completed successfully!');
        $this->command->info('Created budget: ' . $budget->name);
        $this->command->info('Total budget amount: KES ' . number_format($budget->total_amount, 2));
        $this->command->info('Budget allocations: ' . $budget->allocations->count());
        $this->command->info('Sample transactions: ' . $budget->transactions->count());
    }

    /**
     * Create sample transactions to demonstrate spending
     */
    private function createSampleTransactions(Budget $budget, User $user): void
    {
        $allocations = $budget->allocations;

        // Sample fuel transactions
        $fuelAllocation = $allocations->where('category', 'fuel')->first();
        if ($fuelAllocation) {
            BudgetTransaction::create([
                'budget_id' => $budget->id,
                'budget_allocation_id' => $fuelAllocation->id,
                'transaction_type' => 'expense',
                'category' => 'fuel',
                'subcategory' => 'petrol_diesel',
                'amount' => 2500000.00,
                'transaction_date' => Carbon::create(2024, 8, 15),
                'description' => 'Monthly fuel procurement - August 2024',
                'vendor_name' => 'Kenya Pipeline Company',
                'invoice_number' => 'KPC/2024/08/001',
                'lpo_number' => 'LPO/FUEL/2024/001',
                'payment_voucher' => 'PV/2024/08/001',
                'economic_code' => '22010101',
                'item_code' => 'FUEL-001',
                'funding_source' => 'exchequer',
                'status' => 'approved',
                'compliance_status' => 'compliant',
                'approved_by' => $user->id,
                'approved_at' => Carbon::create(2024, 8, 16),
                'created_by' => $user->id,
            ]);

            BudgetTransaction::create([
                'budget_id' => $budget->id,
                'budget_allocation_id' => $fuelAllocation->id,
                'transaction_type' => 'expense',
                'category' => 'fuel',
                'subcategory' => 'petrol_diesel',
                'amount' => 2800000.00,
                'transaction_date' => Carbon::create(2024, 9, 15),
                'description' => 'Monthly fuel procurement - September 2024',
                'vendor_name' => 'Kenya Pipeline Company',
                'invoice_number' => 'KPC/2024/09/001',
                'lpo_number' => 'LPO/FUEL/2024/002',
                'payment_voucher' => 'PV/2024/09/001',
                'economic_code' => '22010101',
                'item_code' => 'FUEL-001',
                'funding_source' => 'exchequer',
                'status' => 'approved',
                'compliance_status' => 'compliant',
                'approved_by' => $user->id,
                'approved_at' => Carbon::create(2024, 9, 16),
                'created_by' => $user->id,
            ]);
        }

        // Sample maintenance transactions
        $maintenanceAllocation = $allocations->where('category', 'maintenance')->first();
        if ($maintenanceAllocation) {
            BudgetTransaction::create([
                'budget_id' => $budget->id,
                'budget_allocation_id' => $maintenanceAllocation->id,
                'transaction_type' => 'expense',
                'category' => 'maintenance',
                'subcategory' => 'routine_maintenance',
                'amount' => 1500000.00,
                'transaction_date' => Carbon::create(2024, 8, 20),
                'description' => 'Quarterly vehicle servicing - Q1 FY2024/25',
                'vendor_name' => 'Associated Vehicle Assemblers',
                'invoice_number' => 'AVA/2024/08/001',
                'lpo_number' => 'LPO/MAINT/2024/001',
                'payment_voucher' => 'PV/2024/08/002',
                'economic_code' => '22020201',
                'item_code' => 'MAINT-001',
                'funding_source' => 'exchequer',
                'status' => 'approved',
                'compliance_status' => 'compliant',
                'approved_by' => $user->id,
                'approved_at' => Carbon::create(2024, 8, 21),
                'created_by' => $user->id,
            ]);
        }

        // Sample vehicle acquisition transaction
        $acquisitionAllocation = $allocations->where('category', 'vehicle_acquisition')->first();
        if ($acquisitionAllocation) {
            BudgetTransaction::create([
                'budget_id' => $budget->id,
                'budget_allocation_id' => $acquisitionAllocation->id,
                'transaction_type' => 'expense',
                'category' => 'vehicle_acquisition',
                'subcategory' => 'new_vehicles',
                'amount' => 8000000.00,
                'transaction_date' => Carbon::create(2024, 9, 1),
                'description' => 'Purchase of 2 Toyota Camry vehicles for executive use',
                'vendor_name' => 'Toyota Kenya',
                'invoice_number' => 'TK/2024/09/001',
                'lpo_number' => 'LPO/VEH/2024/001',
                'payment_voucher' => 'PV/2024/09/002',
                'economic_code' => '31010101',
                'item_code' => 'VEH-ACQ-001',
                'funding_source' => 'exchequer',
                'status' => 'approved',
                'compliance_status' => 'compliant',
                'approved_by' => $user->id,
                'approved_at' => Carbon::create(2024, 9, 2),
                'created_by' => $user->id,
            ]);
        }

        // Sample insurance transaction
        $insuranceAllocation = $allocations->where('category', 'insurance')->first();
        if ($insuranceAllocation) {
            BudgetTransaction::create([
                'budget_id' => $budget->id,
                'budget_allocation_id' => $insuranceAllocation->id,
                'transaction_type' => 'expense',
                'category' => 'insurance',
                'subcategory' => 'comprehensive_cover',
                'amount' => 5500000.00,
                'transaction_date' => Carbon::create(2024, 7, 15),
                'description' => 'Annual comprehensive insurance premium for fleet',
                'vendor_name' => 'Jubilee Insurance',
                'invoice_number' => 'JUB/2024/07/001',
                'lpo_number' => 'LPO/INS/2024/001',
                'payment_voucher' => 'PV/2024/07/001',
                'economic_code' => '22030301',
                'item_code' => 'INS-001',
                'funding_source' => 'exchequer',
                'status' => 'approved',
                'compliance_status' => 'compliant',
                'approved_by' => $user->id,
                'approved_at' => Carbon::create(2024, 7, 16),
                'created_by' => $user->id,
            ]);
        }

        // Sample pending transaction
        BudgetTransaction::create([
            'budget_id' => $budget->id,
            'budget_allocation_id' => $fuelAllocation->id,
            'transaction_type' => 'expense',
            'category' => 'fuel',
            'subcategory' => 'petrol_diesel',
            'amount' => 3200000.00,
            'transaction_date' => now(),
            'description' => 'Monthly fuel procurement - Current month',
            'vendor_name' => 'Kenya Pipeline Company',
            'invoice_number' => 'KPC/2024/CURRENT/001',
            'lpo_number' => 'LPO/FUEL/2024/CURRENT',
            'economic_code' => '22010101',
            'item_code' => 'FUEL-001',
            'funding_source' => 'exchequer',
            'status' => 'pending',
            'compliance_status' => 'pending_review',
            'created_by' => $user->id,
        ]);

        // Update allocation spent amounts
        foreach ($budget->allocations as $allocation) {
            $totalSpent = $allocation->transactions()->where('status', 'approved')->sum('amount');
            $allocation->update(['spent_amount' => $totalSpent]);
        }
    }
}