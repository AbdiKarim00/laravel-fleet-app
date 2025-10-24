<?php

namespace App\Services;

use App\Models\FuelCard;
use App\Models\FuelTransaction;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FuelCardService
{
    /**
     * Create a new fuel card allocation
     */
    public function allocateCard(array $cardData, User $user): FuelCard
    {
        DB::beginTransaction();

        try {
            // Validate card number uniqueness
            if (FuelCard::where('card_number', $cardData['card_number'])->exists()) {
                throw new \Exception('Card number already exists');
            }

            // Validate assignment
            if (isset($cardData['assigned_to_type']) && isset($cardData['assigned_to_id'])) {
                $this->validateAssignment($cardData['assigned_to_type'], $cardData['assigned_to_id']);
            }

            $fuelCard = FuelCard::create([
                'card_number' => $cardData['card_number'],
                'card_type' => $cardData['card_type'],
                'status' => FuelCard::STATUS_ACTIVE,
                'monthly_limit' => $cardData['monthly_limit'] ?? null,
                'assigned_to_type' => $cardData['assigned_to_type'] ?? null,
                'assigned_to_id' => $cardData['assigned_to_id'] ?? null,
                'issue_date' => $cardData['issue_date'] ?? now(),
                'expiry_date' => $cardData['expiry_date'] ?? null,
                'pin_number' => $cardData['pin_number'] ?? null,
                'provider' => $cardData['provider'] ?? null,
                'notes' => $cardData['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            // Update vehicle fuel card assignment if applicable
            if ($cardData['assigned_to_type'] === 'vehicle' && $cardData['assigned_to_id']) {
                Vehicle::where('id', $cardData['assigned_to_id'])
                    ->update(['fuel_card_assigned' => true]);
            }

            DB::commit();

            Log::info('Fuel card allocated', [
                'card_id' => $fuelCard->id,
                'card_number' => $fuelCard->card_number,
                'allocated_by' => $user->id,
                'assigned_to' => $cardData['assigned_to_type'] . ':' . $cardData['assigned_to_id']
            ]);

            return $fuelCard;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to allocate fuel card', [
                'error' => $e->getMessage(),
                'card_data' => $cardData,
                'user_id' => $user->id
            ]);
            throw $e;
        }
    }

    /**
     * Deactivate a fuel card
     */
    public function deactivateCard(FuelCard $fuelCard, User $user, string $reason): bool
    {
        DB::beginTransaction();

        try {
            $fuelCard->deactivate($user, $reason);

            // Update vehicle fuel card assignment if applicable
            if ($fuelCard->assigned_to_type === 'vehicle' && $fuelCard->assigned_to_id) {
                Vehicle::where('id', $fuelCard->assigned_to_id)
                    ->update(['fuel_card_assigned' => false]);
            }

            DB::commit();

            Log::info('Fuel card deactivated', [
                'card_id' => $fuelCard->id,
                'card_number' => $fuelCard->card_number,
                'deactivated_by' => $user->id,
                'reason' => $reason
            ]);

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to deactivate fuel card', [
                'error' => $e->getMessage(),
                'card_id' => $fuelCard->id,
                'user_id' => $user->id
            ]);
            throw $e;
        }
    }

    /**
     * Suspend a fuel card
     */
    public function suspendCard(FuelCard $fuelCard, User $user, string $reason): bool
    {
        try {
            $fuelCard->suspend($user, $reason);

            Log::info('Fuel card suspended', [
                'card_id' => $fuelCard->id,
                'card_number' => $fuelCard->card_number,
                'suspended_by' => $user->id,
                'reason' => $reason
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to suspend fuel card', [
                'error' => $e->getMessage(),
                'card_id' => $fuelCard->id,
                'user_id' => $user->id
            ]);
            throw $e;
        }
    }

    /**
     * Report a fuel card as lost or stolen
     */
    public function reportCard(FuelCard $fuelCard, User $user, string $status): bool
    {
        try {
            if ($status === FuelCard::STATUS_LOST) {
                $fuelCard->reportLost($user);
            } elseif ($status === FuelCard::STATUS_STOLEN) {
                $fuelCard->reportStolen($user);
            } else {
                throw new \Exception('Invalid status for reporting card');
            }

            Log::warning('Fuel card reported', [
                'card_id' => $fuelCard->id,
                'card_number' => $fuelCard->card_number,
                'status' => $status,
                'reported_by' => $user->id
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to report fuel card', [
                'error' => $e->getMessage(),
                'card_id' => $fuelCard->id,
                'status' => $status,
                'user_id' => $user->id
            ]);
            throw $e;
        }
    }

    /**
     * Process a fuel transaction
     */
    public function processTransaction(array $transactionData): FuelTransaction
    {
        DB::beginTransaction();

        try {
            $fuelCard = FuelCard::findOrFail($transactionData['fuel_card_id']);

            // Validate transaction
            $this->validateTransaction($fuelCard, $transactionData);

            $transaction = FuelTransaction::create([
                'fuel_card_id' => $transactionData['fuel_card_id'],
                'vehicle_id' => $transactionData['vehicle_id'] ?? null,
                'driver_id' => $transactionData['driver_id'] ?? null,
                'transaction_date' => $transactionData['transaction_date'] ?? now(),
                'fuel_type' => $transactionData['fuel_type'],
                'quantity' => $transactionData['quantity'],
                'unit_price' => $transactionData['unit_price'],
                'total_amount' => $transactionData['total_amount'],
                'odometer_reading' => $transactionData['odometer_reading'] ?? null,
                'location' => $transactionData['location'] ?? null,
                'vendor' => $transactionData['vendor'] ?? null,
                'receipt_number' => $transactionData['receipt_number'] ?? null,
                'status' => FuelTransaction::STATUS_PENDING,
                'notes' => $transactionData['notes'] ?? null,
            ]);

            // Check if transaction is suspicious
            if ($transaction->isSuspicious()) {
                $transaction->flag('Suspicious transaction pattern detected');
            }

            // Update fuel card last transaction date
            $fuelCard->update(['last_transaction_date' => $transaction->transaction_date]);

            DB::commit();

            Log::info('Fuel transaction processed', [
                'transaction_id' => $transaction->id,
                'card_id' => $fuelCard->id,
                'amount' => $transaction->total_amount,
                'status' => $transaction->status
            ]);

            return $transaction;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process fuel transaction', [
                'error' => $e->getMessage(),
                'transaction_data' => $transactionData
            ]);
            throw $e;
        }
    }

    /**
     * Approve a fuel transaction
     */
    public function approveTransaction(FuelTransaction $transaction, User $user): bool
    {
        try {
            $transaction->approve($user);

            Log::info('Fuel transaction approved', [
                'transaction_id' => $transaction->id,
                'approved_by' => $user->id,
                'amount' => $transaction->total_amount
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to approve fuel transaction', [
                'error' => $e->getMessage(),
                'transaction_id' => $transaction->id,
                'user_id' => $user->id
            ]);
            throw $e;
        }
    }

    /**
     * Reject a fuel transaction
     */
    public function rejectTransaction(FuelTransaction $transaction, User $user, string $reason): bool
    {
        try {
            $transaction->reject($user, $reason);

            Log::info('Fuel transaction rejected', [
                'transaction_id' => $transaction->id,
                'rejected_by' => $user->id,
                'reason' => $reason
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to reject fuel transaction', [
                'error' => $e->getMessage(),
                'transaction_id' => $transaction->id,
                'user_id' => $user->id
            ]);
            throw $e;
        }
    }

    /**
     * Get fuel card dashboard data
     */
    public function getDashboardData(): array
    {
        $totalCards = FuelCard::count();
        $activeCards = FuelCard::active()->count();
        
        // Calculate monthly budget and spending
        $monthlyBudget = FuelCard::active()->sum('monthly_limit') ?? 0;
        $currentSpending = FuelTransaction::thisMonth()->approved()->sum('total_amount');
        $budgetUtilization = $monthlyBudget > 0 ? ($currentSpending / $monthlyBudget) * 100 : 0;

        // Get recent transactions
        $recentTransactions = FuelTransaction::with(['fuelCard', 'vehicle', 'driver'])
            ->orderBy('transaction_date', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'card_number' => $transaction->fuelCard->card_number,
                    'vehicle_registration' => $transaction->vehicle->registration_number ?? 'N/A',
                    'driver_name' => $transaction->driver->name ?? 'N/A',
                    'transaction_date' => $transaction->transaction_date->toISOString(),
                    'fuel_type' => $transaction->fuel_type,
                    'quantity' => $transaction->quantity,
                    'unit_price' => $transaction->unit_price,
                    'total_amount' => $transaction->total_amount,
                    'location' => $transaction->location,
                    'status' => $transaction->status,
                ];
            });

        // Get spending by vehicle
        $spendingByVehicle = $this->getSpendingByVehicle();

        return [
            'total_cards' => $totalCards,
            'active_cards' => $activeCards,
            'monthly_budget' => $monthlyBudget,
            'current_spending' => $currentSpending,
            'budget_utilization' => $budgetUtilization,
            'recent_transactions' => $recentTransactions,
            'spending_by_vehicle' => $spendingByVehicle,
        ];
    }

    /**
     * Get spending breakdown by vehicle
     */
    public function getSpendingByVehicle(): Collection
    {
        return Vehicle::with(['fuelTransactions' => function ($query) {
                $query->thisMonth()->approved();
            }])
            ->whereHas('fuelTransactions', function ($query) {
                $query->thisMonth()->approved();
            })
            ->get()
            ->map(function ($vehicle) {
                $monthlySpending = $vehicle->fuelTransactions->sum('total_amount');
                $fuelEfficiency = $this->calculateVehicleFuelEfficiency($vehicle);
                $budgetAllocation = $this->getVehicleBudgetAllocation($vehicle);
                $utilizationRate = $this->getVehicleUtilizationRate($vehicle);

                return [
                    'vehicle_id' => $vehicle->id,
                    'vehicle_registration' => $vehicle->registration_number,
                    'monthly_spending' => $monthlySpending,
                    'fuel_efficiency' => $fuelEfficiency,
                    'budget_allocation' => $budgetAllocation,
                    'utilization_rate' => $utilizationRate,
                ];
            });
    }

    /**
     * Generate fuel consumption analytics
     */
    public function generateAnalytics(array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? now()->startOfMonth();
        $endDate = $filters['end_date'] ?? now()->endOfMonth();

        // Total consumption and spending
        $totalConsumption = FuelTransaction::approved()
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('quantity');

        $totalSpending = FuelTransaction::approved()
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('total_amount');

        // Average fuel price
        $avgFuelPrice = FuelTransaction::approved()
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->avg('unit_price');

        // Consumption by fuel type
        $consumptionByType = FuelTransaction::approved()
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->select('fuel_type', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(total_amount) as total_amount'))
            ->groupBy('fuel_type')
            ->get();

        // Top consuming vehicles
        $topConsumingVehicles = FuelTransaction::with('vehicle')
            ->approved()
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->select('vehicle_id', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(total_amount) as total_amount'))
            ->groupBy('vehicle_id')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get();

        // Monthly trends
        $monthlyTrends = FuelTransaction::approved()
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->select(
                DB::raw('YEAR(transaction_date) as year'),
                DB::raw('MONTH(transaction_date) as month'),
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(total_amount) as total_amount'),
                DB::raw('AVG(unit_price) as avg_price')
            )
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'summary' => [
                'total_consumption' => $totalConsumption,
                'total_spending' => $totalSpending,
                'average_fuel_price' => $avgFuelPrice,
                'transaction_count' => FuelTransaction::approved()
                    ->whereBetween('transaction_date', [$startDate, $endDate])
                    ->count(),
            ],
            'consumption_by_type' => $consumptionByType,
            'top_consuming_vehicles' => $topConsumingVehicles,
            'monthly_trends' => $monthlyTrends,
        ];
    }

    /**
     * Monitor fuel card limits and generate alerts
     */
    public function monitorLimitsAndGenerateAlerts(): array
    {
        $alerts = [];

        // Check cards near monthly limit
        $cardsNearLimit = FuelCard::active()
            ->whereNotNull('monthly_limit')
            ->get()
            ->filter(function ($card) {
                return $card->isNearLimit(0.8); // 80% threshold
            });

        foreach ($cardsNearLimit as $card) {
            $alerts[] = [
                'type' => 'fuel_limit_warning',
                'severity' => $card->isNearLimit(0.95) ? 'high' : 'medium',
                'card_id' => $card->id,
                'card_number' => $card->card_number,
                'message' => "Fuel card {$card->card_number} has reached " . 
                           round(($card->getCurrentMonthSpending() / $card->monthly_limit) * 100) . 
                           "% of monthly limit",
                'current_spending' => $card->getCurrentMonthSpending(),
                'monthly_limit' => $card->monthly_limit,
            ];
        }

        // Check for expired cards
        $expiredCards = FuelCard::expired()->get();
        foreach ($expiredCards as $card) {
            $alerts[] = [
                'type' => 'fuel_card_expired',
                'severity' => 'high',
                'card_id' => $card->id,
                'card_number' => $card->card_number,
                'message' => "Fuel card {$card->card_number} has expired",
                'expiry_date' => $card->expiry_date,
            ];
        }

        // Check for suspicious transactions
        $suspiciousTransactions = FuelTransaction::flagged()
            ->where('created_at', '>=', now()->subDays(7))
            ->with(['fuelCard', 'vehicle'])
            ->get();

        foreach ($suspiciousTransactions as $transaction) {
            $alerts[] = [
                'type' => 'suspicious_transaction',
                'severity' => 'high',
                'transaction_id' => $transaction->id,
                'card_number' => $transaction->fuelCard->card_number,
                'vehicle_registration' => $transaction->vehicle->registration_number ?? 'N/A',
                'message' => "Suspicious fuel transaction detected: {$transaction->rejection_reason}",
                'amount' => $transaction->total_amount,
                'transaction_date' => $transaction->transaction_date,
            ];
        }

        return $alerts;
    }

    /**
     * Validate assignment of fuel card to entity
     */
    private function validateAssignment(string $type, int $id): void
    {
        switch ($type) {
            case 'vehicle':
                if (!Vehicle::find($id)) {
                    throw new \Exception('Vehicle not found');
                }
                break;
            case 'driver':
                if (!Driver::find($id)) {
                    throw new \Exception('Driver not found');
                }
                break;
            case 'pool':
                // Add pool validation if needed
                break;
            default:
                throw new \Exception('Invalid assignment type');
        }
    }

    /**
     * Validate fuel transaction
     */
    private function validateTransaction(FuelCard $fuelCard, array $transactionData): void
    {
        // Check if card is active
        if (!$fuelCard->isActive()) {
            throw new \Exception('Fuel card is not active');
        }

        // Check if transaction amount is within limits
        if (!$fuelCard->canMakeTransaction($transactionData['total_amount'])) {
            throw new \Exception('Transaction exceeds monthly limit');
        }

        // Validate required fields
        $requiredFields = ['fuel_type', 'quantity', 'unit_price', 'total_amount'];
        foreach ($requiredFields as $field) {
            if (!isset($transactionData[$field]) || empty($transactionData[$field])) {
                throw new \Exception("Required field {$field} is missing");
            }
        }

        // Validate fuel type
        if (!in_array($transactionData['fuel_type'], array_keys(FuelTransaction::FUEL_TYPES))) {
            throw new \Exception('Invalid fuel type');
        }

        // Validate amounts
        if ($transactionData['quantity'] <= 0 || $transactionData['unit_price'] <= 0 || $transactionData['total_amount'] <= 0) {
            throw new \Exception('Invalid transaction amounts');
        }

        // Check if total amount matches quantity * unit price
        $expectedTotal = $transactionData['quantity'] * $transactionData['unit_price'];
        if (abs($expectedTotal - $transactionData['total_amount']) > 0.01) {
            throw new \Exception('Total amount does not match quantity × unit price');
        }
    }

    /**
     * Calculate vehicle fuel efficiency
     */
    private function calculateVehicleFuelEfficiency(Vehicle $vehicle): float
    {
        // Get last two transactions with odometer readings
        $transactions = FuelTransaction::where('vehicle_id', $vehicle->id)
            ->whereNotNull('odometer_reading')
            ->where('odometer_reading', '>', 0)
            ->orderBy('transaction_date', 'desc')
            ->limit(2)
            ->get();

        if ($transactions->count() < 2) {
            return $vehicle->fuel_consumption_avg ?? 0;
        }

        $latest = $transactions->first();
        $previous = $transactions->last();

        $distance = $latest->odometer_reading - $previous->odometer_reading;
        $fuelUsed = $latest->quantity;

        if ($distance > 0 && $fuelUsed > 0) {
            return $distance / $fuelUsed; // km per liter
        }

        return $vehicle->fuel_consumption_avg ?? 0;
    }

    /**
     * Get vehicle budget allocation
     */
    private function getVehicleBudgetAllocation(Vehicle $vehicle): float
    {
        // Get fuel card allocation for this vehicle
        $fuelCard = $vehicle->fuelCards()->active()->first();
        return $fuelCard ? $fuelCard->monthly_limit : 0;
    }

    /**
     * Get vehicle utilization rate
     */
    private function getVehicleUtilizationRate(Vehicle $vehicle): float
    {
        // Calculate based on assignments in the last 30 days
        $totalDays = 30;
        $assignedDays = $vehicle->assignments()
            ->where('status', 'active')
            ->where('start_date', '>=', now()->subDays($totalDays))
            ->sum(DB::raw('DATEDIFF(LEAST(end_date, NOW()), GREATEST(start_date, DATE_SUB(NOW(), INTERVAL 30 DAY))) + 1'));

        return ($assignedDays / $totalDays) * 100;
    }
}