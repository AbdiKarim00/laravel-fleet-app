<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\VehicleBooking;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\User;
use App\Models\Pool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ActivityLoggingService
{
    /**
     * Log booking creation activity.
     */
    public function logBookingCreated(VehicleBooking $booking): Activity
    {
        return Activity::logModelChanges(
            $booking,
            Activity::TYPE_BOOKING_CREATED,
            null,
            $booking->toArray(),
            "Vehicle booking {$booking->booking_number} created"
        );
    }

    /**
     * Log booking update activity.
     */
    public function logBookingUpdated(VehicleBooking $booking, array $oldValues = null, array $newValues = null): Activity
    {
        if (!$oldValues) {
            $oldValues = $booking->getOriginal();
        }

        return Activity::logModelChanges(
            $booking,
            Activity::TYPE_BOOKING_UPDATED,
            $oldValues,
            $booking->toArray(),
            "Vehicle booking {$booking->booking_number} updated",
            Activity::SEVERITY_MEDIUM
        );
    }

    /**
     * Log booking cancellation activity.
     */
    public function logBookingCancelled(VehicleBooking $booking, string $reason): Activity
    {
        return Activity::log(
            Activity::TYPE_BOOKING_CANCELLED,
            "Vehicle booking {$booking->booking_number} cancelled: {$reason}",
            ['cancellation_reason' => $reason],
            VehicleBooking::class,
            $booking->id,
            null,
            Activity::SEVERITY_HIGH,
            Activity::STATUS_SUCCESS,
            $booking->booking_number,
            'booking'
        );
    }

    /**
     * Log booking approval activity.
     */
    public function logBookingApproved(VehicleBooking $booking, User $approver, string $comments = null): Activity
    {
        return Activity::log(
            Activity::TYPE_BOOKING_APPROVED,
            "Vehicle booking {$booking->booking_number} approved by {$approver->name}",
            [
                'approver_id' => $approver->id,
                'approver_name' => $approver->name,
                'comments' => $comments,
            ],
            VehicleBooking::class,
            $booking->id,
            $approver->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $booking->booking_number,
            'booking'
        );
    }

    /**
     * Log booking rejection activity.
     */
    public function logBookingRejected(VehicleBooking $booking, User $approver, string $reason): Activity
    {
        return Activity::log(
            Activity::TYPE_BOOKING_REJECTED,
            "Vehicle booking {$booking->booking_number} rejected by {$approver->name}: {$reason}",
            [
                'approver_id' => $approver->id,
                'approver_name' => $approver->name,
                'rejection_reason' => $reason,
            ],
            VehicleBooking::class,
            $booking->id,
            $approver->id,
            Activity::SEVERITY_HIGH,
            Activity::STATUS_SUCCESS,
            $booking->booking_number,
            'booking'
        );
    }

    /**
     * Log booking dispatch activity.
     */
    public function logBookingDispatched(VehicleBooking $booking, User $dispatcher): Activity
    {
        return Activity::log(
            Activity::TYPE_BOOKING_DISPATCHED,
            "Vehicle booking {$booking->booking_number} dispatched by {$dispatcher->name}",
            [
                'dispatcher_id' => $dispatcher->id,
                'dispatcher_name' => $dispatcher->name,
            ],
            VehicleBooking::class,
            $booking->id,
            $dispatcher->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $booking->booking_number,
            'booking'
        );
    }

    /**
     * Log booking completion activity.
     */
    public function logBookingCompleted(VehicleBooking $booking, User $completedBy, array $completionData): Activity
    {
        return Activity::log(
            Activity::TYPE_BOOKING_COMPLETED,
            "Vehicle booking {$booking->booking_number} completed by {$completedBy->name}",
            [
                'completed_by_id' => $completedBy->id,
                'completed_by_name' => $completedBy->name,
                'actual_mileage' => $completionData['actual_mileage'] ?? null,
                'fuel_consumed' => $completionData['fuel_consumed'] ?? null,
                'damage_reported' => $completionData['damage_reported'] ?? false,
            ],
            VehicleBooking::class,
            $booking->id,
            $completedBy->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $booking->booking_number,
            'booking'
        );
    }

    /**
     * Log vehicle creation activity.
     */
    public function logVehicleCreated(Vehicle $vehicle): Activity
    {
        return Activity::logModelChanges(
            $vehicle,
            Activity::TYPE_VEHICLE_CREATED,
            null,
            $vehicle->toArray(),
            "Vehicle {$vehicle->registration_number} created",
            Activity::SEVERITY_MEDIUM
        );
    }

    /**
     * Log vehicle update activity.
     */
    public function logVehicleUpdated(Vehicle $vehicle, array $oldValues = null): Activity
    {
        return Activity::logModelChanges(
            $vehicle,
            Activity::TYPE_VEHICLE_UPDATED,
            $oldValues,
            $vehicle->toArray(),
            "Vehicle {$vehicle->registration_number} updated",
            Activity::SEVERITY_MEDIUM
        );
    }

    /**
     * Log vehicle assignment activity.
     */
    public function logVehicleAssigned(Vehicle $vehicle, Driver $driver = null, User $assignedBy): Activity
    {
        $description = $driver
            ? "Vehicle {$vehicle->registration_number} assigned to driver {$driver->name}"
            : "Vehicle {$vehicle->registration_number} unassigned";

        return Activity::log(
            Activity::TYPE_VEHICLE_ASSIGNED,
            $description,
            [
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver?->id,
                'driver_name' => $driver?->name,
                'assigned_by_id' => $assignedBy->id,
                'assigned_by_name' => $assignedBy->name,
            ],
            Vehicle::class,
            $vehicle->id,
            $assignedBy->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $vehicle->registration_number,
            'vehicle'
        );
    }

    /**
     * Log vehicle maintenance activity.
     */
    public function logVehicleMaintenance(Vehicle $vehicle, array $maintenanceData, User $performedBy): Activity
    {
        return Activity::log(
            Activity::TYPE_VEHICLE_MAINTENANCE,
            "Maintenance performed on vehicle {$vehicle->registration_number}",
            [
                'vehicle_id' => $vehicle->id,
                'maintenance_type' => $maintenanceData['type'] ?? null,
                'maintenance_description' => $maintenanceData['description'] ?? null,
                'cost' => $maintenanceData['cost'] ?? null,
                'performed_by_id' => $performedBy->id,
                'performed_by_name' => $performedBy->name,
            ],
            Vehicle::class,
            $vehicle->id,
            $performedBy->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $vehicle->registration_number,
            'vehicle'
        );
    }

    /**
     * Log driver creation activity.
     */
    public function logDriverCreated(Driver $driver): Activity
    {
        return Activity::logModelChanges(
            $driver,
            Activity::TYPE_DRIVER_CREATED,
            null,
            $driver->toArray(),
            "Driver {$driver->name} created",
            Activity::SEVERITY_MEDIUM
        );
    }

    /**
     * Log driver update activity.
     */
    public function logDriverUpdated(Driver $driver, array $oldValues = null): Activity
    {
        return Activity::logModelChanges(
            $driver,
            Activity::TYPE_DRIVER_UPDATED,
            $oldValues,
            $driver->toArray(),
            "Driver {$driver->name} updated",
            Activity::SEVERITY_MEDIUM
        );
    }

    /**
     * Log driver assignment activity.
     */
    public function logDriverAssigned(Driver $driver, Vehicle $vehicle = null, User $assignedBy): Activity
    {
        $description = $vehicle
            ? "Driver {$driver->name} assigned to vehicle {$vehicle->registration_number}"
            : "Driver {$driver->name} unassigned from vehicle";

        return Activity::log(
            Activity::TYPE_DRIVER_ASSIGNED,
            $description,
            [
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle?->id,
                'vehicle_registration' => $vehicle?->registration_number,
                'assigned_by_id' => $assignedBy->id,
                'assigned_by_name' => $assignedBy->name,
            ],
            Driver::class,
            $driver->id,
            $assignedBy->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $driver->name,
            'driver'
        );
    }

    /**
     * Log user login activity.
     */
    public function logUserLogin(User $user, string $ipAddress, string $userAgent): Activity
    {
        return Activity::log(
            Activity::TYPE_USER_LOGIN,
            "User {$user->name} logged in",
            [
                'login_method' => 'web',
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ],
            User::class,
            $user->id,
            $user->id,
            Activity::SEVERITY_LOW,
            Activity::STATUS_SUCCESS,
            $user->email,
            'user'
        );
    }

    /**
     * Log user logout activity.
     */
    public function logUserLogout(User $user): Activity
    {
        return Activity::log(
            Activity::TYPE_USER_LOGOUT,
            "User {$user->name} logged out",
            [],
            User::class,
            $user->id,
            $user->id,
            Activity::SEVERITY_LOW,
            Activity::STATUS_SUCCESS,
            $user->email,
            'user'
        );
    }

    /**
     * Log permission changes.
     */
    public function logPermissionChanged(User $user, array $changes, User $changedBy): Activity
    {
        return Activity::log(
            Activity::TYPE_PERMISSION_CHANGED,
            "Permissions changed for user {$user->name}",
            [
                'target_user_id' => $user->id,
                'target_user_name' => $user->name,
                'changes' => $changes,
                'changed_by_id' => $changedBy->id,
                'changed_by_name' => $changedBy->name,
            ],
            User::class,
            $user->id,
            $changedBy->id,
            Activity::SEVERITY_HIGH,
            Activity::STATUS_SUCCESS,
            $user->email,
            'user'
        );
    }

    /**
     * Log system configuration updates.
     */
    public function logSystemConfigUpdated(array $configData, User $updatedBy): Activity
    {
        return Activity::log(
            Activity::TYPE_SYSTEM_CONFIG_UPDATED,
            "System configuration updated",
            [
                'config_keys' => array_keys($configData),
                'config_data' => $configData,
            ],
            null,
            null,
            $updatedBy->id,
            Activity::SEVERITY_HIGH,
            Activity::STATUS_SUCCESS,
            'system_config',
            'system'
        );
    }

    /**
     * Log report generation.
     */
    public function logReportGenerated(string $reportType, array $parameters, User $generatedBy, string $reportPath = null): Activity
    {
        return Activity::log(
            Activity::TYPE_REPORT_GENERATED,
            "Report {$reportType} generated",
            [
                'report_type' => $reportType,
                'parameters' => $parameters,
                'report_path' => $reportPath,
            ],
            null,
            null,
            $generatedBy->id,
            Activity::SEVERITY_LOW,
            Activity::STATUS_SUCCESS,
            $reportType,
            'report'
        );
    }

    /**
     * Log data export activity.
     */
    public function logDataExported(string $exportType, array $exportData, User $exportedBy, string $exportPath = null): Activity
    {
        return Activity::log(
            Activity::TYPE_DATA_EXPORTED,
            "Data exported: {$exportType}",
            [
                'export_type' => $exportType,
                'record_count' => $exportData['count'] ?? 0,
                'date_range' => $exportData['date_range'] ?? null,
                'export_path' => $exportPath,
            ],
            null,
            null,
            $exportedBy->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $exportType,
            'export'
        );
    }

    /**
     * Log security events.
     */
    public function logSecurityEvent(string $eventType, array $eventData, string $severity = Activity::SEVERITY_HIGH): Activity
    {
        return Activity::log(
            Activity::TYPE_SECURITY_EVENT,
            "Security event: {$eventType}",
            $eventData,
            null,
            null,
            $eventData['user_id'] ?? null,
            $severity,
            Activity::STATUS_WARNING,
            $eventType,
            'security'
        );
    }

    /**
     * Log compliance audit activities.
     */
    public function logComplianceAudit(string $auditType, array $auditData, User $auditedBy): Activity
    {
        return Activity::log(
            Activity::TYPE_COMPLIANCE_AUDIT,
            "Compliance audit: {$auditType}",
            $auditData,
            null,
            null,
            $auditedBy->id,
            Activity::SEVERITY_HIGH,
            Activity::STATUS_SUCCESS,
            $auditType,
            'compliance'
        );
    }

    /**
     * Log failed login attempts.
     */
    public function logFailedLogin(string $email, string $ipAddress, string $userAgent, string $reason = null): Activity
    {
        return Activity::log(
            Activity::TYPE_SECURITY_EVENT,
            "Failed login attempt for {$email}",
            [
                'email' => $email,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'reason' => $reason,
                'attempt_type' => 'login_failed',
            ],
            null,
            null,
            null,
            Activity::SEVERITY_HIGH,
            Activity::STATUS_FAILED,
            $email,
            'security'
        );
    }

    /**
     * Log password changes.
     */
    public function logPasswordChanged(User $user, User $changedBy = null): Activity
    {
        $changedBy = $changedBy ?? $user;

        return Activity::log(
            Activity::TYPE_SECURITY_EVENT,
            "Password changed for user {$user->name}",
            [
                'target_user_id' => $user->id,
                'target_user_name' => $user->name,
                'changed_by_id' => $changedBy->id,
                'changed_by_name' => $changedBy->name,
            ],
            User::class,
            $user->id,
            $changedBy->id,
            Activity::SEVERITY_HIGH,
            Activity::STATUS_SUCCESS,
            $user->email,
            'user'
        );
    }

    /**
     * Log role/permission changes.
     */
    public function logRoleChanged(User $user, array $oldRoles, array $newRoles, User $changedBy): Activity
    {
        return Activity::log(
            Activity::TYPE_PERMISSION_CHANGED,
            "Role changed for user {$user->name}",
            [
                'target_user_id' => $user->id,
                'target_user_name' => $user->name,
                'old_roles' => $oldRoles,
                'new_roles' => $newRoles,
                'changed_by_id' => $changedBy->id,
                'changed_by_name' => $changedBy->name,
            ],
            User::class,
            $user->id,
            $changedBy->id,
            Activity::SEVERITY_HIGH,
            Activity::STATUS_SUCCESS,
            $user->email,
            'user'
        );
    }

    /**
     * Log data access (for GDPR compliance).
     */
    public function logDataAccess(Model $model, User $accessedBy, string $accessType = 'view'): Activity
    {
        return Activity::log(
            Activity::TYPE_SECURITY_EVENT,
            "Data access: {$accessType} on " . class_basename($model),
            [
                'model_type' => get_class($model),
                'model_id' => $model->getKey(),
                'access_type' => $accessType,
                'accessed_by_id' => $accessedBy->id,
                'accessed_by_name' => $accessedBy->name,
            ],
            get_class($model),
            $model->getKey(),
            $accessedBy->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $model->getKey(),
            'data_access'
        );
    }

    /**
     * Log bulk operations.
     */
    public function logBulkOperation(string $operationType, string $modelType, int $recordCount, array $criteria, User $performedBy): Activity
    {
        return Activity::log(
            Activity::TYPE_SYSTEM_CONFIG_UPDATED,
            "Bulk {$operationType} on {$modelType}",
            [
                'operation_type' => $operationType,
                'model_type' => $modelType,
                'record_count' => $recordCount,
                'criteria' => $criteria,
            ],
            null,
            null,
            $performedBy->id,
            Activity::SEVERITY_MEDIUM,
            Activity::STATUS_SUCCESS,
            $operationType,
            'bulk_operation'
        );
    }

    /**
     * Get activity statistics for dashboard.
     */
    public function getActivityStats(array $filters = []): array
    {
        $query = Activity::query();

        // Apply filters
        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        if (isset($filters['activity_type'])) {
            $query->where('activity_type', $filters['activity_type']);
        }

        if (isset($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        return Activity::getActivityStats(
            isset($filters['date_from']) ? \Carbon\Carbon::parse($filters['date_from']) : null,
            isset($filters['date_to']) ? \Carbon\Carbon::parse($filters['date_to']) : null
        );
    }

    /**
     * Get recent activities.
     */
    public function getRecentActivities(int $limit = 20, array $filters = []): array
    {
        $query = Activity::with(['user'])->latest();

        // Apply filters
        if (isset($filters['activity_type'])) {
            $query->where('activity_type', $filters['activity_type']);
        }

        if (isset($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['model_type'])) {
            $query->where('model_type', $filters['model_type']);
        }

        return $query->limit($limit)->get()->toArray();
    }

    /**
     * Get activities for a specific model.
     */
    public function getModelActivities(Model $model, int $limit = 50): array
    {
        return Activity::forModel(get_class($model), $model->getKey())
            ->with(['user'])
            ->latest()
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get activities for a specific user.
     */
    public function getUserActivities(User $user, int $limit = 50): array
    {
        return Activity::byUser($user->id)
            ->with(['model'])
            ->latest()
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Archive old activities.
     */
    public function archiveOldActivities(int $daysOld = 90): int
    {
        return Activity::where('created_at', '<', now()->subDays($daysOld))
            ->where('is_archived', false)
            ->update(['is_archived' => true]);
    }

    /**
     * Delete expired activities based on retention policy.
     */
    public function cleanupExpiredActivities(): int
    {
        $deleted = 0;

        // Delete activities past their retention date
        $expired = Activity::whereNotNull('retention_until')
            ->where('retention_until', '<', now())
            ->where('is_archived', false)
            ->delete();

        $deleted += $expired;

        // Archive activities that should be retained but are old
        $this->archiveOldActivities(365); // Archive after 1 year

        return $deleted;
    }

    /**
     * Get activity trends over time.
     */
    public function getActivityTrends(int $days = 30): array
    {
        $startDate = now()->subDays($days);
        $activities = Activity::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, activity_type, severity, COUNT(*) as count')
            ->groupBy('date', 'activity_type', 'severity')
            ->orderBy('date')
            ->get();

        $trends = [];
        foreach ($activities as $activity) {
            $date = $activity->date;
            if (!isset($trends[$date])) {
                $trends[$date] = [];
            }

            $trends[$date][$activity->activity_type][$activity->severity] = $activity->count;
        }

        return $trends;
    }
}
