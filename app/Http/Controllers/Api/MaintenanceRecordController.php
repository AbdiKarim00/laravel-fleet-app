<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MaintenanceRecordResource;
use App\Models\MaintenanceRecord;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MaintenanceRecordController extends Controller
{
    /**
     * Display a listing of maintenance records.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'status' => 'nullable|in:PENDING,IN_PROGRESS,COMPLETED,CANCELLED',
            'priority' => 'nullable|in:LOW,MEDIUM,HIGH,CRITICAL',
            'type' => 'nullable|in:ROUTINE,REPAIR,INSPECTION,ACCIDENT,OTHER',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100',
            'sort_by' => 'nullable|in:scheduled_date,due_date,created_at,updated_at,completed_at',
            'sort_order' => 'nullable|in:asc,desc',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $query = MaintenanceRecord::query()->with(['vehicle', 'assignedMechanic', 'approver']);

        // Apply filters
        if ($request->has('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->has('type')) {
            $query->where('maintenance_type', $request->type);
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('scheduled_date', [
                $request->start_date,
                $request->end_date
            ]);
        }

        // Apply sorting
        $sortField = $request->input('sort_by', 'scheduled_date');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        // Paginate results
        $perPage = $request->input('per_page', 15);
        $records = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => MaintenanceRecordResource::collection($records),
            'pagination' => [
                'total' => $records->total(),
                'per_page' => $records->perPage(),
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'from' => $records->firstItem(),
                'to' => $records->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created maintenance record in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vehicle_id' => 'required|exists:vehicles,id',
            'maintenance_type' => 'required|in:ROUTINE,REPAIR,INSPECTION,ACCIDENT,OTHER',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'scheduled_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:scheduled_date',
            'assigned_mechanic_id' => 'nullable|exists:users,id',
            'priority' => 'required|in:LOW,MEDIUM,HIGH,CRITICAL',
            'estimated_cost' => 'nullable|numeric|min:0',
            'estimated_duration' => 'nullable|integer|min:1', // in minutes
            'requires_approval' => 'boolean',
            'parts' => 'nullable|array',
            'parts.*.name' => 'required_with:parts|string|max:255',
            'parts.*.part_number' => 'nullable|string|max:100',
            'parts.*.quantity' => 'required_with:parts|integer|min:1',
            'parts.*.unit_price' => 'required_with:parts|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->except('parts');
            $data['status'] = 'PENDING';
            $data['created_by'] = auth()->id();

            // Create the maintenance record
            $maintenanceRecord = MaintenanceRecord::create($data);

            // Attach parts if provided
            if ($request->has('parts')) {
                $parts = collect($request->parts)->mapWithKeys(function ($part) {
                    return [
                        $part['name'] => [
                            'part_number' => $part['part_number'] ?? null,
                            'quantity' => $part['quantity'],
                            'unit_price' => $part['unit_price'],
                            'total_price' => $part['quantity'] * $part['unit_price']
                        ]
                    ];
                })->toArray();

                $maintenanceRecord->parts()->sync($parts);
            }

            // Update vehicle's next service date if this is a routine maintenance
            if ($maintenanceRecord->maintenance_type === 'ROUTINE') {
                $vehicle = Vehicle::find($request->vehicle_id);
                if ($vehicle) {
                    $vehicle->last_service_date = now();
                    $vehicle->save();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Maintenance record created successfully',
                'data' => new MaintenanceRecordResource($maintenanceRecord->load(['vehicle', 'assignedMechanic']))
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create maintenance record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified maintenance record.
     *
     * @param  \App\Models\MaintenanceRecord  $maintenanceRecord
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(MaintenanceRecord $maintenanceRecord)
    {
        $maintenanceRecord->load([
            'vehicle',
            'assignedMechanic',
            'approver',
            'parts',
            'childRecords',
            'parentRecord'
        ]);

        return response()->json([
            'success' => true,
            'data' => new MaintenanceRecordResource($maintenanceRecord)
        ]);
    }

    /**
     * Update the specified maintenance record in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\MaintenanceRecord  $maintenanceRecord
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, MaintenanceRecord $maintenanceRecord)
    {
        $validator = Validator::make($request->all(), [
            'maintenance_type' => 'sometimes|required|in:ROUTINE,REPAIR,INSPECTION,ACCIDENT,OTHER',
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'scheduled_date' => 'sometimes|required|date',
            'due_date' => 'nullable|date|after_or_equal:scheduled_date',
            'assigned_mechanic_id' => 'nullable|exists:users,id',
            'status' => 'sometimes|required|in:PENDING,IN_PROGRESS,COMPLETED,CANCELLED',
            'priority' => 'sometimes|required|in:LOW,MEDIUM,HIGH,CRITICAL',
            'estimated_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'estimated_duration' => 'nullable|integer|min:1',
            'completed_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'parts' => 'nullable|array',
            'parts.*.name' => 'required_with:parts|string|max:255',
            'parts.*.part_number' => 'nullable|string|max:100',
            'parts.*.quantity' => 'required_with:parts|integer|min:1',
            'parts.*.unit_price' => 'required_with:parts|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->except('parts');
            
            // If status is being updated to COMPLETED, set completed_at if not provided
            if ($request->has('status') && $request->status === 'COMPLETED' && !$request->has('completed_at')) {
                $data['completed_at'] = now();
            }

            // Update the maintenance record
            $maintenanceRecord->update($data);

            // Update parts if provided
            if ($request->has('parts')) {
                $parts = collect($request->parts)->mapWithKeys(function ($part) {
                    return [
                        $part['name'] => [
                            'part_number' => $part['part_number'] ?? null,
                            'quantity' => $part['quantity'],
                            'unit_price' => $part['unit_price'],
                            'total_price' => $part['quantity'] * $part['unit_price']
                        ]
                    ];
                })->toArray();

                $maintenanceRecord->parts()->sync($parts);
            }

            // If this is a completed routine maintenance, update vehicle's last service date
            if ($maintenanceRecord->wasChanged('status') && 
                $maintenanceRecord->status === 'COMPLETED' && 
                $maintenanceRecord->maintenance_type === 'ROUTINE') {
                $vehicle = $maintenanceRecord->vehicle;
                if ($vehicle) {
                    $vehicle->last_service_date = $maintenanceRecord->completed_at ?? now();
                    $vehicle->save();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Maintenance record updated successfully',
                'data' => new MaintenanceRecordResource($maintenanceRecord->fresh()->load(['vehicle', 'assignedMechanic', 'parts']))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update maintenance record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified maintenance record from storage.
     *
     * @param  \App\Models\MaintenanceRecord  $maintenanceRecord
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(MaintenanceRecord $maintenanceRecord)
    {
        try {
            // Check if there are any related records that would prevent deletion
            if ($maintenanceRecord->childRecords()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete maintenance record with related child records.'
                ], 422);
            }

            $maintenanceRecord->delete();

            return response()->json([
                'success' => true,
                'message' => 'Maintenance record deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete maintenance record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the status of a maintenance record.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\MaintenanceRecord  $maintenanceRecord
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStatus(Request $request, MaintenanceRecord $maintenanceRecord)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:PENDING,IN_PROGRESS,COMPLETED,CANCELLED',
            'notes' => 'nullable|string',
            'actual_cost' => 'required_if:status,COMPLETED|numeric|min:0',
            'completed_at' => 'required_if:status,COMPLETED|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = [
                'status' => $request->status,
                'notes' => $request->notes,
            ];

            if ($request->has('actual_cost')) {
                $data['actual_cost'] = $request->actual_cost;
            }

            if ($request->status === 'COMPLETED' && $request->has('completed_at')) {
                $data['completed_at'] = $request->completed_at;
            } elseif ($request->status === 'COMPLETED' && !$maintenanceRecord->completed_at) {
                $data['completed_at'] = now();
            }

            $maintenanceRecord->update($data);

            // If this is a completed routine maintenance, update vehicle's last service date
            if ($request->status === 'COMPLETED' && $maintenanceRecord->maintenance_type === 'ROUTINE') {
                $vehicle = $maintenanceRecord->vehicle;
                if ($vehicle) {
                    $vehicle->last_service_date = $maintenanceRecord->completed_at;
                    $vehicle->save();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Maintenance record status updated successfully',
                'data' => new MaintenanceRecordResource($maintenanceRecord->fresh()->load(['vehicle', 'assignedMechanic']))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update maintenance record status',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
