<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\Maintenance;
use App\Models\VehicleDocument;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\VehicleDocument>
 */
class VehicleDocumentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = VehicleDocument::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $documentTypes = [
            VehicleDocument::TYPE_INSURANCE,
            VehicleDocument::TYPE_REGISTRATION,
            VehicleDocument::TYPE_INSPECTION,
            VehicleDocument::TYPE_MAINTENANCE,
            VehicleDocument::TYPE_OTHER,
        ];

        $documentType = $this->faker->randomElement($documentTypes);
        $title = $this->getDocumentTitle($documentType);
        $fileName = Str::slug($title) . '.' . $this->faker->fileExtension();
        $fileTypes = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
        $fileType = $this->faker->randomElement($fileTypes);
        $fileSize = $this->faker->numberBetween(1000, 10000000); // 1KB to 10MB
        $issueDate = $this->faker->dateTimeBetween('-2 years', 'now');
        $expiryDate = $this->faker->dateTimeBetween($issueDate, '+2 years');
        $status = $this->faker->randomElement([
            VehicleDocument::STATUS_PENDING,
            VehicleDocument::STATUS_ACTIVE,
            VehicleDocument::STATUS_REJECTED,
            VehicleDocument::STATUS_EXPIRED,
            VehicleDocument::STATUS_EXPIRING_SOON,
        ]);

        // Adjust dates based on status
        if ($status === VehicleDocument::STATUS_EXPIRED) {
            $expiryDate = $this->faker->dateTimeBetween('-1 year', '-1 day');
        } elseif ($status === VehicleDocument::STATUS_EXPIRING_SOON) {
            $expiryDate = $this->faker->dateTimeBetween('now', '+30 days');
        }

        return [
            'vehicle_id' => Vehicle::factory(),
            'uploaded_by' => User::inRandomOrder()->first()?->id ?? User::factory(),
            'maintenance_record_id' => $this->faker->optional(0.1)->randomElement(
                Maintenance::pluck('id')->toArray()
            ), // Only 10% chance of having a maintenance record, and only if maintenance records exist
            'document_type' => $documentType,
            'title' => $title,
            'description' => $this->faker->optional(0.7)->paragraph,

            'file_name' => $fileName,
            'file_path' => 'documents/' . $fileName,
            'file_type' => $fileType,
            'file_size' => $fileSize,
            'file_extension' => pathinfo($fileName, PATHINFO_EXTENSION),
            'issue_date' => $issueDate,
            'expiry_date' => $expiryDate,
            'status' => $status,
            'requires_approval' => $this->faker->boolean(70), // 70% chance of requiring approval
            'approved_by' => function (array $attributes) {
                return $attributes['status'] === VehicleDocument::STATUS_ACTIVE 
                    ? User::inRandomOrder()->first()?->id
                    : null;
            },
            'approved_at' => function (array $attributes) {
                return $attributes['status'] === VehicleDocument::STATUS_ACTIVE 
                    ? $this->faker->dateTimeBetween($attributes['issue_date'], 'now')
                    : null;
            },
            'rejection_reason' => function (array $attributes) {
                return $attributes['status'] === VehicleDocument::STATUS_REJECTED 
                    ? $this->faker->optional(0.8)->sentence
                    : null;
            },
            'metadata' => [
                'uploaded_via' => $this->faker->randomElement(['web', 'mobile', 'api', 'import']),
                'original_filename' => 'original_' . $fileName,
                'file_hash' => $this->faker->sha256,
                'pages' => $this->faker->optional(0.8, 1)->numberBetween(1, 50),
                'is_scanned' => $this->faker->boolean(60),
                'is_signed' => $this->faker->boolean(40),
                'tags' => $this->faker->optional(0.5)->words(3, true),
            ],
            'created_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'updated_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
        ];
    }

    /**
     * Configure the model factory to create a specific document type.
     *
     * @param string $type
     * @return $this
     */
    public function type(string $type)
    {
        return $this->state(function (array $attributes) use ($type) {
            return [
                'document_type' => $type,
                'title' => $this->getDocumentTitle($type),
            ];
        });
    }

    /**
     * Set the document as approved (active).
     *
     * @return $this
     */
    public function approved()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => VehicleDocument::STATUS_ACTIVE,
                'approved_by' => User::inRandomOrder()->first()?->id,
                'approved_at' => $this->faker->dateTimeBetween($attributes['issue_date'] ?? '-1 year', 'now'),
                'rejection_reason' => null,
            ];
        });
    }

    /**
     * Set the document as pending.
     *
     * @return $this
     */
    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => VehicleDocument::STATUS_PENDING,
                'approved_by' => null,
                'approved_at' => null,
                'rejection_reason' => null,
            ];
        });
    }

    /**
     * Set the document as rejected.
     *
     * @param string|null $reason
     * @return $this
     */
    public function rejected(?string $reason = null)
    {
        return $this->state(function (array $attributes) use ($reason) {
            return [
                'status' => VehicleDocument::STATUS_REJECTED,
                'approved_by' => null,
                'approved_at' => null,
                'rejection_reason' => $reason ?? $this->faker->sentence,
            ];
        });
    }

    /**
     * Set the document as expired.
     *
     * @return $this
     */
    public function expired()
    {
        return $this->state(function (array $attributes) {
            $issueDate = $this->faker->dateTimeBetween('-2 years', '-1 year');
            $expiryDate = $this->faker->dateTimeBetween($issueDate, '-1 day');
            
            return [
                'status' => VehicleDocument::STATUS_EXPIRED,
                'issue_date' => $issueDate,
                'expiry_date' => $expiryDate,
            ];
        });
    }

    /**
     * Set the document as expiring soon.
     *
     * @param int $days Number of days until expiry (1-30)
     * @return $this
     */
    public function expiringSoon(int $days = 15)
    {
        $days = max(1, min(30, $days)); // Ensure days is between 1 and 30
        
        return $this->state(function (array $attributes) use ($days) {
            $issueDate = $this->faker->dateTimeBetween('-1 year', 'now');
            $expiryDate = now()->addDays($days);
            
            return [
                'status' => VehicleDocument::STATUS_EXPIRING_SOON,
                'issue_date' => $issueDate,
                'expiry_date' => $expiryDate,
            ];
        });
    }

    /**
     * Set the document as requiring approval.
     *
     * @param bool $requiresApproval
     * @return $this
     */
    public function requiresApproval(bool $requiresApproval = true)
    {
        return $this->state([
            'requires_approval' => $requiresApproval,
        ]);
    }

    /**
     * Get a document title based on the document type.
     *
     * @param string $documentType
     * @return string
     */
    protected function getDocumentTitle(string $documentType): string
    {
        $titles = [
            VehicleDocument::TYPE_INSURANCE => [
                'Insurance Policy',
                'Insurance Certificate',
                'Insurance Declaration',
                'Motor Insurance',
                'Comprehensive Insurance',
            ],
            VehicleDocument::TYPE_REGISTRATION => [
                'Vehicle Registration',
                'Registration Certificate',
                'Logbook',
                'Title Document',
                'Vehicle Title',
            ],
            VehicleDocument::TYPE_INSPECTION => [
                'Inspection Report',
                'Safety Inspection',
                'Vehicle Inspection',
                'Roadworthiness Certificate',
                'MOT Certificate',
            ],
            VehicleDocument::TYPE_MAINTENANCE => [
                'Service Record',
                'Maintenance Report',
                'Repair Invoice',
                'Service History',
                'Maintenance Log',
            ],
            VehicleDocument::TYPE_OTHER => [
                'Document',
                'Supporting Document',
                'Attachment',
                'Additional Document',
                'Miscellaneous Document',
            ],
        ];

        $typeTitles = $titles[$documentType] ?? ['Document'];
        return $this->faker->randomElement($typeTitles) . ' ' . $this->faker->bothify('####-??-##');
    }
}