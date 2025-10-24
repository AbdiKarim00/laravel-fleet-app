<?php

namespace Database\Factories;

use App\Models\AssignmentIncident;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssignmentIncidentFactory extends Factory
{
    protected $model = AssignmentIncident::class;

    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'incident_type' => $this->faker->randomElement([
                AssignmentIncident::TYPE_ACCIDENT,
                AssignmentIncident::TYPE_BREAKDOWN,
                AssignmentIncident::TYPE_TRAFFIC_VIOLATION,
                AssignmentIncident::TYPE_WEATHER_RELATED,
                AssignmentIncident::TYPE_SECURITY_THREAT,
            ]),
            'description' => $this->faker->sentence,
            'severity' => $this->faker->randomElement([
                AssignmentIncident::SEVERITY_LOW,
                AssignmentIncident::SEVERITY_MEDIUM,
                AssignmentIncident::SEVERITY_HIGH,
                AssignmentIncident::SEVERITY_CRITICAL,
            ]),
            'location_latitude' => $this->faker->latitude,
            'location_longitude' => $this->faker->longitude,
            'requires_assistance' => $this->faker->boolean,
            'reported_by' => User::factory(),
            'status' => $this->faker->randomElement([
                AssignmentIncident::STATUS_REPORTED,
                AssignmentIncident::STATUS_ACKNOWLEDGED,
                AssignmentIncident::STATUS_INVESTIGATING,
                AssignmentIncident::STATUS_RESOLVING,
            ]),
            'resolution_notes' => $this->faker->optional()->sentence,
        ];
    }
}