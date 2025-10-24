<?php

namespace Database\Factories;

use App\Models\ServiceProvider;
use App\Models\ServiceProviderDocument;
use App\Models\ServiceProviderWorkOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ServiceProviderDocument>
 */
class ServiceProviderDocumentFactory extends Factory
{
    protected $model = ServiceProviderDocument::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = array_keys(ServiceProviderDocument::DOCUMENT_CATEGORIES);
        $mimeTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/jpeg',
            'image/png',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];

        $fileName = $this->faker->word . '.' . $this->faker->fileExtension();
        $originalFilename = $this->faker->word . '_original.' . $this->faker->fileExtension();

        return [
            'service_provider_id' => ServiceProvider::factory(),
            'work_order_id' => null, // Can be overridden
            'document_category' => $this->faker->randomElement($categories),
            'document_name' => $this->faker->sentence(3),
            'file_path' => 'documents/' . $fileName,
            'file_name' => $fileName,
            'file_size' => $this->faker->numberBetween(1024, 10485760), // 1KB to 10MB
            'mime_type' => $this->faker->randomElement($mimeTypes),
            'original_filename' => $originalFilename,
            'storage_path' => 'documents/' . $fileName,
            'description' => $this->faker->optional()->paragraph(),
            'is_verified' => $this->faker->boolean(30), // 30% chance of being verified
            'verified_by' => null, // Will be set if is_verified is true
            'verified_at' => null, // Will be set if is_verified is true
            'expiry_date' => $this->faker->optional(60)->dateTimeBetween('now', '+2 years'), // 60% chance of having expiry
            'metadata' => $this->faker->optional(40)->randomElements([
                'file_hash' => $this->faker->sha256,
                'scan_status' => 'clean',
                'thumbnail_generated' => $this->faker->boolean(),
                'upload_session_id' => $this->faker->uuid,
            ], $this->faker->numberBetween(1, 4), false),
            'uploaded_by' => User::factory(),
        ];
    }

    /**
     * Indicate that the document is verified.
     */
    public function verified(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'is_verified' => true,
                'verified_by' => User::factory(),
                'verified_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
            ];
        });
    }

    /**
     * Indicate that the document is unverified.
     */
    public function unverified(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'is_verified' => false,
                'verified_by' => null,
                'verified_at' => null,
            ];
        });
    }

    /**
     * Indicate that the document is expiring soon.
     */
    public function expiringSoon(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'expiry_date' => $this->faker->dateTimeBetween('now', '+30 days'),
            ];
        });
    }

    /**
     * Indicate that the document is expired.
     */
    public function expired(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'expiry_date' => $this->faker->dateTimeBetween('-1 year', '-1 day'),
            ];
        });
    }

    /**
     * Indicate that the document is an image.
     */
    public function image(): static
    {
        return $this->state(function (array $attributes) {
            $imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
            $extension = $this->faker->randomElement($imageExtensions);
            $fileName = $this->faker->word . '.' . $extension;
            
            return [
                'mime_type' => 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension),
                'file_name' => $fileName,
                'file_path' => 'documents/' . $fileName,
                'storage_path' => 'documents/' . $fileName,
                'original_filename' => $this->faker->word . '_original.' . $extension,
            ];
        });
    }

    /**
     * Indicate that the document is a PDF.
     */
    public function pdf(): static
    {
        return $this->state(function (array $attributes) {
            $fileName = $this->faker->word . '.pdf';
            
            return [
                'mime_type' => 'application/pdf',
                'file_name' => $fileName,
                'file_path' => 'documents/' . $fileName,
                'storage_path' => 'documents/' . $fileName,
                'original_filename' => $this->faker->word . '_original.pdf',
            ];
        });
    }

    /**
     * Indicate that the document belongs to a work order.
     */
    public function forWorkOrder(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'work_order_id' => ServiceProviderWorkOrder::factory(),
            ];
        });
    }

    /**
     * Indicate that the document is for a specific category.
     */
    public function category(string $category): static
    {
        return $this->state(function (array $attributes) use ($category) {
            return [
                'document_category' => $category,
            ];
        });
    }
}