<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('trip_reports_summary', function (Blueprint $table) {
            $table->id();
            
            // Report Period
            $table->date('report_date');                            // Report generation date
            $table->enum('report_period', ['daily', 'weekly', 'monthly', 'quarterly', 'yearly']);
            $table->date('period_start');                           // Period start date
            $table->date('period_end');                             // Period end date
            
            // Trip Statistics
            $table->integer('total_trips')->default(0);            // Total trips in period
            $table->integer('completed_trips')->default(0);        // Successfully completed trips
            $table->integer('cancelled_trips')->default(0);        // Cancelled trips
            $table->integer('delayed_trips')->default(0);          // Delayed trips
            $table->integer('incident_trips')->default(0);         // Trips with incidents
            
            // Distance & Time Metrics
            $table->decimal('total_distance_km', 12, 2)->default(0); // Total distance covered
            $table->decimal('average_distance_km', 8, 2)->default(0); // Average trip distance
            $table->integer('total_duration_hours')->default(0);   // Total trip time
            $table->integer('average_duration_minutes')->default(0); // Average trip duration
            
            // Fuel Metrics
            $table->decimal('total_fuel_used_litres', 10, 2)->default(0); // Total fuel consumed
            $table->decimal('total_fuel_cost', 12, 2)->default(0);  // Total fuel expenses
            $table->decimal('average_fuel_efficiency_kmpl', 6, 2)->default(0); // Fleet average efficiency
            
            // Cost Analysis
            $table->decimal('total_trip_cost', 12, 2)->default(0);  // Total operational cost
            $table->decimal('average_cost_per_km', 6, 2)->default(0); // Cost efficiency
            $table->decimal('average_cost_per_trip', 8, 2)->default(0); // Average trip cost
            
            // Vehicle Utilization
            $table->integer('active_vehicles')->default(0);        // Vehicles used in period
            $table->decimal('vehicle_utilization_rate', 5, 2)->default(0); // % of fleet utilized
            $table->decimal('average_trips_per_vehicle', 6, 2)->default(0); // Trips per vehicle
            
            // Driver Performance
            $table->integer('active_drivers')->default(0);         // Drivers active in period
            $table->decimal('average_trips_per_driver', 6, 2)->default(0); // Trips per driver
            $table->integer('driver_incidents')->default(0);       // Driver-related incidents
            
            // Maintenance Impact
            $table->integer('maintenance_triggered')->default(0);   // Maintenance alerts triggered
            $table->decimal('maintenance_cost', 10, 2)->default(0); // Maintenance expenses
            $table->integer('vehicles_due_maintenance')->default(0); // Vehicles needing maintenance
            
            // Route Efficiency
            $table->decimal('average_route_efficiency', 5, 2)->default(0); // Route optimization score
            $table->integer('route_deviations')->default(0);       // Number of route deviations
            
            // Passenger Metrics
            $table->integer('total_passengers')->default(0);       // Total passengers transported
            $table->decimal('average_passengers_per_trip', 6, 2)->default(0); // Passenger efficiency
            $table->decimal('passenger_satisfaction_score', 3, 2)->default(0); // Average satisfaction
            
            // Compliance & Issues
            $table->integer('compliance_violations')->default(0);   // Compliance issues
            $table->integer('safety_incidents')->default(0);       // Safety-related incidents
            $table->integer('late_returns')->default(0);           // Trips returned late
            
            // Report Metadata
            $table->foreignId('generated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('generated_at');
            $table->json('detailed_breakdown')->nullable();         // Detailed statistics
            $table->text('summary_notes')->nullable();             // Report summary notes
            $table->enum('report_status', ['draft', 'final', 'archived'])->default('draft');
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['report_period', 'period_start', 'period_end']);
            $table->index(['report_date', 'report_period']);
            $table->index(['report_status', 'generated_at']);
            $table->unique(['report_period', 'period_start', 'period_end']); // Prevent duplicate reports
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trip_reports_summary');
    }
};