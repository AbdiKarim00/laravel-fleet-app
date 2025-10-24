<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use App\Models\User;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleRequest;
use App\Models\Conflict;
use Illuminate\Console\Command;
use Carbon\Carbon;

class SendScheduledNotifications extends Command
{
    protected $signature = 'notifications:send-scheduled';
    protected $description = 'Send scheduled notifications (license expiry, maintenance due, etc.)';

    public function __construct(
        private NotificationService $notificationService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Sending scheduled notifications...');

        $notificationsSent = 0;

        // License expiry notifications
        $notificationsSent += $this->sendLicenseExpiryNotifications();

        // Maintenance due notifications
        $notificationsSent += $this->sendMaintenanceDueNotifications();

        // Assignment reminders
        $notificationsSent += $this->sendAssignmentReminders();

        // Critical conflict notifications
        $notificationsSent += $this->sendCriticalConflictNotifications();

        $this->info("Scheduled notifications completed. Total sent: {$notificationsSent}");

        return Command::SUCCESS;
    }

    private function sendLicenseExpiryNotifications(): int
    {
        $count = 0;

        // Drivers with licenses expiring in 30 days
        $expiringDrivers = Driver::where('license_expiry', '>=', now())
            ->where('license_expiry', '<=', now()->addDays(30))
            ->with('user')
            ->get();

        foreach ($expiringDrivers as $driver) {
            if (!$driver->user) continue;

            $daysUntilExpiry = now()->diffInDays(Carbon::parse($driver->license_expiry));
            $isUrgent = $daysUntilExpiry <= 7;

            $data = [
                'driver' => [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'license_class' => $driver->license_class,
                    'license_expiry' => $driver->license_expiry,
                ],
                'days_until_expiry' => $daysUntilExpiry,
                'is_urgent' => $isUrgent,
            ];

            $this->notificationService->sendNotification(
                $driver->user,
                'license_expiry',
                $data,
                $isUrgent
            );

            $count++;
        }

        if ($count > 0) {
            $this->line("  ✓ Sent {$count} license expiry notifications");
        }

        return $count;
    }

    private function sendMaintenanceDueNotifications(): int
    {
        $count = 0;

        // Get vehicles with maintenance due in next 7 days
        $maintenanceVehicles = Vehicle::whereHas('maintenances', function ($query) {
            $query->where('status', 'scheduled')
                  ->where('scheduled_date', '>=', now())
                  ->where('scheduled_date', '<=', now()->addDays(7));
        })->with(['maintenances', 'driver.user'])->get();

        foreach ($maintenanceVehicles as $vehicle) {
            if (!$vehicle->driver || !$vehicle->driver->user) continue;

            $maintenance = $vehicle->maintenances()
                ->where('status', 'scheduled')
                ->where('scheduled_date', '>=', now())
                ->where('scheduled_date', '<=', now()->addDays(7))
                ->first();

            if (!$maintenance) continue;

            $daysUntilMaintenance = now()->diffInDays(Carbon::parse($maintenance->scheduled_date));
            $isUrgent = $daysUntilMaintenance <= 2;

            $data = [
                'vehicle' => [
                    'id' => $vehicle->id,
                    'make_model' => $vehicle->make_model,
                    'registration_number' => $vehicle->registration_number,
                ],
                'maintenance' => [
                    'id' => $maintenance->id,
                    'type' => $maintenance->type,
                    'scheduled_date' => $maintenance->scheduled_date,
                ],
                'days_until_maintenance' => $daysUntilMaintenance,
                'is_urgent' => $isUrgent,
            ];

            $this->notificationService->sendNotification(
                $vehicle->driver->user,
                'maintenance_due',
                $data,
                $isUrgent
            );

            $count++;
        }

        if ($count > 0) {
            $this->line("  ✓ Sent {$count} maintenance due notifications");
        }

        return $count;
    }

    private function sendAssignmentReminders(): int
    {
        $count = 0;

        // Get approved requests starting tomorrow
        $upcomingRequests = VehicleRequest::vehicleRequests()
            ->where('status', 'approved')
            ->whereNotNull('payload->assigned_vehicle_id')
            ->whereDate('payload->start_date', now()->addDay()->toDateString())
            ->with('user')
            ->get();

        foreach ($upcomingRequests as $request) {
            if (!$request->user) continue;

            $data = [
                'request' => [
                    'id' => $request->id,
                    'title' => $request->title,
                    'start_date' => $request->start_date,
                    'start_time' => $request->start_time,
                    'destination' => $request->destination,
                ],
                'vehicle' => [
                    'id' => $request->assigned_vehicle_id,
                ],
            ];

            $this->notificationService->sendNotification(
                $request->user,
                'assignment_reminder',
                $data,
                false
            );

            $count++;
        }

        if ($count > 0) {
            $this->line("  ✓ Sent {$count} assignment reminder notifications");
        }

        return $count;
    }

    private function sendCriticalConflictNotifications(): int
    {
        $count = 0;

        // Get critical conflicts that are unresolved and older than 1 hour
        $criticalConflicts = Conflict::where('severity', 'critical')
            ->where('status', 'detected')
            ->where('detected_at', '<', now()->subHour())
            ->with(['primaryRequest.user', 'secondaryRequest.user'])
            ->get();

        foreach ($criticalConflicts as $conflict) {
            $users = collect();

            if ($conflict->primaryRequest && $conflict->primaryRequest->user) {
                $users->push($conflict->primaryRequest->user);
            }

            if ($conflict->secondaryRequest && $conflict->secondaryRequest->user) {
                $users->push($conflict->secondaryRequest->user);
            }

            // Also notify transport officers
            $transportOfficers = User::whereHas('role', fn($q) => $q->where('name', 'transport_officer'))->get();
            $users = $users->merge($transportOfficers);

            if ($users->isNotEmpty()) {
                $data = [
                    'conflict' => [
                        'id' => $conflict->id,
                        'type' => $conflict->conflict_type,
                        'title' => $conflict->title,
                        'description' => $conflict->description,
                        'severity' => $conflict->severity,
                        'detected_at' => $conflict->detected_at,
                    ],
                ];

                $this->notificationService->sendNotification(
                    $users->unique('id'),
                    'conflict_detected',
                    $data,
                    true
                );

                $count += $users->count();
            }
        }

        if ($count > 0) {
            $this->line("  ✓ Sent {$count} critical conflict notifications");
        }

        return $count;
    }
}