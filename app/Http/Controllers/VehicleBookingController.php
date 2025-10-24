<?php

namespace App\Http\Controllers;

use App\Models\VehicleBooking;
use App\Models\Vehicle;
use App\Models\Pool;
use App\Models\Driver;
use App\Models\Department;
use App\Services\ActivityLoggingService;
use App\Services\ApprovalWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class VehicleBookingController extends Controller
{
    // Removed service dependency injection to fix binding resolution issue
    // Services can be instantiated directly in methods when needed

    /**
     * Display a listing of vehicle bookings.
     */
    public function index(Request $request): Response
    {
        $query = VehicleBooking::with(['vehicle', 'pool', 'driver', 'user', 'department'])
            ->latest();

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('pool_id')) {
            $query->where('pool_id', $request->pool_id);
        }

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->where('start_datetime', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('end_datetime', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('booking_number', 'LIKE', "%{$search}%")
                  ->orWhere('destination', 'LIKE', "%{$search}%")
                  ->orWhereHas('vehicle', function ($vehicleQuery) use ($search) {
                      $vehicleQuery->where('registration_number', 'LIKE', "%{$search}%")
                                  ->orWhere('make_model', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        $bookings = $query->paginate(15)->withQueryString();

        // Get filter options
        $pools = Pool::bookingEnabled()->select('id', 'name')->get();
        $vehicles = Vehicle::serviceable()->select('id', 'registration_number', 'make_model')->get();
        $drivers = Driver::active()->select('id', 'name')->get();
        $departments = Department::select('id', 'name')->get();

        return Inertia::render('Bookings/Index', [
            'bookings' => $bookings,
            'pools' => $pools,
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'departments' => $departments,
            'statusOptions' => VehicleBooking::STATUSES,
            'priorityOptions' => VehicleBooking::PRIORITIES,
            'bookingTypes' => VehicleBooking::TYPES,
            'filters' => $request->only([
                'status', 'pool_id', 'vehicle_id', 'user_id',
                'date_from', 'date_to', 'search'
            ])
        ]);
    }

    /**
     * Show the form for creating a new booking.
     */
    public function create(): Response
    {
        $pools = Pool::bookingEnabled()
            ->with(['vehicles' => function ($query) {
                $query->serviceable()->unassigned();
            }])
            ->get();

        $drivers = Driver::active()->get();
        $departments = Department::all();

        return Inertia::render('Bookings/Create', [
            'pools' => $pools,
            'drivers' => $drivers,
            'departments' => $departments,
            'priorities' => VehicleBooking::PRIORITIES,
            'bookingTypes' => VehicleBooking::TYPES,
            'purposes' => [
                'official' => 'Official Business',
                'transport' => 'Staff Transport',
                'delivery' => 'Delivery/Pickup',
                'maintenance' => 'Maintenance Work',
                'emergency' => 'Emergency Response',
                'training' => 'Training/Education',
            ]
        ]);
    }

    /**
     * Store a newly created booking.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'pool_id' => 'nullable|exists:pools,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'department_id' => 'nullable|exists:departments,id',
            'start_datetime' => 'required|date|after:now',
            'end_datetime' => 'required|date|after:start_datetime',
            'purpose' => 'required|in:official,transport,delivery,maintenance,emergency,training',
            'destination' => 'nullable|string|max:255',
            'passenger_count' => 'required|integer|min:1|max:20',
            'special_requirements' => 'nullable|array',
            'pickup_location' => 'nullable|string|max:255',
            'dropoff_location' => 'nullable|string|max:255',
            'estimated_mileage' => 'nullable|numeric|min:0',
            'fuel_card_required' => 'boolean',
            'priority_level' => 'required|in:low,medium,high,urgent',
            'booking_type' => 'required|in:single,recurring,emergency,maintenance',
            'recurring_pattern' => 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            $booking = $this->bookingService->createBooking([
                ...$validated,
                'user_id' => Auth::id(),
            ]);

            // Initialize approval workflow if needed
            $this->approvalService->createApprovalWorkflow($booking);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking created successfully',
                'booking' => $booking->load(['vehicle', 'pool', 'driver', 'user'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to create booking: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Display the specified booking.
     */
    public function show(VehicleBooking $booking): Response
    {
        $booking->load([
            'vehicle', 'pool', 'driver', 'user', 'department',
            'approvals.approver', 'conflicts'
        ]);

        // Check if user can view this booking
        if (!$this->canViewBooking($booking)) {
            abort(403, 'You do not have permission to view this booking');
        }

        // Get workflow status
        $workflowStatus = $this->approvalService->getWorkflowStatus($booking);

        return Inertia::render('Bookings/Show', [
            'booking' => $booking,
            'workflowStatus' => $workflowStatus,
            'canApprove' => $this->canApproveBooking($booking),
            'canCancel' => $this->canCancelBooking($booking),
            'canModify' => $this->canModifyBooking($booking),
        ]);
    }

    /**
     * Show the form for editing the specified booking.
     */
    public function edit(VehicleBooking $booking): Response
    {
        // Check if user can modify this booking
        if (!$this->canModifyBooking($booking)) {
            abort(403, 'You do not have permission to edit this booking');
        }

        $booking->load(['vehicle', 'pool', 'driver', 'department']);

        $pools = Pool::bookingEnabled()
            ->with(['vehicles' => function ($query) {
                $query->serviceable();
            }])
            ->get();

        $drivers = Driver::active()->get();
        $departments = Department::all();

        return Inertia::render('Bookings/Edit', [
            'booking' => $booking,
            'pools' => $pools,
            'drivers' => $drivers,
            'departments' => $departments,
            'priorities' => VehicleBooking::PRIORITIES,
            'bookingTypes' => VehicleBooking::TYPES,
            'purposes' => [
                'official' => 'Official Business',
                'transport' => 'Staff Transport',
                'delivery' => 'Delivery/Pickup',
                'maintenance' => 'Maintenance Work',
                'emergency' => 'Emergency Response',
                'training' => 'Training/Education',
            ]
        ]);
    }

    /**
     * Update the specified booking.
     */
    public function update(Request $request, VehicleBooking $booking): JsonResponse
    {
        // Check if user can modify this booking
        if (!$this->canModifyBooking($booking)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to modify this booking'
            ], 403);
        }

        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'pool_id' => 'nullable|exists:pools,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'department_id' => 'nullable|exists:departments,id',
            'start_datetime' => 'required|date|after:now',
            'end_datetime' => 'required|date|after:start_datetime',
            'purpose' => 'required|in:official,transport,delivery,maintenance,emergency,training',
            'destination' => 'nullable|string|max:255',
            'passenger_count' => 'required|integer|min:1|max:20',
            'special_requirements' => 'nullable|array',
            'pickup_location' => 'nullable|string|max:255',
            'dropoff_location' => 'nullable|string|max:255',
            'estimated_mileage' => 'nullable|numeric|min:0',
            'fuel_card_required' => 'boolean',
            'priority_level' => 'required|in:low,medium,high,urgent',
            'booking_type' => 'required|in:single,recurring,emergency,maintenance',
            'recurring_pattern' => 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            $updatedBooking = $this->bookingService->updateBooking($booking, $validated);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking updated successfully',
                'booking' => $updatedBooking->load(['vehicle', 'pool', 'driver', 'user'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to update booking: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Approve a booking.
     */
    public function approve(Request $request, VehicleBooking $booking): JsonResponse
    {
        if (!$this->canApproveBooking($booking)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to approve this booking'
            ], 403);
        }

        $validated = $request->validate([
            'comments' => 'nullable|string|max:500'
        ]);

        try {
            $result = $this->approvalService->processApproval(
                $booking,
                Auth::id(),
                'approve',
                $validated['comments'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'booking' => $result['booking'],
                'status' => $result['status']
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve booking: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Reject a booking.
     */
    public function reject(Request $request, VehicleBooking $booking): JsonResponse
    {
        if (!$this->canApproveBooking($booking)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to reject this booking'
            ], 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        try {
            $result = $this->approvalService->processApproval(
                $booking,
                Auth::id(),
                'reject',
                $validated['reason']
            );

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'booking' => $result['booking']
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject booking: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Escalate a booking.
     */
    public function escalate(Request $request, VehicleBooking $booking): JsonResponse
    {
        if (!$this->canApproveBooking($booking)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to escalate this booking'
            ], 403);
        }

        $validated = $request->validate([
            'comments' => 'nullable|string|max:500'
        ]);

        try {
            $result = $this->approvalService->processApproval(
                $booking,
                Auth::id(),
                'escalate',
                $validated['comments'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'booking' => $result['booking'],
                'next_level' => $result['next_level'] ?? null
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to escalate booking: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Cancel a booking.
     */
    public function cancel(Request $request, VehicleBooking $booking): JsonResponse
    {
        if (!$this->canCancelBooking($booking)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to cancel this booking'
            ], 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        try {
            DB::beginTransaction();

            $cancelledBooking = $this->bookingService->cancelBooking($booking, Auth::id(), $validated['reason']);

            // Cancel approval workflow
            $this->approvalService->cancelApprovalWorkflow($booking, Auth::id(), $validated['reason']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking cancelled successfully',
                'booking' => $cancelledBooking->load(['vehicle', 'pool', 'driver', 'user'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel booking: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Dispatch a booking (mark as dispatched).
     */
    public function dispatch(VehicleBooking $booking): JsonResponse
    {
        if (!$this->canDispatchBooking($booking)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to dispatch this booking'
            ], 403);
        }

        try {
            DB::beginTransaction();

            $dispatchedBooking = $this->bookingService->dispatchBooking($booking, Auth::id());

            // Send dispatch notification
            $dispatchedBooking->user->notify(new \App\Notifications\VehicleBookingDispatched($dispatchedBooking));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking dispatched successfully',
                'booking' => $dispatchedBooking->load(['vehicle', 'pool', 'driver', 'user'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to dispatch booking: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Complete a booking (mark as completed).
     */
    public function complete(Request $request, VehicleBooking $booking): JsonResponse
    {
        $validated = $request->validate([
            'actual_mileage' => 'required|numeric|min:0',
            'fuel_consumed' => 'nullable|numeric|min:0',
            'trip_notes' => 'nullable|string|max:1000',
            'damage_reported' => 'boolean',
            'incident_report' => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $completedBooking = $this->bookingService->completeBooking($booking, [
                ...$validated,
                'completed_by' => Auth::id(),
                'returned_at' => now(),
            ]);

            // Send completion notification
            $completedBooking->user->notify(new \App\Notifications\VehicleBookingCompleted($completedBooking));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking completed successfully',
                'booking' => $completedBooking->load(['vehicle', 'pool', 'driver', 'user'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to complete booking: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get pending approvals for current user.
     */
    public function getPendingApprovals(): JsonResponse
    {
        $pendingApprovals = $this->approvalService->getPendingApprovals(Auth::id());

        return response()->json([
            'pending_approvals' => $pendingApprovals,
            'count' => count($pendingApprovals)
        ]);
    }

    /**
     * Get approval workflow status for a booking.
     */
    public function getWorkflowStatus(VehicleBooking $booking): JsonResponse
    {
        $workflowStatus = $this->approvalService->getWorkflowStatus($booking);

        return response()->json([
            'workflow_status' => $workflowStatus
        ]);
    }

    /**
     * Get approval statistics.
     */
    public function getApprovalStats(Request $request): JsonResponse
    {
        $userId = $request->user_id ?? Auth::id();
        $stats = $this->approvalService->getApprovalStats($userId);

        return response()->json([
            'approval_stats' => $stats
        ]);
    }

    /**
     * Get booking conflicts for a given time period.
     */
    public function checkConflicts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'start_datetime' => 'required|date',
            'end_datetime' => 'required|date',
            'exclude_booking_id' => 'nullable|exists:vehicle_bookings,id'
        ]);

        $conflicts = $this->bookingService->getBookingConflicts(
            $validated['vehicle_id'],
            $validated['start_datetime'],
            $validated['end_datetime'],
            $validated['exclude_booking_id']
        );

        return response()->json([
            'conflicts' => $conflicts,
            'has_conflicts' => count($conflicts) > 0
        ]);
    }

    /**
     * Get available vehicles for a given time period.
     */
    public function getAvailableVehicles(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'nullable|exists:pools,id',
            'start_datetime' => 'required|date',
            'end_datetime' => 'required|date',
            'passenger_count' => 'nullable|integer|min:1'
        ]);

        $vehicles = $this->bookingService->getAvailableVehiclesForPeriod(
            $validated['pool_id'],
            $validated['start_datetime'],
            $validated['end_datetime'],
            $validated['passenger_count'] ?? 1
        );

        return response()->json([
            'vehicles' => $vehicles
        ]);
    }

    /**
     * Permission checking methods
     */
    private function canViewBooking(VehicleBooking $booking): bool
    {
        $user = Auth::user();

        // Users can view their own bookings
        if ($booking->user_id === $user->id) {
            return true;
        }

        // Transport officers can view all bookings
        if ($user->hasRole(['transport_officer', 'admin'])) {
            return true;
        }

        // Department managers can view bookings from their department
        if ($booking->department_id && $user->department_id === $booking->department_id) {
            return $user->hasPermissionTo('requests.view');
        }

        return false;
    }

    private function canModifyBooking(VehicleBooking $booking): bool
    {
        $user = Auth::user();

        // Users can modify their own pending bookings
        if ($booking->user_id === $user->id && $booking->status === VehicleBooking::STATUS_PENDING) {
            return true;
        }

        // Transport officers can modify any booking
        if ($user->hasRole(['transport_officer', 'admin'])) {
            return true;
        }

        return false;
    }

    private function canApproveBooking(VehicleBooking $booking): bool
    {
        $user = Auth::user();

        // Transport officers can approve any booking
        if ($user->hasRole(['transport_officer', 'admin'])) {
            return true;
        }

        // Users cannot approve their own bookings
        if ($booking->user_id === $user->id) {
            return false;
        }

        // Check if user has pending approvals for this booking
        return in_array($booking->id, array_column(
            $this->approvalService->getPendingApprovals($user->id),
            'booking_id'
        ));
    }

    private function canCancelBooking(VehicleBooking $booking): bool
    {
        $user = Auth::user();

        // Users can cancel their own bookings if not completed
        if ($booking->user_id === $user->id &&
            in_array($booking->status, [VehicleBooking::STATUS_PENDING, VehicleBooking::STATUS_APPROVED])) {
            return true;
        }

        // Transport officers can cancel any booking
        if ($user->hasRole(['transport_officer', 'admin'])) {
            return true;
        }

        return false;
    }

    private function canDispatchBooking(VehicleBooking $booking): bool
    {
        $user = Auth::user();

        // Transport officers can dispatch approved bookings
        if ($user->hasRole(['transport_officer', 'admin']) &&
            $booking->status === VehicleBooking::STATUS_APPROVED) {
            return true;
        }

        return false;
    }
}
