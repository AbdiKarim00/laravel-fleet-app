<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\DriverQualificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DriverQualificationController extends Controller
{
    public function __construct(
        private DriverQualificationService $qualificationService
    ) {}

    public function dashboard(): Response
    {
        $summary = $this->qualificationService->getQualificationSummary();
        
        return Inertia::render('DriverQualification/Dashboard', [
            'summary' => $summary,
            'licenseClasses' => Driver::LICENSE_CLASSES,
            'vehicleTypes' => Vehicle::TYPES,
        ]);
    }

    public function checkQualification(Request $request): Response
    {
        $validated = $request->validate([
            'driver_id' => 'nullable|exists:drivers,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        $driver = $validated['driver_id'] ? Driver::find($validated['driver_id']) : null;
        $vehicle = $validated['vehicle_id'] ? Vehicle::find($validated['vehicle_id']) : null;
        
        $qualification = null;
        if ($driver && $vehicle) {
            $qualification = $this->qualificationService->isDriverQualifiedForVehicle($driver, $vehicle);
        }

        return Inertia::render('DriverQualification/Check', [
            'drivers' => Driver::where('employment_type', '!=', 'terminated')
                ->select('id', 'name', 'personal_number', 'license_class')
                ->get(),
            'vehicles' => Vehicle::where('asset_condition', Vehicle::CONDITION_SERVICEABLE)
                ->select('id', 'make_model', 'type', 'registration_number')
                ->get(),
            'selectedDriver' => $driver,
            'selectedVehicle' => $vehicle,
            'qualification' => $qualification,
            'licenseClasses' => Driver::LICENSE_CLASSES,
            'vehicleTypes' => Vehicle::TYPES,
        ]);
    }

    public function getQualifiedDrivers(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
        ]);

        $vehicle = Vehicle::find($validated['vehicle_id']);
        $qualifiedDrivers = $this->qualificationService->getQualifiedDriversForVehicle($vehicle);

        return response()->json([
            'qualified_drivers' => $qualifiedDrivers->map(fn($driver) => [
                'id' => $driver->id,
                'name' => $driver->name,
                'personal_number' => $driver->personal_number,
                'license_class' => $driver->license_class,
                'license_expiry' => $driver->license_expiry,
                'has_defensive_driving' => $driver->has_defensive_driving,
                'has_first_aid' => $driver->has_first_aid,
                'qualification_status' => $driver->qualification_status,
            ]),
        ]);
    }

    public function validateAssignment(Request $request)
    {
        $validated = $request->validate([
            'driver_id' => 'required|exists:drivers,id',
            'vehicle_id' => 'required|exists:vehicles,id',
        ]);

        $result = $this->qualificationService->validateDriverAssignment(
            $validated['driver_id'],
            $validated['vehicle_id']
        );

        return response()->json($result);
    }
}