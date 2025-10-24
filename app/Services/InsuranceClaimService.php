<?php

namespace App\Services;

use App\Models\InsuranceClaim;
use App\Models\InsuranceProvider;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InsuranceClaimService
{
    /**
     * Auto-create insurance claim for qualifying incidents
     */
    public function autoCreateClaimForIncident(Incident $incident, User $user): ?InsuranceClaim
    {
        if (!$incident->requiresInsuranceClaim() || $incident->hasInsuranceClaim()) {
            return null;
        }

        try {
            DB::beginTransaction();

            // Get vehicle insurance details
            $vehicleInsurance = $this->getVehicleInsuranceDetails($incident->vehicle);
            
            if (!$vehicleInsurance) {
                Log::warning("No insurance details found for vehicle {$incident->vehicle->id}");
                DB::rollback();
                return null;
            }

            // Determine claim type based on incident category
            $claimType = $this->determineClaimType($incident);
            
            // Determine priority based on incident priority and estimated cost
            $priority = $this->determinePriority($incident);

            $claimData = [
                'insurance_provider' => $vehicleInsurance['provider'],
                'policy_number' => $vehicleInsurance['policy_number'],
                'policy_expiry_date' => $vehicleInsurance['expiry_date'],
                'policy_excess' => $vehicleInsurance['excess'] ?? 0,
                'claim_type' => $claimType,
                'priority' => $priority,
                'damage_description' => $incident->description,
                'estimated_damage_cost' => $incident->estimated_cost ?? 0,
            ];

            $claim = $incident->createInsuranceClaim($user, $claimData);

            // Auto-assign to insurance team
            $this->autoAssignClaim($claim);

            // Create required document checklist
            $this->createDocumentChecklist($claim);

            DB::commit();

            Log::info("Auto-created insurance claim {$claim->claim_number} for incident {$incident->id}");

            return $claim;

        } catch (\Exception $e) {
            DB::rollback();
            Log::error("Failed to auto-create insurance claim for incident {$incident->id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Process claim workflow based on status changes
     */
    public function processClaimWorkflow(InsuranceClaim $claim, string $newStatus, User $user): void
    {
        switch ($newStatus) {
            case InsuranceClaim::STATUS_SUBMITTED:
                $this->handleClaimSubmission($claim, $user);
                break;
                
            case InsuranceClaim::STATUS_APPROVED:
                $this->handleClaimApproval($claim, $user);
                break;
                
            case InsuranceClaim::STATUS_SETTLED:
                $this->handleClaimSettlement($claim, $user);
                break;
                
            case InsuranceClaim::STATUS_CLOSED:
                $this->handleClaimClosure($claim, $user);
                break;
        }
    }

    /**
     * Generate insurance claim report
     */
    public function generateClaimReport(array $filters = []): array
    {
        $query = InsuranceClaim::with(['incident', 'vehicle', 'insuranceProvider']);

        // Apply filters
        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['insurance_provider'])) {
            $query->where('insurance_provider', $filters['insurance_provider']);
        }

        $claims = $query->get();

        return [
            'summary' => $this->generateClaimSummary($claims),
            'by_status' => $this->groupClaimsByStatus($claims),
            'by_provider' => $this->groupClaimsByProvider($claims),
            'by_claim_type' => $this->groupClaimsByType($claims),
            'financial_summary' => $this->generateFinancialSummary($claims),
            'performance_metrics' => $this->generatePerformanceMetrics($claims),
        ];
    }

    /**
     * Check for overdue claims and send notifications
     */
    public function checkOverdueClaims(): array
    {
        $overdueClaims = InsuranceClaim::overdue()->with(['assignedTo', 'insuranceProvider'])->get();
        
        $notifications = [];
        
        foreach ($overdueClaims as $claim) {
            $daysOverdue = $claim->submitted_at->diffInDays(now());
            
            // Escalate based on how overdue the claim is
            if ($daysOverdue > 60) {
                $this->escalateToManagement($claim);
                $notifications[] = "Claim {$claim->claim_number} escalated to management (60+ days overdue)";
            } elseif ($daysOverdue > 30) {
                $this->sendOverdueNotification($claim, 'supervisor');
                $notifications[] = "Supervisor notified for claim {$claim->claim_number} (30+ days overdue)";
            } elseif ($daysOverdue > 14) {
                $this->sendOverdueNotification($claim, 'assignee');
                $notifications[] = "Assignee notified for claim {$claim->claim_number} (14+ days overdue)";
            }
        }

        return [
            'overdue_count' => $overdueClaims->count(),
            'notifications_sent' => count($notifications),
            'actions_taken' => $notifications,
        ];
    }

    // Protected helper methods

    protected function getVehicleInsuranceDetails($vehicle): ?array
    {
        if (!$vehicle || !$vehicle->insurance_provider) {
            return null;
        }

        return [
            'provider' => $vehicle->insurance_provider,
            'policy_number' => $vehicle->policy_number ?? 'UNKNOWN',
            'expiry_date' => $vehicle->insurance_expiry_date ?? now()->addYear(),
            'excess' => $vehicle->insurance_excess ?? 5000, // Default excess
        ];
    }

    protected function determineClaimType(Incident $incident): string
    {
        return match($incident->category) {
            'accident' => InsuranceClaim::TYPE_COLLISION,
            'theft' => InsuranceClaim::TYPE_THEFT,
            'vandalism' => InsuranceClaim::TYPE_VANDALISM,
            'fire' => InsuranceClaim::TYPE_FIRE,
            'mechanical' => InsuranceClaim::TYPE_COMPREHENSIVE,
            default => InsuranceClaim::TYPE_OTHER,
        };
    }

    protected function determinePriority(Incident $incident): string
    {
        if ($incident->priority === 'critical' || $incident->estimated_cost > 100000) {
            return InsuranceClaim::PRIORITY_URGENT;
        }

        if ($incident->priority === 'high' || $incident->estimated_cost > 50000) {
            return InsuranceClaim::PRIORITY_HIGH;
        }

        if ($incident->priority === 'medium' || $incident->estimated_cost > 10000) {
            return InsuranceClaim::PRIORITY_MEDIUM;
        }

        return InsuranceClaim::PRIORITY_LOW;
    }

    protected function autoAssignClaim(InsuranceClaim $claim): void
    {
        // Assign to insurance officer with least active claims
        $insuranceOfficer = User::role('Insurance Officer')
            ->withCount(['assignedInsuranceClaims' => function ($query) {
                $query->whereNotIn('status', [
                    InsuranceClaim::STATUS_SETTLED,
                    InsuranceClaim::STATUS_CLOSED
                ]);
            }])
            ->orderBy('assigned_insurance_claims_count')
            ->first();

        if ($insuranceOfficer) {
            $claim->update(['assigned_to' => $insuranceOfficer->id]);
        }
    }

    protected function createDocumentChecklist(InsuranceClaim $claim): void
    {
        $requiredDocs = $claim->getRequiredDocuments();
        
        $checklist = [];
        foreach ($requiredDocs as $docType) {
            $checklist[$docType] = [
                'required' => true,
                'uploaded' => false,
                'verified' => false,
            ];
        }

        $claim->update(['required_documents' => $checklist]);
    }

    protected function handleClaimSubmission(InsuranceClaim $claim, User $user): void
    {
        // Send notification to insurance company
        $this->notifyInsuranceCompany($claim, 'claim_submitted');
        
        // Update incident status if linked
        if ($claim->incident) {
            $claim->incident->addCommunicationLog(
                'insurance_claim_submitted',
                $user,
                "Insurance claim {$claim->claim_number} submitted"
            );
        }
    }

    protected function handleClaimApproval(InsuranceClaim $claim, User $user): void
    {
        // Notify insurance company of approval
        $this->notifyInsuranceCompany($claim, 'claim_approved');
        
        // Auto-assign adjuster if high priority
        if ($claim->priority === InsuranceClaim::PRIORITY_URGENT) {
            $adjuster = User::role('Insurance Adjuster')->first();
            if ($adjuster) {
                $claim->assignAdjuster($adjuster, $user);
            }
        }
    }

    protected function handleClaimSettlement(InsuranceClaim $claim, User $user): void
    {
        // Update budget tracking
        $this->updateBudgetImpact($claim);
        
        // Close related incident if applicable
        if ($claim->incident && $claim->incident->status !== 'closed') {
            $claim->incident->closeIncident($user, "Insurance claim settled: {$claim->claim_number}");
        }
    }

    protected function handleClaimClosure(InsuranceClaim $claim, User $user): void
    {
        // Generate closure report
        $this->generateClosureReport($claim);
        
        // Update provider performance metrics
        $this->updateProviderMetrics($claim);
    }

    protected function notifyInsuranceCompany(InsuranceClaim $claim, string $event): void
    {
        // This would integrate with insurance company APIs
        Log::info("Insurance company notification", [
            'claim_number' => $claim->claim_number,
            'provider' => $claim->insurance_provider,
            'event' => $event,
        ]);

        $claim->addCommunicationLog(
            'insurance_company_notification',
            null,
            "Notified {$claim->insurance_provider}: {$event}"
        );
    }

    protected function updateBudgetImpact(InsuranceClaim $claim): void
    {
        // Update department budget tracking
        if ($claim->vehicle && $claim->vehicle->department) {
            // This would integrate with budget management system
            Log::info("Budget impact recorded", [
                'department' => $claim->vehicle->department->name,
                'amount' => $claim->net_cost_to_government,
                'claim_number' => $claim->claim_number,
            ]);
        }
    }

    protected function generateClaimSummary(Collection $claims): array
    {
        return [
            'total_claims' => $claims->count(),
            'total_estimated_cost' => $claims->sum('estimated_damage_cost'),
            'total_settlement_amount' => $claims->where('status', InsuranceClaim::STATUS_SETTLED)->sum('settlement_amount'),
            'total_net_cost' => $claims->sum('net_cost_to_government'),
            'average_processing_time' => $this->calculateAverageProcessingTime($claims),
        ];
    }

    protected function groupClaimsByStatus(Collection $claims): array
    {
        return $claims->groupBy('status')->map->count()->toArray();
    }

    protected function groupClaimsByProvider(Collection $claims): array
    {
        return $claims->groupBy('insurance_provider')->map->count()->toArray();
    }

    protected function groupClaimsByType(Collection $claims): array
    {
        return $claims->groupBy('claim_type')->map->count()->toArray();
    }

    protected function generateFinancialSummary(Collection $claims): array
    {
        $settledClaims = $claims->where('status', InsuranceClaim::STATUS_SETTLED);
        
        return [
            'total_settlements' => $settledClaims->sum('settlement_amount'),
            'total_recoveries' => $settledClaims->sum('recovery_amount'),
            'total_deductibles' => $settledClaims->sum('deductible_amount'),
            'net_government_cost' => $settledClaims->sum('net_cost_to_government'),
            'average_settlement' => $settledClaims->avg('settlement_amount') ?? 0,
        ];
    }

    protected function generatePerformanceMetrics(Collection $claims): array
    {
        $submittedClaims = $claims->whereNotNull('submitted_at');
        $settledClaims = $claims->where('status', InsuranceClaim::STATUS_SETTLED);
        
        return [
            'settlement_rate' => $submittedClaims->count() > 0 ? 
                ($settledClaims->count() / $submittedClaims->count()) * 100 : 0,
            'average_processing_days' => $this->calculateAverageProcessingTime($settledClaims),
            'claims_requiring_legal_review' => $claims->where('legal_review_required', true)->count(),
            'overdue_claims' => $claims->filter(function ($claim) {
                return $claim->submitted_at && 
                       $claim->submitted_at->diffInDays(now()) > 30 &&
                       !in_array($claim->status, [InsuranceClaim::STATUS_SETTLED, InsuranceClaim::STATUS_CLOSED]);
            })->count(),
        ];
    }

    protected function calculateAverageProcessingTime(Collection $claims): int
    {
        $settledClaims = $claims->filter(function ($claim) {
            return $claim->submitted_at && $claim->settlement_date;
        });

        if ($settledClaims->isEmpty()) {
            return 0;
        }

        $totalDays = $settledClaims->sum(function ($claim) {
            return $claim->submitted_at->diffInDays($claim->settlement_date);
        });

        return round($totalDays / $settledClaims->count());
    }

    protected function escalateToManagement(InsuranceClaim $claim): void
    {
        $managers = User::role('System Admin')->get();
        
        foreach ($managers as $manager) {
            // Send escalation notification
            Log::info("Claim escalated to management", [
                'claim_number' => $claim->claim_number,
                'manager' => $manager->name,
                'days_overdue' => $claim->submitted_at->diffInDays(now()),
            ]);
        }
    }

    protected function sendOverdueNotification(InsuranceClaim $claim, string $level): void
    {
        $recipient = $level === 'supervisor' ? 
            $claim->assignedTo?->supervisor : 
            $claim->assignedTo;

        if ($recipient) {
            Log::info("Overdue notification sent", [
                'claim_number' => $claim->claim_number,
                'recipient' => $recipient->name,
                'level' => $level,
            ]);
        }
    }

    protected function generateClosureReport(InsuranceClaim $claim): void
    {
        // Generate detailed closure report
        Log::info("Claim closure report generated", [
            'claim_number' => $claim->claim_number,
            'final_settlement' => $claim->settlement_amount,
            'processing_time' => $claim->submitted_at ? 
                $claim->submitted_at->diffInDays($claim->closed_at) : null,
        ]);
    }

    protected function updateProviderMetrics(InsuranceClaim $claim): void
    {
        if ($claim->insuranceProvider) {
            // Update provider performance metrics
            $provider = $claim->insuranceProvider;
            $provider->updatePerformanceMetrics();
        }
    }
}