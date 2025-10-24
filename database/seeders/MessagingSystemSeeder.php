<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MessagingSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing users
        $users = \App\Models\User::all();
        if ($users->count() < 2) {
            $this->command->warn('Need at least 2 users to seed messaging data');
            return;
        }

        $adminUser = $users->filter(function($user) {
            return $user->role && $user->role->name === 'system_admin';
        })->first();
        $regularUsers = $users->filter(function($user) {
            return !$user->role || $user->role->name !== 'system_admin';
        });

        // Create system notifications
        $notifications = [
            [
                'type' => 'notification',
                'subject' => 'System Maintenance Scheduled',
                'content' => 'System maintenance is scheduled for tonight at 11:00 PM. Expected downtime: 2 hours.',
                'sender_id' => $adminUser?->id,
                'priority' => 'high',
                'metadata' => [
                    'action_url' => '/admin/maintenance',
                    'action_text' => 'View Details',
                    'icon' => 'wrench'
                ]
            ],
            [
                'type' => 'alert',
                'subject' => 'Security Alert',
                'content' => 'Multiple failed login attempts detected from IP 192.168.1.100. Account has been temporarily locked.',
                'sender_id' => $adminUser?->id,
                'priority' => 'urgent',
                'metadata' => [
                    'action_url' => '/admin/security/events',
                    'action_text' => 'View Security Log',
                    'icon' => 'shield-alert'
                ]
            ],
            [
                'type' => 'notification',
                'subject' => 'New Vehicle Added',
                'content' => 'A new Toyota Prado (KCA 456D) has been added to the fleet and is available for assignment.',
                'sender_id' => $adminUser?->id,
                'priority' => 'normal',
                'metadata' => [
                    'action_url' => '/vehicles',
                    'action_text' => 'View Vehicle',
                    'icon' => 'car'
                ]
            ],
            [
                'type' => 'activity',
                'subject' => 'Driver License Renewal',
                'content' => 'John Kamau\'s driving license has been renewed and updated in the system.',
                'sender_id' => $adminUser?->id,
                'priority' => 'low',
                'metadata' => [
                    'action_url' => '/drivers',
                    'action_text' => 'View Driver',
                    'icon' => 'user-check'
                ]
            ]
        ];

        foreach ($notifications as $notificationData) {
            $message = \App\Models\Message::create($notificationData);
            
            // Send to all users or specific roles based on message type
            $recipients = match($message->type) {
                'alert', 'notification' => $users, // All users
                'activity' => $users->whereIn('role', ['system_admin', 'transport_officer']), // Admin roles only
                default => $users
            };

            foreach ($recipients as $recipient) {
                \App\Models\MessageRecipient::create([
                    'message_id' => $message->id,
                    'recipient_id' => $recipient->id,
                    'status' => 'delivered',
                    'delivered_at' => now(),
                    // Mark some as read for realistic data
                    'read_at' => rand(0, 1) ? now()->subMinutes(rand(5, 120)) : null
                ]);
            }
        }

        // Create announcements
        $announcements = [
            [
                'type' => 'announcement',
                'subject' => 'New Fleet Management Policies',
                'content' => 'Please review the updated fleet management policies effective from next month. All drivers must complete the new safety training by month end.',
                'sender_id' => $adminUser?->id,
                'priority' => 'high',
                'metadata' => [
                    'action_url' => '/policies',
                    'action_text' => 'Read Policies',
                    'icon' => 'file-text'
                ]
            ],
            [
                'type' => 'announcement',
                'subject' => 'Holiday Schedule Update',
                'content' => 'The fleet operations schedule for the upcoming holidays has been updated. Please check your assignments.',
                'sender_id' => $adminUser?->id,
                'priority' => 'normal',
                'metadata' => [
                    'action_url' => '/schedule',
                    'action_text' => 'View Schedule',
                    'icon' => 'calendar'
                ]
            ]
        ];

        foreach ($announcements as $announcementData) {
            $message = \App\Models\Message::create($announcementData);
            
            // Send announcements to all users
            foreach ($users as $recipient) {
                \App\Models\MessageRecipient::create([
                    'message_id' => $message->id,
                    'recipient_id' => $recipient->id,
                    'status' => 'delivered',
                    'delivered_at' => now(),
                    'read_at' => rand(0, 2) ? now()->subMinutes(rand(10, 300)) : null
                ]);
            }
        }

        // Create direct messages with threads
        if ($regularUsers->count() >= 2) {
            $user1 = $regularUsers->first();
            $user2 = $regularUsers->skip(1)->first();

            // Create a conversation thread
            $thread = \App\Models\MessageThread::create([
                'subject' => 'Vehicle Assignment Discussion',
                'participants' => [$user1->id, $user2->id],
                'status' => 'active'
            ]);

            $directMessages = [
                [
                    'type' => 'direct_message',
                    'subject' => 'Vehicle Assignment Discussion',
                    'content' => 'Hi, I need to discuss the vehicle assignment for tomorrow\'s field work. Are you available?',
                    'sender_id' => $user1->id,
                    'thread_id' => $thread->id,
                    'priority' => 'normal'
                ],
                [
                    'type' => 'direct_message',
                    'subject' => 'Re: Vehicle Assignment Discussion',
                    'content' => 'Yes, I\'m available. What time works best for you? I can meet after 2 PM.',
                    'sender_id' => $user2->id,
                    'thread_id' => $thread->id,
                    'priority' => 'normal'
                ],
                [
                    'type' => 'direct_message',
                    'subject' => 'Re: Vehicle Assignment Discussion',
                    'content' => 'Perfect! Let\'s meet at 2:30 PM in the fleet office. I\'ll bring the assignment sheets.',
                    'sender_id' => $user1->id,
                    'thread_id' => $thread->id,
                    'priority' => 'normal'
                ]
            ];

            foreach ($directMessages as $index => $messageData) {
                $message = \App\Models\Message::create(array_merge($messageData, [
                    'created_at' => now()->subHours(2)->addMinutes($index * 15)
                ]));

                // Update thread with latest message
                $thread->updateWithMessage($message);

                // Add recipients (the other participant)
                $recipientId = $message->sender_id === $user1->id ? $user2->id : $user1->id;
                \App\Models\MessageRecipient::create([
                    'message_id' => $message->id,
                    'recipient_id' => $recipientId,
                    'status' => $index < 2 ? 'read' : 'delivered', // Last message unread
                    'delivered_at' => $message->created_at,
                    'read_at' => $index < 2 ? $message->created_at->addMinutes(5) : null
                ]);
            }
        }

        $this->command->info('Messaging system seeded successfully!');
        $this->command->info('Created: ' . \App\Models\Message::count() . ' messages');
        $this->command->info('Created: ' . \App\Models\MessageRecipient::count() . ' message recipients');
        $this->command->info('Created: ' . \App\Models\MessageThread::count() . ' message threads');
    }
}
