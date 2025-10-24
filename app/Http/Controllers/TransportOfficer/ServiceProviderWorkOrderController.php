<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderWorkOrder;
use App\Models\ServiceProviderDocument;
use App\Models\Vehicle;
use App\Models\Maintenance;
use App\Services\WorkOrderStatusWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ServiceProviderWorkOrderController extends Controller
{
    protected WorkOrderStatusWorkflow $workflow;

    public function __construct(WorkOrderStatusWorkflow $workflow)
    {
        $this->workflow = $workflow;
    }
    /**
     * Display work orders for a service provider
     */
    public function index(Request $request, ServiceProvider $serviceProvider): InertiaResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $query = $serviceProvider->workOrders()
            ->with(['vehicle', 'assignedBy', 'completedBy']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('work_order_number', 'like', "%{$search}%")
                  ->orWhere('work_description', 'like', "%{$search}%")
                  ->orWhereHas('vehicle', function ($vq) use ($search) {
                      $vq->where('registration_number', 'like', "%{$search}%");
                  });
            });
        }

        $workOrders = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('TransportOfficer/ServiceProviders/WorkOrders/Index', [
            'provider' => $serviceProvider,
            'workOrders' => $workOrders,
            'filters' => $request->only(['status', 'search']),
            'filterOptions' => [
                'statuses' => ServiceProviderWorkOrder::STATUSES,
            ],
        ]);
    }

    /**
     * Show the form for creating a new work order
     */
    public function create(Request $request, ServiceProvider $serviceProvider): InertiaResponse
    {    
    /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Get vehicles that need maintenance
        $vehicles = Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
            ->orWhere('asset_condition', Vehicle::CONDITION_UNSERVICEABLE)
            ->with(['activeAssignment'])
            ->get();

        // Get maintenance records that could be linked
        $maintenanceRecords = Maintenance::whereIn('status', ['pending', 'scheduled'])
            ->with('vehicle')
            ->get();

        // Pre-fill from maintenance record if specified
        $prefilledData = null;
        if ($request->filled('maintenance_id')) {
            $maintenance = Maintenance::find($request->get('maintenance_id'));
            if ($maintenance) {
                $prefilledData = [
                    'vehicle_id' => $maintenance->vehicle_id,
                    'maintenance_id' => $maintenance->id,
                    'work_description' => $maintenance->description ?? $maintenance->title,
                    'estimated_cost' => $maintenance->estimated_cost,
                ];
            }
        }

        return Inertia::render('TransportOfficer/ServiceProviders/WorkOrders/Create', [
            'provider' => $serviceProvider,
            'vehicles' => $vehicles,
            'maintenanceRecords' => $maintenanceRecords,
            'prefilledData' => $prefilledData,
        ]);
    }

    /**
     * Store a newly created work order
     */
    public function store(Request $request, ServiceProvider $serviceProvider)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $validated = $request->validate([
                'vehicle_id' => 'required|exists:vehicles,id',
                'maintenance_id' => 'nullable|exists:maintenances,id',
                'work_description' => 'required|string',
                'expected_completion_date' => 'required|date|after:today',
                'estimated_cost' => 'nullable|numeric|min:0',
            ]);

            // Check spending policy
            $estimatedCost = $validated['estimated_cost'] ?? 0;
            $canReceive = $serviceProvider->canReceiveWorkOrder($estimatedCost);
            
            if (!$canReceive['allowed']) {
                return back()
                    ->withErrors(['estimated_cost' => $canReceive['reason']])
                    ->with('toast', [
                        'type' => 'error',
                        'title' => 'Policy Violation',
                        'message' => $canReceive['reason']
                    ]);
            }

            // Suggest better completion date if not provided properly
            if (!$request->filled('expected_completion_date')) {
                $validated['expected_completion_date'] = ServiceProviderWorkOrder::getSuggestedCompletionDate(
                    $validated['work_description']
                )->toDateString();
            }

            $workOrder = ServiceProviderWorkOrder::create([
                ...$validated,
                'service_provider_id' => $serviceProvider->id,
                'assigned_date' => now()->toDateString(),
                'assigned_by' => $user->id,
            ]);

            return redirect()
                ->route('transport.service-providers.work-orders.show', [$serviceProvider, $workOrder])
                ->with('toast', [
                    'type' => 'success',
                    'title' => 'Work Order Created',
                    'message' => "Work order {$workOrder->work_order_number} assigned to {$serviceProvider->name}."
                ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()
                ->withErrors($e->errors())
                ->withInput()
                ->with('toast', [
                    'type' => 'error',
                    'title' => 'Validation Error',
                    'message' => 'Please check the form for errors and try again.'
                ]);
        } catch (\Exception $e) {
            \Log::error('Work order creation failed: ' . $e->getMessage());
            return back()
                ->withInput()
                ->with('toast', [
                    'type' => 'error',
                    'title' => 'System Error',
                    'message' => 'Failed to create work order. Please try again or contact support.'
                ]);
        }
    }

    /**
     * Display the specified work order
     */
    public function show(ServiceProvider $serviceProvider, ServiceProviderWorkOrder $workOrder): InertiaResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $workOrder->load([
            'vehicle.activeAssignment',
            'maintenance',
            'assignedBy',
            'completedBy',
            'documents.uploadedBy'
        ]);

        // Get available status transitions using the workflow service
        $availableTransitions = $this->workflow->getAvailableTransitions($workOrder);
        
        // Get transition history
        $transitionHistory = $this->workflow->getTransitionHistory($workOrder);

        return Inertia::render('TransportOfficer/ServiceProviders/WorkOrders/Show', [
            'provider' => $serviceProvider,
            'workOrder' => $workOrder,
            'availableTransitions' => $availableTransitions,
            'transitionHistory' => $transitionHistory,
        ]);
    }

    /**
     * Update work order status using workflow validation
     */
    public function updateStatus(Request $request, ServiceProvider $serviceProvider, ServiceProviderWorkOrder $workOrder)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        try {
            $validated = $request->validate([
                'status' => ['required', Rule::in(array_keys(ServiceProviderWorkOrder::STATUSES))],
                'actual_completion_date' => 'nullable|date',
                'actual_cost' => 'nullable|numeric|min:0',
                'quality_rating' => ['nullable', Rule::in([1, 2, 3, 4, 5])],
                'completion_notes' => 'nullable|string',
                'issues_encountered' => 'nullable|string',
                'cancellation_reason' => 'nullable|string',
                'hold_reason' => 'nullable|string',
                'resume_reason' => 'nullable|string',
                'reassignment_reason' => 'nullable|string',
                'service_provider_id' => 'nullable|exists:service_providers,id',
                'confirmed' => 'nullable|boolean',
                'overdue_explanation' => 'nullable|string',
            ]);

            // Use the workflow service to handle the status transition
            $this->workflow->transitionTo($workOrder, $validated['status'], $user, $validated);

            $statusLabel = ServiceProviderWorkOrder::STATUSES[$validated['status']] ?? ucfirst($validated['status']);

            return back()->with('toast', [
                'type' => 'success',
                'title' => 'Status Updated',
                'message' => "Work order status changed to {$statusLabel}."
            ]);

        } catch (ValidationException $e) {
            return back()
                ->withErrors($e->errors())
                ->withInput()
                ->with('toast', [
                    'type' => 'error',
                    'title' => 'Validation Error',
                    'message' => 'Please check the form for errors and try again.'
                ]);
        } catch (\Exception $e) {
            \Log::error('Work order status update failed: ' . $e->getMessage());
            return back()
                ->withInput()
                ->with('toast', [
                    'type' => 'error',
                    'title' => 'Update Failed',
                    'message' => 'Failed to update work order status. Please try again.'
                ]);
        }
    }

    /**
     * Get available transitions for a work order (API endpoint)
     */
    public function getAvailableTransitions(ServiceProvider $serviceProvider, ServiceProviderWorkOrder $workOrder)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $transitions = $this->workflow->getAvailableTransitions($workOrder);
        
        return response()->json([
            'transitions' => $transitions,
            'current_status' => $workOrder->status,
            'current_status_label' => ServiceProviderWorkOrder::STATUSES[$workOrder->status] ?? ucfirst($workOrder->status)
        ]);
    }

    /**
     * Complete work order with documents
     */
    public function complete(Request $request, ServiceProvider $serviceProvider, ServiceProviderWorkOrder $workOrder)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'actual_completion_date' => 'required|date',
            'actual_cost' => 'required|numeric|min:0',
            'quality_rating' => ['required', Rule::in(['1', '2', '3', '4', '5'])],
            'completion_notes' => 'nullable|string',
            'issues_encountered' => 'nullable|string',
            'documents.*' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
        ]);

        try {
            // Use workflow service to transition to completed status
            $this->workflow->transitionTo($workOrder, 'completed', $user, [
                'actual_completion_date' => $validated['actual_completion_date'],
                'actual_cost' => $validated['actual_cost'],
                'quality_rating' => (int)$validated['quality_rating'],
                'completion_notes' => $validated['completion_notes'],
                'issues_encountered' => $validated['issues_encountered'],
            ]);

            // Handle document uploads
            $uploadedDocuments = 0;
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $file) {
                    $fileName = time() . '_' . $file->getClientOriginalName();
                    $filePath = $file->storeAs('service-provider-documents', $fileName, 'public');

                    ServiceProviderDocument::create([
                        'service_provider_id' => $serviceProvider->id,
                        'work_order_id' => $workOrder->id,
                        'document_category' => 'completion_document',
                        'document_name' => 'Completion Document - ' . $file->getClientOriginalName(),
                        'file_name' => $fileName,
                        'file_path' => $filePath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                        'uploaded_by' => $user->id,
                        'description' => 'Work order completion document',
                    ]);

                    $uploadedDocuments++;
                }
            }

            return back()->with('toast', [
                'type' => 'success',
                'title' => 'Work Order Completed',
                'message' => "Work order {$workOrder->work_order_number} completed successfully" . 
                           ($uploadedDocuments > 0 ? " with {$uploadedDocuments} document(s) uploaded." : ".")
            ]);

        } catch (\Exception $e) {
            \Log::error('Work order completion failed: ' . $e->getMessage());
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Completion Failed',
                'message' => 'Failed to complete work order. Please try again or contact support.'
            ]);
        }
    }

    /**
     * Get workflow statistics (API endpoint)
     */
    public function getWorkflowStatistics()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $statistics = $this->workflow->getWorkflowStatistics();
        
        return response()->json([
            'statistics' => $statistics,
            'business_rules' => $this->workflow->getBusinessRules()
        ]);
    }
}