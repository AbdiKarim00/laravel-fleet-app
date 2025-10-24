<?php

namespace App\Exports;

use App\Models\FuelCard;
use Illuminate\Contracts\Support\Responsable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class FuelCardsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private array $filters = []) {}

    public function collection()
    {
        $request = (object) $this->filters;

        $query = FuelCard::with(['assignedTo', 'creator'])
            ->withCount('transactions')
            ->when(($request->status ?? null), fn($q) => $q->where('status', $request->status))
            ->when(($request->card_type ?? null), fn($q) => $q->where('card_type', $request->card_type))
            ->when(($request->provider ?? null), fn($q) => $q->where('provider', $request->provider))
            ->when(($request->search ?? null), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('card_number', 'like', $term)
                        ->orWhere('provider', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            });

        $allowedSorts = [
            'card_number', 'provider', 'status', 'card_type', 'monthly_limit', 'expiry_date', 'created_at'
        ];
        $sort = in_array($request->sort ?? '', $allowedSorts, true) ? ($request->sort ?? 'created_at') : 'created_at';
        $direction = strtolower($request->direction ?? '') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $direction)->get();
    }

    public function headings(): array
    {
        return [
            'Card Number', 'Provider', 'Type', 'Status', 'Monthly Limit', 'Current Balance',
            'Issue Date', 'Expiry Date', 'Assigned Type', 'Assigned Name/ID', 'Creator', 'Transactions', 'Created At'
        ];
    }

    public function map($c): array
    {
        $assignedName = '';
        if ($c->assigned_to_type === 'vehicle' && $c->assignedTo) {
            $assignedName = method_exists($c->assignedTo, 'registration_number') ? $c->assignedTo->registration_number : $c->assigned_to_id;
        } elseif ($c->assigned_to_type === 'driver' && $c->assignedTo) {
            $assignedName = method_exists($c->assignedTo, 'name') ? $c->assignedTo->name : $c->assigned_to_id;
        } else {
            $assignedName = $c->assigned_to_id;
        }

        return [
            $c->card_number,
            $c->provider,
            $c->card_type,
            $c->status,
            $c->monthly_limit,
            $c->current_balance,
            optional($c->issue_date)->format('Y-m-d'),
            optional($c->expiry_date)->format('Y-m-d'),
            $c->assigned_to_type,
            $assignedName,
            optional($c->creator)->name,
            $c->transactions_count,
            optional($c->created_at)->toDateTimeString(),
        ];
    }
}
