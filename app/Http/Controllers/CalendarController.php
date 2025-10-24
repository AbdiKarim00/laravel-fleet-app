<?php

namespace App\Http\Controllers;

use App\Models\VehicleBooking;
use App\Models\VehicleBookingSlot;
use App\Models\Vehicle;
use App\Models\Pool;
use App\Services\VehicleBookingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class CalendarController extends Controller
{
    // Removed VehicleBookingService dependency injection
    // Use direct model access or create service instance when needed

    /**
     * Display the booking calendar.
     */
    public function index(Request $request): Response
    {
        $pools = Pool::bookingEnabled()->select('id', 'name')->get();
        $vehicles = Vehicle::serviceable()->select('id', 'registration_number', 'make_model')->get();

        // Get current month view
        $currentDate = $request->date ? Carbon::parse($request->date) : now();
        $startOfMonth = $currentDate->copy()->startOfMonth();
        $endOfMonth = $currentDate->copy()->endOfMonth();

        // Get bookings for the month
        $bookings = $this->getBookingsForPeriod($startOfMonth, $endOfMonth);

        // Get available time slots
        $timeSlots = $this->generateTimeSlots($currentDate);

        return Inertia::render('Calendar/Index', [
            'pools' => $pools,
            'vehicles' => $vehicles,
            'bookings' => $bookings,
            'timeSlots' => $timeSlots,
            'currentDate' => $currentDate->toDateString(),
            'startOfMonth' => $startOfMonth->toDateString(),
            'endOfMonth' => $endOfMonth->toDateString(),
            'monthDays' => $this->generateCalendarDays($startOfMonth, $endOfMonth),
        ]);
    }

    /**
     * Get bookings for a specific period.
     */
    public function getBookings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'pool_id' => 'nullable|exists:pools,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        $bookings = $this->getBookingsForPeriod($startDate, $endDate, $validated['pool_id'], $validated['vehicle_id']);

        return response()->json([
            'bookings' => $bookings
        ]);
    }

    /**
     * Get availability for a specific date and vehicle.
     */
    public function getAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'pool_id' => 'nullable|exists:pools,id',
        ]);

        $date = Carbon::parse($validated['date']);
        $availability = $this->getAvailabilityForDate($date, $validated['vehicle_id'], $validated['pool_id']);

        return response()->json([
            'availability' => $availability,
            'timeSlots' => $this->generateTimeSlots($date),
        ]);
    }

    /**
     * Create time slots for a vehicle on a specific date.
     */
    public function createTimeSlots(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'interval_minutes' => 'required|integer|min:15|max:240',
            'capacity' => 'required|integer|min:1|max:20',
        ]);

        try {
            $date = Carbon::parse($validated['date']);
            $startTime = Carbon::parse($validated['date'] . ' ' . $validated['start_time']);
            $endTime = Carbon::parse($validated['date'] . ' ' . $validated['end_time']);

            $slots = VehicleBookingSlot::generateSlotsForVehicle(
                $validated['vehicle_id'],
                $validated['date'],
                $validated['start_time'],
                $validated['end_time'],
                $validated['capacity'],
                $validated['interval_minutes']
            );

            foreach ($slots as $slotData) {
                VehicleBookingSlot::create($slotData);
            }

            return response()->json([
                'success' => true,
                'message' => 'Time slots created successfully',
                'slots_count' => count($slots)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create time slots: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Block time slots for maintenance or other reasons.
     */
    public function blockTimeSlots(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'reason' => 'required|string|max:255',
        ]);

        try {
            $date = Carbon::parse($validated['date']);
            $startTime = Carbon::parse($validated['date'] . ' ' . $validated['start_time']);
            $endTime = Carbon::parse($validated['date'] . ' ' . $validated['end_time']);

            // Find overlapping slots and block them
            $slots = VehicleBookingSlot::where('vehicle_id', $validated['vehicle_id'])
                ->where('date', $validated['date'])
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->where(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '<=', $startTime)
                          ->where('end_time', '>', $startTime);
                    })->orWhere(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '<', $endTime)
                          ->where('end_time', '>=', $endTime);
                    })->orWhere(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '>=', $startTime)
                          ->where('end_time', '<=', $endTime);
                    });
                })
                ->get();

            $blockedCount = 0;
            foreach ($slots as $slot) {
                if ($slot->slot_type === VehicleBookingSlot::TYPE_AVAILABLE) {
                    $slot->update([
                        'slot_type' => VehicleBookingSlot::TYPE_BLOCKED,
                        'notes' => $validated['reason'],
                    ]);
                    $blockedCount++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "Successfully blocked {$blockedCount} time slots",
                'blocked_count' => $blockedCount
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to block time slots: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get booking calendar data for a specific month.
     */
    public function getCalendarData(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'pool_id' => 'nullable|exists:pools,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        $date = Carbon::parse($validated['date']);
        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();

        $bookings = $this->getBookingsForPeriod($startOfMonth, $endOfMonth, $validated['pool_id'], $validated['vehicle_id']);
        $calendarDays = $this->generateCalendarDays($startOfMonth, $endOfMonth);

        return response()->json([
            'bookings' => $bookings,
            'calendarDays' => $calendarDays,
            'monthInfo' => [
                'start_date' => $startOfMonth->toDateString(),
                'end_date' => $endOfMonth->toDateString(),
                'month_name' => $date->format('F Y'),
            ]
        ]);
    }

    /**
     * Get bookings for a specific period with optional filtering.
     */
    private function getBookingsForPeriod(Carbon $start, Carbon $end, ?int $poolId = null, ?int $vehicleId = null): array
    {
        $query = VehicleBooking::with(['vehicle', 'user', 'driver'])
            ->whereBetween('start_datetime', [$start, $end])
            ->orWhereBetween('end_datetime', [$start, $end])
            ->orWhere(function ($query) use ($start, $end) {
                $query->where('start_datetime', '<=', $start)
                      ->where('end_datetime', '>=', $end);
            });

        if ($poolId) {
            $query->where('pool_id', $poolId);
        }

        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }

        return $query->orderBy('start_datetime')
                    ->get()
                    ->map(function ($booking) {
                        return [
                            'id' => $booking->id,
                            'title' => $booking->booking_number . ' - ' . $booking->vehicle->registration_number,
                            'start' => $booking->start_datetime->toISOString(),
                            'end' => $booking->end_datetime->toISOString(),
                            'backgroundColor' => $this->getBookingColor($booking->status),
                            'borderColor' => $this->getBookingBorderColor($booking->status),
                            'textColor' => '#fff',
                            'extendedProps' => [
                                'booking_number' => $booking->booking_number,
                                'user_name' => $booking->user->name,
                                'vehicle_registration' => $booking->vehicle->registration_number,
                                'status' => $booking->status,
                                'purpose' => $booking->purpose,
                                'destination' => $booking->destination,
                            ]
                        ];
                    })
                    ->toArray();
    }

    /**
     * Get availability for a specific date.
     */
    private function getAvailabilityForDate(Carbon $date, ?int $vehicleId = null, ?int $poolId = null): array
    {
        $query = VehicleBookingSlot::where('date', $date->toDateString())
            ->where('status', VehicleBookingSlot::STATUS_ACTIVE);

        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }

        if ($poolId) {
            $query->where('pool_id', $poolId);
        }

        return $query->with('vehicle')
                    ->orderBy('start_time')
                    ->get()
                    ->map(function ($slot) {
                        return [
                            'id' => $slot->id,
                            'vehicle_id' => $slot->vehicle_id,
                            'vehicle_registration' => $slot->vehicle->registration_number,
                            'start_time' => $slot->start_time->toISOString(),
                            'end_time' => $slot->end_time->toISOString(),
                            'slot_type' => $slot->slot_type,
                            'capacity' => $slot->capacity,
                            'available_capacity' => $slot->available_capacity,
                            'is_available' => $slot->isAvailable(),
                            'duration_minutes' => $slot->getDurationInMinutes(),
                        ];
                    })
                    ->toArray();
    }

    /**
     * Generate time slots for a given date.
     */
    private function generateTimeSlots(Carbon $date): array
    {
        $slots = [];
        $startHour = 6; // 6 AM
        $endHour = 22; // 10 PM
        $interval = 60; // 60 minutes

        for ($hour = $startHour; $hour < $endHour; $hour++) {
            for ($minute = 0; $minute < 60; $minute += $interval) {
                $time = sprintf('%02d:%02d', $hour, $minute);
                $slots[] = [
                    'time' => $time,
                    'label' => Carbon::createFromFormat('H:i', $time)->format('h:i A'),
                    'hour' => $hour,
                    'minute' => $minute,
                ];
            }
        }

        return $slots;
    }

    /**
     * Generate calendar days for a month.
     */
    private function generateCalendarDays(Carbon $startOfMonth, Carbon $endOfMonth): array
    {
        $days = [];
        $currentDate = $startOfMonth->copy();

        // Add days from previous month to fill the first week
        $startDayOfWeek = $startOfMonth->dayOfWeek;
        if ($startDayOfWeek > 0) {
            $previousMonth = $startOfMonth->copy()->subMonth();
            $lastDayOfPreviousMonth = $previousMonth->copy()->endOfMonth();

            for ($i = $startDayOfWeek - 1; $i >= 0; $i--) {
                $day = $lastDayOfPreviousMonth->copy()->subDays($i);
                $days[] = [
                    'date' => $day->toDateString(),
                    'day' => $day->day,
                    'is_current_month' => false,
                    'is_today' => $day->isToday(),
                ];
            }
        }

        // Add days of current month
        while ($currentDate <= $endOfMonth) {
            $days[] = [
                'date' => $currentDate->toDateString(),
                'day' => $currentDate->day,
                'is_current_month' => true,
                'is_today' => $currentDate->isToday(),
            ];
            $currentDate->addDay();
        }

        // Add days from next month to complete the last week
        $remainingDays = 7 - (count($days) % 7);
        if ($remainingDays < 7) {
            for ($i = 1; $i <= $remainingDays; $i++) {
                $day = $endOfMonth->copy()->addDays($i);
                $days[] = [
                    'date' => $day->toDateString(),
                    'day' => $day->day,
                    'is_current_month' => false,
                    'is_today' => $day->isToday(),
                ];
            }
        }

        return $days;
    }

    /**
     * Get color for booking status.
     */
    private function getBookingColor(string $status): string
    {
        return match($status) {
            VehicleBooking::STATUS_PENDING => '#f59e0b', // amber
            VehicleBooking::STATUS_APPROVED => '#3b82f6', // blue
            VehicleBooking::STATUS_REJECTED => '#ef4444', // red
            VehicleBooking::STATUS_CANCELLED => '#6b7280', // gray
            VehicleBooking::STATUS_DISPATCHED => '#8b5cf6', // violet
            VehicleBooking::STATUS_IN_PROGRESS => '#10b981', // emerald
            VehicleBooking::STATUS_COMPLETED => '#059669', // teal
            VehicleBooking::STATUS_OVERDUE => '#dc2626', // red
            default => '#6b7280', // gray
        };
    }

    /**
     * Get border color for booking status.
     */
    private function getBookingBorderColor(string $status): string
    {
        return match($status) {
            VehicleBooking::STATUS_PENDING => '#d97706', // amber
            VehicleBooking::STATUS_APPROVED => '#2563eb', // blue
            VehicleBooking::STATUS_REJECTED => '#dc2626', // red
            VehicleBooking::STATUS_CANCELLED => '#4b5563', // gray
            VehicleBooking::STATUS_DISPATCHED => '#7c3aed', // violet
            VehicleBooking::STATUS_IN_PROGRESS => '#059669', // emerald
            VehicleBooking::STATUS_COMPLETED => '#047857', // teal
            VehicleBooking::STATUS_OVERDUE => '#b91c1c', // red
            default => '#374151', // gray
        };
    }

    /**
     * Get weekly availability overview.
     */
    public function getWeeklyAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'week_start' => 'required|date',
            'pool_id' => 'nullable|exists:pools,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        $weekStart = Carbon::parse($validated['week_start']);
        $weekEnd = $weekStart->copy()->addDays(6);

        $dailyAvailability = [];

        for ($i = 0; $i < 7; $i++) {
            $currentDate = $weekStart->copy()->addDays($i);
            $availability = $this->getAvailabilityForDate($currentDate, $validated['vehicle_id'], $validated['pool_id']);

            $dailyAvailability[] = [
                'date' => $currentDate->toDateString(),
                'day_name' => $currentDate->format('l'),
                'available_slots' => count(array_filter($availability, fn($slot) => $slot['is_available'])),
                'total_slots' => count($availability),
                'utilization_rate' => count($availability) > 0
                    ? (count(array_filter($availability, fn($slot) => !$slot['is_available'])) / count($availability)) * 100
                    : 0,
            ];
        }

        return response()->json([
            'weekly_availability' => $dailyAvailability,
            'week_summary' => [
                'total_available_slots' => collect($dailyAvailability)->sum('available_slots'),
                'total_slots' => collect($dailyAvailability)->sum('total_slots'),
                'average_utilization' => collect($dailyAvailability)->avg('utilization_rate'),
            ]
        ]);
    }
}
