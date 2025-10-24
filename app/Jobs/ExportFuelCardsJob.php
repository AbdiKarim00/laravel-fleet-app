<?php

namespace App\Jobs;

use App\Exports\FuelCardsExport;
use App\Notifications\ExportReadyNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ExportFuelCardsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected \App\Models\User $user,
        protected array $filters = [],
        protected string $format = 'csv'
    ) {}

    public function handle(): void
    {
        $timestamp = now()->format('Ymd_His');
        $filenameBase = "fuel_cards_export_{$timestamp}";

        if ($this->format === 'xlsx') {
            $path = "exports/{$filenameBase}.xlsx";
            Excel::store(new FuelCardsExport($this->filters), $path, 'public', \Maatwebsite\Excel\Excel::XLSX);
        } else {
            // CSV via Excel as well for consistency
            $path = "exports/{$filenameBase}.csv";
            Excel::store(new FuelCardsExport($this->filters), $path, 'public', \Maatwebsite\Excel\Excel::CSV);
        }

        $fullUrl = Storage::disk('public')->url($path);

        // Notify user
        $this->user->notify(new ExportReadyNotification('Fuel Cards', $fullUrl, $path));
    }
}
