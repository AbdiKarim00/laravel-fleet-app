<?php

namespace Database\Seeders;

use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimDocument;
use App\Models\Incident;
use App\Models\Vehicle;
use App\Models\User;
use App\Models\Driver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class InsuranceClaimSeeder extends Seeder
{
    public function run(): void
    {
        // Get required data
        $incidents = Incident::where('category', 'accident')->take(5)->get();
        $vehicles = Vehicle::take(10)->get();
        $drivers = Driver::take(5)->get();
        $users = User::take(3)->get();
        $insuranceOfficer = User::where('email', 'insurance@fleetmanagement.com')->first();
        $adjuster = User::where('email', 'adjuster@fleetmanagement.com')->first();

        if ($incidents->isEmpty() || $vehicles->isEmpty() || $users->isEmpty()) {
            $this->command->warn('Insufficient data to create insurance claims. Please run other seeders first.');
            return;
        }

        // Create sample insurance claims
        $claims = [
            [
                'incident_id' => $incidents->first()?->id,
                'vehicle_id' => $vehicles->first()?->id,
                'driver_id' => $drivers->first()?->id,
                'reported_by' => $users->first()?->id,
                'insurance_provider' => 'CIC',
                'policy_number' => 'CIC/GOV/2024/001234',
                'policy_expiry_date' => now()->addMonths(8),
                'policy_excess' => 7500,
                'claim_type' => InsuranceClaim::TYPE_COLLISION,
                'status' => InsuranceClaim::STATUS_SETTLED,
                'priority' => InsuranceClaim::PRIORITY_HIGH,
                'incident_date' => now()->subDays(45),
                'incident_location' => 'Thika Road, near Kasarani Junction',
                'incident_description' => 'Collision with private vehicle while on official duty. Government vehicle was making a legal turn when private vehicle ran red light.',
                'damage_description' => 'Front bumper damaged, headlight broken, minor dents on front left panel. No injuries reported.',
                'estimated_damage_cost' => 85000,
                'actual_damage_cost' => 78500,
                'third_party_details' => [
                    'name' => 'John Kamau',
                    'phone' => '+254712345678',
                    'vehicle_reg' => 'KCA 123A',
                    'insurance_company' => 'Jubilee Insurance',
                    'policy_number' => 'JUB/2024/567890'
                ],
                'witnesses' => [
                    [
                        'name' => 'Mary Wanjiku',
                        'phone' => '+254723456789',
                        'statement' => 'I saw the private vehicle run the red light'
                    ]
                ],
                'police_report_number' => 'OB/45/2024',
                'police_report_date' => now()->subDays(45),
                'police_station' => 'Kasarani Police Station',
                'police_officers' => [
                    [
                        'name' => 'Constable Peter Mwangi',
                        'badge_number' => 'PC/12345',
                        'phone' => '+254734567890'
                    ]
                ],
                'claim_reference_number' => 'CIC/CLM/2024/001234',
                'adjuster_id' => $adjuster?->id,
                'adjuster_assigned_at' => now()->subDays(40),
                'inspection_scheduled_at' => now()->subDays(38),
                'inspection_completed_at' => now()->subDays(35),
                'adjuster_notes' => 'Damage consistent with reported incident. Third party at fault confirmed.',
                'adjuster_estimate' => 80000,
                'settlement_amount' => 78500,
                'settlement_date' => now()->subDays(10),
                'settlement_method' => 'bank_transfer',
                'settlement_notes' => 'Full settlement received. Case closed.',
                'assigned_to' => $insuranceOfficer?->id,
                'submitted_at' => now()->subDays(42),
                'approved_at' => now()->subDays(35),
                'deductible_amount' => 7500,
                'recovery_amount' => 15000, // Recovered from third party
                'net_cost_to_government' => 56000,
                'documents_complete' => true,
                'legal_review_required' => false,
            ],
            [
                'incident_id' => $incidents->skip(1)->first()?->id,
                'vehicle_id' => $vehicles->skip(1)->first()?->id,
                'driver_id' => $drivers->skip(1)->first()?->id,
                'reported_by' => $users->skip(1)->first()?->id,
                'insurance_provider' => 'JUBILEE',
                'policy_number' => 'JUB/GOV/2024/005678',
                'policy_expiry_date' => now()->addMonths(6),
                'policy_excess' => 10000,
                'claim_type' => InsuranceClaim::TYPE_COMPREHENSIVE,
                'status' => InsuranceClaim::STATUS_UNDER_REVIEW,
                'priority' => InsuranceClaim::PRIORITY_MEDIUM,
                'incident_date' => now()->subDays(20),
                'incident_location' => 'Mombasa Road, Industrial Area',
                'incident_description' => 'Vehicle breakdown due to engine failure during official transport duty.',
                'damage_description' => 'Complete engine failure requiring replacement. Transmission also affected.',
                'estimated_damage_cost' => 450000,
                'actual_damage_cost' => null,
                'third_party_details' => null,
                'witnesses' => null,
                'police_report_number' => null,
                'police_report_date' => null,
                'police_station' => null,
                'police_officers' => null,
                'claim_reference_number' => 'JUB/CLM/2024/005678',
                'adjuster_id' => $adjuster?->id,
                'adjuster_assigned_at' => now()->subDays(15),
                'inspection_scheduled_at' => now()->addDays(2),
                'inspection_completed_at' => null,
                'adjuster_notes' => null,
                'adjuster_estimate' => null,
                'settlement_amount' => null,
                'settlement_date' => null,
                'settlement_method' => null,
                'settlement_notes' => null,
                'assigned_to' => $insuranceOfficer?->id,
                'submitted_at' => now()->subDays(18),
                'approved_at' => now()->subDays(12),
                'deductible_amount' => 10000,
                'recovery_amount' => 0,
                'net_cost_to_government' => null,
                'documents_complete' => false,
                'legal_review_required' => true,
            ],
            [
                'incident_id' => $incidents->skip(2)->first()?->id,
                'vehicle_id' => $vehicles->skip(2)->first()?->id,
                'driver_id' => $drivers->skip(2)->first()?->id,
                'reported_by' => $users->skip(2)->first()?->id,
                'insurance_provider' => 'APA',
                'policy_number' => 'APA/GOV/2024/009876',
                'policy_expiry_date' => now()->addMonths(10),
                'policy_excess' => 12500,
                'claim_type' => InsuranceClaim::TYPE_THEFT,
                'status' => InsuranceClaim::STATUS_SUBMITTED,
                'priority' => InsuranceClaim::PRIORITY_URGENT,
                'incident_date' => now()->subDays(5),
                'incident_location' => 'CBD, Haile Selassie Avenue',
                'incident_description' => 'Government vehicle stolen while parked outside government offices during official meeting.',
                'damage_description' => 'Vehicle completely stolen. Recovery efforts ongoing with police.',
                'estimated_damage_cost' => 2800000,
                'actual_damage_cost' => null,
                'third_party_details' => null,
                'witnesses' => [
                    [
                        'name' => 'Security Guard James Omondi',
                        'phone' => '+254745678901',
                        'statement' => 'Saw suspicious individuals near the vehicle around 2 PM'
                    ]
                ],
                'police_report_number' => 'OB/123/2024',
                'police_report_date' => now()->subDays(5),
                'police_station' => 'Central Police Station',
                'police_officers' => [
                    [
                        'name' => 'Inspector Jane Mutua',
                        'badge_number' => 'INS/67890',
                        'phone' => '+254756789012'
                    ]
                ],
                'claim_reference_number' => null,
                'adjuster_id' => null,
                'adjuster_assigned_at' => null,
                'inspection_scheduled_at' => null,
                'inspection_completed_at' => null,
                'adjuster_notes' => null,
                'adjuster_estimate' => null,
                'settlement_amount' => null,
                'settlement_date' => null,
                'settlement_method' => null,
                'settlement_notes' => null,
                'assigned_to' => $insuranceOfficer?->id,
                'submitted_at' => now()->subDays(3),
                'approved_at' => null,
                'deductible_amount' => 12500,
                'recovery_amount' => 0,
                'net_cost_to_government' => null,
                'documents_complete' => false,
                'legal_review_required' => true,
            ]
        ];

        foreach ($claims as $claimData) {
            $claim = InsuranceClaim::create($claimData);
            
            // Create sample documents for each claim
            $this->createSampleDocuments($claim);
        }

        $this->command->info('Created ' . count($claims) . ' sample insurance claims with documents');
    }

    private function createSampleDocuments(InsuranceClaim $claim): void
    {
        $documentTypes = [
            InsuranceClaimDocument::TYPE_INCIDENT_PHOTOS,
            InsuranceClaimDocument::TYPE_DAMAGE_ASSESSMENT,
        ];

        // Add police report for collision and theft claims
        if (in_array($claim->claim_type, [InsuranceClaim::TYPE_COLLISION, InsuranceClaim::TYPE_THEFT])) {
            $documentTypes[] = InsuranceClaimDocument::TYPE_POLICE_REPORT;
        }

        // Add repair estimates for high-value claims
        if ($claim->estimated_damage_cost > 50000) {
            $documentTypes[] = InsuranceClaimDocument::TYPE_REPAIR_ESTIMATES;
        }

        foreach ($documentTypes as $docType) {
            // Create a dummy file path (in real implementation, these would be actual uploaded files)
            $fileName = $this->generateSampleFileName($docType, $claim->claim_number);
            $filePath = "insurance-claims/{$claim->id}/{$fileName}";
            
            InsuranceClaimDocument::create([
                'insurance_claim_id' => $claim->id,
                'document_type' => $docType,
                'document_name' => $fileName,
                'file_path' => $filePath,
                'file_type' => $this->getFileExtension($docType),
                'file_size' => rand(100000, 5000000), // Random file size between 100KB and 5MB
                'is_required' => in_array($docType, $claim->getRequiredDocuments()),
                'is_verified' => $claim->status !== InsuranceClaim::STATUS_DRAFT,
                'uploaded_by' => $claim->reported_by,
                'verified_by' => $claim->status !== InsuranceClaim::STATUS_DRAFT ? 
                    User::where('email', 'insurance@fleetmanagement.com')->first()?->id : null,
                'verified_at' => $claim->status !== InsuranceClaim::STATUS_DRAFT ? 
                    $claim->submitted_at : null,
                'verification_notes' => $claim->status !== InsuranceClaim::STATUS_DRAFT ? 
                    'Document verified and accepted' : null,
                'metadata' => [
                    'original_name' => $fileName,
                    'upload_source' => 'web_interface',
                    'file_hash' => md5($fileName . time()),
                ]
            ]);
        }
    }

    private function generateSampleFileName(string $docType, string $claimNumber): string
    {
        $typeMap = [
            InsuranceClaimDocument::TYPE_INCIDENT_PHOTOS => 'incident_photos',
            InsuranceClaimDocument::TYPE_DAMAGE_ASSESSMENT => 'damage_assessment',
            InsuranceClaimDocument::TYPE_POLICE_REPORT => 'police_report',
            InsuranceClaimDocument::TYPE_REPAIR_ESTIMATES => 'repair_estimate',
            InsuranceClaimDocument::TYPE_THIRD_PARTY_DETAILS => 'third_party_info',
        ];

        $baseName = $typeMap[$docType] ?? 'document';
        $extension = $this->getFileExtension($docType);
        
        return "{$claimNumber}_{$baseName}.{$extension}";
    }

    private function getFileExtension(string $docType): string
    {
        return match($docType) {
            InsuranceClaimDocument::TYPE_INCIDENT_PHOTOS => 'jpg',
            InsuranceClaimDocument::TYPE_DAMAGE_ASSESSMENT => 'pdf',
            InsuranceClaimDocument::TYPE_POLICE_REPORT => 'pdf',
            InsuranceClaimDocument::TYPE_REPAIR_ESTIMATES => 'pdf',
            InsuranceClaimDocument::TYPE_THIRD_PARTY_DETAILS => 'pdf',
            default => 'pdf',
        };
    }
}