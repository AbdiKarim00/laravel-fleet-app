<?php

namespace Database\Seeders;

use App\Models\Incident;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class IncidentSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::take(5)->get();
        $vehicles = Vehicle::take(5)->get();

        if ($users->isEmpty() || $vehicles->isEmpty()) {
            $this->command->warn('No users or vehicles found. Please run UserSeeder and VehicleSeeder first.');
            return;
        }

        $incidents = [
            [
                'user_id' => $users->first()->id,
                'vehicle_id' => $vehicles->first()->id,
                'type' => 'vehicle_accident',
                'category' => 'accident',
                'description' => 'Collision with private vehicle at Thika Road junction',
                'location' => 'Thika Road, Kasarani Junction',
                'status' => 'reported',
                'priority' => 'high',
                'impact_level' => 'high',
                'estimated_cost' => 85000,
            ],
            [
                'user_id' => $users->skip(1)->first()->id,
                'vehicle_id' => $vehicles->skip(1)->first()->id,
                'type' => 'mechanical_failure',
                'category' => 'mechanical',
                'description' => 'Engine failure requiring major repair',
                'location' => 'Mombasa Road, Industrial Area',
                'status' => 'reported',
                'priority' => 'medium',
                'impact_level' => 'medium',
                'estimated_cost' => 450000,
            ],
            [
                'user_id' => $users->skip(2)->first()->id,
                'vehicle_id' => $vehicles->skip(2)->first()->id,
                'type' => 'theft',
                'category' => 'accident',
                'description' => 'Vehicle theft from government premises',
                'location' => 'CBD, Haile Selassie Avenue',
                'status' => 'reported',
                'priority' => 'critical',
                'impact_level' => 'critical',
                'estimated_cost' => 2800000,
            ],
            [
                'user_id' => $users->skip(3)->first()->id,
                'vehicle_id' => $vehicles->skip(3)->first()->id,
                'type' => 'mechanical_failure',
                'category' => 'mechanical',
                'description' => 'Brake system failure during routine patrol',
                'location' => 'Ngong Road, Karen',
                'status' => 'in_progress',
                'priority' => 'high',
                'impact_level' => 'high',
                'estimated_cost' => 65000,
            ],
            [
                'user_id' => $users->skip(4)->first()->id,
                'vehicle_id' => $vehicles->skip(4)->first()->id,
                'type' => 'minor_accident',
                'category' => 'accident',
                'description' => 'Minor fender bender in parking lot',
                'location' => 'Government Offices, Upper Hill',
                'status' => 'resolved',
                'priority' => 'low',
                'impact_level' => 'low',
                'estimated_cost' => 15000,
            ],
        ];

        foreach ($incidents as $incidentData) {
            Incident::create($incidentData);
        }

        $this->command->info('Created ' . count($incidents) . ' sample incidents');
    }
}