<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_person',
        'phone',
        'email',
        'address',
        'location',
        'services_offered',
        'status',
        'notes',
        'created_by',
    ];

    // Simple spending limits
    const MAX_SINGLE_ORDER_AMOUNT = 50000; // KES 50,000
    const MAX_MONTHLY_SPENDING = 200000;   // KES 200,000

    protected $casts = [
        'services_offered' => 'array',
        'average_rating' => 'decimal:2',
        'total_spent' => 'decimal:2',
    ];

    const STATUSES = [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ];

    const AVAILABLE_SERVICES = [
        'oil_change' => 'Oil Change',
        'brake_service' => 'Brake Service',
        'tire_replacement' => 'Tire Replacement',
        'engine_repair' => 'Engine Repair',
        'transmission_service' => 'Transmission Service',
        'electrical_repair' => 'Electrical Repair',
        'air_conditioning' => 'Air Conditioning',
        'suspension_repair' => 'Suspension Repair',
        'body_work' => 'Body Work',
        'general_maintenance' => 'General Maintenance',
        'emergency_repair' => 'Emergency Repair',
    ];

    /**
     * Get the user who created this service provider
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all work orders for this service provider
     */
    public function workOrders(): HasMany
    {
        return $this->hasMany(ServiceProviderWorkOrder::class);
    }

    /**
     * Get all documents for this service provider
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ServiceProviderDocument::class);
    }

    /**
     * Get active work orders
     */
    public function activeWorkOrders(): HasMany
    {
        return $this->hasMany(ServiceProviderWorkOrder::class)
            ->whereIn('status', ['assigned', 'in_progress']);
    }

    /**
     * Get completed work orders
     */
    public function completedWorkOrders(): HasMany
    {
        return $this->hasMany(ServiceProviderWorkOrder::class)
            ->where('status', 'completed');
    }

    /**
     * Get the status label
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Get services offered as labels
     */
    public function getServicesOfferedLabelsAttribute(): array
    {
        if (!$this->services_offered) {
            return [];
        }

        return collect($this->services_offered)
            ->map(fn($service) => self::AVAILABLE_SERVICES[$service] ?? ucfirst(str_replace('_', ' ', $service)))
            ->toArray();
    }

    /**
     * Check if provider offers a specific service
     */
    public function offersService(string $service): bool
    {
        return in_array($service, $this->services_offered ?? []);
    }

    /**
     * Update calculated fields
     */
    public function updateCalculatedFields(): void
    {
        $completedOrders = $this->completedWorkOrders;
        
        // Update total jobs
        $this->total_jobs = $completedOrders->count();
        
        // Update total spent
        $this->total_spent = $completedOrders->sum('actual_cost') ?? 0;
        
        // Update average rating
        $ratingsMap = ['good' => 5, 'average' => 3, 'poor' => 1];
        $ratingsSum = $completedOrders
            ->whereNotNull('quality_rating')
            ->sum(fn($order) => $ratingsMap[$order->quality_rating] ?? 0);
        
        $ratingsCount = $completedOrders->whereNotNull('quality_rating')->count();
        $this->average_rating = $ratingsCount > 0 ? $ratingsSum / $ratingsCount : null;
        
        $this->save();
    }

    /**
     * Check if provider can receive new work order (spending policy)
     */
    public function canReceiveWorkOrder(float $estimatedCost): array
    {
        $result = ['allowed' => true, 'reason' => null];

        // Check single order limit
        if ($estimatedCost > self::MAX_SINGLE_ORDER_AMOUNT) {
            $result = [
                'allowed' => false, 
                'reason' => 'Estimated cost exceeds single order limit of KES ' . number_format(self::MAX_SINGLE_ORDER_AMOUNT)
            ];
        }

        // Check monthly spending limit
        $thisMonthSpending = $this->workOrders()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('actual_cost') ?? 0;

        if (($thisMonthSpending + $estimatedCost) > self::MAX_MONTHLY_SPENDING) {
            $result = [
                'allowed' => false,
                'reason' => 'Would exceed monthly spending limit of KES ' . number_format(self::MAX_MONTHLY_SPENDING)
            ];
        }

        return $result;
    }

    /**
     * Get monthly spending for current month
     */
    public function getMonthlySpending(): float
    {
        return $this->workOrders()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('actual_cost') ?? 0;
    }

    /**
     * Scope for active providers
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for providers offering specific service
     */
    public function scopeOfferingService($query, string $service)
    {
        return $query->whereJsonContains('services_offered', $service);
    }

    /**
     * Scope for providers in specific location
     */
    public function scopeInLocation($query, string $location)
    {
        return $query->where('location', 'like', "%{$location}%");
    }

    /**
     * Get providers ranked by performance for work assignment
     */
    public static function getProvidersForAssignment(string $serviceType): \Illuminate\Database\Eloquent\Collection
    {
        return self::active()
            ->offeringService($serviceType)
            ->get()
            ->sortByDesc(function ($provider) {
                // Simple scoring: rating * 2 + (jobs completed / 10)
                $rating = $provider->average_rating ?? 2.5; // Default to average if no rating
                $jobsScore = min(($provider->total_jobs ?? 0) / 10, 2); // Max 2 points for experience
                return ($rating * 2) + $jobsScore;
            });
    }

    /**
     * Check if provider needs performance review
     */
    public function needsPerformanceReview(): bool
    {
        // Review if average rating is below 3 and has more than 3 jobs
        return ($this->average_rating < 3 && $this->total_jobs > 3) ||
               ($this->total_jobs > 10 && $this->average_rating < 3.5);
    }
}