<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\UserProvisioningService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RevokeEmergencyAccess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected User $user;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Execute the job.
     */
    public function handle(UserProvisioningService $provisioningService): void
    {
        try {
            // Check if user still has emergency access
            if ($this->user->emergency_access_granted_at) {
                $provisioningService->revokeEmergencyAccess($this->user);
                
                Log::info('Emergency access automatically revoked', [
                    'user_id' => $this->user->id,
                    'user_name' => $this->user->name,
                    'revoked_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to revoke emergency access', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);
            
            // Re-throw to trigger job retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Emergency access revocation job failed', [
            'user_id' => $this->user->id,
            'error' => $exception->getMessage(),
        ]);
    }
}