<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\Assignment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class TripController extends Controller
{
    /**
     * Display a listing of trips
     */
    public function index(Request $request)
    {
        $filters = $request->only(['status', 'date_range', 'search']);
        
        $tripsQuery = Trip::with([
            'assignment.vehicle:id,make_model,registration_number',
            'assignment.driver:id,name,phone',
            'assignment.request.requestedBy:id,name',
            'dispatchedBy:id,name'
        ]);

        // Apply filters
        if ($filters['status'] ?? null) {
            $tripsQuery->where('status', $filters['status']);
        }

        if ($filters['search'] ?? null) {
            $search = $filters['search'];
            $tripsQuery->where(function($query) use ($search) {
                $query->where('trip_number', 'ILIKE', "%{$search}%")
                      ->orWhere('departure_location', 'ILIKE', "%{$search}%")
                      ->orWhereJsonContains('destinations', $search);
            });
        }

        if ($filters['date_range'] ?? null) {
            $dateRange = $filters['date_range'];
            if ($dateRange === 'today') {
                $tripsQuery->whereDate('scheduled_departure', Carbon::today());
            } elseif ($dateRange === 'week') {
                $tripsQuery->whereBetween('scheduled_departure', [
                    Carbon::now()->startOfWeek(),
                    Carbon::now()->endOfWeek()
                ]);
            } elseif ($dateRange === 'month') {
                $tripsQuery->whereMonth('scheduled_departure', Carbon::now()->month);
            }
        }

        $trips = $tripsQuery->orderBy('scheduled_departure', 'desc')
                           ->paginate(20)
                           ->withQueryString();

        // Statistics
        $statistics = [
            'total_trips' => Trip::count(),
            'active_trips' => Trip::active()->count(),
            'completed_today' => Trip::completed()->whereDate('completed_at', Carbon::today())->count(),
            'overdue_trips' => Trip::overdue()->count(),
        ];

        return Inertia::render('Trips/Index', [
            'trips' => $trips,
            'statistics' => $statistics,
            'filters' => $filters,
            'statuses' => Trip::STATUSES,
        ]);
    }

    /**
     * Show the form for creating a new trip from an assignment
     */
    public function create(Request $request)
    {
        $assignmentId = $request->get('assignment_id');
        
        if (!$assignmentId) {
            return redirect()->route('assignments.allocation.index')
                           ->withErrors(['error' => 'Assignment ID is required to create a trip.']);
        }

        $assignment = Assignment::with([
            'vehicle:id,make_model,registration_number,current_location',
            'driver:id,name,phone,email',
            'request.requestedBy:id,name,email',
            'request.department:id,name'
        ])->findOrFail($assignmentId);

        // Check if assignment already has a trip
        if ($assignment->trip) {
            return redirect()->route('trips.show', $assignment->trip->id)
                           ->with('info', 'This assignment already has a trip scheduled.');
        }

        // Verify assignment is allocated
        if ($assignment->status !== Assignment::STATUS_ALLOCATED) {
            return redirect()->route('assignments.allocation.index')
                           ->withErrors(['error' => 'Assignment must be allocated before creating a trip.']);
        }

        return Inertia::render('Trips/Create', [
            'assignment' => $assignment,
        ]);
    }

    /**
     * Store a newly created trip
     */
    public function store(Request $request)
    {
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'departure_location' => 'required|string|max:255',
            'destinations' => 'required|array|min:1',
            'destinations.*' => 'required|string|max:255',
            'scheduled_departure' => 'required|date|after:now',
            'scheduled_return' => 'required|date|after:scheduled_departure',
            'passenger_list' => 'nullable|array',
            'passenger_list.*.name' => 'required|string|max:255',
            'passenger_list.*.department' => 'nullable|string|max:255',
            'passenger_list.*.phone' => 'nullable|string|max:20',
            'estimated_distance_km' => 'nullable|numeric|min:0',
            'trip_notes' => 'nullable|string|max:1000',
        ]);

        $assignment = Assignment::findOrFail($request->assignment_id);

        // Check if assignment already has a trip
        if ($assignment->trip) {
            return back()->withErrors(['error' => 'This assignment already has a trip scheduled.']);
        }

        // Create the trip
        $trip = Trip::create([
            'trip_number' => Trip::generateTripNumber(),
            'assignment_id' => $assignment->id,
            'departure_location' => $request->departure_location,
            'destinations' => $request->destinations,
            'scheduled_departure' => $request->scheduled_departure,
            'scheduled_return' => $request->scheduled_return,
            'passenger_list' => $request->passenger_list ?? [],
            'passenger_count' => count($request->passenger_list ?? []),
            'estimated_distance_km' => $request->estimated_distance_km,
            'trip_notes' => $request->trip_notes,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // Update assignment status
        $assignment->update([
            'status' => Assignment::STATUS_SCHEDULED
        ]);

        return redirect()->route('trips.show', $trip->id)
                        ->with('success', 'Trip scheduled successfully! Trip Number: ' . $trip->trip_number);
    }

    /**
     * Display the specified trip
     */
    public function show(Trip $trip)
    {
        $trip->load([
            'assignment.vehicle:id,make_model,registration_number,current_location,current_mileage',
            'assignment.driver:id,name,phone,email,license_number',
            'assignment.request.requestedBy:id,name,email',
            'assignment.request.department:id,name',
            'dispatchedBy:id,name',
            'completedBy:id,name'
        ]);

        return Inertia::render('Trips/Show', [
            'trip' => $trip,
        ]);
    }

    /**
     * Dispatch a trip (notify driver and mark as dispatched)
     */
    public function dispatch(Trip $trip)
    {
        if ($trip->status !== Trip::STATUS_SCHEDULED) {
            return back()->withErrors(['error' => 'Only scheduled trips can be dispatched.']);
        }

        // Dispatch the trip
        $trip->dispatch(Auth::id());

        // Generate dispatch document and send notifications
        $this->generateDispatchDocument($trip);
        $this->notifyDriver($trip);

        return back()->with('success', 'Trip dispatched successfully! Driver has been notified.');
    }

    /**
     * Start a trip (driver marks departure)
     */
    public function start(Trip $trip, Request $request)
    {
        $request->validate([
            'actual_departure' => 'nullable|date',
            'starting_mileage' => 'nullable|numeric|min:0',
        ]);

        if (!in_array($trip->status, [Trip::STATUS_DISPATCHED, Trip::STATUS_SCHEDULED])) {
            return back()->withErrors(['error' => 'Trip cannot be started from current status.']);
        }

        $trip->update([
            'status' => Trip::STATUS_IN_TRANSIT,
            'actual_departure' => $request->actual_departure ?? Carbon::now(),
        ]);

        // Update assignment status
        $trip->assignment->update([
            'status' => Assignment::STATUS_IN_PROGRESS,
            'initial_mileage' => $request->starting_mileage,
        ]);

        return back()->with('success', 'Trip started successfully!');
    }

    /**
     * Complete a trip
     */
    public function complete(Trip $trip, Request $request)
    {
        $request->validate([
            'actual_return' => 'nullable|date',
            'actual_distance_km' => 'nullable|numeric|min:0',
            'ending_mileage' => 'nullable|numeric|min:0',
            'fuel_level_end' => 'nullable|string|max:20',
            'completion_notes' => 'nullable|string|max:1000',
        ]);

        if ($trip->status !== Trip::STATUS_IN_TRANSIT) {
            return back()->withErrors(['error' => 'Only trips in transit can be completed.']);
        }

        $trip->update([
            'status' => Trip::STATUS_COMPLETED,
            'actual_return' => $request->actual_return ?? Carbon::now(),
            'actual_distance_km' => $request->actual_distance_km,
            'completion_notes' => $request->completion_notes,
            'completed_by' => Auth::id(),
            'completed_at' => Carbon::now(),
        ]);

        // Update assignment
        $trip->assignment->update([
            'status' => Assignment::STATUS_COMPLETED,
            'final_mileage' => $request->ending_mileage,
            'fuel_level_end' => $request->fuel_level_end,
            'completion_notes' => $request->completion_notes,
        ]);

        return back()->with('success', 'Trip completed successfully!');
    }

    /**
     * Cancel a trip
     */
    public function cancel(Trip $trip, Request $request)
    {
        $request->validate([
            'cancellation_reason' => 'required|string|max:500',
        ]);

        if (in_array($trip->status, [Trip::STATUS_COMPLETED, Trip::STATUS_CANCELLED])) {
            return back()->withErrors(['error' => 'Trip cannot be cancelled from current status.']);
        }

        $trip->cancel($request->cancellation_reason, Auth::id());

        return back()->with('success', 'Trip cancelled successfully.');
    }

    /**
     * Generate dispatch document
     */
    private function generateDispatchDocument(Trip $trip)
    {
        // TODO: Implement PDF generation
        $documentId = 'DISP-' . date('Y') . '-' . str_pad($trip->id, 6, '0', STR_PAD_LEFT);
        
        $trip->update([
            'dispatch_document_url' => "/dispatch-documents/{$documentId}.pdf"
        ]);

        return $documentId;
    }

    /**
     * Notify driver about trip dispatch
     */
    private function notifyDriver(Trip $trip)
    {
        $driver = $trip->assignment->driver;
        $vehicle = $trip->assignment->vehicle;
        
        if ($driver && $driver->phone) {
            // TODO: Implement SMS notification
            $message = "TRIP DISPATCH: You have been assigned Trip {$trip->trip_number}. " .
                      "Vehicle: {$vehicle->make_model} ({$vehicle->registration_number}). " .
                      "Departure: {$trip->scheduled_departure->format('M d, H:i')}. " .
                      "Report to dispatch office. - Transport Dept";
            
            // Log the notification (replace with actual SMS service)
            \Log::info('Trip dispatch SMS sent', [
                'trip_id' => $trip->id,
                'driver_phone' => $driver->phone,
                'message' => $message
            ]);
        }
    }

    /**
     * Get trip statistics for dashboard
     */
    public function statistics()
    {
        return response()->json([
            'total_trips' => Trip::count(),
            'active_trips' => Trip::active()->count(),
            'completed_today' => Trip::completed()->whereDate('completed_at', Carbon::today())->count(),
            'overdue_trips' => Trip::overdue()->count(),
            'trips_this_week' => Trip::whereBetween('scheduled_departure', [
                Carbon::now()->startOfWeek(),
                Carbon::now()->endOfWeek()
            ])->count(),
        ]);
    }
}