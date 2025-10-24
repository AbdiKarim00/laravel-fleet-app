<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\SafetyIncident;
use App\Models\SafetyCompliance;
use App\Models\Vehicle;
use App\Models\Driver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class SafetyMonitoringController extends Controller
{
    /**
     * Display safety monitoring dashboard
     */
    public function index(Request $request)
    {
        $incidents = SafetyIncident::query()
            ->with(['vehicle', 'driver', 'reportedBy'])
            ->when($request->search, fn($query, $search) =>
                $query->where('incident_number', 'ILIKE', "%{$search}%")
                    ->orWhere('description', 'ILIKE', "%{$search}%")
                    ->orWhereHas('vehicle', fn($q) => 
                        $q->where('registration_number', 'ILIKE', "%{$search}%")
                    )
                    ->orWhereHas('driver', fn($q) => 
                        $q->where('name', 'ILIKE', "%{$search}%")
                    )
            )
            ->when($request->severity, fn($query, $severity) =>
                $query->where('severity', $severity)
            )
            ->when($request->status, fn($query, $status) =>
                $query->where('status', $status)
            )
            ->when($request->date_from, fn($query, $date) =>
                $query->whereDate('incident_date', '>=', $date)
            )
            ->when($request->date_to, fn($query, $date) =>
                $query->whereDate('incident_date', '<=', $date)
            )
            ->orderBy($request->sort ?? 'incident_date', $request->direction ?? 'desc')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total_incidents' => SafetyIncident::count(),
            'open_incidents' => SafetyIncident::where('status', 'open')->count(),
            'critical_incidents' => SafetyIncident::where('severity', 'critical')->count(),
            'this_month' => SafetyIncident::whereMonth('incident_date', now()->month)->count(),
            'compliance_rate' => $this->calculateComplianceRate(),
            'safety_score' => $this->calculateSafetyScore(),
        ];

        return Inertia::render('TransportOfficer/SafetyMonitoring/Index', [
            'incidents' => $incidents,
            'stats' => $stats,
            'filters' => $request->only(['search', 'severity', 'status', 'date_from', 'date_to', 'sort', 'direction']),
            'severities' => SafetyIncident::SEVERITIES,
            'statuses' => SafetyIncident::STATUSES,
        ]);
    }

    /**
     * Show the form for creating a new safety incident
     */
    public function create()
    {
        $vehicles = Vehicle::select('id', 'registration_number', 'make', 'model')
            ->where('status', 'active')
            ->orderBy('registration_number')
            ->get();

        $drivers = Driver::select('id', 'name', 'employee_number')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return Inertia::render('TransportOfficer/SafetyMonitoring/Create', [
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'severities' => SafetyIncident::SEVERITIES,
            'incident_types' => SafetyIncident::INCIDENT_TYPES,
        ]);
    }

    /**
     * Store a newly created safety incident
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'incident_number' => 'required|string|unique:safety_incidents',
            'incident_date' => 'required|date',
            'incident_time' => 'required|string',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'incident_type' => ['required', Rule::in(SafetyIncident::INCIDENT_TYPES)],
            'severity' => ['required', Rule::in(SafetyIncident::SEVERITIES)],
            'location' => 'required|string|max:255',
            'description' => 'required|string',
            'immediate_actions' => 'nullable|string',
            'witnesses' => 'nullable|array',
            'witnesses.*' => 'string|max:255',
            'injuries_reported' => 'boolean',
            'injury_details' => 'nullable|string',
            'property_damage' => 'boolean',
            'damage_details' => 'nullable|string',
            'estimated_cost' => 'nullable|numeric|min:0',
            'police_involved' => 'boolean',
            'police_report_number' => 'nullable|string|max:100',
            'insurance_notified' => 'boolean',
            'insurance_claim_number' => 'nullable|string|max:100',
        ]);

        $validated['reported_by'] = auth()->id();
        $validated['status'] = 'open';
        $validated['reported_at'] = now();

        $incident = SafetyIncident::create($validated);

        return redirect()
            ->route('transport.safety-monitoring.show', $incident)
            ->with('success', 'Safety incident reported successfully.');
    }

    /**
     * Display the specified safety incident
     */
    public function show(SafetyIncident $incident)
    {
        $incident->load(['vehicle', 'driver', 'reportedBy', 'investigations', 'corrective_actions']);

        return Inertia::render('TransportOfficer/SafetyMonitoring/Show', [
            'incident' => $incident,
            'can_edit' => auth()->user()->can('update', $incident),
            'can_investigate' => auth()->user()->can('investigate', $incident),
        ]);
    }

    /**
     * Show the form for editing the specified safety incident
     */
    public function edit(SafetyIncident $incident)
    {
        $vehicles = Vehicle::select('id', 'registration_number', 'make', 'model')
            ->where('status', 'active')
            ->orderBy('registration_number')
            ->get();

        $drivers = Driver::select('id', 'name', 'employee_number')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return Inertia::render('TransportOfficer/SafetyMonitoring/Edit', [
            'incident' => $incident,
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'severities' => SafetyIncident::SEVERITIES,
            'incident_types' => SafetyIncident::INCIDENT_TYPES,
            'statuses' => SafetyIncident::STATUSES,
        ]);
    }

    /**
     * Update the specified safety incident
     */
    public function update(Request $request, SafetyIncident $incident)
    {
        $validated = $request->validate([
            'incident_date' => 'required|date',
            'incident_time' => 'required|string',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'incident_type' => ['required', Rule::in(SafetyIncident::INCIDENT_TYPES)],
            'severity' => ['required', Rule::in(SafetyIncident::SEVERITIES)],
            'location' => 'required|string|max:255',
            'description' => 'required|string',
            'immediate_actions' => 'nullable|string',
            'witnesses' => 'nullable|array',
            'witnesses.*' => 'string|max:255',
            'injuries_reported' => 'boolean',
            'injury_details' => 'nullable|string',
            'property_damage' => 'boolean',
            'damage_details' => 'nullable|string',
            'estimated_cost' => 'nullable|numeric|min:0',
            'police_involved' => 'boolean',
            'police_report_number' => 'nullable|string|max:100',
            'insurance_notified' => 'boolean',
            'insurance_claim_number' => 'nullable|string|max:100',
            'status' => ['required', Rule::in(SafetyIncident::STATUSES)],
        ]);

        $incident->update($validated);

        return redirect()
            ->route('transport.safety-monitoring.show', $incident)
            ->with('success', 'Safety incident updated successfully.');
    }

    /**
     * Remove the specified safety incident
     */
    public function destroy(SafetyIncident $incident)
    {
        $incident->delete();

        return redirect()
            ->route('transport.safety-monitoring.index')
            ->with('success', 'Safety incident deleted successfully.');
    }

    /**
     * Start investigation for an incident
     */
    public function investigate(Request $request, SafetyIncident $incident)
    {
        $validated = $request->validate([
            'investigator_id' => 'required|exists:users,id',
            'investigation_notes' => 'nullable|string',
            'target_completion_date' => 'required|date|after:today',
        ]);

        $incident->update([
            'status' => 'under_investigation',
            'investigator_id' => $validated['investigator_id'],
            'investigation_started_at' => now(),
        ]);

        // Create investigation record
        $incident->investigations()->create([
            'investigator_id' => $validated['investigator_id'],
            'notes' => $validated['investigation_notes'],
            'target_completion_date' => $validated['target_completion_date'],
            'status' => 'active',
        ]);

        return redirect()
            ->route('transport.safety-monitoring.show', $incident)
            ->with('success', 'Investigation started successfully.');
    }

    /**
     * Close an incident
     */
    public function close(Request $request, SafetyIncident $incident)
    {
        $validated = $request->validate([
            'closure_notes' => 'required|string',
            'corrective_actions' => 'nullable|array',
            'corrective_actions.*.action' => 'required|string',
            'corrective_actions.*.responsible_person' => 'required|string',
            'corrective_actions.*.due_date' => 'required|date',
            'lessons_learned' => 'nullable|string',
        ]);

        $incident->update([
            'status' => 'closed',
            'closure_notes' => $validated['closure_notes'],
            'lessons_learned' => $validated['lessons_learned'],
            'closed_at' => now(),
            'closed_by' => auth()->id(),
        ]);

        // Create corrective actions
        if (!empty($validated['corrective_actions'])) {
            foreach ($validated['corrective_actions'] as $action) {
                $incident->corrective_actions()->create($action);
            }
        }

        return redirect()
            ->route('transport.safety-monitoring.show', $incident)
            ->with('success', 'Incident closed successfully.');
    }

    /**
     * Get safety analytics data
     */
    public function analytics(Request $request)
    {
        $period = $request->get('period', '30'); // days
        $startDate = Carbon::now()->subDays($period);

        $analytics = [
            'incident_trends' => $this->getIncidentTrends($startDate),
            'severity_distribution' => $this->getSeverityDistribution($startDate),
            'incident_types' => $this->getIncidentTypeDistribution($startDate),
            'vehicle_incidents' => $this->getVehicleIncidentStats($startDate),
            'driver_incidents' => $this->getDriverIncidentStats($startDate),
            'monthly_comparison' => $this->getMonthlyComparison(),
            'compliance_metrics' => $this->getComplianceMetrics(),
        ];

        return response()->json($analytics);
    }

    /**
     * Calculate overall compliance rate
     */
    private function calculateComplianceRate(): float
    {
        $totalChecks = SafetyCompliance::count();
        if ($totalChecks === 0) return 100.0;

        $compliantChecks = SafetyCompliance::where('status', 'compliant')->count();
        return round(($compliantChecks / $totalChecks) * 100, 2);
    }

    /**
     * Calculate safety score
     */
    private function calculateSafetyScore(): float
    {
        $totalIncidents = SafetyIncident::count();
        $criticalIncidents = SafetyIncident::where('severity', 'critical')->count();
        $openIncidents = SafetyIncident::where('status', 'open')->count();

        // Base score of 100, deduct points for incidents
        $score = 100;
        $score -= ($criticalIncidents * 10); // 10 points per critical incident
        $score -= ($openIncidents * 5); // 5 points per open incident
        $score -= ($totalIncidents * 2); // 2 points per total incident

        return max(0, round($score, 2));
    }

    /**
     * Get incident trends over time
     */
    private function getIncidentTrends(Carbon $startDate): array
    {
        return SafetyIncident::selectRaw('DATE(incident_date) as date, COUNT(*) as count')
            ->where('incident_date', '>=', $startDate)
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->toArray();
    }

    /**
     * Get severity distribution
     */
    private function getSeverityDistribution(Carbon $startDate): array
    {
        return SafetyIncident::selectRaw('severity, COUNT(*) as count')
            ->where('incident_date', '>=', $startDate)
            ->groupBy('severity')
            ->get()
            ->toArray();
    }

    /**
     * Get incident type distribution
     */
    private function getIncidentTypeDistribution(Carbon $startDate): array
    {
        return SafetyIncident::selectRaw('incident_type, COUNT(*) as count')
            ->where('incident_date', '>=', $startDate)
            ->groupBy('incident_type')
            ->get()
            ->toArray();
    }

    /**
     * Get vehicle incident statistics
     */
    private function getVehicleIncidentStats(Carbon $startDate): array
    {
        return SafetyIncident::with('vehicle')
            ->where('incident_date', '>=', $startDate)
            ->whereNotNull('vehicle_id')
            ->get()
            ->groupBy('vehicle_id')
            ->map(function ($incidents) {
                $vehicle = $incidents->first()->vehicle;
                return [
                    'vehicle' => $vehicle->registration_number,
                    'count' => $incidents->count(),
                    'severity_breakdown' => $incidents->groupBy('severity')->map->count(),
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Get driver incident statistics
     */
    private function getDriverIncidentStats(Carbon $startDate): array
    {
        return SafetyIncident::with('driver')
            ->where('incident_date', '>=', $startDate)
            ->whereNotNull('driver_id')
            ->get()
            ->groupBy('driver_id')
            ->map(function ($incidents) {
                $driver = $incidents->first()->driver;
                return [
                    'driver' => $driver->name,
                    'count' => $incidents->count(),
                    'severity_breakdown' => $incidents->groupBy('severity')->map->count(),
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Get monthly comparison data
     */
    private function getMonthlyComparison(): array
    {
        $currentMonth = SafetyIncident::whereMonth('incident_date', now()->month)
            ->whereYear('incident_date', now()->year)
            ->count();

        $previousMonth = SafetyIncident::whereMonth('incident_date', now()->subMonth()->month)
            ->whereYear('incident_date', now()->subMonth()->year)
            ->count();

        return [
            'current_month' => $currentMonth,
            'previous_month' => $previousMonth,
            'change_percentage' => $previousMonth > 0 ? 
                round((($currentMonth - $previousMonth) / $previousMonth) * 100, 2) : 0,
        ];
    }

    /**
     * Get compliance metrics
     */
    private function getComplianceMetrics(): array
    {
        return [
            'vehicle_inspections' => [
                'due' => Vehicle::whereHas('inspections', function ($query) {
                    $query->where('next_inspection_date', '<=', now()->addDays(30));
                })->count(),
                'overdue' => Vehicle::whereHas('inspections', function ($query) {
                    $query->where('next_inspection_date', '<', now());
                })->count(),
            ],
            'driver_certifications' => [
                'expiring' => Driver::where('license_expiry_date', '<=', now()->addDays(30))->count(),
                'expired' => Driver::where('license_expiry_date', '<', now())->count(),
            ],
        ];
    }
}