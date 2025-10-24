<?php

/**
 * @OA\Info(
 *     title="Laravel Fleet Management API",
 *     version="1.0.0",
 *     description="Comprehensive API documentation for the Laravel Fleet Management System",
 *     @OA\Contact(
 *         email="admin@fleetapp.com"
 *     )
 * )
 *
 * @OA\Server(
 *     url=Laravel\Sanctum\Sanctum::currentApplicationUrl(),
 *     description="Laravel Fleet Management API Server"
 * )
 *
 * @OA\SecurityScheme(
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     securityScheme="bearerAuth",
 *     description="JWT Authorization header using the Bearer scheme. Example: \"Authorization: Bearer {token}\""
 * )
 */

namespace App\Http\Controllers\Api;

/**
 * @OA\Tag(
 *     name="Fleet Management",
 *     description="Fleet management operations including bookings, vehicles, and drivers"
 * )
 *
 * @OA\Tag(
 *     name="Activity Logs",
 *     description="Activity logging and audit trail management"
 * )
 *
 * @OA\Tag(
 *     name="Authentication",
 *     description="User authentication and authorization"
 * )
 */

/**
 * @OA\Schema(
 *     schema="VehicleBooking",
 *     type="object",
 *     required={"vehicle_id", "start_datetime", "end_datetime", "purpose", "passenger_count"},
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="booking_number", type="string", example="BK20250120001"),
 *     @OA\Property(property="vehicle_id", type="integer", example=1),
 *     @OA\Property(property="pool_id", type="integer", nullable=true, example=1),
 *     @OA\Property(property="driver_id", type="integer", nullable=true, example=1),
 *     @OA\Property(property="department_id", type="integer", nullable=true, example=1),
 *     @OA\Property(property="start_datetime", type="string", format="date-time", example="2025-01-20T10:00:00Z"),
 *     @OA\Property(property="end_datetime", type="string", format="date-time", example="2025-01-20T12:00:00Z"),
 *     @OA\Property(property="purpose", type="string", example="Official business meeting"),
 *     @OA\Property(property="destination", type="string", nullable=true, example="Nairobi CBD"),
 *     @OA\Property(property="passenger_count", type="integer", example=3),
 *     @OA\Property(property="special_requirements", type="string", nullable=true, example="Wheelchair accessibility required"),
 *     @OA\Property(property="pickup_location", type="string", nullable=true, example="Main office parking"),
 *     @OA\Property(property="dropoff_location", type="string", nullable=true, example="Conference center"),
 *     @OA\Property(property="estimated_mileage", type="number", format="float", nullable=true, example=50.5),
 *     @OA\Property(property="fuel_card_required", type="boolean", example=false),
 *     @OA\Property(property="priority_level", type="string", enum={"low", "medium", "high", "emergency"}, example="medium"),
 *     @OA\Property(property="booking_type", type="string", enum={"single", "recurring"}, example="single"),
 *     @OA\Property(property="recurring_pattern", type="object", nullable=true),
 *     @OA\Property(property="status", type="string", enum={"pending", "approved", "rejected", "cancelled", "dispatched", "completed"}, example="pending"),
 *     @OA\Property(property="approved_by", type="integer", nullable=true, example=2),
 *     @OA\Property(property="approved_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="rejected_by", type="integer", nullable=true, example=2),
 *     @OA\Property(property="rejected_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="rejection_reason", type="string", nullable=true),
 *     @OA\Property(property="cancelled_by", type="integer", nullable=true, example=1),
 *     @OA\Property(property="cancelled_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="cancellation_reason", type="string", nullable=true),
 *     @OA\Property(property="dispatched_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="returned_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="actual_mileage", type="number", format="float", nullable=true, example=48.2),
 *     @OA\Property(property="fuel_consumed", type="number", format="float", nullable=true, example=12.5),
 *     @OA\Property(property="trip_notes", type="string", nullable=true),
 *     @OA\Property(property="inspection_status", type="string", enum={"passed", "failed", "pending"}, example="passed"),
 *     @OA\Property(property="damage_reported", type="boolean", example=false),
 *     @OA\Property(property="incident_report", type="string", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time"),
 *     @OA\Property(property="user", type="object", ref="#/components/schemas/User"),
 *     @OA\Property(property="vehicle", type="object", ref="#/components/schemas/Vehicle"),
 *     @OA\Property(property="driver", type="object", ref="#/components/schemas/Driver"),
 *     @OA\Property(property="pool", type="object", ref="#/components/schemas/Pool")
 * )
 */

/**
 * @OA\Schema(
 *     schema="Vehicle",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="registration_number", type="string", example="KCA 123D"),
 *     @OA\Property(property="make", type="string", example="Toyota"),
 *     @OA\Property(property="model", type="string", example="Camry"),
 *     @OA\Property(property="make_model", type="string", example="Toyota Camry"),
 *     @OA\Property(property="year", type="integer", example=2022),
 *     @OA\Property(property="chassis_number", type="string", example="1HGCM82633A123456"),
 *     @OA\Property(property="engine_number", type="string", example="1NZ1234567"),
 *     @OA\Property(property="color", type="string", example="White"),
 *     @OA\Property(property="fuel_type", type="string", enum={"petrol", "diesel", "hybrid", "electric"}, example="petrol"),
 *     @OA\Property(property="transmission", type="string", enum={"manual", "automatic", "cvt"}, example="automatic"),
 *     @OA\Property(property="passenger_capacity", type="integer", example=5),
 *     @OA\Property(property="luggage_capacity", type="integer", example=2),
 *     @OA\Property(property="current_location", type="string", example="Main office parking"),
 *     @OA\Property(property="asset_condition", type="string", enum={"serviceable", "maintenance", "disposed"}, example="serviceable"),
 *     @OA\Property(property="current_mileage", type="number", format="float", example=45000.5),
 *     @OA\Property(property="next_service_due", type="string", format="date", example="2025-03-15"),
 *     @OA\Property(property="insurance_expiry", type="string", format="date", example="2025-12-31"),
 *     @OA\Property(property="road_tax_expiry", type="string", format="date", example="2025-06-30"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */

/**
 * @OA\Schema(
 *     schema="Driver",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="user_id", type="integer", example=1),
 *     @OA\Property(property="license_number", type="string", example="DL123456789"),
 *     @OA\Property(property="license_class", type="string", example="B"),
 *     @OA\Property(property="license_expiry", type="string", format="date", example="2026-12-31"),
 *     @OA\Property(property="medical_expiry", type="string", format="date", example="2025-06-30"),
 *     @OA\Property(property="certifications", type="array", @OA\Items(type="string")),
 *     @OA\Property(property="emergency_contact", type="string", example="+254712345678"),
 *     @OA\Property(property="emergency_contact_name", type="string", example="John Doe"),
 *     @OA\Property(property="performance_rating", type="number", format="float", example=4.5),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="status", type="string", enum={"available", "on_duty", "off_duty", "unavailable"}, example="available"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time"),
 *     @OA\Property(property="user", type="object", ref="#/components/schemas/User")
 * )
 */

/**
 * @OA\Schema(
 *     schema="Activity",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="activity_type", type="string", example="booking_created"),
 *     @OA\Property(property="model_type", type="string", example="App\Models\VehicleBooking"),
 *     @OA\Property(property="model_id", type="integer", example=1),
 *     @OA\Property(property="user_id", type="integer", example=1),
 *     @OA\Property(property="user_name", type="string", example="John Doe"),
 *     @OA\Property(property="user_email", type="string", example="john@example.com"),
 *     @OA\Property(property="description", type="string", example="Vehicle booking BK20250120001 created"),
 *     @OA\Property(property="old_values", type="object", nullable=true),
 *     @OA\Property(property="new_values", type="object", nullable=true),
 *     @OA\Property(property="metadata", type="object", nullable=true),
 *     @OA\Property(property="ip_address", type="string", example="192.168.1.1"),
 *     @OA\Property(property="user_agent", type="string", example="Mozilla/5.0..."),
 *     @OA\Property(property="session_id", type="string", example="abc123def456"),
 *     @OA\Property(property="severity", type="string", enum={"low", "medium", "high", "critical"}, example="medium"),
 *     @OA\Property(property="status", type="string", enum={"success", "failed", "warning"}, example="success"),
 *     @OA\Property(property="reference_id", type="string", example="BK20250120001"),
 *     @OA\Property(property="reference_type", type="string", example="booking"),
 *     @OA\Property(property="is_system_generated", type="boolean", example=false),
 *     @OA\Property(property="requires_review", type="boolean", example=false),
 *     @OA\Property(property="reviewed_by", type="integer", nullable=true, example=2),
 *     @OA\Property(property="reviewed_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="review_notes", type="string", nullable=true),
 *     @OA\Property(property="is_sensitive", type="boolean", example=false),
 *     @OA\Property(property="data_classification", type="string", enum={"public", "internal", "confidential", "restricted"}, example="internal"),
 *     @OA\Property(property="retention_until", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="is_archived", type="boolean", example=false),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */

/**
 * @OA\Schema(
 *     schema="User",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="John Doe"),
 *     @OA\Property(property="email", type="string", example="john@example.com"),
 *     @OA\Property(property="email_verified_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */

/**
 * @OA\Schema(
 *     schema="Pool",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Executive Pool"),
 *     @OA\Property(property="description", type="string", example="Vehicles for executive management"),
 *     @OA\Property(property="require_approval_for_bookings", type="boolean", example=true),
 *     @OA\Property(property="max_booking_hours", type="integer", example=8),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */

/**
 * @OA\Schema(
 *     schema="BookingConflict",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="booking_number", type="string", example="BK20250119001"),
 *     @OA\Property(property="start_datetime", type="string", format="date-time", example="2025-01-20T10:00:00Z"),
 *     @OA\Property(property="end_datetime", type="string", format="date-time", example="2025-01-20T12:00:00Z"),
 *     @OA\Property(property="user", type="object", ref="#/components/schemas/User"),
 *     @OA\Property(property="status", type="string", example="approved")
 * )
 */

/**
 * @OA\Schema(
 *     schema="AvailableVehicle",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="registration_number", type="string", example="KCA 123D"),
 *     @OA\Property(property="make_model", type="string", example="Toyota Camry"),
 *     @OA\Property(property="passenger_capacity", type="integer", example=5),
 *     @OA\Property(property="fuel_type", type="string", example="petrol"),
 *     @OA\Property(property="current_location", type="string", example="Main office parking")
 * )
 */
