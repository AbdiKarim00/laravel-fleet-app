<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\DriverEmergencyContact;

use App\Services\DriverService;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Inertia\Inertia;

class DriverController extends Controller
{
    use AuthorizesRequests;
    public function __construct(
        private DriverService $driverService
    ) {
        // Middleware is applied in routes
    }

    /**
     * Display the transport officer's driver management dashboard
     * Now calls the main index method since transport officer specific page was removed
     */
    public function transportOfficerIndex(\Illuminate\Http\Request $request)
    {
        // Call the main index method directly to avoid 404
        return $this->index($request);
    }

    /**
     * Display a listing of drivers
     */
    public function index(Request $request)
    {
        // Handle API search requests (for modals/autocomplete)
        if ($request->wantsJson() || $request->has('q')) {
            return $this->apiSearch($request);
        }

        $filters = $request->only(['search', 'is_active', 'department', 'license_status', 'assignment_status']);
        $query = $this->driverService->searchDrivers($filters);

        $sortColumn = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');

        // Ensure sort column is valid to prevent SQL injection
        $validSortColumns = ['name', 'personal_number', 'email', 'license_expiry', 'department', 'date_hired'];
        if (!in_array($sortColumn, $validSortColumns)) {
            $sortColumn = 'name'; // Default to 'name' if invalid
        }

        $drivers = $query->orderBy($sortColumn, $sortDirection)
            ->paginate(15)
            ->withQueryString();

        $statistics = $this->driverService->getDriverStatistics();

        return Inertia::render('Drivers/Index', [
            'drivers' => $drivers,
            'statistics' => $statistics,
            'filters' => $filters,
            'sort' => $sortColumn,
            'direction' => $sortDirection,
        ]);
    }

    /**
     * Show the form for creating a new driver
     */
    public function create()
    {
        return Inertia::render('Drivers/Create', [
            'departments' => [
                'Transport',
                'Administration',
                'Operations',
                'Maintenance',
                'Security'
            ],
            'licenseClasses' => [
                'A', // Motorcycles
                'B', // Light motor vehicles (cars, pickups)
                'C', // Heavy motor vehicles (trucks, buses)
                'D', // Public Service Vehicles (PSVs)
                'E', // Articulated vehicles (trailers)
                'F', // Agricultural tractors
                'G', // Road rollers and special vehicles
            ],
            'employmentTypes' => [
                'permanent',
                'contract',
                'temporary'
            ],
        ]);
    }

    /**
     * Store a newly created driver
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'personal_number' => 'required|string|max:255|unique:drivers,personal_number',
            'email' => 'nullable|email|max:255|unique:drivers,email',
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date|before:today',
            'license_number' => 'required|string|max:255|unique:drivers,license_number',
            'license_class' => 'nullable|string|max:255',
            'license_expiry' => 'required|date|after:today',
            'date_hired' => 'nullable|date|before_or_equal:today',
            'department' => 'nullable|string|max:255',
            'employment_type' => 'nullable|string|in:permanent,contract,temporary',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:255',
            'emergency_contact_relationship' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            $driver = $this->driverService->createDriver($request->all());

            // Handle photo upload if provided
            if ($request->hasFile('photo')) {
                $this->driverService->uploadDriverPhoto($driver, $request->file('photo'));
            }

            // Redirect to appropriate show page based on user role
            $redirectRoute = auth()->user()->hasRole('transport_officer') 
                ? 'transport.drivers.show' 
                : 'admin.drivers.show';

            return redirect()->route($redirectRoute, $driver)
                ->with('success', 'Driver profile created successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified driver
     */
    public function show(Driver $driver)
    {
        $driver->load([
            'user',
            'emergencyContacts',

            'activeAssignments.vehicle',
            'assignments' => function($query) {
                $query->latest()->limit(10);
            }
        ]);

        $performance = $this->driverService->getDriverPerformanceSummary($driver);

        return Inertia::render('Drivers/Show', [
            'driver' => $driver,
            'performance' => $performance,
        ]);
    }

    /**
     * Show the form for editing the specified driver
     */
    public function edit(Driver $driver)
    {
        $driver->load(['emergencyContacts']);

        return Inertia::render('Drivers/Edit', [
            'driver' => $driver,
            'documentTypes' => DriverDocument::DOCUMENT_TYPES,
            'departments' => [
                'Transport',
                'Administration',
                'Operations',
                'Maintenance',
                'Security'
            ],
            'licenseClasses' => [
                'A' => 'Class A - Motorcycles and Motor Tricycles',
                'B' => 'Class B - Motor Vehicles (Cars, Light Commercial)',
                'C' => 'Class C - Heavy Commercial Vehicles',
                'D' => 'Class D - Matatus and Small Buses (14-25 seats)',
                'E' => 'Class E - Heavy Buses and Articulated Vehicles',
                'F' => 'Class F - Tractors and Agricultural Machinery',
                'G' => 'Class G - Road Rollers and Construction Equipment',
                'H' => 'Class H - Forklift and Industrial Equipment'
            ],
            'employmentTypes' => [
                'permanent',
                'contract',
                'temporary'
            ],
        ]);
    }

    /**
     * Update the specified driver
     */
    public function update(Request $request, Driver $driver)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'personal_number' => 'required|string|max:255|unique:drivers,personal_number,' . $driver->id,
            'email' => 'nullable|email|max:255|unique:drivers,email,' . $driver->id,
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date|before:today',
            'license_number' => 'required|string|max:255|unique:drivers,license_number,' . $driver->id,
            'license_class' => 'nullable|string|max:255',
            'license_expiry' => 'required|date|after:today',
            'date_hired' => 'nullable|date|before_or_equal:today',
            'department' => 'nullable|string|max:255',
            'employment_type' => 'nullable|string|in:permanent,contract,temporary',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        try {
            $this->driverService->updateDriver($driver, $request->all());

            // Redirect to appropriate show page based on user role
            $redirectRoute = auth()->user()->hasRole('transport_officer') 
                ? 'transport.drivers.show' 
                : 'admin.drivers.show';

            return redirect()->route($redirectRoute, $driver)
                ->with('success', 'Driver profile updated successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Remove the specified driver
     */
    public function destroy(Driver $driver)
    {
        // Check if driver has active assignments
        if ($driver->activeAssignments()->exists()) {
            return back()->withErrors([
                'error' => 'Cannot delete driver with active assignments.'
            ]);
        }

        $driver->delete();

        // Redirect to appropriate index page based on user role
        $redirectRoute = auth()->user()->hasRole('transport_officer') 
            ? 'transport.drivers.index' 
            : 'admin.drivers.index';

        return redirect()->route($redirectRoute)
            ->with('success', 'Driver deleted successfully.');
    }

    /**
     * Show driver documents
     */
    public function documents(Driver $driver)
    {
        $driver->load(['documents.uploadedBy']);

        return Inertia::render('Drivers/Documents', [
            'driver' => $driver,
            'documents' => $driver->documents,
            'documentTypes' => DriverDocument::DOCUMENT_TYPES,
        ]);
    }

    /**
     * Upload driver photo
     */
    public function uploadPhoto(Request $request, Driver $driver)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            $path = $this->driverService->uploadDriverPhoto($driver, $request->file('photo'));

            return back()->with('success', 'Driver photo uploaded successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['photo' => $e->getMessage()]);
        }
    }

    /**
     * Upload driver document
     */
    public function uploadDocument(Request $request, Driver $driver)
    {
        $allowedDocumentTypes = ['driving_license', 'id_copy', 'training_certificate'];
        
        $request->validate([
            'document' => 'required|file|mimes:pdf,jpeg,png,jpg|max:10240', // Increased to 10MB
            'document_type' => 'required|in:' . implode(',', $allowedDocumentTypes),
            'description' => 'nullable|string|max:500',
            'expiry_date' => 'nullable|date|after:today',
        ]);

        try {
            $document = $this->driverService->uploadDriverDocument(
                $driver,
                $request->file('document'),
                $request->document_type,
                $request->description,
                $request->expiry_date
            );

            return back()->with('success', 'Document uploaded successfully and is pending review.');
        } catch (\Exception $e) {
            return back()->withErrors(['document' => $e->getMessage()]);
        }
    }



    /**
     * Bulk approve documents
     */
    public function bulkApproveDocuments(Request $request)
    {
        $request->validate([
            'document_ids' => 'required|array',
            'document_ids.*' => 'exists:driver_documents,id',
        ]);

        try {
            $results = $this->driverService->bulkApproveDocuments($request->document_ids);
            
            $message = "Bulk approval completed: {$results['approved']} approved";
            if ($results['failed'] > 0) {
                $message .= ", {$results['failed']} failed";
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete driver document
     */
    public function deleteDocument(Driver $driver, DriverDocument $document)
    {
        try {
            $this->driverService->deleteDriverDocument($document);

            return back()->with('success', 'Document deleted successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Add emergency contact
     */
    public function addEmergencyContact(Request $request, Driver $driver)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'relationship' => 'nullable|string|max:255',
            'phone' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'is_primary' => 'boolean',
        ]);

        try {
            $this->driverService->addEmergencyContact($driver, $request->all());

            return back()->with('success', 'Emergency contact added successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Update emergency contact
     */
    public function updateEmergencyContact(Request $request, Driver $driver, DriverEmergencyContact $contact)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'relationship' => 'nullable|string|max:255',
            'phone' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'is_primary' => 'boolean',
        ]);

        try {
            $this->driverService->updateEmergencyContact($contact, $request->all());

            return back()->with('success', 'Emergency contact updated successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete emergency contact
     */
    public function deleteEmergencyContact(Driver $driver, DriverEmergencyContact $contact)
    {
        try {
            $this->driverService->deleteEmergencyContact($contact);

            return back()->with('success', 'Emergency contact deleted successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Deactivate driver
     */
    public function deactivate(Request $request, Driver $driver)
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $this->driverService->deactivateDriver($driver, $request->reason);

            return back()->with('success', 'Driver deactivated successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Reactivate driver
     */
    public function reactivate(Driver $driver)
    {
        try {
            $this->driverService->reactivateDriver($driver);

            return back()->with('success', 'Driver reactivated successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Show document upload page for transport officers
     */
    public function showUploadPage()
    {
        $drivers = Driver::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'personal_number']);

        $recentUploads = DriverDocument::with(['driver', 'uploadedBy'])
            ->where('created_at', '>=', now()->subDay())
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($doc) {
                return [
                    'filename' => $doc->original_filename,
                    'driver_name' => $doc->driver->name,
                    'document_type' => $doc->document_type_label,
                    'time_ago' => $doc->created_at->diffForHumans(),
                    'status' => $doc->status,
                ];
            });

        return Inertia::render('TransportOfficer/Documents/Upload', [
            'drivers' => $drivers,
            'recentUploads' => $recentUploads,
        ]);
    }

    /**
     * Export drivers data
     */
    public function export(Request $request)
    {
        $filters = $request->only(['search', 'is_active', 'department', 'license_status', 'assignment_status']);
        $query = $this->driverService->searchDrivers($filters);
        $drivers = $query->get();

        $filename = 'drivers_export_' . now()->format('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($drivers) {
            $file = fopen('php://output', 'w');

            // CSV headers
            fputcsv($file, [
                'Name', 'Personal Number', 'Email', 'Phone', 'License Number',
                'License Expiry', 'Department', 'Employment Date', 'Status',
                'Current Assignment', 'Emergency Contact', 'Emergency Phone'
            ]);

            // CSV data
            foreach ($drivers as $driver) {
                $primaryContact = $driver->emergencyContacts->where('is_primary', true)->first();
                $currentAssignment = $driver->activeAssignments->first();

                fputcsv($file, [
                    $driver->name,
                    $driver->personal_number,
                    $driver->email,
                    $driver->phone,
                    $driver->license_number,
                    $driver->license_expiry?->format('Y-m-d'),
                    $driver->department,
                    $driver->date_hired?->format('Y-m-d'),
                    $driver->is_active ? 'Active' : 'Inactive',
                    $currentAssignment?->vehicle?->registration_number ?? 'Unassigned',
                    $primaryContact?->name ?? '',
                    $primaryContact?->phone ?? '',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * API endpoint for driver search (used in modals/autocomplete)
     */
    public function apiSearch(Request $request)
    {
        $query = $request->get('q', $request->get('search', ''));
        $limit = $request->get('limit', 20);

        if (empty($query) || strlen($query) < 1) {
            return response()->json([
                'success' => true,
                'drivers' => [],
                'total' => 0,
                'query' => $query
            ]);
        }

        // Reuse existing search logic
        $filters = ['search' => $query, 'is_active' => true];
        $drivers = $this->driverService->searchDrivers($filters)
            ->select(['id', 'name', 'personal_number', 'license_number', 'department', 'phone'])
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'drivers' => $drivers,
            'total' => $drivers->count(),
            'query' => $query
        ]);
    }

    /**
     * Get driver emergency contacts for modal
     */
    public function getEmergencyContacts(Driver $driver)
    {
        $contacts = $driver->emergencyContacts()->get();
        
        return response()->json([
            'success' => true,
            'data' => $contacts,
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
                'personal_number' => $driver->personal_number
            ]
        ]);
    }

    /**
     * Get driver performance data for modal
     */
    public function getPerformance(Driver $driver)
    {
        // Get performance metrics
        $performance = [
            'assignments_completed' => $driver->assignments()->where('status', 'completed')->count(),
            'assignments_active' => $driver->assignments()->where('status', 'active')->count(),
            'total_assignments' => $driver->assignments()->count(),
            'average_rating' => $driver->performance_reviews()->avg('rating') ?? 0,
            'recent_reviews' => $driver->performanceReviews()
                ->with('reviewer:id,name')
                ->latest()
                ->limit(5)
                ->get(),
            'violations' => $driver->violations()->count(),
            'accidents' => $driver->accidents()->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $performance,
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
                'personal_number' => $driver->personal_number
            ]
        ]);
    }

    /**
     * Get driver documents for modal
     */
    public function getDocuments(Driver $driver)
    {
        $documents = $driver->documents()->get();
        
        return response()->json([
            'success' => true,
            'data' => $documents,
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
                'personal_number' => $driver->personal_number
            ]
        ]);
    }
}
