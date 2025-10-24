<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\DriverDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DriverDocument>
 */
class DriverDocumentFactory extends Factory
{
    protected $model = DriverDocument::class;

    public function definition(): array
    {
        $types = ['license', 'passport_photo', 'training_certificate', 'contract', 'medical_certificate'];
        $type = $this->faker->randomElement($types);
        $ext = match ($type) {
            'passport_photo' => 'jpg',
            'training_certificate', 'contract', 'medical_certificate' => 'pdf',
            default => 'pdf',
        };

        return [
            'driver_id' => Driver::inRandomOrder()->value('id') ?? Driver::factory(),
            'type' => $type,
            'name' => $this->faker->words(2, true),
            'file_path' => 'driver-docs/'.$this->faker->uuid().'.'.$ext,
            'uploaded_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'expires_at' => $this->faker->optional(0.7)->dateTimeBetween('now', '+2 years'),
            'notes' => $this->faker->optional()->sentence(),
            'uploaded_by' => null,
        ];
    }
}
