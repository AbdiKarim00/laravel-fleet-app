<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-2 years', 'now');
        $endDate = fake()->dateTimeBetween($startDate, '+3 years');
        
        return [
            'name' => fake()->sentence(3),
            'code' => 'PRJ' . fake()->unique()->numberBetween(1000, 9999),
            'description' => fake()->paragraph(),
            'funding_source' => fake()->randomElement(['Government', 'World Bank', 'EU', 'USAID', 'Private']),
            'total_budget' => fake()->numberBetween(1000000, 100000000),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => fake()->randomElement(['active', 'completed', 'suspended']),
            'project_manager' => fake()->name(),
            'implementing_agency' => fake()->company(),
            'donor_agency' => fake()->randomElement(['World Bank', 'EU', 'USAID', 'DFID', 'GIZ']),
            'counties' => fake()->randomElements(['Nairobi', 'Mombasa', 'Kisumu', 'Nakuru', 'Eldoret'], fake()->numberBetween(1, 3)),
            'objectives' => fake()->paragraph(),
            'project_category' => fake()->randomElement(['MAIN_PROGRAMME', 'DEVELOPMENT', 'EMERGENCY', 'RESEARCH']),
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => 'active']);
    }

    public function completed(): static
    {
        return $this->state(['status' => 'completed']);
    }
}
