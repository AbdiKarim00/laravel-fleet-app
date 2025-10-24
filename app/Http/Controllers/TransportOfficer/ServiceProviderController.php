<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderWorkOrder;
use App\Models\ServiceProviderDocument;
use App\Models\Vehicle;
use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ServiceProviderController extends Controller
{
    /**
     * Display a listing of service providers
     */
    public function index(Request $request): InertiaResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $query = ServiceProvider::with(['createdBy'])
            ->withCount([
                'workOrders',
                'workOrders as active_work_orders_count' => function ($query) {
                    $query->whereIn('status', ['assigned', 'in_progress']);
                },
                'workOrders as completed_work_orders_count' => function ($query) {
                    $query->where('status', 'completed');
                }
            ]);

        // Apply filters
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->filled('service')) {
            $query->offeringService($request->get('service'));
        }



        $providers = $query->latest()->paginate(15)->withQueryString();

        // Calculate additional fields for each provider
        $providers->getCollection()->transform(function ($provider) {
            $completedOrders = $provider->workOrders()->where('status', 'completed')->get();
            
            // Calculate average rating
            $ratingsMap = ['good' => 5, 'average' => 3, 'poor' => 1];
            $ratingsSum = $completedOrders
                ->whereNotNull('quality_rating')
                ->sum(fn($order) => $ratingsMap[$order->quality_rating] ?? 0);
            $ratingsCount = $completedOrders->whereNotNull('quality_rating')->count();
            $provider->average_rating = $ratingsCount > 0 ? $ratingsSum / $ratingsCount : null;
            
            // Calculate total spent and jobs
            $provider->total_spent = $completedOrders->sum('actual_cost') ?? 0;
            $provider->total_jobs = $completedOrders->count();
            
            // Add policy flags
            $provider->monthly_spending = $provider->getMonthlySpending();
            $provider->needs_review = $provider->needsPerformanceReview();
            $provider->spending_alert = $provider->monthly_spending > (ServiceProvider::MAX_MONTHLY_SPENDING * 0.8);
            
            return $provider;
        });

        // Get filter options
        $services = ServiceProvider::AVAILABLE_SERVICES;

        return Inertia::render('TransportOfficer/ServiceProviders/Index', [
            'providers' => $providers,
            'filters' => $request->only(['search', 'status', 'service']),
            'filterOptions' => [
                'statuses' => ServiceProvider::STATUSES,
                'services' => $services,
            ],
        ]);
    }

    /**
     * Show the form for creating a new service provider
     */
    public function create(): InertiaResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        return Inertia::render('TransportOfficer/ServiceProviders/Create', [
            'availableServices' => ServiceProvider::AVAILABLE_SERVICES,
        ]);
    }

    /**
     * Store a newly created service provider
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'required|string',
            'location' => 'required|string|max:255',
            'services_offered' => 'required|array|min:1',
            'services_offered.*' => [
                'required',
                'string',
                Rule::in(array_keys(ServiceProvider::AVAILABLE_SERVICES))
            ],
            'notes' => 'nullable|string',
        ]);

        $provider = ServiceProvider::create([
            ...$validated,
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('transport.service-providers.show', $provider)
            ->with('toast', [
                'type' => 'success',
                'title' => 'Success',
                'message' => 'Service provider registered successfully.'
            ]);
    }

    /**
     * Display the specified service provider
     */
    public function show(ServiceProvider $serviceProvider): InertiaResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Calculate rating and other metrics
        $completedOrders = $serviceProvider->completedWorkOrders;
        $ratingsMap = ['good' => 5, 'average' => 3, 'poor' => 1];
        $ratingsSum = $completedOrders
            ->whereNotNull('quality_rating')
            ->sum(fn($order) => $ratingsMap[$order->quality_rating] ?? 0);
        $ratingsCount = $completedOrders->whereNotNull('quality_rating')->count();
        $serviceProvider->average_rating = $ratingsCount > 0 ? $ratingsSum / $ratingsCount : null;
        $serviceProvider->total_spent = $completedOrders->sum('actual_cost') ?? 0;
        $serviceProvider->total_jobs = $completedOrders->count();

        $serviceProvider->load([
            'createdBy',
            'workOrders' => function ($query) {
                $query->with(['vehicle', 'assignedBy', 'completedBy'])
                      ->latest()
                      ->limit(10);
            },
            'documents' => function ($query) {
                $query->with('uploadedBy')
                      ->forProvider()
                      ->latest()
                      ->limit(10);
            }
        ]);

        // Get summary statistics
        $stats = [
            'total_work_orders' => $serviceProvider->workOrders()->count(),
            'active_work_orders' => $serviceProvider->activeWorkOrders()->count(),
            'completed_work_orders' => $serviceProvider->completedWorkOrders()->count(),
            'overdue_work_orders' => $serviceProvider->workOrders()->overdue()->count(),
            'total_documents' => $serviceProvider->documents()->count(),
            'recent_performance' => $this->getRecentPerformance($serviceProvider),
        ];

        return Inertia::render('TransportOfficer/ServiceProviders/Show', [
            'provider' => $serviceProvider,
            'stats' => $stats,
        ]);
    }

    /**
     * Show the form for editing the service provider
     */
    public function edit(ServiceProvider $serviceProvider): InertiaResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        return Inertia::render('TransportOfficer/ServiceProviders/Edit', [
            'provider' => $serviceProvider,
            'availableServices' => ServiceProvider::AVAILABLE_SERVICES,
        ]);
    }

    /**
     * Update the specified service provider
     */
    public function update(Request $request, ServiceProvider $serviceProvider)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'required|string',
            'location' => 'required|string|max:255',
            'services_offered' => 'required|array|min:1',
            'services_offered.*' => [
                'required',
                'string',
                Rule::in(array_keys(ServiceProvider::AVAILABLE_SERVICES))
            ],
            'status' => ['required', Rule::in(array_keys(ServiceProvider::STATUSES))],
            'notes' => 'nullable|string',
        ]);

        $serviceProvider->update($validated);

        return redirect()
            ->route('transport.service-providers.show', $serviceProvider)
            ->with('toast', [
                'type' => 'success',
                'title' => 'Success',
                'message' => 'Service provider updated successfully.'
            ]);
    }

    /**
     * Remove the specified service provider (soft delete by setting inactive)
     */
    public function destroy(ServiceProvider $serviceProvider)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Check if provider has active work orders
        if ($serviceProvider->activeWorkOrders()->exists()) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Cannot Deactivate',
                'message' => 'Cannot deactivate provider with active work orders.'
            ]);
        }

        $serviceProvider->update(['status' => 'inactive']);

        return redirect()
            ->route('transport.service-providers.index')
            ->with('toast', [
                'type' => 'success',
                'title' => 'Success',
                'message' => 'Service provider deactivated successfully.'
            ]);
    }

    /**
     * Get recent performance data for a service provider
     */
    private function getRecentPerformance(ServiceProvider $serviceProvider): array
    {
        $recentOrders = $serviceProvider->completedWorkOrders()
            ->where('completed_at', '>=', now()->subMonths(3))
            ->get();

        if ($recentOrders->isEmpty()) {
            return [
                'average_completion_time' => null,
                'on_time_completion_rate' => null,
                'average_cost_variance' => null,
                'quality_distribution' => [],
            ];
        }

        // Calculate metrics
        $completionTimes = $recentOrders->pluck('completion_time')->filter();
        $averageCompletionTime = $completionTimes->isNotEmpty() ? $completionTimes->average() : null;

        $onTimeCount = $recentOrders->filter(fn($order) => 
            $order->actual_completion_date <= $order->expected_completion_date
        )->count();
        $onTimeRate = ($onTimeCount / $recentOrders->count()) * 100;

        $costVariances = $recentOrders->pluck('cost_variance_percentage')->filter();
        $averageCostVariance = $costVariances->isNotEmpty() ? $costVariances->average() : null;

        $qualityDistribution = $recentOrders
            ->whereNotNull('quality_rating')
            ->groupBy('quality_rating')
            ->map(fn($group) => $group->count())
            ->toArray();

        return [
            'average_completion_time' => $averageCompletionTime,
            'on_time_completion_rate' => round($onTimeRate, 1),
            'average_cost_variance' => $averageCostVariance ? round($averageCostVariance, 1) : null,
            'quality_distribution' => $qualityDistribution,
        ];
    }
}