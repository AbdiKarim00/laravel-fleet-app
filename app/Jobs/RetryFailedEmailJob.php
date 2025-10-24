<?php

namespace App\Jobs;

use App\Services\EmailRetryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RetryFailedEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $failureId;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(string $failureId)
    {
        $this->failureId = $failureId;
    }

    /**
     * Execute the job.
     */
    public function handle(EmailRetryService $retryService): void
    {
        Log::info('Processing email retry job', [
            'failure_id' => $this->failureId
        ]);

        $result = $retryService->retryFailedEmail($this->failureId);

        if ($result['success']) {
            Log::info('Email retry job completed successfully', [
                'failure_id' => $this->failureId
            ]);
        } else {
            Log::warning('Email retry job failed', [
                'failure_id' => $this->failureId,
                'message' => $result['message']
            ]);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Email retry job failed permanently', [
            'failure_id' => $this->failureId,
            'error' => $exception->getMessage()
        ]);
    }
}