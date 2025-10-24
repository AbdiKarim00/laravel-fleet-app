<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'description',
        'category',
        'parameters',
        'default_values',
        'template_content',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'parameters' => 'array',
        'default_values' => 'array',
        'is_active' => 'boolean',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getParameterOptionsAttribute(): array
    {
        return [
            'period' => [
                'type' => 'select',
                'label' => 'Time Period',
                'options' => [
                    '7d' => 'Last 7 days',
                    '30d' => 'Last 30 days',
                    '3m' => 'Last 3 months',
                    '6m' => 'Last 6 months',
                    '12m' => 'Last 12 months',
                    '1y' => 'Last year',
                ],
                'default' => '30d',
            ],
            'vehicle_types' => [
                'type' => 'multiselect',
                'label' => 'Vehicle Types',
                'options' => $this->getVehicleTypeOptions(),
                'default' => [],
            ],
            'departments' => [
                'type' => 'multiselect',
                'label' => 'Departments',
                'options' => $this->getDepartmentOptions(),
                'default' => [],
            ],
            'pools' => [
                'type' => 'multiselect',
                'label' => 'Vehicle Pools',
                'options' => $this->getPoolOptions(),
                'default' => [],
            ],
        ];
    }

    private function getVehicleTypeOptions(): array
    {
        return \App\Models\Vehicle::distinct('vehicle_type')
            ->pluck('vehicle_type', 'vehicle_type')
            ->toArray();
    }

    private function getDepartmentOptions(): array
    {
        return \App\Models\Driver::distinct('department')
            ->whereNotNull('department')
            ->pluck('department', 'department')
            ->toArray();
    }

    private function getPoolOptions(): array
    {
        return \App\Models\Pool::pluck('name', 'id')->toArray();
    }
}
