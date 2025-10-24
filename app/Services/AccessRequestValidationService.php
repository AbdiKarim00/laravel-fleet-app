<?php

namespace App\Services;

use App\Models\AccessRequest;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AccessRequestValidationService
{
    /**
     * Validate a new access request
     */
    public function validateNewRequest(array $data): array
    {
        $validator = Validator::make($data, [
            // Personal information
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|unique:access_requests,email',
            'phone' => 'nullable|string|max:20',
            'personal_number' => 'required|string|unique:users,personal_number|unique:access_requests,personal_number',
            
            // Employment information
            'job_group' => 'required|string|max:100',
            'position' => 'required|string|max:100',
            'department' => 'required|string|max:100',
            
            // Request details
            'requested_role' => 'required|string|exists:roles,name',
            'request_type' => ['required', Rule::in([
                AccessRequest::TYPE_ROLE_CHANGE,
                AccessRequest::TYPE_PERMISSION_GRANT,
                AccessRequest::TYPE_TEMPORARY_ACCESS,
                AccessRequest::TYPE_SYSTEM_ACCESS,
                AccessRequest::TYPE_RESOURCE_ACCESS,
            ])],
            'priority' => ['required', Rule::in([
                AccessRequest::PRIORITY_LOW,
                AccessRequest::PRIORITY_MEDIUM,
                AccessRequest::PRIORITY_HIGH,
                AccessRequest::PRIORITY_URGENT,
            ])],
            
            // Justification
            'reason' => 'required|string|min:20|max:1000',
            'business_justification' => 'nullable|string|max:1000',
            'technical_requirements' => 'nullable|string|max:1000',
            
            // Temporal access
            'requested_start_date' => 'nullable|date|after_or_equal:today',
            'requested_end_date' => 'nullable|date|after:requested_start_date',
            'is_temporary' => 'boolean',
            
            // Simplified - no complex security requirements
            
            // Permissions and resources
            'requested_permissions' => 'nullable|array',
            'requested_resources' => 'nullable|array',
            'access_scope' => 'nullable|array',
        ]);

        // Add custom validation rules
        $validator->after(function ($validator) use ($data) {
            $this->validateBusinessRules($validator, $data);
        });

        return [
            'valid' => !$validator->fails(),
            'errors' => $validator->errors()->toArray(),
            'validated_data' => $validator->valid(),
        ];
    }

    /**
     * Validate an existing user access change request
     */
    public function validateUserChangeRequest(array $data, User $user): array
    {
        $validator = Validator::make($data, [
            'request_type' => ['required', Rule::in([
                AccessRequest::TYPE_ROLE_CHANGE,
                AccessRequest::TYPE_PERMISSION_GRANT,
                AccessRequest::TYPE_TEMPORARY_ACCESS,
                AccessRequest::TYPE_SYSTEM_ACCESS,
                AccessRequest::TYPE_RESOURCE_ACCESS,
            ])],
            'requested_role' => 'nullable|string|exists:roles,name',
            'priority' => ['required', Rule::in([
                AccessRequest::PRIORITY_LOW,
                AccessRequest::PRIORITY_MEDIUM,
                AccessRequest::PRIORITY_HIGH,
                AccessRequest::PRIORITY_URGENT,
            ])],
            'reason' => 'required|string|min:20|max:1000',
            'business_justification' => 'required|string|min:20|max:1000',
            'requested_start_date' => 'nullable|date|after_or_equal:today',
            'requested_end_date' => 'nullable|date|after:requested_start_date',
            'is_temporary' => 'boolean',
            'requested_permissions' => 'nullable|array',
            'requested_resources' => 'nullable|array',
        ]);

        // Add custom validation for user changes
        $validator->after(function ($validator) use ($data, $user) {
            $this->validateUserChangeRules($validator, $data, $user);
        });

        return [
            'valid' => !$validator->fails(),
            'errors' => $validator->errors()->toArray(),
            'validated_data' => $validator->valid(),
        ];
    }

    /**
     * Check for conflicts with existing access requests
     */
    public function checkConflicts(array $data, ?User $user = null): array
    {
        $conflicts = [];

        // Check for duplicate pending requests
        if (isset($data['email'])) {
            $existingRequest = AccessRequest::where('email', $data['email'])
                ->where('status', AccessRequest::STATUS_PENDING)
                ->first();

            if ($existingRequest) {
                $conflicts[] = [
                    'type' => 'duplicate_request',
                    'message' => 'A pending access request already exists for this email address',
                    'existing_request_id' => $existingRequest->id,
                ];
            }
        }

        // Check for conflicting roles
        if ($user && isset($data['requested_role'])) {
            $currentRole = $user->role?->name;
            $requestedRole = $data['requested_role'];

            if ($this->areRolesConflicting($currentRole, $requestedRole)) {
                $conflicts[] = [
                    'type' => 'role_conflict',
                    'message' => "Requested role '{$requestedRole}' conflicts with current role '{$currentRole}'",
                    'current_role' => $currentRole,
                    'requested_role' => $requestedRole,
                ];
            }
        }

        // Check for overlapping temporary access
        if ($user && isset($data['is_temporary']) && $data['is_temporary']) {
            $overlappingAccess = AccessRequest::where('user_id', $user->id)
                ->where('is_temporary', true)
                ->where('status', AccessRequest::STATUS_APPROVED)
                ->where(function ($query) use ($data) {
                    if (isset($data['requested_start_date']) && isset($data['requested_end_date'])) {
                        $query->whereBetween('requested_start_date', [$data['requested_start_date'], $data['requested_end_date']])
                              ->orWhereBetween('requested_end_date', [$data['requested_start_date'], $data['requested_end_date']]);
                    }
                })
                ->first();

            if ($overlappingAccess) {
                $conflicts[] = [
                    'type' => 'overlapping_access',
                    'message' => 'User already has overlapping temporary access during the requested period',
                    'existing_request_id' => $overlappingAccess->id,
                ];
            }
        }

        return $conflicts;
    }

    /**
     * Validate security requirements
     */
    public function validateSecurityRequirements(array $data): array
    {
        $issues = [];

        // Simplified - no complex security clearance validation needed

        // Check if urgent requests have proper justification
        if (isset($data['priority']) && $data['priority'] === AccessRequest::PRIORITY_URGENT) {
            if (!isset($data['business_justification']) || strlen($data['business_justification']) < 50) {
                $issues[] = [
                    'type' => 'insufficient_urgent_justification',
                    'message' => 'Urgent requests require detailed business justification (minimum 50 characters)',
                ];
            }
        }

        // Check for external user requirements
        if (isset($data['email']) && $this->isExternalEmail($data['email'])) {
            if (!isset($data['business_justification']) || strlen($data['business_justification']) < 100) {
                $issues[] = [
                    'type' => 'external_user_justification',
                    'message' => 'External users require detailed business justification (minimum 100 characters)',
                ];
            }
        }

        return $issues;
    }

    /**
     * Validate temporal access requirements
     */
    public function validateTemporalAccess(array $data): array
    {
        $issues = [];

        if (isset($data['is_temporary']) && $data['is_temporary']) {
            // Temporary access must have end date
            if (!isset($data['requested_end_date'])) {
                $issues[] = [
                    'type' => 'missing_end_date',
                    'message' => 'Temporary access requests must specify an end date',
                ];
            }

            // Check maximum duration for temporary access
            if (isset($data['requested_start_date']) && isset($data['requested_end_date'])) {
                $startDate = new \DateTime($data['requested_start_date']);
                $endDate = new \DateTime($data['requested_end_date']);
                $duration = $startDate->diff($endDate)->days;

                $maxDuration = $this->getMaxTemporaryAccessDuration($data['requested_role'] ?? null);
                if ($duration > $maxDuration) {
                    $issues[] = [
                        'type' => 'excessive_duration',
                        'message' => "Temporary access duration ({$duration} days) exceeds maximum allowed ({$maxDuration} days)",
                        'requested_duration' => $duration,
                        'max_duration' => $maxDuration,
                    ];
                }
            }
        }

        return $issues;
    }

    /**
     * Get validation summary for a request
     */
    public function getValidationSummary(array $data, ?User $user = null): array
    {
        $validation = $user 
            ? $this->validateUserChangeRequest($data, $user)
            : $this->validateNewRequest($data);

        $conflicts = $this->checkConflicts($data, $user);
        $securityIssues = $this->validateSecurityRequirements($data);
        $temporalIssues = $this->validateTemporalAccess($data);

        $allIssues = array_merge(
            $conflicts,
            $securityIssues,
            $temporalIssues
        );

        return [
            'is_valid' => $validation['valid'] && empty($allIssues),
            'validation_errors' => $validation['errors'],
            'conflicts' => $conflicts,
            'security_issues' => $securityIssues,
            'temporal_issues' => $temporalIssues,
            'all_issues' => $allIssues,
            'validated_data' => $validation['validated_data'],
            'risk_level' => $this->calculateRiskLevel($data, $allIssues),
        ];
    }

    /**
     * Apply custom business rules validation
     */
    private function validateBusinessRules($validator, array $data): void
    {
        // Rule: System admin role requires urgent priority
        if (isset($data['requested_role']) && $data['requested_role'] === 'system_admin') {
            if (!isset($data['priority']) || $data['priority'] !== AccessRequest::PRIORITY_URGENT) {
                $validator->errors()->add('priority', 'System admin role requests must have urgent priority');
            }
        }

        // Rule: Temporary access must have end date
        if (isset($data['is_temporary']) && $data['is_temporary']) {
            if (!isset($data['requested_end_date'])) {
                $validator->errors()->add('requested_end_date', 'Temporary access requests must specify an end date');
            }
        }

        // Rule: External users must provide business justification
        if (isset($data['email']) && $this->isExternalEmail($data['email'])) {
            if (!isset($data['business_justification']) || strlen($data['business_justification']) < 50) {
                $validator->errors()->add('business_justification', 'External users must provide detailed business justification');
            }
        }
    }

    /**
     * Apply custom validation rules for user changes
     */
    private function validateUserChangeRules($validator, array $data, User $user): void
    {
        // Rule: Cannot downgrade from system admin without proper justification
        if ($user->role?->name === 'system_admin' && isset($data['requested_role'])) {
            if ($data['requested_role'] !== 'system_admin') {
                if (!isset($data['business_justification']) || strlen($data['business_justification']) < 100) {
                    $validator->errors()->add('business_justification', 'Downgrading from system admin requires detailed justification');
                }
            }
        }

        // Rule: Cannot request same role as current
        if (isset($data['requested_role']) && $data['requested_role'] === $user->role?->name) {
            $validator->errors()->add('requested_role', 'Cannot request the same role as currently assigned');
        }
    }

    /**
     * Check if roles are conflicting
     */
    private function areRolesConflicting(string $currentRole, string $requestedRole): bool
    {
        // Define conflicting role pairs
        $conflicts = [
            'driver' => ['transport_officer', 'system_admin'],
            'transport_officer' => ['driver'],
        ];

        return isset($conflicts[$currentRole]) && in_array($requestedRole, $conflicts[$currentRole]);
    }

    // Removed complex security clearance methods - simplified approval workflow

    /**
     * Check if email is external
     */
    private function isExternalEmail(string $email): bool
    {
        $internalDomains = ['company.com', 'internal.org']; // Configure your domains
        $domain = substr(strrchr($email, "@"), 1);
        return !in_array($domain, $internalDomains);
    }

    /**
     * Get maximum duration for temporary access
     */
    private function getMaxTemporaryAccessDuration(?string $role): int
    {
        return match($role) {
            'system_admin' => 7,  // 7 days max for admin
            'transport_officer' => 30, // 30 days max for officers
            default => 90, // 90 days max for regular roles
        };
    }

    /**
     * Calculate risk level based on request data and issues
     */
    private function calculateRiskLevel(array $data, array $issues): string
    {
        $riskScore = 0;

        // High risk factors
        if (isset($data['requested_role']) && $data['requested_role'] === 'system_admin') {
            $riskScore += 3;
        }

        if (isset($data['priority']) && $data['priority'] === AccessRequest::PRIORITY_URGENT) {
            $riskScore += 2;
        }

        if (isset($data['email']) && $this->isExternalEmail($data['email'])) {
            $riskScore += 2;
        }

        // Add risk for each issue
        $riskScore += count($issues);

        return match(true) {
            $riskScore >= 5 => 'high',
            $riskScore >= 3 => 'medium',
            default => 'low',
        };
    }
}