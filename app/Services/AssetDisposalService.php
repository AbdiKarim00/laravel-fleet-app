<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehicleDisposal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Services\VehicleFinancialService;

class AssetDisposalService
{
    protected $vehicleFinancialService;

    public function __construct(VehicleFinancialService $vehicleFinancialService)
    {
        $this->vehicleFinancialService = $vehicleFinancialService;
    }

    public function initiateDisposal(array $data, User $user): VehicleDisposal
    {
        return DB::transaction(function () use ($data, $user) {
            $vehicle = Vehicle::findOrFail($data['vehicle_id']);

            // Mark vehicle as pending disposal or similar status
            $vehicle->update(['asset_condition' => 'MARKED_FOR_DISPOSAL']);

            $disposalValue = $data['disposal_value'] ?? null;

            $disposal = VehicleDisposal::create([
                'vehicle_id' => $vehicle->id,
                'disposal_date' => $data['disposal_date'] ?? Carbon::now(),
                'disposal_type' => $data['disposal_type'],
                'disposal_value' => $disposalValue,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
                'status' => 'pending', // Initial status
            ]);

            if ($disposalValue !== null) {
                $gainLoss = $this->vehicleFinancialService->calculateDisposalGainLoss($vehicle, $disposalValue);
                Log::info("Disposal {$disposal->id}: Initial gain/loss calculation", ['gain_loss' => $gainLoss]);
            }

            Log::info("Disposal initiated for vehicle {$vehicle->registration_number} by user {$user->name}", ['disposal_id' => $disposal->id]);

            return $disposal;
        });
    }

    public function approveDisposal(VehicleDisposal $disposal, User $approver): VehicleDisposal
    {
        return DB::transaction(function () use ($disposal, $approver) {
            $disposal->update([
                'status' => 'approved',
                'approved_by' => $approver->id, // Assuming an approved_by column will be added to migration
                'approved_at' => Carbon::now(), // Assuming an approved_at column will be added to migration
            ]);
            Log::info("Disposal {$disposal->id} approved by {$approver->name}");
            return $disposal;
        });
    }

    public function completeDisposal(VehicleDisposal $disposal, array $completionData): VehicleDisposal
    {
        return DB::transaction(function () use ($disposal, $completionData) {
            $disposal->update(array_merge($completionData, [
                'status' => 'completed',
                'disposal_date' => $completionData['disposal_date'] ?? Carbon::now(),
            ]));

            // Update vehicle status to disposed
            $disposal->vehicle->update([
                'asset_condition' => 'DISPOSED',
                'date_of_disposal' => $disposal->disposal_date,
                'disposal_value' => $disposal->disposal_value,
            ]);

            // Generate and store disposal certificate
            $certificatePath = $this->generateDisposalCertificate($disposal);
            $disposal->update(['disposal_certificate_path' => $certificatePath]);

            if ($disposal->disposal_value !== null) {
                $gainLoss = $this->vehicleFinancialService->calculateDisposalGainLoss($disposal->vehicle, $disposal->disposal_value);
                Log::info("Disposal {$disposal->id}: Final gain/loss calculation on completion", ['gain_loss' => $gainLoss]);
            }

            Log::info("Disposal {$disposal->id} completed.", ['vehicle_id' => $disposal->vehicle_id]);
            return $disposal;
        });
    }

    /**
     * Generate and store a disposal certificate for the given disposal record.
     *
     * @param VehicleDisposal $disposal
     * @return string The path to the stored certificate.
     */
    private function generateDisposalCertificate(VehicleDisposal $disposal): string
    {
        // In a real application, this would involve a PDF generation library (e.g., Dompdf, Snappy).
        // For now, we'll create a placeholder text file.
        $certificateContent = "Vehicle Disposal Certificate\n\n"
            . "Vehicle: {$disposal->vehicle->make_model} ({$disposal->vehicle->registration_number})\n"
            . "Disposal Type: {$disposal->disposal_type}\n"
            . "Disposal Date: {$disposal->disposal_date->format('Y-m-d')}\n"
            . "Disposal Value: " . ($disposal->disposal_value ?? 'N/A') . "\n"
            . "Notes: {$disposal->notes}\n"
            . "Approved By: {$disposal->approver->name ?? 'N/A'}\n"
            . "Date: " . Carbon::now()->format('Y-m-d H:i:s');

        $filename = "disposal_certificate_{$disposal->id}.txt";
        $path = "disposal_certificates/{$filename}";

        Storage::disk('public')->put($path, $certificateContent);

        Log::info("Disposal certificate generated for disposal {$disposal->id} at {$path}");

        return $path;
    }

    public function getPendingDisposals(): \Illuminate\Database\Eloquent\Collection
    {
        return VehicleDisposal::with('vehicle', 'creator')
            ->where('status', 'pending')
            ->get();
    }

    public function getDisposalDetails(int $disposalId): VehicleDisposal
    {
        return VehicleDisposal::with('vehicle', 'creator', 'approver') // Assuming approver relationship
            ->findOrFail($disposalId);
    }

    /**
     * Provide recommendations for asset replacement based on various criteria.
     *
     * @param int $thresholdYears (e.g., 5 years for older vehicles)
     * @param float $maintenanceCostRatio (e.g., 0.3 for maintenance costs > 30% of original value)
     * @param float $fuelEfficiencyThreshold (e.g., 15 L/100km or similar metric)
     * @return array
     */
    public function getReplacementRecommendations(int $thresholdYears = 8, float $maintenanceCostRatio = 0.2, float $fuelEfficiencyThreshold = 0): array
    {
        $recommendations = [];
        $vehicles = Vehicle::with('maintenances', 'fuelLogs')->notDisposed()->get();

        foreach ($vehicles as $vehicle) {
            $financials = $this->vehicleFinancialService->calculateDepreciation($vehicle);
            $yearsOwned = $financials['years_owned'];
            $netBookValue = $financials['net_book_value'];
            $originalValue = $financials['original_value'];

            // Calculate total maintenance cost for the last year
            $annualMaintenanceCost = $vehicle->maintenances()
                ->where('completed_date', '>=', Carbon::now()->subYear())
                ->sum('actual_cost');

            $reasons = [];

            // 1. Age-based recommendation
            if ($yearsOwned >= $thresholdYears) {
                $reasons[] = 'Age exceeds recommended lifespan (' . $yearsOwned . ' years)';
            }

            // 2. High maintenance cost recommendation
            if ($originalValue > 0 && ($annualMaintenanceCost / $originalValue) >= $maintenanceCostRatio) {
                $reasons[] = 'High annual maintenance cost (last year cost: ' . round($annualMaintenanceCost, 2) . ', ratio: ' . round(($annualMaintenanceCost / $originalValue) * 100, 2) . '%) ';
            }

            // 3. Low net book value (highly depreciated)
            if ($originalValue > 0 && ($netBookValue / $originalValue) < 0.15) { // Less than 15% of original value
                $reasons[] = 'Very low net book value (' . round($netBookValue, 2) . ', ' . round(($netBookValue / $originalValue) * 100, 2) . '% of original)';
            }

            // 4. Fuel efficiency (placeholder - would need actual fuel efficiency data per vehicle)
            // For now, if a threshold is provided and vehicle has fuel_consumption_avg, use it.
            if ($fuelEfficiencyThreshold > 0 && $vehicle->fuel_consumption_avg && $vehicle->fuel_consumption_avg > $fuelEfficiencyThreshold) {
                $reasons[] = 'Below optimal fuel efficiency (' . $vehicle->fuel_consumption_avg . ' L/100km)';
            }

            if (!empty($reasons)) {
                $recommendations[] = [
                    'vehicle' => $vehicle,
                    'reasons' => $reasons,
                    'financials' => [
                        'years_owned' => $yearsOwned,
                        'net_book_value' => round($netBookValue, 2),
                        'original_value' => round($originalValue, 2),
                        'annual_maintenance_cost' => round($annualMaintenanceCost, 2),
                        'fuel_consumption_avg' => $vehicle->fuel_consumption_avg,
                    ],
                ];
            }
        }

        return $recommendations;
    }
}
