<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Collection;

class WorkflowMonitoringService
{
    const CACHE_KEY_WORKFLOW_ALERTS = 'workflow_alerts';
    const CACHE_TTL = 3600; // 1 hour

    protected EmailFailureMonitoringService $emailMonitoring;

    public function __construct(EmailFailureMonitoringService $emailMonitoring)
    {
        $this->emailMonitoring = $emailMonitoring;
    }

    /**
     * Record a critical workflow failure
     */
    public function recordCriticalFailure(string $type, array $context, string $severity = 'high'): void
    {
        $alert = [
            'id' => uniqid(),
            'type' => $type,
            'severity' => $severity,
            'context' => $context,
            'timestamp' => now()->toISOString(),
            'resolved' => false,
            'acknowledged' => false,
        ];

        $alerts = $this->getWorkflowAlerts();
        $alerts->push($alert);

        Cache::put(self::CACHE_KEY_WORKFLOW_ALERTS, $alerts->toArray(), self::CACHE_TTL);

        Log::critical('Critical workflow failure recorded', $alert);

        // Send immediate notification for high severity alerts
        if ($severity === 'high') {
            $this->sendCriticalAlert($alert);
        }
    }

    /**
     * Monitor workflow health
     * Note: Access request functionality has been removed
     */
    public function monitorWorkflowHealth(): array
    {
        $healthStatus = [
            'overall_status' => 'healthy',
            'issues' => [],
            'metrics' => [],
        ];

        // Check email failure rate
        $emailStats = $this->emailMonitoring->getFailureStatistics();
        if ($emailStats['failure_rate_24h'] > 20) {
            $healthStatus['issues'][] = [
                'type' => 'high_email_failure_rate',
                'severity' => 'high',
                'rate' => $emailStats['failure_rate_24h'],
                'description' => 'Email failure rate exceeds 20%'
            ];
            $healthStatus['overall_status'] = 'critical';
        }

        // Add metrics
        $healthStatus['metrics'] = [
            'email_failure_rate' => $emailStats['failure_rate_24h'],
            'unresolved_email_failures' => $emailStats['unresolved_failures'],
        ];

        return $healthStatus;
    }



    /**
     * Get all workflow alerts
     */
    public function getWorkflowAlerts(): Collection
    {
        $alerts = Cache::get(self::CACHE_KEY_WORKFLOW_ALERTS, []);
        return collect($alerts);
    }

    /**
     * Get unresolved alerts
     */
    public function getUnresolvedAlerts(): Collection
    {
        return $this->getWorkflowAlerts()->where('resolved', false);
    }

    /**
     * Mark alert as acknowledged
     */
    public function acknowledgeAlert(string $alertId): bool
    {
        $alerts = $this->getWorkflowAlerts();
        
        $updated = $alerts->map(function ($alert) use ($alertId) {
            if ($alert['id'] === $alertId) {
                $alert['acknowledged'] = true;
                $alert['acknowledged_at'] = now()->toISOString();
                $alert['acknowledged_by'] = auth()->id();
            }
            return $alert;
        });

        Cache::put(self::CACHE_KEY_WORKFLOW_ALERTS, $updated->toArray(), self::CACHE_TTL);

        return true;
    }

    /**
     * Mark alert as resolved
     */
    public function resolveAlert(string $alertId): bool
    {
        $alerts = $this->getWorkflowAlerts();
        
        $updated = $alerts->map(function ($alert) use ($alertId) {
            if ($alert['id'] === $alertId) {
                $alert['resolved'] = true;
                $alert['resolved_at'] = now()->toISOString();
                $alert['resolved_by'] = auth()->id();
            }
            return $alert;
        });

        Cache::put(self::CACHE_KEY_WORKFLOW_ALERTS, $updated->toArray(), self::CACHE_TTL);

        return true;
    }

    /**
     * Send critical alert notification
     */
    protected function sendCriticalAlert(array $alert): void
    {
        try {
            $adminEmails = User::whereHas('roles', function ($query) {
                $query->where('name', 'admin');
            })->pluck('email')->toArray();

            if (empty($adminEmails)) {
                Log::warning('No admin emails found for critical alert notification');
                return;
            }

            foreach ($adminEmails as $email) {
                Mail::raw(
                    $this->formatCriticalAlertMessage($alert),
                    function ($message) use ($email, $alert) {
                        $message->to($email)
                            ->subject('CRITICAL: Access Request Workflow Alert - ' . $alert['type']);
                    }
                );
            }

            Log::info('Critical alert notifications sent', [
                'alert_id' => $alert['id'],
                'recipients' => count($adminEmails)
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send critical alert notification', [
                'alert_id' => $alert['id'],
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Format critical alert message
     */
    protected function formatCriticalAlertMessage(array $alert): string
    {
        $message = "CRITICAL WORKFLOW ALERT\n\n";
        $message .= "Type: " . strtoupper($alert['type']) . "\n";
        $message .= "Severity: " . strtoupper($alert['severity']) . "\n";
        $message .= "Time: " . $alert['timestamp'] . "\n\n";
        
        $message .= "Context:\n";
        foreach ($alert['context'] as $key => $value) {
            $message .= "- " . ucfirst(str_replace('_', ' ', $key)) . ": " . 
                       (is_array($value) ? json_encode($value) : $value) . "\n";
        }
        
        $message .= "\nPlease investigate immediately and take appropriate action.\n";
        $message .= "Access the admin dashboard to view more details and resolve this alert.";
        
        return $message;
    }

    /**
     * Generate workflow health report
     */
    public function generateHealthReport(): array
    {
        $health = $this->monitorWorkflowHealth();
        $alerts = $this->getUnresolvedAlerts();
        $emailStats = $this->emailMonitoring->getFailureStatistics();

        return [
            'generated_at' => now()->toISOString(),
            'overall_status' => $health['overall_status'],
            'summary' => [
                'total_issues' => count($health['issues']),
                'critical_issues' => collect($health['issues'])->where('severity', 'high')->count(),
                'unresolved_alerts' => $alerts->count(),
                'email_failure_rate' => $emailStats['failure_rate_24h'],
            ],
            'detailed_health' => $health,
            'recent_alerts' => $alerts->take(10)->toArray(),
            'recommendations' => $this->generateRecommendations($health, $alerts),
        ];
    }

    /**
     * Generate recommendations based on current issues
     */
    protected function generateRecommendations(array $health, Collection $alerts): array
    {
        $recommendations = [];

        foreach ($health['issues'] as $issue) {
            switch ($issue['type']) {
                case 'stuck_requests':
                    $recommendations[] = 'Review and process pending access requests older than 7 days';
                    break;
                case 'failed_provisioning':
                    $recommendations[] = 'Use manual provisioning interface to create user accounts for approved requests';
                    break;
                case 'high_email_failure_rate':
                    $recommendations[] = 'Check email configuration and retry failed email notifications';
                    break;
                case 'duplicate_prevention_failures':
                    $recommendations[] = 'Review duplicate prevention service and check for data integrity issues';
                    break;
            }
        }

        if ($alerts->where('severity', 'high')->isNotEmpty()) {
            $recommendations[] = 'Address high-severity alerts immediately to prevent system degradation';
        }

        return array_unique($recommendations);
    }
}