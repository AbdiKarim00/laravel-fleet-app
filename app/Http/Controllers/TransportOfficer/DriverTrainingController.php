<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\DriverTraining;
use App\Models\PerformanceRecord;
use App\Models\PerformanceReview;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class DriverTrainingController extends Controller
{
    /**
     * Display driver training dashboard
     */
    public function index(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Training metrics
        $trainingMetrics = [
            'total_drivers' => User::whereHas('roles', function ($query) {
                $query->where('name', 'driver');
            })->where('status', 'active')->count(),
            'active_training_programs' => DriverTraining::where('status', 'in_progress')->count(),
            'completed_this_month' => DriverTraining::where('status', 'completed')
                ->where('completion_date', '>=', now()->startOfMonth())->count(),
            'certifications_expiring' => $this->getCertificationsExpiringSoon(),
            'average_performance_score' => $this->getAveragePerformanceScore(),
            'drivers_needing_training' => $this->getDriversNeedingTraining(),
        ];

        // Recent training activities
        $recentTraining = DriverTraining::with(['driver:id,name,employee_number'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function ($training) {
                return [
                    'id' => $training->id,
                    'training_type' => $training->training_type,
                    'training_title' => $training->training_title,
                    'status' => $training->status,
                    'scheduled_date' => $training->scheduled_date?->toISOString(),
                    'completion_date' => $training->completion_date?->toISOString(),
                    'driver' => [
                        'id' => $training->driver->id,
                        'name' => $training->driver->name,
                        'employee_number' => $training->driver->employee_number,
                    ],
                    'score' => $training->score,
                    'certification_earned' => $training->certification_earned,
                ];
            });

        // Performance overview
        $performanceOverview = $this->getPerformanceOverview();

        // Training completion trends (last 6 months)
        $trainingTrends = collect(range(5, 0))->map(function ($monthsAgo) {
            $date = now()->subMonths($monthsAgo);
            return [
                'month' => $date->format('M Y'),
                'completed' => DriverTraining::where('status', 'completed')
                    ->whereYear('completion_date', $date->year)
                    ->whereMonth('completion_date', $date->month)->count(),
                'scheduled' => DriverTraining::where('status', 'scheduled')
                    ->whereYear('scheduled_date', $date->year)
                    ->whereMonth('scheduled_date', $date->month)->count(),
            ];
        });

        return Inertia::render('TransportOfficer/Drivers/Training/Index', [
            'trainingMetrics' => $trainingMetrics,
            'recentTraining' => $recentTraining,
            'performanceOverview' => $performanceOverview,
            'trainingTrends' => $trainingTrends,
            'trainingTypes' => DriverTraining::TRAINING_TYPES,
            'trainingStatuses' => DriverTraining::TRAINING_STATUSES,
        ]);
    }

    /**
     * Display performance management
     */
    public function performance(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $drivers = User::whereHas('roles', function ($query) {
            $query->where('name', 'driver');
        })
        ->where('status', 'active')
        ->with(['performanceRecords' => function ($query) {
            $query->where('created_at', '>=', now()->subMonths(6))
                  ->orderByDesc('created_at');
        }])
        ->get()
        ->map(function ($driver) {
            $latestPerformance = $driver->performanceRecords->first();
            $averageScore = $driver->performanceRecords->avg('overall_score') ?? 0;
            
            return [
                'id' => $driver->id,
                'name' => $driver->name,
                'employee_number' => $driver->employee_number,
                'email' => $driver->email,
                'latest_performance' => $latestPerformance ? [
                    'overall_score' => $latestPerformance->overall_score,
                    'safety_score' => $latestPerformance->safety_score,
                    'efficiency_score' => $latestPerformance->efficiency_score,
                    'customer_service_score' => $latestPerformance->customer_service_score,
                    'recorded_at' => $latestPerformance->created_at->toISOString(),
                ] : null,
                'average_score' => round($averageScore, 1),
                'performance_trend' => $this->getPerformanceTrend($driver->performanceRecords),
                'training_completion_rate' => $this->getTrainingCompletionRate($driver),
                'certifications_count' => $this->getActiveCertificationsCount($driver),
                'incidents_count' => $this->getIncidentsCount($driver),
                'needs_review' => $this->needsPerformanceReview($driver),
            ];
        });

        return Inertia::render('TransportOfficer/Drivers/Performance/Index', [
            'drivers' => $drivers,
            'performanceCategories' => PerformanceRecord::PERFORMANCE_CATEGORIES,
        ]);
    }

    /**
     * Display certifications management
     */
    public function certifications(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $certifications = DriverTraining::where('certification_earned', true)
            ->with(['driver:id,name,employee_number'])
            ->orderByDesc('completion_date')
            ->get()
            ->map(function ($training) {
                return [
                    'id' => $training->id,
                    'certification_name' => $training->certification_name,
                    'training_type' => $training->training_type,
                    'driver' => [
                        'id' => $training->driver->id,
                        'name' => $training->driver->name,
                        'employee_number' => $training->driver->employee_number,
                    ],
                    'completion_date' => $training->completion_date?->toISOString(),
                    'expiry_date' => $training->certification_expiry_date?->toISOString(),
                    'score' => $training->score,
                    'is_expired' => $training->certification_expiry_date && $training->certification_expiry_date->isPast(),
                    'is_expiring_soon' => $training->certification_expiry_date && 
                        $training->certification_expiry_date->diffInDays() <= 30,
                    'days_until_expiry' => $training->certification_expiry_date ? 
                        now()->diffInDays($training->certification_expiry_date, false) : null,
                ];
            });

        // Certification statistics
        $certificationStats = [
            'total_certifications' => $certifications->count(),
            'active_certifications' => $certifications->where('is_expired', false)->count(),
            'expired_certifications' => $certifications->where('is_expired', true)->count(),
            'expiring_soon' => $certifications->where('is_expiring_soon', true)->count(),
        ];

        return Inertia::render('TransportOfficer/Drivers/Certifications/Index', [
            'certifications' => $certifications,
            'certificationStats' => $certificationStats,
            'trainingTypes' => DriverTraining::TRAINING_TYPES,
        ]);
    }

    /**
     * Display training schedule
     */
    public function schedule(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $scheduledTraining = DriverTraining::with(['driver:id,name,employee_number'])
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->orderBy('scheduled_date')
            ->get()
            ->map(function ($training) {
                return [
                    'id' => $training->id,
                    'training_type' => $training->training_type,
                    'training_title' => $training->training_title,
                    'status' => $training->status,
                    'scheduled_date' => $training->scheduled_date?->toISOString(),
                    'duration_hours' => $training->duration_hours,
                    'location' => $training->location,
                    'instructor' => $training->instructor,
                    'driver' => [
                        'id' => $training->driver->id,
                        'name' => $training->driver->name,
                        'employee_number' => $training->driver->employee_number,
                    ],
                    'is_overdue' => $training->scheduled_date && $training->scheduled_date->isPast() && $training->status === 'scheduled',
                    'days_until_training' => $training->scheduled_date ? 
                        now()->diffInDays($training->scheduled_date, false) : null,
                ];
            });

        return Inertia::render('TransportOfficer/Drivers/Training/Schedule', [
            'scheduledTraining' => $scheduledTraining,
            'trainingTypes' => DriverTraining::TRAINING_TYPES,
            'trainingStatuses' => DriverTraining::TRAINING_STATUSES,
        ]);
    }

    /**
     * Show form for creating training program
     */
    public function createTraining(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $drivers = User::whereHas('roles', function ($query) {
            $query->where('name', 'driver');
        })
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name', 'employee_number']);

        return Inertia::render('TransportOfficer/Drivers/Training/Create', [
            'drivers' => $drivers,
            'trainingTypes' => DriverTraining::TRAINING_TYPES,
        ]);
    }

    /**
     * Store training program
     */
    public function storeTraining(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'driver_id' => 'required|exists:users,id',
            'training_type' => 'required|string|in:' . implode(',', array_keys(DriverTraining::TRAINING_TYPES)),
            'training_title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'scheduled_date' => 'required|date|after:today',
            'duration_hours' => 'required|numeric|min:0.5|max:40',
            'location' => 'nullable|string|max:255',
            'instructor' => 'nullable|string|max:255',
            'is_mandatory' => 'boolean',
            'certification_available' => 'boolean',
            'certification_name' => 'nullable|string|max:255',
            'certification_validity_months' => 'nullable|integer|min:1|max:60',
        ]);

        try {
            DB::beginTransaction();

            $training = DriverTraining::create([
                'driver_id' => $validated['driver_id'],
                'training_type' => $validated['training_type'],
                'training_title' => $validated['training_title'],
                'description' => $validated['description'],
                'scheduled_date' => $validated['scheduled_date'],
                'duration_hours' => $validated['duration_hours'],
                'location' => $validated['location'],
                'instructor' => $validated['instructor'],
                'is_mandatory' => $validated['is_mandatory'] ?? false,
                'certification_available' => $validated['certification_available'] ?? false,
                'certification_name' => $validated['certification_name'],
                'certification_validity_months' => $validated['certification_validity_months'],
                'status' => 'scheduled',
                'created_by' => $user->id,
            ]);

            DB::commit();

            return redirect()->route('transport.drivers.training.index')
                ->with('success', 'Training program scheduled successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error creating training program: ' . $e->getMessage());
            
            return back()
                ->withErrors(['error' => 'Error creating training program. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Get certifications expiring soon
     */
    private function getCertificationsExpiringSoon(): int
    {
        return DriverTraining::where('certification_earned', true)
            ->where('certification_expiry_date', '<=', now()->addDays(30))
            ->where('certification_expiry_date', '>', now())
            ->count();
    }

    /**
     * Get average performance score
     */
    private function getAveragePerformanceScore(): float
    {
        return PerformanceRecord::where('created_at', '>=', now()->subMonths(3))
            ->avg('overall_score') ?? 0;
    }

    /**
     * Get drivers needing training
     */
    private function getDriversNeedingTraining(): int
    {
        // Drivers without recent training or with expired certifications
        return User::whereHas('roles', function ($query) {
            $query->where('name', 'driver');
        })
        ->where('status', 'active')
        ->whereDoesntHave('driverTraining', function ($query) {
            $query->where('completion_date', '>=', now()->subMonths(12));
        })
        ->count();
    }

    /**
     * Get performance overview
     */
    private function getPerformanceOverview(): array
    {
        $recentRecords = PerformanceRecord::where('created_at', '>=', now()->subMonths(3))->get();
        
        return [
            'average_safety_score' => $recentRecords->avg('safety_score') ?? 0,
            'average_efficiency_score' => $recentRecords->avg('efficiency_score') ?? 0,
            'average_customer_service_score' => $recentRecords->avg('customer_service_score') ?? 0,
            'drivers_above_target' => $recentRecords->where('overall_score', '>=', 80)->count(),
            'drivers_needing_improvement' => $recentRecords->where('overall_score', '<', 60)->count(),
        ];
    }

    /**
     * Get performance trend for driver
     */
    private function getPerformanceTrend($performanceRecords): string
    {
        if ($performanceRecords->count() < 2) {
            return 'stable';
        }

        $latest = $performanceRecords->first()->overall_score;
        $previous = $performanceRecords->skip(1)->first()->overall_score;

        if ($latest > $previous + 5) return 'improving';
        if ($latest < $previous - 5) return 'declining';
        return 'stable';
    }

    /**
     * Get training completion rate for driver
     */
    private function getTrainingCompletionRate(User $driver): float
    {
        $totalTraining = DriverTraining::where('driver_id', $driver->id)->count();
        $completedTraining = DriverTraining::where('driver_id', $driver->id)
            ->where('status', 'completed')->count();

        return $totalTraining > 0 ? ($completedTraining / $totalTraining) * 100 : 0;
    }

    /**
     * Get active certifications count for driver
     */
    private function getActiveCertificationsCount(User $driver): int
    {
        return DriverTraining::where('driver_id', $driver->id)
            ->where('certification_earned', true)
            ->where(function ($query) {
                $query->whereNull('certification_expiry_date')
                      ->orWhere('certification_expiry_date', '>', now());
            })
            ->count();
    }

    /**
     * Get incidents count for driver
     */
    private function getIncidentsCount(User $driver): int
    {
        return \App\Models\Incident::where('driver_id', $driver->id)
            ->where('incident_date', '>=', now()->subMonths(12))
            ->count();
    }

    /**
     * Check if driver needs performance review
     */
    private function needsPerformanceReview(User $driver): bool
    {
        $lastReview = PerformanceReview::where('driver_id', $driver->id)
            ->orderByDesc('review_date')
            ->first();

        return !$lastReview || $lastReview->review_date->diffInMonths() >= 6;
    }
}