<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DriverSearchController extends Controller
{
    /**
     * Search for drivers with autocomplete functionality
     * Optimized for large datasets (500+ drivers)
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2|max:100',
            'limit' => 'integer|min:1|max:50'
        ]);

        $query = $request->get('q');
        $limit = $request->get('limit', 20);

        try {
            $drivers = Driver::query()
                ->where('is_active', true)
                ->where(function ($q) use ($query) {
                    $q->where('name', 'ILIKE', "%{$query}%")
                      ->orWhere('personal_number', 'ILIKE', "%{$query}%")
                      ->orWhere('license_number', 'ILIKE', "%{$query}%")
                      ->orWhere('department', 'ILIKE', "%{$query}%");
                })
                // Prioritize exact matches and active drivers
                ->orderByRaw("
                    CASE 
                        WHEN name ILIKE ? THEN 1
                        WHEN personal_number ILIKE ? THEN 2
                        WHEN name ILIKE ? THEN 3
                        ELSE 4
                    END, name ASC
                ", [
                    $query,
                    $query,
                    "{$query}%"
                ])
                ->limit($limit)
                ->select([
                    'id',
                    'name',
                    'personal_number',
                    'license_number',
                    'status',
                    'department',
                    'phone'
                ])
                ->get();

            return response()->json([
                'success' => true,
                'drivers' => $drivers,
                'total' => $drivers->count(),
                'query' => $query
            ]);

        } catch (\Exception $e) {
            \Log::error('Driver search failed', [
                'query' => $query,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Search failed. Please try again.',
                'drivers' => [],
                'total' => 0
            ], 500);
        }
    }

    /**
     * Get driver details by ID
     */
    public function show(Driver $driver): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'driver' => $driver->only([
                    'id',
                    'name',
                    'personal_number',
                    'license_number',
                    'status',
                    'department',
                    'phone',
                    'email'
                ])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Driver not found.'
            ], 404);
        }
    }

    /**
     * Check if driver is available for assignment
     */
    public function checkAvailability(Driver $driver): JsonResponse
    {
        try {
            $hasActiveAssignment = $driver->assignments()
                ->where('status', 'active')
                ->exists();

            return response()->json([
                'success' => true,
                'available' => !$hasActiveAssignment && $driver->is_active,
                'driver' => $driver->only(['id', 'name', 'personal_number']),
                'reason' => $hasActiveAssignment ? 'Driver has an active assignment' : 
                           (!$driver->is_active ? 'Driver is not active' : null)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Could not check driver availability.'
            ], 500);
        }
    }
}