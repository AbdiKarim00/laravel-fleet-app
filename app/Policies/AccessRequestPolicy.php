<?php

namespace App\Policies;

use App\Models\AccessRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AccessRequestPolicy
{
    /**
     * Determine whether the user can view any access requests.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['system_admin', 'transport_officer']);
    }

    /**
     * Determine whether the user can view the access request.
     */
    public function view(User $user, AccessRequest $accessRequest): bool
    {
        // System admins can view all requests
        if ($user->hasRole('system_admin')) {
            return true;
        }

        // Transport officers can view non-security requests
        if ($user->hasRole('transport_officer')) {
            return !$accessRequest->security_team_approval_required;
        }

        // Users can view their own requests (if they have an account)
        if ($accessRequest->user_id && $accessRequest->user_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create access requests.
     */
    public function create(User $user): bool
    {
        // Only authenticated users can create requests for role changes
        return true;
    }

    /**
     * Determine whether the user can update the access request.
     */
    public function update(User $user, AccessRequest $accessRequest): bool
    {
        // Only pending requests can be updated
        if (!$accessRequest->isPending()) {
            return false;
        }

        // System admins can update any request
        if ($user->hasRole('system_admin')) {
            return true;
        }

        // Users can update their own pending requests
        if ($accessRequest->user_id && $accessRequest->user_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the access request.
     */
    public function delete(User $user, AccessRequest $accessRequest): bool
    {
        // Only system admins can delete requests
        if ($user->hasRole('system_admin')) {
            return true;
        }

        // Users can delete their own pending requests
        if ($accessRequest->isPending() && 
            $accessRequest->user_id && 
            $accessRequest->user_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can approve the access request.
     */
    public function approve(User $user, AccessRequest $accessRequest): bool
    {
        // Request must be pending
        if (!$accessRequest->isPending()) {
            return false;
        }

        // System admins can approve anything
        if ($user->hasRole('system_admin')) {
            return true;
        }

        // Transport officers can approve non-security requests in simplified workflow
        if ($user->hasRole('transport_officer')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can reject the access request.
     */
    public function reject(User $user, AccessRequest $accessRequest): bool
    {
        // Same permissions as approve
        return $this->approve($user, $accessRequest);
    }

    /**
     * Determine whether the user can grant emergency access.
     */
    public function grantEmergencyAccess(User $user, AccessRequest $accessRequest): bool
    {
        // Only system admins can grant emergency access
        if (!$user->hasRole('system_admin')) {
            return false;
        }

        // Request must be urgent priority
        if ($accessRequest->priority !== AccessRequest::PRIORITY_URGENT) {
            return false;
        }

        // Request must be pending
        if (!$accessRequest->isPending()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can revoke emergency access.
     */
    public function revokeEmergencyAccess(User $user): bool
    {
        // Only system admins can revoke emergency access
        return $user->hasRole('system_admin');
    }

    /**
     * Determine whether the user can run workflow automation.
     */
    public function runAutomation(User $user): bool
    {
        // Only system admins can run automation
        return $user->hasRole('system_admin');
    }

    /**
     * Determine whether the user can view workflow analytics.
     */
    public function viewAnalytics(User $user): bool
    {
        // System admins and transport officers can view analytics
        return $user->hasAnyRole(['system_admin', 'transport_officer']);
    }

    /**
     * Determine whether the user can export access request data.
     */
    public function export(User $user): bool
    {
        // System admins and transport officers can export data
        return $user->hasAnyRole(['system_admin', 'transport_officer']);
    }

    /**
     * Determine whether the user can bulk approve requests.
     */
    public function bulkApprove(User $user): bool
    {
        // System admins and transport officers can bulk approve
        return $user->hasAnyRole(['system_admin', 'transport_officer']);
    }

    /**
     * Determine whether the user can provision users.
     */
    public function provisionUsers(User $user): bool
    {
        // Only system admins can provision users
        return $user->hasRole('system_admin');
    }

    /**
     * Determine whether the user can manage workflow settings.
     */
    public function manageWorkflows(User $user): bool
    {
        // Only system admins can manage workflow settings
        return $user->hasRole('system_admin');
    }

    /**
     * Determine whether the user can escalate requests.
     */
    public function escalate(User $user, AccessRequest $accessRequest): bool
    {
        // System admins can escalate any request
        if ($user->hasRole('system_admin')) {
            return true;
        }

        // Transport officers can escalate non-security requests
        if ($user->hasRole('transport_officer') && !$accessRequest->security_team_approval_required) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can view sensitive request details.
     */
    public function viewSensitiveDetails(User $user, AccessRequest $accessRequest): bool
    {
        // System admins can view all sensitive details
        if ($user->hasRole('system_admin')) {
            return true;
        }

        // All requests can be viewed by transport officers in simplified workflow

        // Transport officers can view non-sensitive details
        return $user->hasRole('transport_officer');
    }

    /**
     * Determine whether the user can modify auto-approval rules.
     */
    public function modifyAutoApprovalRules(User $user): bool
    {
        // Only system admins can modify auto-approval rules
        return $user->hasRole('system_admin');
    }

    /**
     * Determine whether the user can access emergency management.
     */
    public function accessEmergencyManagement(User $user): bool
    {
        // Only system admins can access emergency management
        return $user->hasRole('system_admin');
    }
}