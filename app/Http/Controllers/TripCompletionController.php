<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\TripCompletion;
use App\Models\TripReportSummary;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TripCompletionController extends Controller
{
    /**
     * Show the completion form for a trip
     */
    public function show(Trip $trip): JsonResponse
    {
        $trip->load([
            'assignment.driver',
            'assignment.vehicle',
            'completion.completedBy',
            'completion.verifiedBy'
        ]);

        return response()->json([
            'trip' => $trip,
            'completion' => $trip->completion,
            'can_complete' => $trip->status === Trip::STATUS_IN_TRANSIT,
            'can_verify' => $trip->completion && !$trip->completion->is_verified,
        ]);
    }

    /**
     * Complete a trip with comprehensive data
     */
    public function complete(Request $request, Trip $trip): JsonResponse
    {
        if ($trip->status !== Trip::STATUS_IN_TRANSIT) {
            return response()->json([
                'success' => false,
                'message' => 'Only trips in transit can be completed.'
            ], 422);
        }

        if ($trip->completion) {
            return response()->json([
                'success' => false,
                'message' => 'Trip has already been completed.'
            ], 422);
        }

        $validated = $request->validate([
            'start_odometer_km' => 'required|numeric|min:0',
            'end_odometer_km' => 'required|numeric|min:0|gt:start_odometer_km',
            'fuel_used_litres' => 'nullable|numeric|min:0',
            'fuel_cost' => 'nullable|numeric|min:0',
            'fuel_refills' => 'nullable|array',
            'fuel_refills.*.location' => 'required_with:fuel_refills|string|max:255',
            'fuel_refills.*.litres' => 'required_with:fuel_refills|numeric|min:0',
            'fuel_refills.*.cost' => 'required_with:fuel_refills|numeric|min:0',
            'fuel_refills.*.receipt_number' => 'nullable|string|max:100',
            'actual_departure' => 'nullable|date',
            'actual_return' => 'nullable|date|after:actual_departure',
            'vehicle_condition_start' => 'required|in:' . implode(',', array_keys(TripCompletion::CONDITIONS)),
            'vehicle_condition_end' => 'required|in:' . implode(',', array_keys(TripCompletion::CONDITIONS)),
            'issues_reported' => 'nullable|string|max:1000',
            'maintenance_notes' => 'nullable|string|max:1000',
            'completion_remarks' => 'nullable|string|max:1000',
            'passenger_feedback' => 'nullable|array',
            'passenger_feedback.*.name' => 'required_with:passenger_feedback|string|max:255',
            'passenger_feedback.*.rating' => 'required_with:passenger_feedback|integer|min:1|max:5',
            'passenger_feedback.*.comments' => 'nullable|string|max:500',
            'route_efficiency_score' => 'nullable|numeric|min:0|max:10',
            'expense_breakdown' => 'nullable|array',
            'expense_breakdown.fuel' => 'nullable|numeric|min:0',
            'expense_breakdown.tolls' => 'nullable|numeric|min:0',
            'expense_breakdown.parking' => 'nullable|numeric|min:0',
            'expense_breakdown.meals' => 'nullable|numeric|min:0',
            'expense_breakdown.accommodation' => 'nullable|numeric|min:0',
            'expense_breakdown.maintenance' => 'nullable|numeric|min:0',
            'expense_breakdown.other' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // Create trip completion record
            $completion = TripCompletion::completeTrip($trip, $validated, auth()->id());

            // Update trip status and times
            $trip->update([
                'status' => Trip::STATUS_COMPLETED,
                'actual_return' => $validated['actual_return'] ?? Carbon::now(),
                'actual_distance_km' => $completion->total_distance_km,
                'completed_by' => auth()->id(),
                'completed_at' => Carbon::now(),
            ]);

            // Update assignment status
            $trip->assignment->update([
                'status' => Assignment::STATUS_COMPLETED,
                'final_mileage' => $validated['end_odometer_km'],
                'completion_notes' => $validated['completion_remarks'],
            ]);

            // Create completion log entry
            TripLog::createLog(
                $trip->id,
                TripLog::STATUS_COMPLETED,
                [
                    'remarks' => 'Trip completed with comprehensive data',
                    'metadata' => [
                        'distance_km' => $completion->total_distance_km,
                        'duration_minutes' => $completion->total_duration_minutes,
                        'fuel_efficiency' => $completion->fuel_efficiency_kmpl,
                    ],
                    'update_source' => TripLog::SOURCE_OFFICER,
                ],
                auth()->id()
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Trip completed successfully!',
                'completion' => $completion->load(['completedBy']),
                'maintenance_required' => $completion->maintenance_required,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete trip: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify a trip completion
     */
    public function verify(TripCompletion $completion): JsonResponse
    {
        if ($completion->is_verified) {
            return response()->json([
                'success' => false,
                'message' => 'Trip completion is already verified.'
            ], 422);
        }

        $completion->verify(auth()->id());

        // Archive the completion if it's verified and older than 30 days
        if ($completion->completed_at->lt(Carbon::now()->subDays(30))) {
            $completion->archive();
        }

        return response()->json([
            'success' => true,
            'message' => 'Trip completion verified successfully!',
            'completion' => $completion->fresh(['verifiedBy']),
        ]);
    }

    /**
     * Get completion statistics
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $period = $request->get('period', 'month'); // day, week, month, quarter, year
        $date = $request->get('date', Carbon::now());

        $startDate = Carbon::parse($date)->startOf($period);
        $endDate = Carbon::parse($date)->endOf($period);

        $completions = TripCompletion::with(['trip'])
            ->whereBetween('completed_at', [$startDate, $endDate])
            ->get();

        $stats = [
            'total_completions' => $completions->count(),
            'verified_completions' => $completions->where('is_verified', true)->count(),
            'maintenance_required' => $completions->where('maintenance_required', true)->count(),
            'total_distance_km' => $completions->sum('total_distance_km'),
            'total_fuel_used' => $completions->sum('fuel_used_litres'),
            'total_cost' => $completions->sum('total_cost'),
            'average_efficiency' => $completions->avg('fuel_efficiency_kmpl'),
            'average_duration' => $completions->avg('total_duration_minutes'),
            'on_time_rate' => $completions->where('variance_status', 'on-time')->count() / max($completions->count(), 1) * 100,
            'condition_deterioration' => $completions->where('condition_change', 'deteriorated')->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Generate monthly report
     */
    public function generateMonthlyReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => 'required|integer|min:2020|max:' . (date('Y') + 1),
            'month' => 'required|integer|min:1|max:12',
        ]);

        try {
            $report = TripReportSummary::generateMonthlyReport(
                $validated['year'],
                $validated['month'],
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Monthly report generated successfully!',
                'report' => $report,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available reports
     */
    public function getReports(Request $request): JsonResponse
    {
        $period = $request->get('period', 'monthly');
        $status = $request->get('status', 'final');

        $reports = TripReportSummary::with(['generatedBy'])
            ->byPeriod($period)
            ->byStatus($status)
            ->orderBy('period_start', 'desc')
            ->paginate(20);

        return response()->json($reports);
    }

    /**
     * Get report details
     */
    public function showReport(TripReportSummary $report): JsonResponse
    {
        $report->load(['generatedBy']);

        return response()->json([
            'report' => $report,
            'summary' => $report->getSummaryData(),
        ]);
    }

    /**
     * Finalize a report
     */
    public function finalizeReport(TripReportSummary $report): JsonResponse
    {
        if ($report->report_status === TripReportSummary::STATUS_FINAL) {
            return response()->json([
                'success' => false,
                'message' => 'Report is already finalized.'
            ], 422);
        }

        $report->finalize();

        return response()->json([
            'success' => true,
            'message' => 'Report finalized successfully!',
            'report' => $report->fresh(),
        ]);
    }

    /**
     * Export completion data
     */
    public function exportCompletions(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'format' => 'in:csv,excel',
        ]);

        $completions = TripCompletion::with(['trip.assignment.driver', 'trip.assignment.vehicle', 'completedBy'])
            ->whereBetween('completed_at', [$validated['start_date'], $validated['end_date']])
            ->orderBy('completed_at', 'desc')
            ->get();

        $filename = 'trip_completions_' . Carbon::now()->format('Y_m_d_H_i_s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($completions) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'Trip ID',
                'Trip Number',
                'Driver',
                'Vehicle',
                'Start Odometer',
                'End Odometer',
                'Distance (km)',
                'Fuel Used (L)',
                'Fuel Efficiency (km/L)',
                'Duration (minutes)',
                'Variance Status',
                'Vehicle Condition Start',
                'Vehicle Condition End',
                'Total Cost',
                'Cost per KM',
                'Maintenance Required',
                'Completed At',
                'Completed By',
                'Verified',
                'Issues Reported',
            ]);

            foreach ($completions as $completion) {
                fputcsv($file, [
                    $completion->trip_id,
                    $completion->trip->trip_number ?? 'N/A',
                    $completion->trip->assignment->driver->name ?? 'N/A',
                    $completion->trip->assignment->vehicle->registration_number ?? 'N/A',
                    $completion->start_odometer_km,
                    $completion->end_odometer_km,
                    $completion->total_distance_km,
                    $completion->fuel_used_litres,
                    $completion->fuel_efficiency_kmpl,
                    $completion->total_duration_minutes,
                    $completion->variance_status,
                    $completion->condition_start_label,
                    $completion->condition_end_label,
                    $completion->total_cost,
                    $completion->cost_per_km,
                    $completion->maintenance_required ? 'Yes' : 'No',
                    $completion->completed_at?->format('Y-m-d H:i:s'),
                    $completion->completedBy->name ?? 'N/A',
                    $completion->is_verified ? 'Yes' : 'No',
                    $completion->issues_reported,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Get maintenance alerts from completions
     */
    public function getMaintenanceAlerts(): JsonResponse
    {
        $alerts = TripCompletion::with(['trip.assignment.vehicle', 'trip.assignment.driver'])
            ->where('maintenance_required', true)
            ->where('is_archived', false)
            ->orderBy('completed_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json([
            'alerts' => $alerts,
            'total_count' => TripCompletion::where('maintenance_required', true)
                                         ->where('is_archived', false)
                                         ->count(),
        ]);
    }
}