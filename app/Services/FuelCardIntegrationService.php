<?php

namespace App\Services;

use App\Models\FuelCard;
use App\Models\FuelTransaction;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class FuelCardIntegrationService
{
    public function __construct()
    {
        // Constructor logic if needed, e.g., injecting an API client for an external fuel card provider
    }

    /**
     * Simulate fetching fuel transactions from an external fuel card provider.
     * In a real application, this would involve API calls to the provider.
     *
     * @param FuelCard $fuelCard The fuel card to fetch transactions for.
     * @param Carbon|null $startDate Optional: Start date for transactions.
     * @param Carbon|null $endDate Optional: End date for transactions.
     * @return Collection<array> A collection of raw transaction data from the external system.
     */
    public function fetchExternalTransactions(FuelCard $fuelCard, ?Carbon $startDate = null, ?Carbon $endDate = null): Collection
    {
        Log::info("Fetching external transactions for fuel card: {$fuelCard->card_number}");

        // Simulate API call delay and data retrieval
        sleep(1);

        // Generate mock transaction data
        $transactions = collect();
        $numTransactions = rand(5, 15);
        for ($i = 0; $i < $numTransactions; $i++) {
            $transactionDate = Carbon::now()->subDays(rand(0, 30))->subHours(rand(0, 23))->subMinutes(rand(0, 59));
            if (($startDate && $transactionDate->lt($startDate)) || ($endDate && $transactionDate->gt($endDate))) {
                continue;
            }
            $quantity = rand(20, 80) / 100 * 50; // Between 10 and 40 liters
            $unitPrice = rand(150, 180) / 100 * 1; // Between 1.50 and 1.80
            $totalAmount = $quantity * $unitPrice;
            $odometerReading = $fuelCard->assignedTo ? $fuelCard->assignedTo->odometer_reading + rand(100, 1000) : rand(50000, 200000);

            $transactions->push([
                'external_id' => uniqid('EXT-TRANS-'),
                'card_number' => $fuelCard->card_number,
                'transaction_date' => $transactionDate->toDateTimeString(),
                'fuel_type' => Arr::random(['petrol', 'diesel']),
                'quantity' => round($quantity, 2),
                'unit_price' => round($unitPrice, 2),
                'total_amount' => round($totalAmount, 2),
                'odometer_reading' => $odometerReading,
                'location' => 'External Station ' . rand(1, 10),
                'vendor' => 'External Fuel Co.',
                'receipt_number' => 'EXT' . rand(10000, 99999),
                'status' => 'approved',
                'raw_data' => [
                    'currency' => 'KES',
                    'tax_amount' => round($totalAmount * 0.16, 2),
                ],
            ]);
        }

        return $transactions;
    }

    /**
     * Import and synchronize external fuel transactions into the local database.
     *
     * @param FuelCard $fuelCard The fuel card to import transactions for.
     * @param Collection<array> $externalTransactions Raw transaction data from the external system.
     * @param User $importer The user performing the import.
     * @return array Summary of import results.
     */
    public function importTransactions(FuelCard $fuelCard, Collection $externalTransactions, User $importer): array
    {
        Log::info("Importing transactions for fuel card: {$fuelCard->card_number}");

        $importedCount = 0;
        $skippedCount = 0;
        $errors = [];

        foreach ($externalTransactions as $externalTransaction) {
            try {
                // Check if transaction already exists to prevent duplicates
                $existingTransaction = FuelTransaction::where('fuel_card_id', $fuelCard->id)
                    ->where('transaction_date', Carbon::parse($externalTransaction['transaction_date']))
                    ->where('total_amount', $externalTransaction['total_amount'])
                    ->first();

                if ($existingTransaction) {
                    $skippedCount++;
                    continue;
                }

                // Determine vehicle and driver from fuel card assignment, or try to infer
                $vehicle = null;
                $driver = null;

                if ($fuelCard->assignedToType === 'vehicle') {
                    $vehicle = Vehicle::find($fuelCard->assignedToId);
                } elseif ($fuelCard->assignedToType === 'driver') {
                    $driver = Driver::find($fuelCard->assignedToId);
                    // If driver is assigned, try to get their current vehicle
                    $vehicle = $driver?->vehicles()->first();
                }

                // Create new FuelTransaction record
                FuelTransaction::create([
                    'fuel_card_id' => $fuelCard->id,
                    'vehicle_id' => $vehicle?->id,
                    'driver_id' => $driver?->id,
                    'transaction_date' => Carbon::parse($externalTransaction['transaction_date']),
                    'fuel_type' => $externalTransaction['fuel_type'],
                    'quantity' => $externalTransaction['quantity'],
                    'unit_price' => $externalTransaction['unit_price'],
                    'total_amount' => $externalTransaction['total_amount'],
                    'odometer_reading' => $externalTransaction['odometer_reading'] ?? null,
                    'location' => $externalTransaction['location'] ?? null,
                    'vendor' => $externalTransaction['vendor'] ?? null,
                    'receipt_number' => $externalTransaction['receipt_number'] ?? null,
                    'status' => $externalTransaction['status'] ?? FuelTransaction::STATUS_APPROVED,
                    'notes' => json_encode($externalTransaction['raw_data'] ?? []) . ', Imported by: ' . $importer->name,
                ]);
                $importedCount++;
            } catch (\Exception $e) {
                Log::error("Error importing fuel transaction for card {$fuelCard->card_number}", [
                    'error' => $e->getMessage(),
                    'transaction' => $externalTransaction,
                ]);
                $errors[] = "Transaction from {$externalTransaction['transaction_date']} failed: {$e->getMessage()}";
            }
        }

        // Update fuel card balance and last transaction date
        $fuelCard->update([
            'current_balance' => $fuelCard->current_balance - $externalTransactions->sum('total_amount'), // Assuming external transactions decrement balance
            'last_transaction_date' => now(),
        ]);

        return [
            'imported_count' => $importedCount,
            'skipped_count' => $skippedCount,
            'errors' => $errors,
            'total_processed' => $externalTransactions->count(),
        ];
    }

    /**
     * Sync all active fuel cards with their external providers.
     *
     * @param User $importer The user initiating the sync.
     * @return array Overall sync results.
     */
    public function syncAllFuelCards(User $importer): array
    {
        Log::info('Initiating sync for all active fuel cards.');
        $activeFuelCards = FuelCard::active()->get();
        
        $overallResults = [
            'total_cards' => $activeFuelCards->count(),
            'sync_successful' => 0,
            'sync_failed' => 0,
            'card_results' => [],
        ];

        foreach ($activeFuelCards as $fuelCard) {
            try {
                $externalTransactions = $this->fetchExternalTransactions($fuelCard);
                $importResult = $this->importTransactions($fuelCard, $externalTransactions, $importer);
                $overallResults['sync_successful']++;
                $overallResults['card_results'][$fuelCard->card_number] = ['success' => true, 'import_result' => $importResult];
            } catch (\Exception $e) {
                Log::error("Failed to sync fuel card: {$fuelCard->card_number}", ['error' => $e->getMessage()]);
                $overallResults['sync_failed']++;
                $overallResults['card_results'][$fuelCard->card_number] = ['success' => false, 'error' => $e->getMessage()];
            }
        }

        Log::info('Completed sync for all active fuel cards.', $overallResults);
        return $overallResults;
    }

    /**
     * Get fuel card usage report.
     *
     * @param array $filters Filters for the report (e.g., date range, card type, provider).
     * @return array Report data.
     */
    public function getUsageReport(array $filters = []): array
    {
        $query = FuelTransaction::query()->with(['fuelCard', 'vehicle', 'driver']);

        if (isset($filters['start_date'])) {
            $query->where('transaction_date', '>=', $filters['start_date']);
        }
        if (isset($filters['end_date'])) {
            $query->where('transaction_date', '<=', $filters['end_date']);
        }
        if (isset($filters['fuel_card_id'])) {
            $query->where('fuel_card_id', $filters['fuel_card_id']);
        }
        if (isset($filters['card_type'])) {
            $query->whereHas('fuelCard', fn($q) => $q->where('card_type', $filters['card_type']));
        }
        if (isset($filters['provider'])) {
            $query->whereHas('fuelCard', fn($q) => $q->where('provider', $filters['provider']));
        }
        if (isset($filters['vehicle_id'])) {
            $query->where('vehicle_id', $filters['vehicle_id']);
        }
        if (isset($filters['driver_id'])) {
            $query->where('driver_id', $filters['driver_id']);
        }

        $transactions = $query->get();

        $totalVolume = $transactions->sum('quantity');
        $totalCost = $transactions->sum('total_amount');
        $transactionsCount = $transactions->count();

        $costByCard = $transactions->groupBy('fuelCard.card_number')->map(fn($group) => $group->sum('total_amount'));
        $costByVehicle = $transactions->groupBy('vehicle.registration_number')->map(fn($group) => $group->sum('total_amount'));
        $costByFuelType = $transactions->groupBy('fuel_type')->map(fn($group) => $group->sum('total_amount'));

        return [
            'total_volume_liters' => round($totalVolume, 2),
            'total_cost' => round($totalCost, 2),
            'transactions_count' => $transactionsCount,
            'average_transaction_cost' => $transactionsCount > 0 ? round($totalCost / $transactionsCount, 2) : 0,
            'cost_by_card' => $costByCard,
            'cost_by_vehicle' => $costByVehicle,
            'cost_by_fuel_type' => $costByFuelType,
            'recent_transactions' => $transactions->sortByDesc('transaction_date')->take(10)->values()->toArray(),
        ];
    }
}
