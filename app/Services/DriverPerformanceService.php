<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\PerformanceRecord;
use App\Models\PerformanceReview;
use App\Models\PerformanceImprovement;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DriverPerformanceService
{
    /**
     * Performance categories with real-world complexity
     */
    public const PERFORMANCE_CATEGORIES = [
        'safety' => [
            'name' => 'Safety & Compliance',
            'subcategories' => [
                'traffic_violations' => 'Traffic Violations',
                'accidents' => 'Accidents & Incidents',
                'safety_protocol' => 'Safety Protocol Adherence',
                'vehicle_inspection' => 'Pre/Post Trip Inspections',
                'defensive_driving' => 'Defensive Driving Practices',
            ]
        ],
        'operational' => [
            'name' => 'Operational Performance',
            'subcategories' => [
                'punctuality' => 'Punctuality & Attendance',
                'route_efficiency' => 'Route Efficiency',
                'fuel_economy' => 'Fuel Economy',
                'vehicle_care' => 'Vehicle Care & Maintenance',
                'delivery_performance' => 'Delivery Performance',
            ]
        ],
        'behavioral' => [
            'name' => 'Professional Behavior',
            'subcategories' => [
                'customer_service' => 'Customer Service',
                'communication' => 'Communication Skills',
                'teamwork' => 'Teamwork & Cooperation',
                'professionalism' => 'Professional Conduct',
                'adaptability' => 'Adaptability & Flexibility',
            ]
        ],
        'compliance' => [
            'name' => 'Regulatory Compliance',
            'subcategories' => [
                'documentation' => 'Documentation Accuracy',
                'hours_of_service' => 'Hours of Service Compliance',
                'licensing' => 'License & Certification Status',
                'training' => 'Training Completion',
                'policy_adherence' => 'Company Policy Adherence',
            ]
        ]
    ];

    /**
     * Performance severity levels
     */
    public const SEVERITY_LEVELS = [
        'commendation' => [
            'name' => 'Commendation',
            'description' => 'Exceptional performance deserving recognition',
            'color' => 'green',
            'points' => 5
        ],
        'satisfactory' => [
            'name' => 'Satisfactory',
            'description' => 'Meets expected performance standards',
            'color' => 'blue',
            'points' => 0
        ],
        'minor' => [
            'name' => 'Minor Issue',
            'description' => 'Minor performance issue requiring attention',
            'color' => 'yellow',
            'points' => -1
        ],
        'moderate' => [
            'name' => 'Moderate Issue',
            'description' => 'Moderate performance issue requiring intervention',
            'color' => 'orange',
            'points' => -3
        ],
        'serious' => [
            'name' => 'Serious Issue',
            'description' => 'Serious performance issue requiring immediate action',
            'color' => 'red',
            'points' => -5
        ],
        'critical' => [
            'name' => 'Critical Issue',
            'description' => 'Critical safety or compliance violation',
            'color' => 'red',
            'points' => -10
        ]
    ];

    /**
     * Create performance record with real-world validation
     */
    public function createPerformanceRecord(Driver $driver, array $data): PerformanceRecord
    {
        // Validate category and subcategory
        $this->validatePerformanceCategory($data['category'], $data['subcategory'] ?? null);

        // Calculate performance points
        $points = $this->calculatePerformancePoints($data['severity'], $data['category']);

        $record = PerformanceRecord::create([
            'driver_id' => $driver->id,
            'category' => $data['category'],
            'subcategory' => $data['subcategory'] ?? null,
            'type' => $data['type'] ?? 'incident',
            'severity' => $data['severity'],
            'title' => $data['title'],
            'description' => $data['description'],
            'incident_date' => $data['incident_date'] ?? Carbon::now(),
            'location' => $data['location'] ?? null,
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'witness_names' => $data['witness_names'] ?? null,
            'police_report_number' => $data['police_report_number'] ?? null,
            'insurance_claim_number' => $data['insurance_claim_number'] ?? null,
            'cost_impact' => $data['cost_impact'] ?? null,
            'corrective_action' => $data['corrective_action'] ?? null,
            'follow_up_required' => $data['follow_up_required'] ?? false,
            'follow_up_date' => $data['follow_up_date'] ?? null,
            'performance_points' => $points,
            'status' => 'open',
            'recorded_by' => auth()->id(),
        ]);

        // Check if performance improvement plan is needed
        $this->checkPerformanceImprovementNeeded($driver);

        // Log the performance record
        Log::info("Performance record created for driver {$driver->id}", [
            'record_id' => $record->id,
            'category' => $data['category'],
            'severity' => $data['severity']
        ]);

        return $record;
    }

    /**
     * Get driver performance statistics
     */
    public function getDriverPerformanceStats(Driver $driver, int $months = 12): array
    {
        $startDate = Carbon::now()->subMonths($months);
        
        $records = PerformanceRecord::where('driver_id', $driver->id)
            ->where('incident_date', '>=', $startDate)
            ->get();

        $stats = [
            'total_records' => $records->count(),
            'performance_score' => $this->calculatePerformanceScore($driver, $months),
            'category_breakdown' => [],
            'severity_breakdown' => [],
            'monthly_trend' => [],
            'recent_incidents' => $records->sortByDesc('incident_date')->take(5),
            'improvement_areas' => $this->identifyImprovementAreas($driver),
            'commendations' => $records->where('severity', 'commendation')->count(),
            'violations' => $records->whereIn('severity', ['serious', 'critical'])->count(),
            'average_resolution_time' => $this->calculateAverageResolutionTime($records),
        ];

        // Category breakdown
        foreach (self::PERFORMANCE_CATEGORIES as $key => $category) {
            $categoryRecords = $records->where('category', $key);
            $stats['category_breakdown'][$key] = [
                'name' => $category['name'],
                'count' => $categoryRecords->count(),
                'points' => $categoryRecords->sum('performance_points'),
                'recent_trend' => $this->getCategoryTrend($driver, $key, 3),
            ];
        }

        // Severity breakdown
        foreach (self::SEVERITY_LEVELS as $key => $severity) {
            $stats['severity_breakdown'][$key] = [
                'name' => $severity['name'],
                'count' => $records->where('severity', $key)->count(),
                'color' => $severity['color'],
            ];
        }

        // Monthly trend
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthRecords = $records->filter(function ($record) use ($month) {
                return Carbon::parse($record->incident_date)->isSameMonth($month);
            });

            $stats['monthly_trend'][] = [
                'month' => $month->format('M Y'),
                'incidents' => $monthRecords->count(),
                'points' => $monthRecords->sum('performance_points'),
                'commendations' => $monthRecords->where('severity', 'commendation')->count(),
                'violations' => $monthRecords->whereIn('severity', ['serious', 'critical'])->count(),
            ];
        }

        return $stats;
    }

    /**
     * Calculate overall performance score (0-100)
     */
    public function calculatePerformanceScore(Driver $driver, int $months = 12): float
    {
        $startDate = Carbon::now()->subMonths($months);
        
        $totalPoints = PerformanceRecord::where('driver_id', $driver->id)
            ->where('incident_date', '>=', $startDate)
            ->sum('performance_points');

        $recordCount = PerformanceRecord::where('driver_id', $driver->id)
            ->where('incident_date', '>=', $startDate)
            ->count();

        // Base score starts at 85 (good performance baseline)
        $baseScore = 85;
        
        // Adjust based on performance points
        if ($recordCount > 0) {
            $averagePoints = $totalPoints / $recordCount;
            $baseScore += ($averagePoints * 2); // Scale points impact
        }

        // Factor in recent performance (last 3 months weighted more heavily)
        $recentPoints = PerformanceRecord::where('driver_id', $driver->id)
            ->where('incident_date', '>=', Carbon::now()->subMonths(3))
            ->sum('performance_points');

        $recentWeight = 0.3; // 30% weight for recent performance
        $score = ($baseScore * (1 - $recentWeight)) + (($baseScore + $recentPoints) * $recentWeight);

        // Ensure score is between 0 and 100
        return max(0, min(100, round($score, 1)));
    }

    /**
     * Get fleet-wide performance statistics
     */
    public function getFleetPerformanceStats(int $months = 12): array
    {
        $startDate = Carbon::now()->subMonths($months);
        
        $allRecords = PerformanceRecord::where('incident_date', '>=', $startDate)
            ->with('driver')
            ->get();

        $activeDrivers = Driver::where('is_active', true)->count();

        $stats = [
            'total_drivers' => $activeDrivers,
            'total_incidents' => $allRecords->count(),
            'average_score' => $this->calculateFleetAverageScore($months),
            'top_performers' => $this->getTopPerformers(5, $months),
            'improvement_needed' => $this->getDriversNeedingImprovement(5, $months),
            'category_trends' => $this->getCategoryTrends($months),
            'safety_metrics' => $this->getSafetyMetrics($months),
            'cost_impact' => $allRecords->sum('cost_impact') ?? 0,
            'resolution_rate' => $this->calculateFleetResolutionRate(),
        ];

        return $stats;
    }

    /**
     * Create performance improvement plan
     */
    public function createImprovementPlan(Driver $driver, array $data): PerformanceImprovement
    {
        return PerformanceImprovement::create([
            'driver_id' => $driver->id,
            'title' => $data['title'],
            'description' => $data['description'],
            'improvement_areas' => $data['improvement_areas'],
            'goals' => $data['goals'],
            'action_items' => $data['action_items'],
            'target_completion_date' => $data['target_completion_date'],
            'assigned_supervisor' => $data['assigned_supervisor'] ?? auth()->id(),
            'status' => 'active',
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Generate performance review
     */
    public function generatePerformanceReview(Driver $driver, array $data): PerformanceReview
    {
        $performanceStats = $this->getDriverPerformanceStats($driver, $data['review_period_months'] ?? 12);
        
        return PerformanceReview::create([
            'driver_id' => $driver->id,
            'review_period_start' => $data['review_period_start'],
            'review_period_end' => $data['review_period_end'],
            'overall_score' => $performanceStats['performance_score'],
            'category_scores' => $performanceStats['category_breakdown'],
            'strengths' => $data['strengths'],
            'improvement_areas' => $data['improvement_areas'],
            'goals' => $data['goals'],
            'supervisor_comments' => $data['supervisor_comments'],
            'driver_comments' => $data['driver_comments'] ?? null,
            'reviewer_id' => auth()->id(),
            'status' => 'draft',
        ]);
    }

    /**
     * Private helper methods
     */
    private function validatePerformanceCategory(string $category, ?string $subcategory = null): void
    {
        if (!array_key_exists($category, self::PERFORMANCE_CATEGORIES)) {
            throw new \InvalidArgumentException("Invalid performance category: {$category}");
        }

        if ($subcategory && !array_key_exists($subcategory, self::PERFORMANCE_CATEGORIES[$category]['subcategories'])) {
            throw new \InvalidArgumentException("Invalid subcategory: {$subcategory} for category: {$category}");
        }
    }

    private function calculatePerformancePoints(string $severity, string $category): int
    {
        $basePoints = self::SEVERITY_LEVELS[$severity]['points'] ?? 0;
        
        // Safety violations have higher impact
        if ($category === 'safety' && in_array($severity, ['serious', 'critical'])) {
            $basePoints *= 1.5;
        }

        return (int) $basePoints;
    }

    private function checkPerformanceImprovementNeeded(Driver $driver): void
    {
        $recentScore = $this->calculatePerformanceScore($driver, 3);
        
        // If score drops below 70 or has serious violations, flag for improvement plan
        if ($recentScore < 70) {
            $existingPlan = PerformanceImprovement::where('driver_id', $driver->id)
                ->where('status', 'active')
                ->first();

            if (!$existingPlan) {
                Log::info("Driver {$driver->id} flagged for performance improvement plan", [
                    'score' => $recentScore
                ]);
                // Could trigger notification to supervisors here
            }
        }
    }

    private function identifyImprovementAreas(Driver $driver): array
    {
        $recentRecords = PerformanceRecord::where('driver_id', $driver->id)
            ->where('incident_date', '>=', Carbon::now()->subMonths(6))
            ->where('severity', '!=', 'commendation')
            ->get();

        $areas = [];
        foreach (self::PERFORMANCE_CATEGORIES as $key => $category) {
            $categoryIssues = $recentRecords->where('category', $key)->count();
            if ($categoryIssues >= 2) { // 2 or more issues in 6 months
                $areas[] = [
                    'category' => $key,
                    'name' => $category['name'],
                    'issue_count' => $categoryIssues,
                    'priority' => $categoryIssues >= 4 ? 'high' : 'medium'
                ];
            }
        }

        return $areas;
    }

    private function getCategoryTrend(Driver $driver, string $category, int $months): string
    {
        $currentPeriod = PerformanceRecord::where('driver_id', $driver->id)
            ->where('category', $category)
            ->where('incident_date', '>=', Carbon::now()->subMonths($months))
            ->count();

        $previousPeriod = PerformanceRecord::where('driver_id', $driver->id)
            ->where('category', $category)
            ->where('incident_date', '>=', Carbon::now()->subMonths($months * 2))
            ->where('incident_date', '<', Carbon::now()->subMonths($months))
            ->count();

        if ($currentPeriod > $previousPeriod) {
            return 'increasing';
        } elseif ($currentPeriod < $previousPeriod) {
            return 'decreasing';
        }
        
        return 'stable';
    }

    private function calculateAverageResolutionTime(Collection $records): ?float
    {
        $resolvedRecords = $records->whereNotNull('resolved_at');
        
        if ($resolvedRecords->isEmpty()) {
            return null;
        }

        $totalDays = $resolvedRecords->sum(function ($record) {
            return Carbon::parse($record->incident_date)->diffInDays($record->resolved_at);
        });

        return round($totalDays / $resolvedRecords->count(), 1);
    }

    private function calculateFleetAverageScore(int $months): float
    {
        $drivers = Driver::where('is_active', true)->get();
        $totalScore = 0;
        $driverCount = 0;

        foreach ($drivers as $driver) {
            $score = $this->calculatePerformanceScore($driver, $months);
            $totalScore += $score;
            $driverCount++;
        }

        return $driverCount > 0 ? round($totalScore / $driverCount, 1) : 0;
    }

    private function getTopPerformers(int $limit, int $months): Collection
    {
        $drivers = Driver::where('is_active', true)->get();
        
        return $drivers->map(function ($driver) use ($months) {
            return [
                'driver' => $driver,
                'score' => $this->calculatePerformanceScore($driver, $months)
            ];
        })->sortByDesc('score')->take($limit);
    }

    private function getDriversNeedingImprovement(int $limit, int $months): Collection
    {
        $drivers = Driver::where('is_active', true)->get();
        
        return $drivers->map(function ($driver) use ($months) {
            return [
                'driver' => $driver,
                'score' => $this->calculatePerformanceScore($driver, $months)
            ];
        })->sortBy('score')->take($limit);
    }

    private function getCategoryTrends(int $months): array
    {
        $trends = [];
        
        foreach (self::PERFORMANCE_CATEGORIES as $key => $category) {
            $currentCount = PerformanceRecord::where('category', $key)
                ->where('incident_date', '>=', Carbon::now()->subMonths($months))
                ->count();
                
            $trends[$key] = [
                'name' => $category['name'],
                'count' => $currentCount,
                'trend' => $this->getFleetCategoryTrend($key, $months)
            ];
        }
        
        return $trends;
    }

    private function getFleetCategoryTrend(string $category, int $months): string
    {
        $currentPeriod = PerformanceRecord::where('category', $category)
            ->where('incident_date', '>=', Carbon::now()->subMonths($months))
            ->count();

        $previousPeriod = PerformanceRecord::where('category', $category)
            ->where('incident_date', '>=', Carbon::now()->subMonths($months * 2))
            ->where('incident_date', '<', Carbon::now()->subMonths($months))
            ->count();

        if ($currentPeriod > $previousPeriod) {
            return 'increasing';
        } elseif ($currentPeriod < $previousPeriod) {
            return 'decreasing';
        }
        
        return 'stable';
    }

    private function getSafetyMetrics(int $months): array
    {
        $safetyRecords = PerformanceRecord::where('category', 'safety')
            ->where('incident_date', '>=', Carbon::now()->subMonths($months))
            ->get();

        return [
            'total_incidents' => $safetyRecords->count(),
            'accidents' => $safetyRecords->where('subcategory', 'accidents')->count(),
            'violations' => $safetyRecords->where('subcategory', 'traffic_violations')->count(),
            'safety_score' => $this->calculateFleetSafetyScore($months),
            'days_since_last_accident' => $this->getDaysSinceLastAccident(),
        ];
    }

    private function calculateFleetSafetyScore(int $months): float
    {
        $totalDrivers = Driver::where('is_active', true)->count();
        $safetyIncidents = PerformanceRecord::where('category', 'safety')
            ->where('incident_date', '>=', Carbon::now()->subMonths($months))
            ->whereIn('severity', ['moderate', 'serious', 'critical'])
            ->count();

        if ($totalDrivers === 0) return 100;

        $incidentRate = ($safetyIncidents / $totalDrivers) / $months;
        $safetyScore = max(0, 100 - ($incidentRate * 20));

        return round($safetyScore, 1);
    }

    private function getDaysSinceLastAccident(): ?int
    {
        $lastAccident = PerformanceRecord::where('category', 'safety')
            ->where('subcategory', 'accidents')
            ->orderBy('incident_date', 'desc')
            ->first();

        return $lastAccident ? 
            Carbon::parse($lastAccident->incident_date)->diffInDays(Carbon::now()) : 
            null;
    }

    private function calculateFleetResolutionRate(): float
    {
        $totalRecords = PerformanceRecord::where('status', '!=', 'draft')->count();
        $resolvedRecords = PerformanceRecord::where('status', 'resolved')->count();

        return $totalRecords > 0 ? round(($resolvedRecords / $totalRecords) * 100, 1) : 0;
    }
}