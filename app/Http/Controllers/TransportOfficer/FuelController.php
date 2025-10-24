<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\FuelCard;
use App\Models\FuelTransaction;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class FuelController extends Controller
{
    /**
     * Display fuel management dashboard
     */
    public function index(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Fuel metrics for current month
        $currentMonth = now()->startOfMonth();
        
        $fuelMetrics = [
            'total_cards' => FuelCard::where('status', 'active')->count(),
            'monthly_consumption' => FuelTransaction::where('transaction_date', '>=', $currentMonth)
                ->sum('fuel_amount'),
            'monthly_cost' => FuelTransaction::where('transaction_date', '>=', $currentMonth)
                ->sum('total_amount'),
            'suspicious_transactions' => $this->getSuspiciousTransactionsCount(),
            'average_fuel_price' => $this->getAverageFuelPrice(),
            'top_consuming_vehicle' => $this->getTopConsumingVehicle(),
        ];

        // Recent transactions
        $recentTransactions = FuelTransaction::with([
            'fuelCard.vehicle:id,registration_number,make_model',
            'fuelCard.driver:id,name,employee_number'
        ])
        ->orderByDesc('transaction_date')
        ->limit(15)
        ->get()
        ->map(function ($transaction) {
            return [
                'id' => $transaction->id,
                'transaction_date' => $transaction->transaction_date->toISOString(),
                'fuel_amount' => $transaction->fuel_amount,
                'fuel_price_per_liter' => $transaction->fuel_price_per_liter,
                'total_amount' => $transaction->total_amount,
                'station_name' => $transaction->station_name,
                'vehicle' => $transaction->fuelCard->vehicle ? [
                    'registration_number' => $transaction->fuelCard->vehicle->registration_number,
                    'make_model' => $transaction->fuelCard->vehicle->make_model,
                ] : null,
                'driver' => $transaction->fuelCard->driver ? [
                    'name' => $transaction->fuelCard->driver->name,
                    'employee_number' => $transaction->fuelCard->driver->employee_number,
                ] : null,
                'is_suspicious' => $this->isSuspiciousTransaction($transaction),
                'mileage_at_transaction' => $transaction->mileage_at_transaction,
            ];
        });

        // Fuel consumption trends (last 6 months)
        $consumptionTrends = collect(range(5, 0))->map(function ($monthsAgo) {
            $date = now()->subMonths($monthsAgo);
            $monthStart = $date->startOfMonth();
            $monthEnd = $date->endOfMonth();
            
            return [
                'month' => $date->format('M Y'),
                'consumption' => FuelTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->sum('fuel_amount'),
                'cost' => FuelTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->sum('total_amount'),
                'transactions' => FuelTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->count(),
            ];
        });

        // Fuel efficiency by vehicle (top 10)
        $fuelEfficiency = $this->getFuelEfficiencyByVehicle();

        return Inertia::render('TransportOfficer/Fuel/Index', [
            'fuelMetrics' => $fuelMetrics,
            'recentTransactions' => $recentTransactions,
            'consumptionTrends' => $consumptionTrends,
            'fuelEfficiency' => $fuelEfficiency,
        ]);
    }

    /**
     * Display fuel cards management
     */
    public function cards(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $fuelCards = FuelCard::with([
            'vehicle:id,registration_number,make_model,fuel_type',
            'driver:id,name,employee_number'
        ])
        ->orderBy('card_number')
        ->get()
        ->map(function ($card) {
            return [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'daily_limit' => $card->daily_limit,
                'monthly_limit' => $card->monthly_limit,
                'current_balance' => $card->current_balance,
                'vehicle' => $card->vehicle ? [
                    'id' => $card->vehicle->id,
                    'registration_number' => $card->vehicle->registration_number,
                    'make_model' => $card->vehicle->make_model,
                    'fuel_type' => $card->vehicle->fuel_type,
                ] : null,
                'driver' => $card->driver ? [
                    'id' => $card->driver->id,
                    'name' => $card->driver->name,
                    'employee_number' => $card->driver->employee_number,
                ] : null,
                'issued_date' => $card->issued_date?->toISOString(),
                'expiry_date' => $card->expiry_date?->toISOString(),
                'last_used' => $card->last_used?->toISOString(),
                'monthly_usage' => $this->getMonthlyUsage($card),
                'is_expired' => $card->expiry_date && $card->expiry_date->isPast(),
                'is_near_expiry' => $card->expiry_date && $card->expiry_date->diffInDays() <= 30,
            ];
        });

        return Inertia::render('TransportOfficer/Fuel/Cards', [
            'fuelCards' => $fuelCards,
            'cardStatuses' => FuelCard::STATUSES,
            'fuelTypes' => Vehicle::FUEL_TYPES ?? ['petrol' => 'Petrol', 'diesel' => 'Diesel'],
        ]);
    }

    /**
     * Show form for creating fuel card
     */
    public function createCard(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Get vehicles without fuel cards
        $availableVehicles = Vehicle::where('status', 'active')
            ->whereDoesntHave('fuelCard')
            ->orderBy('registration_number')
            ->get(['id', 'registration_number', 'make_model', 'fuel_type']);

        // Get active drivers
        $drivers = User::whereHas('roles', function ($query) {
            $query->where('name', 'driver');
        })
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name', 'employee_number']);

        return Inertia::render('TransportOfficer/Fuel/CreateCard', [
            'availableVehicles' => $availableVehicles,
            'drivers' => $drivers,
            'fuelTypes' => Vehicle::FUEL_TYPES ?? ['petrol' => 'Petrol', 'diesel' => 'Diesel'],
        ]);
    }

    /**
     * Store fuel card
     */
    public function storeCard(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'card_number' => 'required|string|unique:fuel_cards,card_number',
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'nullable|exists:users,id',
            'daily_limit' => 'required|numeric|min:0|max:10000',
            'monthly_limit' => 'required|numeric|min:0|max:100000',
            'initial_balance' => 'required|numeric|min:0',
            'expiry_date' => 'required|date|after:today',
            'fuel_types_allowed' => 'required|array',
            'fuel_types_allowed.*' => 'string|in:petrol,diesel,lpg',
            'pin_code' => 'nullable|string|size:4',
        ]);

        try {
            DB::beginTransaction();

            // Check if vehicle already has an active fuel card
            $existingCard = FuelCard::where('vehicle_id', $validated['vehicle_id'])
                ->where('status', 'active')
                ->first();

            if ($existingCard) {
                return back()->withErrors(['vehicle_id' => 'This vehicle already has an active fuel card.']);
            }

            $fuelCard = FuelCard::create([
                'card_number' => $validated['card_number'],
                'vehicle_id' => $validated['vehicle_id'],
                'driver_id' => $validated['driver_id'],
                'daily_limit' => $validated['daily_limit'],
                'monthly_limit' => $validated['monthly_limit'],
                'current_balance' => $validated['initial_balance'],
                'fuel_types_allowed' => $validated['fuel_types_allowed'],
                'pin_code' => $validated['pin_code'] ? bcrypt($validated['pin_code']) : null,
                'status' => 'active',
                'issued_date' => now(),
                'expiry_date' => $validated['expiry_date'],
                'issued_by' => $user->id,
            ]);

            DB::commit();

            return redirect()->route('transport.fuel.cards')
                ->with('success', 'Fuel card created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error creating fuel card: ' . $e->getMessage());
            
            return back()
                ->withErrors(['error' => 'Error creating fuel card. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Display fuel transactions
     */
    public function transactions(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $transactions = FuelTransaction::with([
            'fuelCard.vehicle:id,registration_number,make_model',
            'fuelCard.driver:id,name,employee_number'
        ])
        ->orderByDesc('transaction_date')
        ->paginate(50)
        ->through(function ($transaction) {
            return [
                'id' => $transaction->id,
                'transaction_date' => $transaction->transaction_date->toISOString(),
                'fuel_amount' => $transaction->fuel_amount,
                'fuel_type' => $transaction->fuel_type,
                'fuel_price_per_liter' => $transaction->fuel_price_per_liter,
                'total_amount' => $transaction->total_amount,
                'station_name' => $transaction->station_name,
                'station_location' => $transaction->station_location,
                'mileage_at_transaction' => $transaction->mileage_at_transaction,
                'vehicle' => $transaction->fuelCard->vehicle ? [
                    'registration_number' => $transaction->fuelCard->vehicle->registration_number,
                    'make_model' => $transaction->fuelCard->vehicle->make_model,
                ] : null,
                'driver' => $transaction->fuelCard->driver ? [
                    'name' => $transaction->fuelCard->driver->name,
                    'employee_number' => $transaction->fuelCard->driver->employee_number,
                ] : null,
                'is_suspicious' => $this->isSuspiciousTransaction($transaction),
                'fuel_efficiency' => $this->calculateFuelEfficiency($transaction),
                'transaction_reference' => $transaction->transaction_reference,
            ];
        });

        // Transaction statistics
        $transactionStats = [
            'total_transactions' => FuelTransaction::count(),
            'monthly_transactions' => FuelTransaction::where('transaction_date', '>=', now()->startOfMonth())->count(),
            'suspicious_transactions' => $this->getSuspiciousTransactionsCount(),
            'average_transaction_amount' => FuelTransaction::avg('total_amount'),
            'total_fuel_consumed' => FuelTransaction::sum('fuel_amount'),
            'total_amount_spent' => FuelTransaction::sum('total_amount'),
        ];

        return Inertia::render('TransportOfficer/Fuel/Transactions', [
            'transactions' => $transactions,
            'transactionStats' => $transactionStats,
            'fuelTypes' => ['petrol' => 'Petrol', 'diesel' => 'Diesel', 'lpg' => 'LPG'],
        ]);
    }

    /**
     * Display fuel reports
     */
    public function reports(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Monthly consumption report
        $monthlyReport = collect(range(11, 0))->map(function ($monthsAgo) {
            $date = now()->subMonths($monthsAgo);
            $monthStart = $date->startOfMonth();
            $monthEnd = $date->endOfMonth();
            
            return [
                'month' => $date->format('M Y'),
                'consumption' => FuelTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->sum('fuel_amount'),
                'cost' => FuelTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->sum('total_amount'),
                'transactions' => FuelTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->count(),
                'average_price' => FuelTransaction::whereBetween('transaction_date', [$monthStart, $monthEnd])
                    ->avg('fuel_price_per_liter'),
            ];
        });

        // Vehicle efficiency report
        $vehicleEfficiencyReport = $this->getDetailedFuelEfficiencyReport();

        // Cost center analysis
        $costCenterAnalysis = $this->getCostCenterAnalysis();

        // Suspicious activity report
        $suspiciousActivityReport = $this->getSuspiciousActivityReport();

        return Inertia::render('TransportOfficer/Fuel/Reports', [
            'monthlyReport' => $monthlyReport,
            'vehicleEfficiencyReport' => $vehicleEfficiencyReport,
            'costCenterAnalysis' => $costCenterAnalysis,
            'suspiciousActivityReport' => $suspiciousActivityReport,
        ]);
    }

    /**
     * Get suspicious transactions count
     */
    private function getSuspiciousTransactionsCount(): int
    {
        return FuelTransaction::where('transaction_date', '>=', now()->subDays(30))
            ->where(function ($query) {
                $query->where('fuel_amount', '>', 100) // Large fuel amounts
                      ->orWhere('total_amount', '>', 15000) // High cost transactions
                      ->orWhereRaw('fuel_price_per_liter > (SELECT AVG(fuel_price_per_liter) * 1.2 FROM fuel_transactions WHERE transaction_date >= ?)', [now()->subDays(30)]);
            })
            ->count();
    }

    /**
     * Get average fuel price
     */
    private function getAverageFuelPrice(): float
    {
        return FuelTransaction::where('transaction_date', '>=', now()->subDays(30))
            ->avg('fuel_price_per_liter') ?? 0;
    }

    /**
     * Get top consuming vehicle
     */
    private function getTopConsumingVehicle(): ?array
    {
        $topVehicle = FuelTransaction::select('fuel_cards.vehicle_id', DB::raw('SUM(fuel_amount) as total_consumption'))
            ->join('fuel_cards', 'fuel_transactions.fuel_card_id', '=', 'fuel_cards.id')
            ->where('transaction_date', '>=', now()->startOfMonth())
            ->groupBy('fuel_cards.vehicle_id')
            ->orderByDesc('total_consumption')
            ->with('fuelCard.vehicle:id,registration_number,make_model')
            ->first();

        if (!$topVehicle || !$topVehicle->fuelCard?->vehicle) {
            return null;
        }

        return [
            'vehicle' => [
                'registration_number' => $topVehicle->fuelCard->vehicle->registration_number,
                'make_model' => $topVehicle->fuelCard->vehicle->make_model,
            ],
            'consumption' => $topVehicle->total_consumption,
        ];
    }

    /**
     * Get monthly usage for fuel card
     */
    private function getMonthlyUsage(FuelCard $card): array
    {
        $currentMonth = now()->startOfMonth();
        
        $usage = FuelTransaction::where('fuel_card_id', $card->id)
            ->where('transaction_date', '>=', $currentMonth)
            ->selectRaw('SUM(fuel_amount) as fuel_consumed, SUM(total_amount) as amount_spent, COUNT(*) as transaction_count')
            ->first();

        return [
            'fuel_consumed' => $usage->fuel_consumed ?? 0,
            'amount_spent' => $usage->amount_spent ?? 0,
            'transaction_count' => $usage->transaction_count ?? 0,
            'limit_utilization' => $card->monthly_limit > 0 ? (($usage->amount_spent ?? 0) / $card->monthly_limit) * 100 : 0,
        ];
    }

    /**
     * Check if transaction is suspicious
     */
    private function isSuspiciousTransaction(FuelTransaction $transaction): bool
    {
        // Large fuel amount
        if ($transaction->fuel_amount > 100) return true;
        
        // High cost
        if ($transaction->total_amount > 15000) return true;
        
        // Price significantly above average
        $avgPrice = $this->getAverageFuelPrice();
        if ($avgPrice > 0 && $transaction->fuel_price_per_liter > ($avgPrice * 1.2)) return true;
        
        // Multiple transactions same day (if we had access to other transactions)
        $sameDay = FuelTransaction::where('fuel_card_id', $transaction->fuel_card_id)
            ->whereDate('transaction_date', $transaction->transaction_date->toDateString())
            ->count();
        if ($sameDay > 2) return true;
        
        return false;
    }

    /**
     * Calculate fuel efficiency for transaction
     */
    private function calculateFuelEfficiency(FuelTransaction $transaction): ?float
    {
        // This would require previous mileage data
        // For now, return null - would need to implement mileage tracking
        return null;
    }

    /**
     * Get fuel efficiency by vehicle
     */
    private function getFuelEfficiencyByVehicle(): array
    {
        // This would require mileage tracking implementation
        // For now, return sample data structure
        return [];
    }

    /**
     * Get detailed fuel efficiency report
     */
    private function getDetailedFuelEfficiencyReport(): array
    {
        // Implementation would require mileage tracking
        return [];
    }

    /**
     * Get cost center analysis
     */
    private function getCostCenterAnalysis(): array
    {
        // Implementation would require cost center assignments
        return [];
    }

    /**
     * Get suspicious activity report
     */
    private function getSuspiciousActivityReport(): array
    {
        return FuelTransaction::where('transaction_date', '>=', now()->subDays(30))
            ->with(['fuelCard.vehicle:id,registration_number', 'fuelCard.driver:id,name'])
            ->get()
            ->filter(function ($transaction) {
                return $this->isSuspiciousTransaction($transaction);
            })
            ->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'transaction_date' => $transaction->transaction_date->toISOString(),
                    'fuel_amount' => $transaction->fuel_amount,
                    'total_amount' => $transaction->total_amount,
                    'vehicle_registration' => $transaction->fuelCard->vehicle?->registration_number,
                    'driver_name' => $transaction->fuelCard->driver?->name,
                    'station_name' => $transaction->station_name,
                    'suspicious_reasons' => $this->getSuspiciousReasons($transaction),
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Get reasons why transaction is suspicious
     */
    private function getSuspiciousReasons(FuelTransaction $transaction): array
    {
        $reasons = [];
        
        if ($transaction->fuel_amount > 100) {
            $reasons[] = 'Large fuel amount (' . $transaction->fuel_amount . 'L)';
        }
        
        if ($transaction->total_amount > 15000) {
            $reasons[] = 'High transaction amount (KES ' . number_format($transaction->total_amount) . ')';
        }
        
        $avgPrice = $this->getAverageFuelPrice();
        if ($avgPrice > 0 && $transaction->fuel_price_per_liter > ($avgPrice * 1.2)) {
            $reasons[] = 'Price above average (KES ' . number_format($transaction->fuel_price_per_liter, 2) . '/L)';
        }
        
        return $reasons;
    }
}