<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Illuminate\Database\Seeder;

class VehicleDocumentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all vehicles
        $vehicles = Vehicle::all();
        
        if ($vehicles->isEmpty()) {
            echo "No vehicles found. Please run VehicleSeeder first.\n";
            return;
        }

        // Document types
        $documentTypes = [
            VehicleDocument::TYPE_INSURANCE,
            VehicleDocument::TYPE_REGISTRATION,
            VehicleDocument::TYPE_INSPECTION,
            VehicleDocument::TYPE_MAINTENANCE,
            VehicleDocument::TYPE_OTHER,
        ];

        // Status options
        $statuses = [
            VehicleDocument::STATUS_PENDING,
            VehicleDocument::STATUS_ACTIVE,
            VehicleDocument::STATUS_EXPIRED,
            VehicleDocument::STATUS_EXPIRING_SOON,
            VehicleDocument::STATUS_REJECTED,
        ];

        echo "Seeding vehicle documents...\n";
        
        // Create documents for each vehicle
        foreach ($vehicles as $vehicle) {
            // Create 2-5 documents per vehicle
            $documentCount = rand(2, 5);
            
            for ($i = 0; $i < $documentCount; $i++) {
                // Generate random dates
                $issueDate = now()->subMonths(rand(6, 24));
                $expiryDate = $issueDate->clone()->addYears(rand(1, 3));
                
                // Randomly select a document type and status
                $documentType = $documentTypes[array_rand($documentTypes)];
                $status = $statuses[array_rand($statuses)];
                
                // For expiring soon status, set expiry within 30 days
                if ($status === VehicleDocument::STATUS_EXPIRING_SOON) {
                    $expiryDate = now()->addDays(rand(1, 30));
                }
                
                // For expired status, set expiry in the past
                if ($status === VehicleDocument::STATUS_EXPIRED) {
                    $expiryDate = now()->subDays(rand(1, 365));
                }
                
                // Create a fake file path
                $fileName = 'document_' . uniqid() . '.pdf';
                $filePath = 'vehicle_documents/' . $vehicle->id . '/' . $fileName;
                
                VehicleDocument::create([
                    'vehicle_id' => $vehicle->id,
                    'title' => ucfirst($documentType) . ' Document #' . ($i + 1),
                    'description' => 'Sample ' . $documentType . ' document for vehicle ' . $vehicle->registration_number,
                    'document_type' => $documentType,
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'file_type' => 'application/pdf',
                    'file_size' => rand(100000, 5000000), // 100KB to 5MB
                    'file_extension' => 'pdf',
                    'issue_date' => $issueDate,
                    'expiry_date' => $expiryDate,
                    'status' => $status,
                    'requires_approval' => (bool) rand(0, 1),
                ]);
            }
        }
        
        echo "Seeded " . VehicleDocument::count() . " vehicle documents.\n";
    }
}