<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\DriverCompliance;
use App\Models\DriverCertification;
use App\Models\DriverTraining;
use App\Models\ComplianceAlert;
use App\Services\DriverComplianceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class DriverComplianceController extends Controller
{
    protected DriverComplianceService $complianceService;

    public function __construct(DriverComplianceService $complianceService)
    {
        $this->complianceService = $complianceService;
    }

    /**
     * Display compliance dashboard
     */
    public function index(Request $request)
    {
        $dashboardData = $this->complianceService->getComplianceDashboard();

        return Inertia::render('Compliance/Dashboard', [
            'dashboardData' => $dashboardData,
            'complianceCategories' => DriverComplianceService::COMPLIANCE_CATEGORIES,
            'complianceStatuses' => DriverComplianceService::COMPLIANCE_STATUSES,
            'trainingTypes' => DriverComplianceService::TRAINING_TYPES,
        ]);
    }

    /**
     * Display driver compliance status
     */
    public function driverCompliance(Request $request, Driver $driver)
    {
        $complianceData = $this->complianceService->getDriverComplianceStatus($driver);

        return Inertia::render('Compliance/DriverCompliance', [
            'complianceData' => $complianceData,
            'complianceCategories' => DriverComplianceService::COMPLIANCE_CATEGORIES,
            'complianceStatuses' => DriverComplianceService::COMPLIANCE_STATUSES,
        ]);
    }

    /**
     * Update compliance record
     */
    public function updateCompliance(Request $request, Driver $driver)
    {
        $request->validate([
            'category' => 'required|string',
            'requirement_type' => 'required|string',
            'status' => 'required|in:compliant,pending,expired,non_compliant',
            'completion_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after:completion_date',
            'notes' => 'nullable|string|max:1000',
            'document' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $data = $request->all();

        // Handle document upload
        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('compliance-documents', 'public');
            $data['document_path'] = $path;
        }

        $this->complianceService->updateComplianceRecord($driver, $data);

        return redirect()->back()->with('success', 'Compliance record updated successfully.');
    }

    /**
     * Display certifications management
     */
    public function certifications(Request $request)
    {
        $query = DriverCertification::with(['driver', 'updatedBy']);

        // Apply filters
        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->filled('certification_type')) {
            $query->where('certification_type', $request->certification_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('expiring_soon')) {
            $query->expiringSoon(30);
        }

        $certifications = $query->orderBy('expiry_date')->paginate(20);

        $drivers = Driver::where('is_active', true)->select('id', 'name', 'personal_number')->get();
        $certificationTypes = DriverCertification::distinct()->pluck('certification_type');

        return Inertia::render('Compliance/Certifications', [
            'certifications' => $certifications,
            'drivers' => $drivers,
            'certificationTypes' => $certificationTypes,
            'filters' => $request->only(['driver_id', 'certification_type', 'status', 'expiring_soon']),
        ]);
    }

    /**
     * Create certification
     */
    public function createCertification(Request $request)
    {
        $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'certification_type' => 'required|string|max:100',
            'certification_name' => 'required|string|max:255',
            'issuing_authority' => 'required|string|max:255',
            'certification_number' => 'nullable|string|max:100',
            'issue_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:issue_date',
            'notes' => 'nullable|string|max:1000',
            'document' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $driver = Driver::findOrFail($request->driver_id);
        $data = $request->all();

        // Handle document upload
        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('certification-documents', 'public');
            $data['document_path'] = $path;
        }

        $this->complianceService->createCertification($driver, $data);

        return redirect()->back()->with('success', 'Certification created successfully.');
    }

    /**
     * Update certification
     */
    public function updateCertification(Request $request, DriverCertification $certification)
    {
        $request->validate([
            'certification_name' => 'required|string|max:255',
            'issuing_authority' => 'required|string|max:255',
            'certification_number' => 'nullable|string|max:100',
            'issue_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:issue_date',
            'status' => 'required|in:active,expired,suspended,revoked',
            'notes' => 'nullable|string|max:1000',
            'document' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $data = $request->all();

        // Handle document upload
        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('certification-documents', 'public');
            $data['document_path'] = $path;
        }

        $certification->update($data + ['updated_by' => auth()->id()]);

        return redirect()->back()->with('success', 'Certification updated successfully.');
    }

    /**
     * Display training management
     */
    public function training(Request $request)
    {
        $query = DriverTraining::with(['driver', 'updatedBy']);

        // Apply filters
        if ($request->filled('driver_id')) {
            $query->where('driver_id', $request->driver_id);
        }

        if ($request->filled('training_type')) {
            $query->where('training_type', $request->training_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->where('start_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('start_date', '<=', $request->date_to);
        }

        $trainings = $query->orderBy('start_date', 'desc')->paginate(20);

        $drivers = Driver::where('is_active', true)->select('id', 'name', 'personal_number')->get();

        return Inertia::render('Compliance/Training', [
            'trainings' => $trainings,
            'drivers' => $drivers,
            'trainingTypes' => DriverComplianceService::TRAINING_TYPES,
            'filters' => $request->only(['driver_id', 'training_type', 'status', 'date_from', 'date_to']),
        ]);
    }

    /**
     * Create training record
     */
    public function createTraining(Request $request)
    {
        $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'training_type' => 'required|string',
            'training_name' => 'required|string|max:255',
            'training_provider' => 'nullable|string|max:255',
            'trainer_name' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'completion_date' => 'nullable|date|after_or_equal:start_date',
            'expiry_date' => 'nullable|date|after:completion_date',
            'status' => 'required|in:scheduled,in_progress,completed,failed,cancelled',
            'score' => 'nullable|numeric|min:0|max:100',
            'passing_score' => 'nullable|numeric|min:0|max:100',
            'hours_completed' => 'nullable|numeric|min:0',
            'total_hours' => 'nullable|numeric|min:0',
            'certificate_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
            'document' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $driver = Driver::findOrFail($request->driver_id);
        $data = $request->all();

        // Handle document upload
        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('training-documents', 'public');
            $data['document_path'] = $path;
        }

        $this->complianceService->createTrainingRecord($driver, $data);

        return redirect()->back()->with('success', 'Training record created successfully.');
    }

    /**
     * Update training record
     */
    public function updateTraining(Request $request, DriverTraining $training)
    {
        $request->validate([
            'training_name' => 'required|string|max:255',
            'training_provider' => 'nullable|string|max:255',
            'trainer_name' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'completion_date' => 'nullable|date|after_or_equal:start_date',
            'expiry_date' => 'nullable|date|after:completion_date',
            'status' => 'required|in:scheduled,in_progress,completed,failed,cancelled',
            'score' => 'nullable|numeric|min:0|max:100',
            'passing_score' => 'nullable|numeric|min:0|max:100',
            'hours_completed' => 'nullable|numeric|min:0',
            'total_hours' => 'nullable|numeric|min:0',
            'certificate_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
            'document' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $data = $request->all();

        // Handle document upload
        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('training-documents', 'public');
            $data['document_path'] = $path;
        }

        $training->update($data + ['updated_by' => auth()->id()]);

        return redirect()->back()->with('success', 'Training record updated successfully.');
    }

    /**
     * Display compliance alerts
     */
    public function alerts(Request $request)
    {
        $query = ComplianceAlert::with(['driver', 'createdBy', 'resolvedBy']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $alerts = $query->orderBy('severity', 'desc')
                       ->orderBy('due_date')
                       ->paginate(20);

        return Inertia::render('Compliance/Alerts', [
            'alerts' => $alerts,
            'filters' => $request->only(['status', 'severity', 'type', 'category']),
        ]);
    }

    /**
     * Resolve compliance alert
     */
    public function resolveAlert(Request $request, ComplianceAlert $alert)
    {
        $request->validate([
            'resolution_notes' => 'nullable|string|max:1000',
        ]);

        $alert->resolve($request->resolution_notes);

        return redirect()->back()->with('success', 'Alert resolved successfully.');
    }

    /**
     * Generate compliance report
     */
    public function complianceReport(Request $request)
    {
        $filters = $request->only(['department', 'compliance_status', 'date_from', 'date_to']);
        $reportData = $this->complianceService->generateComplianceReport($filters);

        return Inertia::render('Compliance/Report', [
            'reportData' => $reportData,
            'complianceCategories' => DriverComplianceService::COMPLIANCE_CATEGORIES,
        ]);
    }

    /**
     * Run compliance alerts generation
     */
    public function generateAlerts(Request $request)
    {
        $results = $this->complianceService->generateComplianceAlerts();

        return response()->json([
            'success' => true,
            'message' => "Generated {$results['alerts_created']} alerts and sent {$results['notifications_sent']} notifications.",
            'results' => $results,
        ]);
    }

    /**
     * Export compliance data
     */
    public function export(Request $request)
    {
        $type = $request->get('type', 'compliance');
        $filename = 'driver_compliance_' . $type . '_' . Carbon::now()->format('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($type, $request) {
            $file = fopen('php://output', 'w');
            
            if ($type === 'compliance') {
                $this->exportComplianceData($file, $request);
            } elseif ($type === 'certifications') {
                $this->exportCertifications($file, $request);
            } elseif ($type === 'training') {
                $this->exportTraining($file, $request);
            } elseif ($type === 'alerts') {
                $this->exportAlerts($file, $request);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Private export methods
     */
    private function exportComplianceData($file, Request $request): void
    {
        fputcsv($file, [
            'Driver Name',
            'Personal Number',
            'Category',
            'Requirement',
            'Status',
            'Completion Date',
            'Expiry Date',
            'Days Until Expiry',
            'Notes',
            'Updated By',
            'Last Updated'
        ]);

        $compliance = DriverCompliance::with(['driver', 'updatedBy'])->get();

        foreach ($compliance as $record) {
            $daysUntilExpiry = $record->expiry_date ? 
                Carbon::now()->diffInDays($record->expiry_date, false) : null;

            fputcsv($file, [
                $record->driver->name,
                $record->driver->personal_number,
                ucfirst($record->category),
                $record->requirement_display,
                $record->status_display,
                $record->completion_date ? $record->completion_date->format('Y-m-d') : '',
                $record->expiry_date ? $record->expiry_date->format('Y-m-d') : '',
                $daysUntilExpiry,
                $record->notes,
                $record->updatedBy->name ?? '',
                $record->updated_at->format('Y-m-d H:i')
            ]);
        }
    }

    private function exportCertifications($file, Request $request): void
    {
        fputcsv($file, [
            'Driver Name',
            'Certification Type',
            'Certification Name',
            'Issuing Authority',
            'Certificate Number',
            'Issue Date',
            'Expiry Date',
            'Status',
            'Days Until Expiry'
        ]);

        $certifications = DriverCertification::with('driver')->get();

        foreach ($certifications as $cert) {
            fputcsv($file, [
                $cert->driver->name,
                $cert->certification_type,
                $cert->certification_name,
                $cert->issuing_authority,
                $cert->certification_number,
                $cert->issue_date->format('Y-m-d'),
                $cert->expiry_date ? $cert->expiry_date->format('Y-m-d') : 'Permanent',
                $cert->status_display,
                $cert->days_until_expiry
            ]);
        }
    }

    private function exportTraining($file, Request $request): void
    {
        fputcsv($file, [
            'Driver Name',
            'Training Type',
            'Training Name',
            'Provider',
            'Start Date',
            'Completion Date',
            'Status',
            'Score',
            'Hours Completed',
            'Total Hours',
            'Certificate Number'
        ]);

        $trainings = DriverTraining::with('driver')->get();

        foreach ($trainings as $training) {
            fputcsv($file, [
                $training->driver->name,
                $training->training_type,
                $training->training_name,
                $training->training_provider,
                $training->start_date->format('Y-m-d'),
                $training->completion_date ? $training->completion_date->format('Y-m-d') : '',
                $training->status_display,
                $training->score,
                $training->hours_completed,
                $training->total_hours,
                $training->certificate_number
            ]);
        }
    }

    private function exportAlerts($file, Request $request): void
    {
        fputcsv($file, [
            'Driver Name',
            'Alert Type',
            'Category',
            'Severity',
            'Message',
            'Due Date',
            'Status',
            'Created Date',
            'Resolved Date'
        ]);

        $alerts = ComplianceAlert::with(['driver', 'resolvedBy'])->get();

        foreach ($alerts as $alert) {
            fputcsv($file, [
                $alert->driver->name,
                $alert->type_display,
                ucfirst($alert->category),
                ucfirst($alert->severity),
                $alert->message,
                $alert->due_date ? $alert->due_date->format('Y-m-d') : '',
                ucfirst($alert->status),
                $alert->created_at->format('Y-m-d'),
                $alert->resolved_at ? $alert->resolved_at->format('Y-m-d') : ''
            ]);
        }
    }
}