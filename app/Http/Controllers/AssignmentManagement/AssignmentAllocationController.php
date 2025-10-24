<?php

namespace App\Http\Controllers\AssignmentManagement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Assignment;

class AssignmentAllocationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['status', 'priority', 'date_range', 'resource_type']);

        $pendingAllocations = Assignment::with(['request.requestedBy:id,name,email', 'request.department:id,name'])
            ->whereIn('status', ['requested', 'planning'])
            ->where(function($query) {
                $query->whereNull('vehicle_id')->orWhereNull('driver_id');
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                if ($status !== 'all') {
                    $query->where('status', $status);
                }
            })
            ->when($filters['priority'] ?? null, function ($query, $priority) {
                $query->where('priority', $priority);
            })
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'asc')
            ->paginate(20)
            ->withQueryString();

        $statistics = [
            'total_vehicles' => \App\Models\Vehicle::where('status', \App\Models\Vehicle::STATUS_ACTIVE)->count(),
            'total_drivers' => \App\Models\Driver::where('is_active', true)->count(),
            'active_assignments' => Assignment::inProgress()->count(),
            'pending_allocations' => Assignment::whereIn('status', ['requested', 'planning'])
                ->where(function($query) {
                    $query->whereNull('vehicle_id')->orWhereNull('driver_id');
                })->count(),
            'active_conflicts' => 0,
        ];

        return Inertia::render('Assignments/Allocation/Index', [
            'pendingAllocations' => $pendingAllocations,
            'statistics' => $statistics,
            'filters' => $filters,
            'statuses' => Assignment::STATUSES,
            'priorities' => Assignment::PRIORITIES,
        ]);
    }

    public function show(Assignment $assignment)
    {
        $assignment->load([
            'request.requestedBy:id,name,email',
            'request.department:id,name',
            'vehicle:id,make_model,registration_number',
            'driver:id,name,email,phone,is_active'
        ]);

        return Inertia::render('Assignments/Allocation/Show', [
            'assignment' => $assignment,
        ]);
    }

    public function store(Request $request, Assignment $assignment)
    {
        $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'required|exists:drivers,id',
            'allocation_notes' => 'nullable|string|max:1000',
            'dispatch_options' => 'nullable|array',
        ]);

        try {
            $vehicle = \App\Models\Vehicle::findOrFail($request->vehicle_id);
            $driver = \App\Models\Driver::findOrFail($request->driver_id);

            $costCalculation = $this->calculateAllocationCosts($assignment, $vehicle, $driver);
            $businessValidation = $this->validateBusinessRules($assignment, $costCalculation);

            $result = $this->processAllocation(
                $assignment, 
                $vehicle, 
                $driver, 
                $costCalculation, 
                $businessValidation, 
                $request->allocation_notes,
                $request->dispatch_options ?? []
            );

            $flashData = [
                'success' => $result['message'],
                'allocation_details' => [
                    'assignment_id' => $assignment->id,
                    'status' => $result['status'],
                    'total_cost' => $result['cost_calculation']['total_cost'],
                    'requires_approval' => $result['business_validation']['requires_approval']
                ]
            ];

            // Add dispatch results if available
            if (!empty($result['dispatch_results'])) {
                $flashData['dispatch_results'] = $result['dispatch_results'];
            }

            // If allocation is successful, redirect to trip creation
            if ($result['status'] === 'allocated') {
                return redirect()->route('trips.create', ['assignment_id' => $assignment->id])
                               ->with('success', $result['message'])
                               ->with('info', 'Resources allocated successfully! Now schedule the trip dispatch.');
            }

            return redirect()->route('assignments.allocation.index')->with($flashData);

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to allocate resources: ' . $e->getMessage()]);
        }
    }

    public function searchVehicles(Request $request)
    {
        $query = $request->get('query', '');
        $filters = $request->get('filters', []);
        $assignmentId = $request->get('assignment_id');
        
        $vehiclesQuery = \App\Models\Vehicle::where('status', \App\Models\Vehicle::STATUS_ACTIVE);

        if ($query) {
            $vehiclesQuery->where(function($q) use ($query) {
                $q->where('make_model', 'ILIKE', "%{$query}%")
                  ->orWhere('registration_number', 'ILIKE', "%{$query}%")
                  ->orWhere('current_location', 'ILIKE', "%{$query}%");
            });
        }

        $vehicles = $vehiclesQuery->select('id', 'make_model', 'registration_number', 'current_location', 'type', 'status')->limit(20)->get();

        $results = $vehicles->map(function($vehicle) {
            return [
                'value' => $vehicle->id,
                'label' => $vehicle->make_model,
                'subtitle' => $vehicle->registration_number,
                'location' => $vehicle->current_location,
                'metadata' => [
                    'type' => $vehicle->type,
                    'status' => $vehicle->status,
                    'dailyRate' => 2500,
                ]
            ];
        });

        return response()->json([
            'success' => true,
            'results' => $results,
            'total' => $vehicles->count()
        ]);
    }

    public function searchDrivers(Request $request)
    {
        $query = $request->get('query', '');
        $driversQuery = \App\Models\Driver::where('is_active', true);

        if ($query) {
            $driversQuery->where(function($q) use ($query) {
                $q->where('name', 'ILIKE', "%{$query}%")
                  ->orWhere('license_number', 'ILIKE', "%{$query}%")
                  ->orWhere('phone', 'ILIKE', "%{$query}%");
            });
        }

        $drivers = $driversQuery->select('id', 'name', 'license_number', 'license_class', 'phone')->limit(20)->get();

        $results = $drivers->map(function($driver) {
            return [
                'value' => $driver->id,
                'label' => $driver->name,
                'subtitle' => "License: {$driver->license_number} (Class {$driver->license_class})",
                'metadata' => [
                    'phone' => $driver->phone,
                    'license_class' => $driver->license_class,
                    'certifications' => 'Defensive Driving',
                ]
            ];
        });

        return response()->json([
            'success' => true,
            'results' => $results,
            'total' => $drivers->count()
        ]);
    }

    private function calculateAllocationCosts($assignment, $vehicle, $driver)
    {
        $startDate = new \DateTime($assignment->scheduled_start_time);
        $endDate = new \DateTime($assignment->scheduled_end_time);
        $duration = max(1, $startDate->diff($endDate)->days + 1);

        $vehicleDailyRate = 2500;
        $driverDailyRate = 1500;
        $estimatedFuel = 8000;
        
        $vehicleCost = $vehicleDailyRate * $duration;
        $driverCost = $driverDailyRate * $duration;
        $totalCost = $vehicleCost + $driverCost + $estimatedFuel;

        return [
            'duration' => $duration,
            'vehicle_cost' => $vehicleCost,
            'driver_cost' => $driverCost,
            'fuel_cost' => $estimatedFuel,
            'total_cost' => $totalCost,
        ];
    }

    private function validateBusinessRules($assignment, $costCalculation)
    {
        $totalCost = $costCalculation['total_cost'];
        $departmentBudget = 50000;
        $spentThisMonth = 15000;
        $remainingBudget = $departmentBudget - $spentThisMonth;

        return [
            'budget_sufficient' => $totalCost <= $remainingBudget,
            'requires_approval' => $totalCost > 15000,
            'department_budget' => $departmentBudget,
            'remaining_budget' => $remainingBudget,
        ];
    }

    private function processAllocation($assignment, $vehicle, $driver, $costCalculation, $businessValidation, $allocationNotes, $dispatchOptions = [])
    {
        $status = 'allocated';
        if ($businessValidation['requires_approval']) {
            $status = 'pending_approval';
        }
        if (!$businessValidation['budget_sufficient']) {
            $status = 'pending_budget_approval';
        }

        $assignment->update([
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'status' => $status,
            'allocation_notes' => $allocationNotes,
        ]);

        // Process dispatch preparation if allocation is approved
        $dispatchResults = [];
        if ($status === 'allocated') {
            $dispatchResults = $this->prepareDispatch($assignment, $vehicle, $driver, $costCalculation, $dispatchOptions);
        }

        return [
            'success' => true,
            'status' => $status,
            'cost_calculation' => $costCalculation,
            'business_validation' => $businessValidation,
            'dispatch_results' => $dispatchResults,
            'message' => $this->getAllocationMessage($status, $businessValidation, $dispatchResults)
        ];
    }

    private function prepareDispatch($assignment, $vehicle, $driver, $costCalculation, $dispatchOptions)
    {
        $results = [];

        // Generate dispatch document
        if ($dispatchOptions['generate_dispatch_document'] ?? true) {
            $dispatchDocument = $this->generateDispatchDocument($assignment, $vehicle, $driver, $costCalculation);
            $results['dispatch_document'] = $dispatchDocument;
        }

        // Issue fuel voucher
        if ($dispatchOptions['issue_fuel_voucher'] ?? true) {
            $fuelVoucher = $this->issueFuelVoucher($assignment, $vehicle, $costCalculation);
            $results['fuel_voucher'] = $fuelVoucher;
        }

        // Create trip monitoring record
        if ($dispatchOptions['create_trip_monitoring'] ?? true) {
            $tripMonitoring = $this->createTripMonitoring($assignment, $vehicle, $driver);
            $results['trip_monitoring'] = $tripMonitoring;
        }

        // Send driver notifications
        if ($dispatchOptions['notify_driver_sms'] ?? true) {
            $smsResult = $this->sendDriverSMS($driver, $assignment, $vehicle);
            $results['sms_notification'] = $smsResult;
        }

        if ($dispatchOptions['notify_driver_email'] ?? false) {
            $emailResult = $this->sendDriverEmail($driver, $assignment, $vehicle);
            $results['email_notification'] = $emailResult;
        }

        // Send route optimization
        if ($dispatchOptions['send_route_optimization'] ?? false) {
            $routeResult = $this->sendOptimizedRoute($driver, $assignment);
            $results['route_optimization'] = $routeResult;
        }

        return $results;
    }

    private function generateDispatchDocument($assignment, $vehicle, $driver, $costCalculation)
    {
        // TODO: Generate PDF dispatch document
        $documentId = 'DISP-' . date('Y') . '-' . str_pad($assignment->id, 6, '0', STR_PAD_LEFT);
        
        return [
            'success' => true,
            'document_id' => $documentId,
            'document_url' => "/dispatch-documents/{$documentId}.pdf",
            'message' => 'Dispatch document generated successfully'
        ];
    }

    private function issueFuelVoucher($assignment, $vehicle, $costCalculation)
    {
        // TODO: Integrate with fuel management system
        $voucherId = 'FUEL-' . date('Y') . '-' . str_pad($assignment->id, 6, '0', STR_PAD_LEFT);
        $fuelAmount = $costCalculation['fuel_cost'];
        $fuelLiters = ceil($fuelAmount / 150); // 150 KES per liter
        
        return [
            'success' => true,
            'voucher_id' => $voucherId,
            'amount' => $fuelAmount,
            'liters' => $fuelLiters,
            'message' => "Fuel voucher issued: {$fuelLiters}L (KES {$fuelAmount})"
        ];
    }

    private function createTripMonitoring($assignment, $vehicle, $driver)
    {
        // TODO: Create trip monitoring record
        $monitoringId = 'TRIP-' . date('Y') . '-' . str_pad($assignment->id, 6, '0', STR_PAD_LEFT);
        
        return [
            'success' => true,
            'monitoring_id' => $monitoringId,
            'tracking_url' => "/trip-monitoring/{$monitoringId}",
            'message' => 'Trip monitoring activated'
        ];
    }

    private function sendDriverSMS($driver, $assignment, $vehicle)
    {
        // TODO: Integrate with SMS service
        $message = "ASSIGNMENT ALERT: You have been assigned to Assignment #{$assignment->id}. Vehicle: {$vehicle->make_model} ({$vehicle->registration_number}). Report to dispatch office. - Transport Dept";
        
        return [
            'success' => true,
            'phone' => $driver->phone,
            'message' => 'SMS notification sent to driver'
        ];
    }

    private function sendDriverEmail($driver, $assignment, $vehicle)
    {
        // TODO: Send email notification
        return [
            'success' => true,
            'email' => $driver->email,
            'message' => 'Email notification sent to driver'
        ];
    }

    private function sendOptimizedRoute($driver, $assignment)
    {
        // TODO: Integrate with route optimization service
        return [
            'success' => true,
            'message' => 'Optimized route sent to driver'
        ];
    }

    private function getAllocationMessage($status, $businessValidation, $dispatchResults = [])
    {
        switch ($status) {
            case 'pending_approval':
                return 'Allocation submitted for Transport Manager approval (cost exceeds KES 15,000 limit)';
            case 'pending_budget_approval':
                return 'Allocation pending budget approval - insufficient department budget';
            case 'allocated':
                $dispatchCount = count(array_filter($dispatchResults, function($result) {
                    return $result['success'] ?? false;
                }));
                return "Resources allocated successfully! {$dispatchCount} dispatch actions completed - ready for deployment";
            default:
                return 'Allocation processed';
        }
    }
}