<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaintenanceJobRequest;
use App\Http\Requests\UpdateMaintenanceJobRequest;
use App\Http\Resources\MaintenanceJobResource;
use App\Models\MaintenanceJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MaintenanceJobController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', MaintenanceJob::class);

        $query = MaintenanceJob::query()
            ->with(['vehicle', 'createdBy', 'completedBy'])
            ->when($request->vehicle_id, fn($q) => $q->where('vehicle_id', $request->vehicle_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->where('title', 'like', '%'.$request->search.'%')
                        ->orWhere('description', 'like', '%'.$request->search.'%');
                });
            })
            ->orderByDesc('created_at');

        $jobs = $query->paginate($request->integer('per_page', 15));

        return MaintenanceJobResource::collection($jobs);
    }

    public function show(MaintenanceJob $maintenanceJob): MaintenanceJobResource
    {
        $this->authorize('view', $maintenanceJob);
        return new MaintenanceJobResource($maintenanceJob->load(['vehicle', 'createdBy', 'completedBy']));
    }

    public function store(StoreMaintenanceJobRequest $request): JsonResponse
    {
        $this->authorize('create', MaintenanceJob::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('work_order')) {
            $data['work_order_path'] = $request->file('work_order')->store('maintenance_work_orders', 'public');
        }

        $job = MaintenanceJob::create($data);

        return response()->json(new MaintenanceJobResource($job->load(['vehicle', 'createdBy'])), 201);
    }

    public function update(UpdateMaintenanceJobRequest $request, MaintenanceJob $maintenanceJob): MaintenanceJobResource
    {
        $this->authorize('update', $maintenanceJob);

        $data = $request->validated();
        if ($request->hasFile('work_order')) {
            if ($maintenanceJob->work_order_path) {
                Storage::disk('public')->delete($maintenanceJob->work_order_path);
            }
            $data['work_order_path'] = $request->file('work_order')->store('maintenance_work_orders', 'public');
        }

        $maintenanceJob->update($data);
        return new MaintenanceJobResource($maintenanceJob->fresh()->load(['vehicle', 'createdBy', 'completedBy']));
    }

    public function destroy(MaintenanceJob $maintenanceJob): JsonResponse
    {
        $this->authorize('delete', $maintenanceJob);
        if ($maintenanceJob->work_order_path) {
            Storage::disk('public')->delete($maintenanceJob->work_order_path);
        }
        $maintenanceJob->delete();
        return response()->json(['message' => 'Deleted'], 204);
    }

    public function complete(Request $request, MaintenanceJob $maintenanceJob): MaintenanceJobResource
    {
        $this->authorize('complete', $maintenanceJob);

        $validated = $request->validate([
            'completed_at' => ['nullable', 'date'],
            'work_order' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'vendor' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('work_order')) {
            if ($maintenanceJob->work_order_path) {
                Storage::disk('public')->delete($maintenanceJob->work_order_path);
            }
            $validated['work_order_path'] = $request->file('work_order')->store('maintenance_work_orders', 'public');
        }

        $maintenanceJob->fill($validated);
        $maintenanceJob->status = 'completed';
        $maintenanceJob->completed_at = $validated['completed_at'] ?? now();
        $maintenanceJob->completed_by = $request->user()->id;
        $maintenanceJob->save();

        return new MaintenanceJobResource($maintenanceJob->fresh()->load(['vehicle', 'createdBy', 'completedBy']));
    }
}
