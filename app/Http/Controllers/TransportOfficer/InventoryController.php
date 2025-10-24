<?php

namespace App\Http\Controllers\TransportOfficer;

use App\Http\Controllers\Controller;
use App\Models\PartInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    /**
     * Display inventory overview
     */
    public function index(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $parts = PartInventory::active()
            ->with([])
            ->orderBy('part_name')
            ->get()
            ->map(function ($part) {
                return [
                    'id' => $part->id,
                    'part_name' => $part->part_name,
                    'part_number' => $part->part_number,
                    'category' => $part->category,
                    'stock_quantity' => $part->stock_quantity,
                    'minimum_stock_level' => $part->minimum_stock_level,
                    'unit_cost' => $part->unit_cost,
                    'supplier' => $part->supplier,
                    'stock_status' => $part->getStockStatus(),
                    'last_restocked_at' => $part->last_restocked_at?->toISOString(),
                ];
            });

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

        return Inertia::render('TransportOfficer/Inventory/Index', [
            'parts' => $parts,
            'stats' => $stats,
            'categories' => PartInventory::CATEGORIES,
        ]);
    }

    /**
     * Show form for adding new part
     */
    public function create(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        return Inertia::render('TransportOfficer/Inventory/Create', [
            'categories' => PartInventory::CATEGORIES,
        ]);
    }

    /**
     * Store new part
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $validated = $request->validate([
            'part_name' => 'required|string|max:255',
            'part_number' => 'nullable|string|max:100|unique:parts_inventory,part_number',
            'category' => 'required|string|in:' . implode(',', array_keys(PartInventory::CATEGORIES)),
            'description' => 'nullable|string',
            'unit_cost' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'minimum_stock_level' => 'required|integer|min:0',
            'maximum_stock_level' => 'required|integer|min:0',
            'supplier' => 'nullable|string|max:255',
            'supplier_part_number' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:255',
            'warranty_period' => 'nullable|string|max:50',
        ]);

        try {
            $part = PartInventory::create([
                ...$validated,
                'created_by' => $user->id,
                'updated_by' => $user->id,
                'is_active' => true,
                'last_restocked_at' => now(),
            ]);

            return redirect()->route('transport.inventory.index')
                ->with('success', 'Part added successfully');

        } catch (\Exception $e) {
            \Log::error('Error creating inventory part: ' . $e->getMessage());
            
            return back()
                ->withErrors(['error' => 'Error adding part. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Show stock alerts
     */
    public function alerts(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        $lowStockParts = PartInventory::active()
            ->lowStock()
            ->orderBy('stock_quantity')
            ->get()
            ->map(function ($part) {
                return [
                    'id' => $part->id,
                    'part_name' => $part->part_name,
                    'part_number' => $part->part_number,
                    'category' => $part->category,
                    'stock_quantity' => $part->stock_quantity,
                    'minimum_stock_level' => $part->minimum_stock_level,
                    'reorder_quantity' => $part->getReorderQuantity(),
                    'supplier' => $part->supplier,
                    'unit_cost' => $part->unit_cost,
                    'estimated_reorder_cost' => $part->getReorderQuantity() * $part->unit_cost,
                ];
            });

        $outOfStockParts = PartInventory::active()
            ->outOfStock()
            ->orderBy('part_name')
            ->get()
            ->map(function ($part) {
                return [
                    'id' => $part->id,
                    'part_name' => $part->part_name,
                    'part_number' => $part->part_number,
                    'category' => $part->category,
                    'minimum_stock_level' => $part->minimum_stock_level,
                    'supplier' => $part->supplier,
                    'unit_cost' => $part->unit_cost,
                    'estimated_reorder_cost' => $part->minimum_stock_level * $part->unit_cost,
                ];
            });

        return Inertia::render('TransportOfficer/Inventory/Alerts', [
            'lowStockParts' => $lowStockParts,
            'outOfStockParts' => $outOfStockParts,
            'categories' => PartInventory::CATEGORIES,
        ]);
    }

    /**
     * Show inventory reports
     */
    public function reports(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->isTransportOfficer()) {
            abort(403, 'Access denied. Transport officer access required.');
        }

        // Get usage analytics for the last 30 days
        $usageData = \DB::table('maintenance_parts')
            ->join('maintenances', 'maintenance_parts.maintenance_id', '=', 'maintenances.id')
            ->join('parts_inventory', 'maintenance_parts.inventory_part_id', '=', 'parts_inventory.id')
            ->where('maintenances.created_at', '>=', now()->subDays(30))
            ->select(
                'parts_inventory.part_name',
                'parts_inventory.category',
                \DB::raw('SUM(maintenance_parts.quantity) as total_used'),
                \DB::raw('SUM(maintenance_parts.total_cost) as total_cost')
            )
            ->groupBy('parts_inventory.id', 'parts_inventory.part_name', 'parts_inventory.category')
            ->orderByDesc('total_used')
            ->limit(20)
            ->get();

        // Category performance
        $categoryPerformance = \DB::table('parts_inventory')
            ->select(
                'category',
                \DB::raw('COUNT(*) as total_parts'),
                \DB::raw('SUM(stock_quantity) as total_stock'),
                \DB::raw('SUM(stock_quantity * unit_cost) as total_value'),
                \DB::raw('COUNT(CASE WHEN stock_quantity <= minimum_stock_level THEN 1 END) as low_stock_count')
            )
            ->where('is_active', true)
            ->groupBy('category')
            ->get();

        return Inertia::render('TransportOfficer/Inventory/Reports', [
            'usageData' => $usageData,
            'categoryPerformance' => $categoryPerformance,
            'categories' => PartInventory::CATEGORIES,
        ]);
    }
}