<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use App\Models\MaintenanceRecord;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

class VehicleController extends Controller
{
    /**
     * Display a listing of the vehicles.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = Vehicle::query();

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('make')) {
            $query->where('make', 'like', '%' . $request->make . '%');
        }

        if ($request->has('model')) {
            $query->where('model', 'like', '%' . $request->model . '%');
        }

        if ($request->has('registration_number')) {
            $query->where('registration_number', 'like', '%' . $request->registration_number . '%');
        }

        // Apply sorting
        $sortField = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        // Paginate results
        $perPage = $request->input('per_page', 15);
        $vehicles = $query->with(['assignedDriver', 'assignedDepartment'])->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => VehicleResource::collection($vehicles),
            'pagination' => [
                'total' => $vehicles->total(),
                'per_page' => $vehicles->perPage(),
                'current_page' => $vehicles->currentPage(),
                'last_page' => $vehicles->lastPage(),
                'from' => $vehicles->firstItem(),
                'to' => $vehicles->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created vehicle in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'registration_number' => 'required|string|max:20|unique:vehicles',
            'make' => 'required|string|max:50',
            'model' => 'required|string|max:50',
            'year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'vin' => 'nullable|string|max:50|unique:vehicles',
            'engine_number' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:30',
            'fuel_type' => 'required|in:Petrol,Diesel,Hybrid,Electric',
            'transmission_type' => 'required|in:Automatic,Manual,Semi-Automatic',
            'purchase_date' => 'required|date',
            'purchase_price' => 'nullable|numeric|min:0',
            'current_mileage' => 'nullable|integer|min:0',
            'status' => 'required|in:AVAILABLE,IN_USE,MAINTENANCE,OUT_OF_SERVICE',
            'condition' => 'required|in:EXCELLENT,GOOD,FAIR,POOR',
            'assigned_driver_id' => 'nullable|exists:users,id',
            'assigned_to_department_id' => 'nullable|exists:departments,id',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $vehicle = Vehicle::create($request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'Vehicle created successfully',
                'data' => new VehicleResource($vehicle->load(['assignedDriver', 'assignedDepartment']))
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create vehicle',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified vehicle.
     *
     * @param  \App\Models\Vehicle  $vehicle
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Vehicle $vehicle)
    {
        $vehicle->load([
            'assignedDriver',
            'assignedDepartment',
            'maintenanceRecords' => function ($query) {
                $query->orderBy('scheduled_date', 'desc')->limit(5);
            },

        ]);

        return response()->json([
            'success' => true,
            'data' => new VehicleResource($vehicle)
        ]);
    }

    /**
     * Update the specified vehicle in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Vehicle  $vehicle
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $validator = Validator::make($request->all(), [
            'registration_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('vehicles')->ignore($vehicle->id)
            ],
            'make' => 'required|string|max:50',
            'model' => 'required|string|max:50',
            'year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'vin' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('vehicles')->ignore($vehicle->id)
            ],
            'engine_number' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:30',
            'fuel_type' => 'required|in:Petrol,Diesel,Hybrid,Electric',
            'transmission_type' => 'required|in:Automatic,Manual,Semi-Automatic',
            'purchase_date' => 'required|date',
            'purchase_price' => 'nullable|numeric|min:0',
            'current_mileage' => 'nullable|integer|min:0',
            'status' => 'required|in:AVAILABLE,IN_USE,MAINTENANCE,OUT_OF_SERVICE',
            'condition' => 'required|in:EXCELLENT,GOOD,FAIR,POOR',
            'assigned_driver_id' => 'nullable|exists:users,id',
            'assigned_to_department_id' => 'nullable|exists:departments,id',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $vehicle->update($request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'Vehicle updated successfully',
                'data' => new VehicleResource($vehicle->load(['assignedDriver', 'assignedDepartment']))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update vehicle',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified vehicle from storage.
     *
     * @param  \App\Models\Vehicle  $vehicle
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Vehicle $vehicle)
    {
        try {
            // Check if vehicle has related records
            if ($vehicle->maintenanceRecords()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete vehicle with related records. Please delete related records first.'
                ], 422);
            }

            $vehicle->delete();

            return response()->json([
                'success' => true,
                'message' => 'Vehicle deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete vehicle',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get maintenance records for a specific vehicle.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Vehicle  $vehicle
     * @return \Illuminate\Http\JsonResponse
     */
    public function maintenanceRecords(Request $request, Vehicle $vehicle)
    {
        $query = $vehicle->maintenanceRecords()->with(['assignedMechanic', 'approver']);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('type')) {
            $query->where('maintenance_type', $request->type);
        }

        // Apply sorting
        $sortField = $request->input('sort_by', 'scheduled_date');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        // Paginate results
        $perPage = $request->input('per_page', 10);
        $records = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $records,
            'pagination' => [
                'total' => $records->total(),
                'per_page' => $records->perPage(),
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
            ]
        ]);
    }


}
