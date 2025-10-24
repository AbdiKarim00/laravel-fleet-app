<?php

namespace App\Services;

class FleetService
{
    public function getFleetOverviewData(): array
    {
        return [
            'total_vehicles' => 150,
            'active_vehicles' => 120,
            'inactive_vehicles' => 15,
            'maintenance_vehicles' => 10,
            'available_vehicles' => 100,
            'utilization_rate' => 80,
            'fleet_value' => 5200000,
            'average_age' => 3.5,
            'recent_activity' => [
                ['id' => '1', 'type' => 'Maintenance', 'description' => 'Vehicle ABC-123 serviced', 'timestamp' => '2023-10-26T10:00:00Z'],
                ['id' => '2', 'type' => 'Assignment', 'description' => 'Driver John assigned to XYZ-456', 'timestamp' => '2023-10-26T09:30:00Z'],
                ['id' => '3', 'type' => 'Alert', 'description' => 'License for Driver Jane expiring soon', 'timestamp' => '2023-10-25T16:00:00Z'],
            ],
            'fleet_statistics' => [
                ['label' => 'Total Vehicles', 'value' => 150],
                ['label' => 'Active Vehicles', 'value' => 120],
                ['label' => 'Available Vehicles', 'value' => 100],
                ['label' => 'In Maintenance', 'value' => 10],
                ['label' => 'Fleet Value', 'value' => '$5.2M'],
                ['label' => 'Avg. Vehicle Age', 'value' => '3.5 Yrs'],
            ],
        ];
    }
}
