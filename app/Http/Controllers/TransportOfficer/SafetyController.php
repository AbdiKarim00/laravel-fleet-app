<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\SafetyCompliance;
use App\Models\SafetyInvestigation;
use App\Models\DriverAccident;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class SafetyController extends Controller
{
    /**
     * Display safety dashboard
     */
    public function index(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Safety metrics for the last 30 days
        $startDate = now()->subDays(30);
        
        $safetyMetrics = [
            'total_incidents' => Incident::where('created_at', '>=', $startDate)->count(),
            'open_incidents' => Incident::whereIn('status', ['reported', 'investigating', 'pending_action'])->count(),
            'accidents_this_month' => DriverAccident::where('accident_date', '>=', now()->startOfMonth())->count(),
            'compliance_violations' => SafetyCompliance::where('compliance_status', 'non_compliant')
                ->where('created_at', '>=', $startDate)->count(),
            'safety_score' => $this->calculateSafetyScore(),
        ];

        // Recent incidents
        $recentIncidents = Incident::with(['vehicle:id,registration_number', 'reportedBy:id,name'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function ($incident) {
                return [
                    'id' => $incident->id,
                    'incident_type' => $incident->incident_type,
                    'severity' => $incident->severity,
                    'status' => $incident->status,
                    'vehicle' => $incident->vehicle ? [
                        'id' => $incident->vehicle->id,
                        'registration_number' => $incident->vehicle->registration_number,
                    ] : null,
                    'reported_by' => $incident->reportedBy->name,
                    'incident_date' => $incident->incident_date->toISOString(),
                    'created_at' => $incident->created_at->toISOString(),
                ];
            });

        // Compliance overview
        $complianceOverview = SafetyCompliance::select('compliance_type', 'compliance_status', DB::raw('COUNT(*) as count'))
            ->groupBy('compliance_type', 'compliance_status')
            ->get()
            ->groupBy('compliance_type')
            ->map(function ($items) {
                return $items->mapWithKeys(function ($item) {
                    return [$item->compliance_status => $item->count];
                });
            });

        // Safety trends (last 6 months)
        $safetyTrends = collect(range(5, 0))->map(function ($monthsAgo) {
            $date = now()->subMonths($monthsAgo);
            return [
                'month' => $date->format('M Y'),
                'incidents' => Incident::whereYear('incident_date', $date->year)
                    ->whereMonth('incident_date', $date->month)->count(),
                'accidents' => DriverAccident::whereYear('accident_date', $date->year)
                    ->whereMonth('accident_date', $date->month)->count(),
            ];
        });

        return Inertia::render('TransportOfficer/Safety/Index', [
            'safetyMetrics' => $safetyMetrics,
            'recentIncidents' => $recentIncidents,
            'complianceOverview' => $complianceOverview,
            'safetyTrends' => $safetyTrends,
            'incidentTypes' => Incident::INCIDENT_TYPES,
            'severityLevels' => Incident::SEVERITY_LEVELS,
            'statuses' => Incident::STATUSES,
        ]);
    }

    /**
     * Display incidents management
     */
    public function incidents(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $incidents = Incident::with([
            'vehicle:id,registration_number,make_model',
            'driver:id,name,employee_number',
            'reportedBy:id,name',
            'assignedTo:id,name'
        ])
        ->orderByDesc('created_at')
        ->get()
        ->map(function ($incident) {
            return [
                'id' => $incident->id,
                'incident_type' => $incident->incident_type,
                'severity' => $incident->severity,
                'status' => $incident->status,
                'description' => $incident->description,
                'location' => $incident->location,
                'incident_date' => $incident->incident_date->toISOString(),
                'vehicle' => $incident->vehicle ? [
                    'id' => $incident->vehicle->id,
                    'registration_number' => $incident->vehicle->registration_number,
                    'make_model' => $incident->vehicle->make_model,
                ] : null,
                'driver' => $incident->driver ? [
                    'id' => $incident->driver->id,
                    'name' => $incident->driver->name,
                    'employee_number' => $incident->driver->employee_number,
                ] : null,
                'reported_by' => $incident->reportedBy->name,
                'assigned_to' => $incident->assignedTo?->name,
                'created_at' => $incident->created_at->toISOString(),
                'requires_investigation' => $this->requiresInvestigation($incident),
            ];
        });

        return Inertia::render('TransportOfficer/Safety/Incidents', [
            'incidents' => $incidents,
            'incidentTypes' => Incident::INCIDENT_TYPES,
            'severityLevels' => Incident::SEVERITY_LEVELS,
            'statuses' => Incident::STATUSES,
        ]);
    }

    /**
     * Show form for creating incident report
     */
    public function createIncident(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $vehicles = Vehicle::where('status', 'active')
            ->orderBy('registration_number')
            ->get(['id', 'registration_number', 'make_model']);

        $drivers = User::whereHas('roles', function ($query) {
            $query->where('name', 'driver');
        })
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name', 'employee_number']);

        return Inertia::render('TransportOfficer/Safety/CreateIncident', [
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'incidentTypes' => Incident::INCIDENT_TYPES,
            'severityLevels' => Incident::SEVERITY_LEVELS,
        ]);
    }

    /**
     * Store incident report
     */
    public function storeIncident(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'incident_type' => 'required|string|in:' . implode(',', array_keys(Incident::INCIDENT_TYPES)),
            'severity' => 'required|string|in:' . implode(',', array_keys(Incident::SEVERITY_LEVELS)),
            'description' => 'required|string|min:20',
            'location' => 'required|string|max:255',
            'incident_date' => 'required|date|before_or_equal:today',
            'incident_time' => 'required|date_format:H:i',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'driver_id' => 'nullable|exists:users,id',
            'weather_conditions' => 'nullable|string|max:255',
            'road_conditions' => 'nullable|string|max:255',
            'witnesses' => 'nullable|string',
            'police_report_number' => 'nullable|string|max:100',
            'immediate_actions_taken' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Combine date and time
            $incidentDateTime = Carbon::createFromFormat(
                'Y-m-d H:i',
                $validated['incident_date'] . ' ' . $validated['incident_time']
            );

            $incident = Incident::create([
                'incident_type' => $validated['incident_type'],
                'severity' => $validated['severity'],
                'description' => $validated['description'],
                'location' => $validated['location'],
                'incident_date' => $incidentDateTime,
                'vehicle_id' => $validated['vehicle_id'],
                'driver_id' => $validated['driver_id'],
                'weather_conditions' => $validated['weather_conditions'],
                'road_conditions' => $validated['road_conditions'],
                'witnesses' => $validated['witnesses'],
                'police_report_number' => $validated['police_report_number'],
                'immediate_actions_taken' => $validated['immediate_actions_taken'],
                'status' => 'reported',
                'reported_by' => $user->id,
            ]);

            // Auto-assign for investigation if high severity
            if (in_array($validated['severity'], ['high', 'critical'])) {
                $this->autoAssignInvestigation($incident);
            }

            // Create compliance record if needed
            $this->createComplianceRecord($incident);

            DB::commit();

            return redirect()->route('transport.safety.incidents')
                ->with('success', 'Incident report created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error creating incident report: ' . $e->getMessage());
            
            return back()
                ->withErrors(['error' => 'Error creating incident report. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Display safety investigations
     */
    public function investigations(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $investigations = SafetyInvestigation::with([
            'incident.vehicle:id,registration_number',
            'investigator:id,name',
            'createdBy:id,name'
        ])
        ->orderByDesc('created_at')
        ->get()
        ->map(function ($investigation) {
            return [
                'id' => $investigation->id,
                'incident_id' => $investigation->incident_id,
                'investigation_type' => $investigation->investigation_type,
                'status' => $investigation->status,
                'priority' => $investigation->priority,
                'findings_summary' => $investigation->findings_summary,
                'incident' => [
                    'id' => $investigation->incident->id,
                    'incident_type' => $investigation->incident->incident_type,
                    'severity' => $investigation->incident->severity,
                    'vehicle' => $investigation->incident->vehicle ? [
                        'registration_number' => $investigation->incident->vehicle->registration_number,
                    ] : null,
                ],
                'investigator' => $investigation->investigator?->name,
                'created_by' => $investigation->createdBy->name,
                'created_at' => $investigation->created_at->toISOString(),
                'target_completion_date' => $investigation->target_completion_date?->toISOString(),
            ];
        });

        return Inertia::render('TransportOfficer/Safety/Investigations', [
            'investigations' => $investigations,
            'investigationTypes' => SafetyInvestigation::INVESTIGATION_TYPES,
            'statuses' => SafetyInvestigation::STATUSES,
            'priorities' => SafetyInvestigation::PRIORITIES,
        ]);
    }

    /**
     * Display compliance tracking
     */
    public function compliance(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $complianceRecords = SafetyCompliance::with([
            'vehicle:id,registration_number,make_model',
            'driver:id,name,employee_number',
            'createdBy:id,name'
        ])
        ->orderByDesc('created_at')
        ->get()
        ->map(function ($compliance) {
            return [
                'id' => $compliance->id,
                'compliance_type' => $compliance->compliance_type,
                'compliance_status' => $compliance->compliance_status,
                'requirement_description' => $compliance->requirement_description,
                'due_date' => $compliance->due_date?->toISOString(),
                'completion_date' => $compliance->completion_date?->toISOString(),
                'vehicle' => $compliance->vehicle ? [
                    'id' => $compliance->vehicle->id,
                    'registration_number' => $compliance->vehicle->registration_number,
                    'make_model' => $compliance->vehicle->make_model,
                ] : null,
                'driver' => $compliance->driver ? [
                    'id' => $compliance->driver->id,
                    'name' => $compliance->driver->name,
                    'employee_number' => $compliance->driver->employee_number,
                ] : null,
                'created_by' => $compliance->createdBy->name,
                'created_at' => $compliance->created_at->toISOString(),
                'is_overdue' => $compliance->due_date && $compliance->due_date->isPast() && $compliance->compliance_status !== 'compliant',
                'days_until_due' => $compliance->due_date ? now()->diffInDays($compliance->due_date, false) : null,
            ];
        });

        // Compliance statistics
        $complianceStats = [
            'total_requirements' => SafetyCompliance::count(),
            'compliant' => SafetyCompliance::where('compliance_status', 'compliant')->count(),
            'non_compliant' => SafetyCompliance::where('compliance_status', 'non_compliant')->count(),
            'overdue' => SafetyCompliance::where('due_date', '<', now())
                ->where('compliance_status', '!=', 'compliant')->count(),
            'due_soon' => SafetyCompliance::whereBetween('due_date', [now(), now()->addDays(30)])
                ->where('compliance_status', '!=', 'compliant')->count(),
        ];

        return Inertia::render('TransportOfficer/Safety/Compliance', [
            'complianceRecords' => $complianceRecords,
            'complianceStats' => $complianceStats,
            'complianceTypes' => SafetyCompliance::COMPLIANCE_TYPES,
            'complianceStatuses' => SafetyCompliance::COMPLIANCE_STATUSES,
        ]);
    }

    /**
     * Calculate overall safety score
     */
    private function calculateSafetyScore(): int
    {
        $thirtyDaysAgo = now()->subDays(30);
        
        // Base score
        $score = 100;
        
        // Deduct for incidents
        $incidents = Incident::where('created_at', '>=', $thirtyDaysAgo)->count();
        $score -= ($incidents * 5);
        
        // Deduct for accidents
        $accidents = DriverAccident::where('accident_date', '>=', $thirtyDaysAgo)->count();
        $score -= ($accidents * 10);
        
        // Deduct for compliance violations
        $violations = SafetyCompliance::where('compliance_status', 'non_compliant')
            ->where('created_at', '>=', $thirtyDaysAgo)->count();
        $score -= ($violations * 3);
        
        return max(0, min(100, $score));
    }

    /**
     * Check if incident requires investigation
     */
    private function requiresInvestigation(Incident $incident): bool
    {
        return in_array($incident->severity, ['high', 'critical']) ||
               in_array($incident->incident_type, ['accident', 'injury', 'property_damage']);
    }

    /**
     * Auto-assign investigation for high-priority incidents
     */
    private function autoAssignInvestigation(Incident $incident): void
    {
        // Find available safety officer or admin
        $investigator = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['operational_admin', 'system_admin']);
        })->first();

        if ($investigator) {
            SafetyInvestigation::create([
                'incident_id' => $incident->id,
                'investigation_type' => 'incident_investigation',
                'status' => 'assigned',
                'priority' => $incident->severity === 'critical' ? 'urgent' : 'high',
                'investigator_id' => $investigator->id,
                'target_completion_date' => now()->addDays(7),
                'created_by' => Auth::id(),
            ]);
        }
    }

    /**
     * Create compliance record based on incident
     */
    private function createComplianceRecord(Incident $incident): void
    {
        // Create compliance tracking for certain incident types
        if (in_array($incident->incident_type, ['accident', 'injury'])) {
            SafetyCompliance::create([
                'compliance_type' => 'incident_reporting',
                'requirement_description' => 'Report incident to regulatory authorities',
                'compliance_status' => 'pending',
                'due_date' => now()->addDays(3),
                'vehicle_id' => $incident->vehicle_id,
                'driver_id' => $incident->driver_id,
                'created_by' => Auth::id(),
            ]);
        }
    }
}