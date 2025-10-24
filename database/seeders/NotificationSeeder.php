<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\User;
use Carbon\Carbon;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all users to send notifications to
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command->info('No users found. Please seed users first.');
            return;
        }

        $notifications = [];
        $now = Carbon::now();

        foreach ($users as $user) {
            // Create sample notifications for each user
            $userNotifications = [
                [
                    'id' => Str::uuid(),
                    'type' => 'App\\Notifications\\VehicleRequestApproved',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id' => $user->id,
                    'data' => json_encode([
                        'title' => 'Vehicle Request Approved',
                        'message' => 'Your vehicle request for Toyota Camry has been approved and is ready for pickup.',
                        'type' => 'success',
                        'action_url' => '/vehicle-requests/1',
                        'vehicle_id' => 1,
                        'request_id' => 1
                    ]),
                    'read_at' => null,
                    'created_at' => $now->copy()->subHours(1),
                    'updated_at' => $now->copy()->subHours(1),
                ],
                [
                    'id' => Str::uuid(),
                    'type' => 'App\\Notifications\\LicenseExpiringWarning',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id' => $user->id,
                    'data' => json_encode([
                        'title' => 'License Expiring Soon',
                        'message' => 'Your driving license will expire in 30 days. Please renew it to continue driving.',
                        'type' => 'warning',
                        'action_url' => '/profile/licenses',
                        'days_remaining' => 30
                    ]),
                    'read_at' => null,
                    'created_at' => $now->copy()->subHours(3),
                    'updated_at' => $now->copy()->subHours(3),
                ],
                [
                    'id' => Str::uuid(),
                    'type' => 'App\\Notifications\\ProfileUpdated',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id' => $user->id,
                    'data' => json_encode([
                        'title' => 'Profile Updated Successfully',
                        'message' => 'Your profile information has been successfully updated.',
                        'type' => 'success',
                        'action_url' => '/profile'
                    ]),
                    'read_at' => $now->copy()->subHours(2),
                    'created_at' => $now->copy()->subDay(),
                    'updated_at' => $now->copy()->subHours(2),
                ],
                [
                    'id' => Str::uuid(),
                    'type' => 'App\\Notifications\\MaintenanceScheduled',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id' => $user->id,
                    'data' => json_encode([
                        'title' => 'Vehicle Maintenance Scheduled',
                        'message' => 'Your assigned vehicle (Toyota Camry - ABC123) is scheduled for maintenance on ' . $now->copy()->addDays(7)->format('M d, Y') . '.',
                        'type' => 'info',
                        'action_url' => '/vehicles/1',
                        'vehicle_id' => 1,
                        'maintenance_date' => $now->copy()->addDays(7)->toDateString()
                    ]),
                    'read_at' => null,
                    'created_at' => $now->copy()->subHours(6),
                    'updated_at' => $now->copy()->subHours(6),
                ],
                [
                    'id' => Str::uuid(),
                    'type' => 'App\\Notifications\\SystemAlert',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id' => $user->id,
                    'data' => json_encode([
                        'title' => 'System Maintenance Notice',
                        'message' => 'The fleet management system will undergo scheduled maintenance on ' . $now->copy()->addDays(3)->format('M d, Y') . ' from 2:00 AM to 4:00 AM.',
                        'type' => 'info',
                        'maintenance_start' => $now->copy()->addDays(3)->setTime(2, 0)->toISOString(),
                        'maintenance_end' => $now->copy()->addDays(3)->setTime(4, 0)->toISOString()
                    ]),
                    'read_at' => null,
                    'created_at' => $now->copy()->subHours(12),
                    'updated_at' => $now->copy()->subHours(12),
                ],
            ];

            // Add admin-specific notifications for admin users
            if (in_array($user->role, ['system_admin', 'transport_officer', 'operational_admin'])) {
                $adminNotifications = [
                    [
                        'id' => Str::uuid(),
                        'type' => 'App\\Notifications\\NewUserRegistration',
                        'notifiable_type' => 'App\\Models\\User',
                        'notifiable_id' => $user->id,
                        'data' => json_encode([
                            'title' => 'New User Registration',
                            'message' => 'A new user (John Doe) has registered and is pending approval.',
                            'type' => 'info',
                            'action_url' => '/admin/users',
                            'new_user_id' => 2,
                            'new_user_name' => 'John Doe'
                        ]),
                        'read_at' => null,
                        'created_at' => $now->copy()->subHours(4),
                        'updated_at' => $now->copy()->subHours(4),
                    ],
                    [
                        'id' => Str::uuid(),
                        'type' => 'App\\Notifications\\SecurityAlert',
                        'notifiable_type' => 'App\\Models\\User',
                        'notifiable_id' => $user->id,
                        'data' => json_encode([
                            'title' => 'Security Alert: Multiple Failed Login Attempts',
                            'message' => 'Multiple failed login attempts detected from IP address 192.168.1.100.',
                            'type' => 'error',
                            'action_url' => '/admin/security/events',
                            'ip_address' => '192.168.1.100',
                            'attempt_count' => 5
                        ]),
                        'read_at' => $now->copy()->subHours(1),
                        'created_at' => $now->copy()->subHours(8),
                        'updated_at' => $now->copy()->subHours(1),
                    ],
                ];

                $userNotifications = array_merge($userNotifications, $adminNotifications);
            }

            $notifications = array_merge($notifications, $userNotifications);
        }

        // Insert all notifications
        DB::table('notifications')->insert($notifications);

        $this->command->info('Created ' . count($notifications) . ' sample notifications for ' . $users->count() . ' users.');
    }
}