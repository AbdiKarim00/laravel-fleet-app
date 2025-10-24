<?php

namespace App\Console\Commands;

use App\Models\DriverDocument;
use App\Models\DocumentNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckTrainingCertificates extends Command
{
    protected $signature = 'documents:check-training';
    protected $description = 'Check for training certificates due for renewal (2-year cycle)';

    public function handle()
    {
        $this->info('Checking training certificate renewal dates...');

        // Get training certificates that are 2 years old
        $twoYearsAgo = Carbon::now()->subYears(2)->toDateString();
        
        $trainingDocs = DriverDocument::where('document_type', 'training_certificate')
            ->where('status', 'approved')
            ->whereDate('created_at', $twoYearsAgo)
            ->whereDoesntHave('notifications', function($query) {
                $query->where('notification_type', 'training_renewal')
                      ->where('sent_at', '>=', Carbon::now()->subDays(30));
            })
            ->with(['driver.user'])
            ->get();

        foreach ($trainingDocs as $document) {
            $this->sendTrainingRenewalNotification($document);
        }

        $this->info("Processed {$trainingDocs->count()} training certificates for renewal reminders");
    }

    private function sendTrainingRenewalNotification(DriverDocument $document): void
    {
        $driver = $document->driver;
        $documentType = DriverDocument::DOCUMENT_TYPES[$document->document_type] ?? $document->document_type;

        // Notification for driver
        if ($driver->user) {
            $this->createTrainingNotification($document, $driver->user, false);
        }

        // Notification for transport officers
        $transportOfficers = User::whereHas('role', function($query) {
            $query->where('name', 'transport_officer');
        })->get();

        foreach ($transportOfficers as $officer) {
            $this->createTrainingNotification($document, $officer, true);
        }
    }

    private function createTrainingNotification(
        DriverDocument $document, 
        User $user, 
        bool $isOfficer = false
    ): void {
        $driver = $document->driver;
        $issueDate = Carbon::parse($document->created_at)->format('M Y');
        
        $title = $isOfficer ? "Training Certificate Renewal Due" : "Training Renewal Reminder";
        $message = $isOfficer
            ? "Driver {$driver->name}'s training certificate (issued {$issueDate}) is due for 2-year renewal."
            : "Your training certificate issued in {$issueDate} is due for renewal. Please schedule training.";

        DocumentNotification::create([
            'driver_document_id' => $document->id,
            'driver_id' => $driver->id,
            'notified_user_id' => $user->id,
            'notification_type' => 'training_renewal',
            'title' => $title,
            'message' => $message,
            'metadata' => json_encode([
                'document_type' => $document->document_type,
                'issue_date' => $document->created_at,
                'renewal_due_date' => Carbon::parse($document->created_at)->addYears(2),
                'is_officer_notification' => $isOfficer,
            ]),
            'sent_at' => Carbon::now(),
        ]);
    }
}