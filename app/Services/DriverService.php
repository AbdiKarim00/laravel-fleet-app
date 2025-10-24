<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\User;
use App\Models\DriverEmergencyContact;
use App\Models\DriverDocument;
use App\Models\DocumentNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DriverService
{
    /**
     * Create a new driver profile
     */
    public function createDriver(array $data): Driver
    {
        return DB::transaction(function () use ($data) {
            // Create user account if needed
            $user = null;
            if (!empty($data['create_user_account']) && !empty($data['email'])) {
                $driverRole = \App\Models\Role::where('name', 'driver')->first();
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'personal_number' => $data['personal_number'],
                    'role_id' => $driverRole?->id,
                    'department' => 'Transport',
                    'is_active' => true,
                    'password' => bcrypt($data['personal_number']), // Default password
                ]);
            }

            // Create driver profile
            $driver = Driver::create([
                'user_id' => $user?->id,
                'name' => $data['name'],
                'personal_number' => $data['personal_number'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'license_number' => $data['license_number'],
                'license_class' => $data['license_class'] ?? null,
                // 'license_issue_date' column doesn't exist in database
                'license_expiry' => $data['license_expiry'],
                // 'medical_certificate_expiry' column doesn't exist in database
                'date_hired' => $data['date_hired'] ?? Carbon::now(),
                'department' => $data['department'] ?? 'Transport',
                'employment_type' => $data['employment_type'] ?? null,
                // 'employee_id' column doesn't exist in database
                'notes' => $data['notes'] ?? null,
            ]);

            // Add emergency contacts
            if (!empty($data['emergency_contacts'])) {
                foreach ($data['emergency_contacts'] as $contact) {
                    if (!empty($contact['name']) && !empty($contact['phone'])) {
                        $this->addEmergencyContact($driver, $contact);
                    }
                }
            }

            return $driver;
        });
    }

    /**
     * Update driver profile
     */
    public function updateDriver(Driver $driver, array $data): Driver
    {
        return DB::transaction(function () use ($driver, $data) {
            // Update driver profile
            $driver->update([
                'name' => $data['name'],
                'personal_number' => $data['personal_number'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'license_number' => $data['license_number'],
                'license_class' => $data['license_class'] ?? null,
                // 'license_issue_date' column doesn't exist in database
                'license_expiry' => $data['license_expiry'],
                // 'medical_certificate_expiry' column doesn't exist in database
                'date_hired' => $data['date_hired'] ?? $driver->date_hired,
                'department' => $data['department'] ?? $driver->department,
                'employment_type' => $data['employment_type'] ?? $driver->employment_type,
                // 'employee_id' column doesn't exist in database
                'notes' => $data['notes'] ?? null,
            ]);

            // Update associated user account if exists
            if ($driver->user) {
                $driver->user->update([
                    'name' => $data['name'],
                    'email' => $data['email'] ?? $driver->user->email,
                    'personal_number' => $data['personal_number'],
                    'is_active' => $data['is_active'] ?? $driver->user->is_active,
                ]);
            }

            return $driver->fresh();
        });
    }

    /**
     * Add emergency contact
     */
    public function addEmergencyContact(Driver $driver, array $contactData): DriverEmergencyContact
    {
        return DriverEmergencyContact::create([
            'driver_id' => $driver->id,
            'name' => $contactData['name'],
            'relationship' => $contactData['relationship'] ?? null,
            'phone' => $contactData['phone'],
            'email' => $contactData['email'] ?? null,
            'address' => $contactData['address'] ?? null,
            'is_primary' => $contactData['is_primary'] ?? false,
        ]);
    }

    /**
     * Update emergency contact
     */
    public function updateEmergencyContact(DriverEmergencyContact $contact, array $data): DriverEmergencyContact
    {
        $contact->update($data);
        return $contact;
    }

    /**
     * Delete emergency contact
     */
    public function deleteEmergencyContact(DriverEmergencyContact $contact): bool
    {
        return $contact->delete();
    }

    /**
     * Upload driver photo
     */
    public function uploadDriverPhoto(Driver $driver, UploadedFile $photo): string
    {
        // Delete old photo if exists
        if ($driver->photo_path) {
            Storage::disk('public')->delete($driver->photo_path);
        }

        // Store new photo
        $filename = 'driver_photos/' . $driver->id . '_' . Str::random(10) . '.' . $photo->getClientOriginalExtension();
        $path = $photo->storeAs('driver_photos', basename($filename), 'public');

        // Update driver record
        $driver->update(['photo_path' => $path]);

        return $path;
    }

    /**
     * Upload driver document
     */
    public function uploadDriverDocument(Driver $driver, UploadedFile $file, string $documentType, ?string $description = null, ?string $expiryDate = null): DriverDocument
    {
        $filename = 'driver_documents/' . $driver->id . '_' . $documentType . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('driver_documents', basename($filename), 'public');

        // Determine if document is critical
        $criticalTypes = ['license', 'id_copy'];
        $isCritical = in_array($documentType, $criticalTypes);

        return DriverDocument::create([
            'driver_id' => $driver->id,
            'document_type' => $documentType,
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'description' => $description,
            'expiry_date' => $expiryDate,
            'is_critical' => $isCritical,
            'status' => 'pending',
            'uploaded_by' => auth()->id(),
        ]);
    }

    /**
     * Review document (change status to under_review)
     */
    public function reviewDocument(DriverDocument $document): DriverDocument
    {
        $document->update([
            'status' => 'under_review',
            'reviewed_at' => Carbon::now(),
            'reviewed_by' => auth()->id(),
        ]);

        return $document;
    }

    /**
     * Approve document
     */
    public function approveDocument(DriverDocument $document): DriverDocument
    {
        $document->update([
            'status' => 'approved',
            'reviewed_at' => Carbon::now(),
            'reviewed_by' => auth()->id(),
        ]);

        // Send notification to driver
        $this->sendDocumentStatusNotification($document, 'approved');

        return $document;
    }

    /**
     * Reject document
     */
    public function rejectDocument(DriverDocument $document, ?string $reason = null): DriverDocument
    {
        $document->update([
            'status' => 'rejected',
            'reviewed_at' => Carbon::now(),
            'reviewed_by' => auth()->id(),
        ]);

        // Send notification to driver
        $this->sendDocumentStatusNotification($document, 'rejected', $reason);

        return $document;
    }

    /**
     * Bulk approve documents
     */
    public function bulkApproveDocuments(array $documentIds): array
    {
        $results = ['approved' => 0, 'failed' => 0, 'errors' => []];

        foreach ($documentIds as $documentId) {
            try {
                $document = DriverDocument::findOrFail($documentId);
                
                // Only approve documents that are under review
                if ($document->status === 'under_review') {
                    $this->approveDocument($document);
                    $results['approved']++;
                } else {
                    $results['errors'][] = "Document {$documentId} is not under review";
                    $results['failed']++;
                }
            } catch (\Exception $e) {
                $results['errors'][] = "Failed to approve document {$documentId}: " . $e->getMessage();
                $results['failed']++;
            }
        }

        return $results;
    }

    /**
     * Send document status notification
     */
    private function sendDocumentStatusNotification(DriverDocument $document, string $status, ?string $reason = null): void
    {
        $driver = $document->driver;
        $documentType = DriverDocument::DOCUMENT_TYPES[$document->document_type] ?? $document->document_type;

        $title = "Document " . ucfirst($status);
        $message = "Your {$documentType} has been {$status}.";
        
        if ($reason && $status === 'rejected') {
            $message .= " Reason: {$reason}";
        }

        // Create notification record
        DocumentNotification::create([
            'driver_document_id' => $document->id,
            'driver_id' => $driver->id,
            'notified_user_id' => $driver->user_id ?? auth()->id(),
            'notification_type' => 'status_change',
            'title' => $title,
            'message' => $message,
            'metadata' => json_encode([
                'document_type' => $document->document_type,
                'status' => $status,
                'reason' => $reason,
            ]),
            'sent_at' => Carbon::now(),
        ]);
    }

    /**
     * Delete driver document
     */
    public function deleteDriverDocument(DriverDocument $document): bool
    {
        // Delete file from storage
        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        return $document->delete();
    }

    /**
     * Get drivers with expiring licenses
     */
    public function getDriversWithExpiringLicenses(int $days = 30): \Illuminate\Support\Collection
    {
        $expiryDate = Carbon::now()->addDays($days);

        return Driver::active()
            ->whereNotNull('license_expiry')
            ->where('license_expiry', '<=', $expiryDate)
            ->where('license_expiry', '>=', Carbon::now())
            ->with(['user', 'project', 'vehicles'])
            ->get();
    }

    /**
     * Get drivers with expired licenses
     */
    public function getDriversWithExpiredLicenses(): \Illuminate\Support\Collection
    {
        return Driver::active()
            ->whereNotNull('license_expiry')
            ->where('license_expiry', '<', Carbon::now())
            ->orderBy('license_expiry')
            ->get();
    }

    /**
     * Get driver statistics
     */
    public function getDriverStatistics(): array
    {
        $totalDrivers = Driver::count();
        $activeDrivers = Driver::active()->count();
        $inactiveDrivers = $totalDrivers - $activeDrivers;

        // License status
        $validLicenses = Driver::active()
            ->where(function($query) {
                $query->whereNull('license_expiry')
                      ->orWhere('license_expiry', '>=', Carbon::now());
            })
            ->count();

        $expiredLicenses = Driver::active()
            ->whereNotNull('license_expiry')
            ->where('license_expiry', '<', Carbon::now())
            ->count();

        $expiringLicenses = Driver::active()
            ->whereNotNull('license_expiry')
            ->whereBetween('license_expiry', [Carbon::now(), Carbon::now()->addDays(30)])
            ->count();

        // Assignment status
        $assignedDrivers = Driver::active()
            ->whereHas('activeAssignments')
            ->count();

        $availableDrivers = $activeDrivers - $assignedDrivers;

        // Age distribution
        $ageDistribution = [
            '18-25' => Driver::active()
                ->whereNotNull('birth_date')
                ->whereBetween('birth_date', [Carbon::now()->subYears(25), Carbon::now()->subYears(18)])
                ->count(),
            '26-35' => Driver::active()
                ->whereNotNull('birth_date')
                ->whereBetween('birth_date', [Carbon::now()->subYears(35), Carbon::now()->subYears(26)])
                ->count(),
            '36-50' => Driver::active()
                ->whereNotNull('birth_date')
                ->whereBetween('birth_date', [Carbon::now()->subYears(50), Carbon::now()->subYears(36)])
                ->count(),
            '50+' => Driver::active()
                ->whereNotNull('birth_date')
                ->where('birth_date', '<', Carbon::now()->subYears(50))
                ->count(),
        ];

        return [
            'total_drivers' => $totalDrivers,
            'active_drivers' => $activeDrivers,
            'inactive_drivers' => $inactiveDrivers,
            'license_status' => [
                'valid' => $validLicenses,
                'expired' => $expiredLicenses,
                'expiring_soon' => $expiringLicenses,
            ],
            'assignment_status' => [
                'assigned' => $assignedDrivers,
                'available' => $availableDrivers,
                'utilization_rate' => $activeDrivers > 0 ? ($assignedDrivers / $activeDrivers) * 100 : 0,
            ],
            'age_distribution' => $ageDistribution,
        ];
    }

    /**
     * Search drivers
     */
    public function searchDrivers(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $query = Driver::with(['user', 'emergencyContacts', 'activeAssignments.vehicle']);

        // Text search
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                  ->orWhere('personal_number', 'ILIKE', "%{$search}%")
                  ->orWhere('license_number', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%");
            });
        }

        // Status filter
        if (isset($filters['is_active']) && $filters['is_active'] !== 'all' && $filters['is_active'] !== '') {
            if ($filters['is_active'] == '1' || $filters['is_active'] === 1 || $filters['is_active'] === true) {
                $query->where('is_active', true);
            } elseif ($filters['is_active'] == '0' || $filters['is_active'] === 0 || $filters['is_active'] === false) {
                $query->where('is_active', false);
            }
        }

        // Department filter
        if (!empty($filters['department'])) {
            $query->where('department', $filters['department']);
        }

        // License status filter
        if (!empty($filters['license_status']) && $filters['license_status'] !== 'all') {
            switch ($filters['license_status']) {
                case 'valid':
                    $query->where(function($q) {
                        $q->whereNull('license_expiry')
                          ->orWhere('license_expiry', '>=', Carbon::now());
                    });
                    break;
                case 'expired':
                    $query->whereNotNull('license_expiry')
                          ->where('license_expiry', '<', Carbon::now());
                    break;
                case 'expiring':
                    $query->whereNotNull('license_expiry')
                          ->whereBetween('license_expiry', [Carbon::now(), Carbon::now()->addDays(30)]);
                    break;
            }
        }

        // Assignment status filter
        if (!empty($filters['assignment_status'])) {
            switch ($filters['assignment_status']) {
                case 'assigned':
                    $query->whereHas('activeAssignments');
                    break;
                case 'available':
                    $query->whereDoesntHave('activeAssignments');
                    break;
            }
        }

        return $query;
    }

    /**
     * Deactivate driver
     */
    public function deactivateDriver(Driver $driver, ?string $reason = null): Driver
    {
        return DB::transaction(function () use ($driver, $reason) {
            // End any active assignments
            $driver->activeAssignments()->update([
                'end_date' => Carbon::now(),
                'status' => 'completed',
                'end_reason' => $reason ?? 'Driver deactivated',
            ]);

            // Update vehicles assigned to this driver
            $driver->vehicles()->update(['driver_id' => null]);

            // Deactivate driver
            $driver->update(['is_active' => false]);

            // Deactivate associated user account
            if ($driver->user) {
                $driver->user->update(['is_active' => false]);
            }

            return $driver;
        });
    }

    /**
     * Reactivate driver
     */
    public function reactivateDriver(Driver $driver): Driver
    {
        // Reactivate driver
        $driver->update(['is_active' => true]);

        // Reactivate associated user account
        if ($driver->user) {
            $driver->user->update(['is_active' => true]);
        }

        return $driver;
    }

    /**
     * Get driver performance summary
     */
    public function getDriverPerformanceSummary(Driver $driver): array
    {
        $totalAssignments = $driver->assignments()->count();
        $completedAssignments = $driver->assignments()->where('status', 'completed')->count();
        $activeAssignments = $driver->activeAssignments()->count();

        // Calculate average assignment duration
        $completedWithDuration = $driver->assignments()
            ->where('status', 'completed')
            ->whereNotNull('end_date')
            ->get();

        $avgDuration = 0;
        if ($completedWithDuration->count() > 0) {
            $totalDays = $completedWithDuration->sum(function($assignment) {
                return Carbon::parse($assignment->start_date)->diffInDays($assignment->end_date);
            });
            $avgDuration = $totalDays / $completedWithDuration->count();
        }

        return [
            'total_assignments' => $totalAssignments,
            'completed_assignments' => $completedAssignments,
            'active_assignments' => $activeAssignments,
            'avg_assignment_duration' => round($avgDuration, 1),
            'employment_duration' => $driver->date_hired
                ? Carbon::parse($driver->date_hired)->diffInDays(Carbon::now())
                : 0,
        ];
    }
}
