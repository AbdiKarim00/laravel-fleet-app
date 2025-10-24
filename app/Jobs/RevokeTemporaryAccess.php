<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\AccessRequest;
use App\Services\UserProvisioningService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RevokeTemporaryAccess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected User $user;
    protected AccessRequest $accessRequest;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user, AccessRequest $accessRequest)
    {
        $this->user = $user;
        $this->accessRequest = $accessRequest;
    }

    /**
     * Execute the job.
     */
    public function handle(UserProvisioningService $provisioningService): void
    {
        try {
            // Check if the access request is still active and temporary
            if ($this->accessRequest->is_temporary && 
                $this->accessRequest->status === AccessRequest::STATUS_APPROVED) {
                
                // Restore original role if it was stored
                if ($this->user->original_role_id) {
                    $this->user->update([
                        'role_id' => $this->user->original_role_id,
                        'original_role_id' => null,
                    ]);
                }

                // Update access request status
                $this->accessRequest->update([
                    'status' => AccessRequest::STATUS_EXPIRED,
                ]);

                Log::info('Temporary access automatically revoked', [
                    'user_id' => $this->user->id,
                    'user_name' => $this->user->name,
                    'access_request_id' => $this->accessRequest->id,
                    'revoked_at' => now(),
                ]);

                // Notify user of access expiration
                // Mail::to($this->user->email)->send(new \App\Mail\TemporaryAccessExpired($this->user, $this->accessRequest));
            }
        } catch (\Exception $e) {
            Log::error('Failed to revoke temporary access', [
                'user_id' => $this->user->id,
                'access_request_id' => $this->accessRequest->id,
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
        Log::error('Temporary access revocation job failed', [
            'user_id' => $this->user->id,
            'access_request_id' => $this->accessRequest->id,
            'error' => $exception->getMessage(),
        ]);
    }
}