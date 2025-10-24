<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PartInventory;
use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PartsController extends Controller
{
    /**
     * Search parts inventory
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'search' => 'required|string|min:2',
            'maintenance_type' => 'sometimes|string',
            'limit' => 'sometimes|integer|min:1|max:50'
        ]);

        $search = $request->input('search');
        $maintenanceType = $request->input('maintenance_type');
        $limit = $request->input('limit', 10);

        $query = PartInventory::active()
            ->search($search)
            ->with([])
            ->select([
                'id',
                'part_name',
                'part_number',
                'category',
                'unit_cost',
                'stock_quantity',
                'minimum_stock_level',
                'supplier',
                'warranty_period'
            ]);

        // If maintenance type is provided, prioritize relevant parts
        if ($maintenanceType) {
            $relevantCategories = $this->getRelevantCategories($maintenanceType);
            if (!empty($relevantCategories)) {
                $query->orderByRaw("CASE WHEN category IN ('" . implode("','", $relevantCategories) . "') THEN 0 ELSE 1 END");
            }
        }

        $parts = $query
            ->orderBy('part_name')
            ->limit($limit)
            ->get()
            ->map(function ($part) {
                return [
                    'id' => $part->id,
                    'part_name' => $part->part_name,
                    'part_number' => $part->part_number,
                    'category' => $part->category,
                    'unit_cost' => $part->unit_cost,
                    'stock_quantity' => $part->stock_quantity,
                    'minimum_stock_level' => $part->minimum_stock_level,
                    'supplier' => $part->supplier,
                    'warranty_period' => $part->warranty_period,
                    'stock_status' => $part->getStockStatus(),
                ];
            });

        return response()->json([
            'parts' => $parts,
            'total' => $parts->count(),
            'search_term' => $search
        ]);
    }

    /**
     * Get inventory statistics
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total_parts' => PartInventory::active()->count(),
            'low_stock_count' => PartInventory::getLowStockCount(),
            'out_of_stock_count' => PartInventory::getOutOfStockCount(),
            'total_inventory_value' => PartInventory::getTotalInventoryValue(),
            'categories' => PartInventory::active()
                ->selectRaw('category, COUNT(*) as count, SUM(stock_quantity * unit_cost) as value')
                ->groupBy('category')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->category => [
                        'count' => $item->count,
                        'value' => $item->value
                    ]];
                })
        ];

        return response()->json($stats);
    }

    /**
     * Get parts usage analytics
     */
    public function analytics(Request $request): JsonResponse
    {
        $request->validate([
            'period' => 'sometimes|in:week,month,quarter,year',
            'maintenance_type' => 'sometimes|string'
        ]);

        $period = $request->input('period', 'month');
        $maintenanceType = $request->input('maintenance_type');

        // Calculate date range based on period
        $startDate = match($period) {
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            'quarter' => now()->subQuarter(),
            'year' => now()->subYear(),
            default => now()->subMonth()
        };

        $query = \DB::table('maintenance_parts')
            ->join('maintenances', 'maintenance_parts.maintenance_id', '=', 'maintenances.id')
            ->where('maintenances.created_at', '>=', $startDate);

        if ($maintenanceType) {
            $query->where('maintenances.maintenance_type', $maintenanceType);
        }

        // Most used parts
        $mostUsedParts = $query
            ->select('maintenance_parts.part_name', \DB::raw('SUM(maintenance_parts.quantity) as total_quantity'), \DB::raw('SUM(maintenance_parts.total_cost) as total_cost'))
            ->groupBy('maintenance_parts.part_name')
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        // Cost trends
        $costTrends = $query
            ->select(\DB::raw('DATE(maintenances.created_at) as date'), \DB::raw('SUM(maintenance_parts.total_cost) as daily_cost'))
            ->groupBy(\DB::raw('DATE(maintenances.created_at)'))
            ->orderBy('date')
            ->get();

        // Category breakdown
        $categoryBreakdown = $query
            ->join('parts_inventory', 'maintenance_parts.inventory_part_id', '=', 'parts_inventory.id')
            ->select('parts_inventory.category', \DB::raw('SUM(maintenance_parts.total_cost) as total_cost'), \DB::raw('COUNT(*) as usage_count'))
            ->groupBy('parts_inventory.category')
            ->get();

        return response()->json([
            'period' => $period,
            'start_date' => $startDate->toDateString(),
            'most_used_parts' => $mostUsedParts,
            'cost_trends' => $costTrends,
            'category_breakdown' => $categoryBreakdown,
            'total_cost' => $query->sum('maintenance_parts.total_cost'),
            'total_parts_used' => $query->sum('maintenance_parts.quantity')
        ]);
    }

    /**
     * Get relevant categories for maintenance type
     */
    private function getRelevantCategories(string $maintenanceType): array
    {
        return match($maintenanceType) {
            'oil_change' => ['engine', 'filters'],
            'tire_replacement' => ['tires'],
            'brake_service' => ['brakes'],
            'engine_repair' => ['engine', 'filters'],
            'transmission_service' => ['transmission', 'filters'],
            'electrical_repair' => ['electrical'],
            'air_conditioning' => ['hvac'],
            'suspension_repair' => ['suspension'],
            default => []
        };
    }
}