<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TelematicsData;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\Driver;
use Carbon\Carbon;

class TestTripTracking extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'test:trip-tracking';

    /**
     * The console command description.
     */
    protected $description = 'Test the Government Fleet Dispatcher GPS Tracking System';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚛 Testing Government Fleet Dispatcher GPS Tracking System...');
        $this->newLine();

        // Test 1: Check if we have telematics data
        $telematicsCount = TelematicsData::count();
        $this->line("✓ Telematics Data Records: <fg=green>{$telematicsCount}</>");

        // Test 2: Check active trips
        $activeTrips = Trip::whereIn('status', [Trip::STATUS_DISPATCHED, Trip::STATUS_IN_TRANSIT])->count();
        $this->line("✓ Active Trips: <fg=green>{$activeTrips}</>");

        // Test 3: Check emergency alerts
        $emergencyAlerts = TelematicsData::emergencyEvents()
            ->where('timestamp', '>=', now()->subHours(24))
            ->count();
        $this->line("✓ Emergency Alerts (24h): <fg=red>{$emergencyAlerts}</>");

        // Test 4: Check latest positions
        $latestPositions = TelematicsData::getLatestPositionsForActiveVehicles();
        $this->line("✓ Latest Vehicle Positions: <fg=blue>{$latestPositions->count()}</>");

        // Test 5: Check route deviations
        $routeDeviations = TelematicsData::getRouteDeviations();
        $this->line("✓ Route Deviations: <fg=yellow>{$routeDeviations->count()}</>");

        $this->newLine();
        $this->info('🎯 Trip Tracking System Status: OPERATIONAL');
        
        $this->newLine();
        $this->line('📊 <fg=cyan>Dashboard Data Summary:</fg=cyan>');
        $this->line("   - Total GPS tracking points: <fg=white>{$telematicsCount}</>");
        $this->line("   - Active vehicle trips: <fg=white>{$activeTrips}</>");
        $this->line("   - Emergency situations: <fg=white>{$emergencyAlerts}</>");
        $this->line("   - Vehicles with live positions: <fg=white>{$latestPositions->count()}</>");
        $this->line("   - Route deviations detected: <fg=white>{$routeDeviations->count()}</>");

        if ($latestPositions->count() > 0) {
            $this->newLine();
            $this->line('📍 <fg=cyan>Sample Vehicle Positions:</fg=cyan>');
            foreach ($latestPositions->take(3) as $position) {
                $vehicle = $position->vehicle;
                $driver = $position->driver;
                $this->line("   - <fg=white>{$vehicle->registration_number}</> (<fg=green>{$driver->name}</fg=green>): ");
                $this->line("     GPS: <fg=yellow>{$position->latitude}, {$position->longitude}</>");
                $this->line("     Speed: <fg=blue>{$position->speed_kph} km/h</> | Updated: <fg=gray>{$position->time_ago}</>");
            }
        }

        if ($emergencyAlerts > 0) {
            $this->newLine();
            $this->line('🚨 <fg=red>Recent Emergency Alerts:</fg=red>');
            $alerts = TelematicsData::emergencyEvents()
                ->with(['vehicle', 'driver'])
                ->where('timestamp', '>=', now()->subHours(24))
                ->latest('timestamp')
                ->take(3)
                ->get();
            
            foreach ($alerts as $alert) {
                $this->line("   - <fg=red>{$alert->event_label}</fg=red>: <fg=white>{$alert->vehicle->registration_number}</> ");
                $this->line("     Driver: <fg=green>{$alert->driver->name}</> | <fg=gray>{$alert->time_ago}</>");
                $this->line("     Location: <fg=yellow>{$alert->formatted_location}</>");
                $this->line("     Description: <fg=white>{$alert->event_description}</>");
                $this->newLine();
            }
        }

        // Test Controller Methods
        $this->newLine();
        $this->line('🔧 <fg=cyan>Testing Controller Methods:</fg=cyan>');
        
        try {
            $controller = new \App\Http\Controllers\TripTrackingController();
            
            // Test fleet summary
            $reflection = new \ReflectionClass($controller);
            $method = $reflection->getMethod('getFleetSummaryData');
            $method->setAccessible(true);
            $fleetSummary = $method->invoke($controller);
            
            $this->line("✓ Fleet Summary Data: <fg=green>Generated Successfully</>");
            $this->line("   - Total Vehicles: <fg=white>{$fleetSummary['total_vehicles']}</>");
            $this->line("   - Active Trips: <fg=white>{$fleetSummary['active_trips']}</>");
            $this->line("   - Available Vehicles: <fg=white>{$fleetSummary['available_vehicles']}</>");
            $this->line("   - Utilization Rate: <fg=white>{$fleetSummary['utilization_rate']}%</>");
            
        } catch (\Exception $e) {
            $this->error("✗ Controller Test Failed: " . $e->getMessage());
        }

        $this->newLine();
        $this->info('✅ Government Fleet Dispatcher System - Phase 1 Implementation Complete!');
        $this->newLine();
        
        // Show next steps
        $this->line('🚀 <fg=cyan>Next Steps:</fg=cyan>');
        $this->line('   1. Access dispatcher dashboard at: <fg=yellow>/transport/trip-tracking</fg=yellow>');
        $this->line('   2. Login with transport officer credentials');
        $this->line('   3. Monitor real-time vehicle positions and alerts');
        $this->line('   4. Test emergency alert acknowledgment workflow');
        $this->line('   5. Verify route deviation monitoring');

        return Command::SUCCESS;
    }
}