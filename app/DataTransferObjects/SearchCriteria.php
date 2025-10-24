<?php

namespace App\DataTransferObjects;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SearchCriteria
{
    public function __construct(
        public ?string $searchTerm = null,
        public array|string|null $status = null,
        public ?array $servicesOffered = null,
        public ?string $location = null,
        public ?float $minRating = null,
        public ?float $maxRating = null,
        public ?int $minJobs = null,
        public ?int $maxJobs = null,
        public ?float $minSpent = null,
        public ?float $maxSpent = null,
        public ?Carbon $createdAfter = null,
        public ?Carbon $createdBefore = null,
        public ?bool $hasActiveWorkOrders = null,
        public ?bool $hasExpiringDocuments = null,
        public ?bool $needsPerformanceReview = null,
        public string $sortBy = 'created_at',
        public string $sortDirection = 'desc',
        public int $page = 1,
        public int $perPage = 15
    ) {
        $this->validate();
    }

    /**
     * Create from HTTP request
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            searchTerm: $request->input('search'),
            status: $request->input('status'),
            servicesOffered: $request->input('services_offered', []),
            location: $request->input('location'),
            minRating: $request->input('min_rating') ? (float) $request->input('min_rating') : null,
            maxRating: $request->input('max_rating') ? (float) $request->input('max_rating') : null,
            minJobs: $request->input('min_jobs') ? (int) $request->input('min_jobs') : null,
            maxJobs: $request->input('max_jobs') ? (int) $request->input('max_jobs') : null,
            minSpent: $request->input('min_spent') ? (float) $request->input('min_spent') : null,
            maxSpent: $request->input('max_spent') ? (float) $request->input('max_spent') : null,
            createdAfter: $request->input('created_after') ? Carbon::parse($request->input('created_after')) : null,
            createdBefore: $request->input('created_before') ? Carbon::parse($request->input('created_before')) : null,
            hasActiveWorkOrders: $request->has('has_active_work_orders') ? 
                filter_var($request->input('has_active_work_orders'), FILTER_VALIDATE_BOOLEAN) : null,
            hasExpiringDocuments: $request->has('has_expiring_documents') ? 
                filter_var($request->input('has_expiring_documents'), FILTER_VALIDATE_BOOLEAN) : null,
            needsPerformanceReview: $request->has('needs_performance_review') ? 
                filter_var($request->input('needs_performance_review'), FILTER_VALIDATE_BOOLEAN) : null,
            sortBy: $request->input('sort_by', 'created_at'),
            sortDirection: $request->input('sort_direction', 'desc'),
            page: (int) $request->input('page', 1),
            perPage: min((int) $request->input('per_page', 15), 100) // Max 100 per page
        );
    }

    /**
     * Create from array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            searchTerm: $data['search_term'] ?? null,
            status: $data['status'] ?? null,
            servicesOffered: $data['services_offered'] ?? null,
            location: $data['location'] ?? null,
            minRating: isset($data['min_rating']) ? (float) $data['min_rating'] : null,
            maxRating: isset($data['max_rating']) ? (float) $data['max_rating'] : null,
            minJobs: isset($data['min_jobs']) ? (int) $data['min_jobs'] : null,
            maxJobs: isset($data['max_jobs']) ? (int) $data['max_jobs'] : null,
            minSpent: isset($data['min_spent']) ? (float) $data['min_spent'] : null,
            maxSpent: isset($data['max_spent']) ? (float) $data['max_spent'] : null,
            createdAfter: isset($data['created_after']) ? Carbon::parse($data['created_after']) : null,
            createdBefore: isset($data['created_before']) ? Carbon::parse($data['created_before']) : null,
            hasActiveWorkOrders: $data['has_active_work_orders'] ?? null,
            hasExpiringDocuments: $data['has_expiring_documents'] ?? null,
            needsPerformanceReview: $data['needs_performance_review'] ?? null,
            sortBy: $data['sort_by'] ?? 'created_at',
            sortDirection: $data['sort_direction'] ?? 'desc',
            page: (int) ($data['page'] ?? 1),
            perPage: min((int) ($data['per_page'] ?? 15), 100)
        );
    }

    /**
     * Validate the search criteria
     */
    private function validate(): void
    {
        // Validate sort direction
        if (!in_array($this->sortDirection, ['asc', 'desc'])) {
            $this->sortDirection = 'desc';
        }

        // Validate sort by
        $allowedSortFields = [
            'name', 'rating', 'total_jobs', 'total_spent', 
            'created_at', 'performance'
        ];
        if (!in_array($this->sortBy, $allowedSortFields)) {
            $this->sortBy = 'created_at';
        }

        // Validate rating range
        if ($this->minRating !== null && ($this->minRating < 0 || $this->minRating > 5)) {
            $this->minRating = null;
        }
        if ($this->maxRating !== null && ($this->maxRating < 0 || $this->maxRating > 5)) {
            $this->maxRating = null;
        }
        if ($this->minRating !== null && $this->maxRating !== null && $this->minRating > $this->maxRating) {
            $temp = $this->minRating;
            $this->minRating = $this->maxRating;
            $this->maxRating = $temp;
        }

        // Validate job range
        if ($this->minJobs !== null && $this->minJobs < 0) {
            $this->minJobs = 0;
        }
        if ($this->maxJobs !== null && $this->maxJobs < 0) {
            $this->maxJobs = null;
        }
        if ($this->minJobs !== null && $this->maxJobs !== null && $this->minJobs > $this->maxJobs) {
            $temp = $this->minJobs;
            $this->minJobs = $this->maxJobs;
            $this->maxJobs = $temp;
        }

        // Validate spent range
        if ($this->minSpent !== null && $this->minSpent < 0) {
            $this->minSpent = 0;
        }
        if ($this->maxSpent !== null && $this->maxSpent < 0) {
            $this->maxSpent = null;
        }
        if ($this->minSpent !== null && $this->maxSpent !== null && $this->minSpent > $this->maxSpent) {
            $temp = $this->minSpent;
            $this->minSpent = $this->maxSpent;
            $this->maxSpent = $temp;
        }

        // Validate date range
        if ($this->createdAfter && $this->createdBefore && $this->createdAfter->gt($this->createdBefore)) {
            $temp = $this->createdAfter;
            $this->createdAfter = $this->createdBefore;
            $this->createdBefore = $temp;
        }

        // Validate pagination
        if ($this->page < 1) {
            $this->page = 1;
        }
        if ($this->perPage < 1) {
            $this->perPage = 15;
        }
        if ($this->perPage > 100) {
            $this->perPage = 100;
        }

        // Validate status
        if ($this->status && !is_array($this->status)) {
            $validStatuses = ['active', 'inactive'];
            if (!in_array($this->status, $validStatuses)) {
                $this->status = null;
            }
        } elseif (is_array($this->status)) {
            $validStatuses = ['active', 'inactive'];
            $this->status = array_intersect($this->status, $validStatuses);
            if (empty($this->status)) {
                $this->status = null;
            }
        }

        // Validate services offered
        if ($this->servicesOffered && is_array($this->servicesOffered)) {
            $validServices = array_keys(\App\Models\ServiceProvider::AVAILABLE_SERVICES);
            $this->servicesOffered = array_intersect($this->servicesOffered, $validServices);
            if (empty($this->servicesOffered)) {
                $this->servicesOffered = null;
            }
        }
    }

    /**
     * Check if criteria has any filters applied
     */
    public function hasFilters(): bool
    {
        return !empty($this->searchTerm) ||
               !empty($this->status) ||
               !empty($this->servicesOffered) ||
               !empty($this->location) ||
               $this->minRating !== null ||
               $this->maxRating !== null ||
               $this->minJobs !== null ||
               $this->maxJobs !== null ||
               $this->minSpent !== null ||
               $this->maxSpent !== null ||
               $this->createdAfter !== null ||
               $this->createdBefore !== null ||
               $this->hasActiveWorkOrders !== null ||
               $this->hasExpiringDocuments !== null ||
               $this->needsPerformanceReview !== null;
    }

    /**
     * Get active filters as array
     */
    public function getActiveFilters(): array
    {
        $filters = [];

        if ($this->searchTerm) {
            $filters['search'] = $this->searchTerm;
        }
        if ($this->status) {
            $filters['status'] = $this->status;
        }
        if ($this->servicesOffered) {
            $filters['services'] = $this->servicesOffered;
        }
        if ($this->location) {
            $filters['location'] = $this->location;
        }
        if ($this->minRating !== null || $this->maxRating !== null) {
            $filters['rating_range'] = [
                'min' => $this->minRating,
                'max' => $this->maxRating
            ];
        }
        if ($this->minJobs !== null || $this->maxJobs !== null) {
            $filters['jobs_range'] = [
                'min' => $this->minJobs,
                'max' => $this->maxJobs
            ];
        }
        if ($this->minSpent !== null || $this->maxSpent !== null) {
            $filters['spent_range'] = [
                'min' => $this->minSpent,
                'max' => $this->maxSpent
            ];
        }
        if ($this->createdAfter || $this->createdBefore) {
            $filters['date_range'] = [
                'after' => $this->createdAfter?->toDateString(),
                'before' => $this->createdBefore?->toDateString()
            ];
        }
        if ($this->hasActiveWorkOrders !== null) {
            $filters['has_active_orders'] = $this->hasActiveWorkOrders;
        }
        if ($this->hasExpiringDocuments !== null) {
            $filters['has_expiring_docs'] = $this->hasExpiringDocuments;
        }
        if ($this->needsPerformanceReview !== null) {
            $filters['needs_review'] = $this->needsPerformanceReview;
        }

        return $filters;
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'search_term' => $this->searchTerm,
            'status' => $this->status,
            'services_offered' => $this->servicesOffered,
            'location' => $this->location,
            'min_rating' => $this->minRating,
            'max_rating' => $this->maxRating,
            'min_jobs' => $this->minJobs,
            'max_jobs' => $this->maxJobs,
            'min_spent' => $this->minSpent,
            'max_spent' => $this->maxSpent,
            'created_after' => $this->createdAfter?->toDateTimeString(),
            'created_before' => $this->createdBefore?->toDateTimeString(),
            'has_active_work_orders' => $this->hasActiveWorkOrders,
            'has_expiring_documents' => $this->hasExpiringDocuments,
            'needs_performance_review' => $this->needsPerformanceReview,
            'sort_by' => $this->sortBy,
            'sort_direction' => $this->sortDirection,
            'page' => $this->page,
            'per_page' => $this->perPage,
        ];
    }

    /**
     * Convert to query string
     */
    public function toQueryString(): string
    {
        $params = array_filter($this->toArray(), fn($value) => $value !== null);
        return http_build_query($params);
    }
}