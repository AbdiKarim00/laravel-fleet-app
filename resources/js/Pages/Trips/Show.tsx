import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import { router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { 
    MapPin, 
    Clock, 
    User, 
    Car,
    CheckCircle,
    AlertTriangle,
    FileText,
    Activity,
    Fuel,
    DollarSign,
    Wrench,
    Eye,
    Edit,
    Play,
    Square,
    RefreshCw
} from 'lucide-react';

interface Trip {
    id: number;
    trip_number: string;
    status: string;
    origin: string;
    destination: string;
    scheduled_departure: string;
    scheduled_return: string;
    actual_departure?: string;
    actual_return?: string;
    passenger_count: number;
    estimated_distance_km?: number;
    actual_distance_km?: number;
    trip_notes?: string;
    completion_notes?: string;
    assignment: {
        driver: {
            id: number;
            name: string;
            license_number: string;
            phone: string;
        };
        vehicle: {
            id: number;
            registration_number: string;
            make: string;
            model: string;
            current_mileage?: number;
        };
    };
    completion?: {
        id: number;
        start_odometer_km: number;
        end_odometer_km: number;
        total_distance_km: number;
        fuel_used_litres: number;
        fuel_efficiency_kmpl: number;
        total_duration_minutes: number;
        duration_formatted: string;
        variance_status: string;
        vehicle_condition_start: string;
        vehicle_condition_end: string;
        condition_start_label: string;
        condition_end_label: string;
        condition_change: string;
        total_cost: number;
        cost_per_km: number;
        maintenance_required: boolean;
        is_verified: boolean;
        completed_at: string;
        completed_by: {
            name: string;
        };
        verified_by?: {
            name: string;
        };
        verified_at?: string;
        issues_reported?: string;
        maintenance_notes?: string;
        completion_remarks?: string;
    };
    logs?: Array<{
        id: number;
        status_update: string;
        status_label: string;
        status_color: string;
        location?: string;
        logged_at: string;
        time_since: string;
        remarks?: string;
        logged_by: {
            name: string;
        };
    }>;
}

interface Props {
    trip: Trip;
    can_complete: boolean;
    can_verify: boolean;
}

export default function TripShow({ trip: initialTrip, can_complete, can_verify }: Props) {
    const [trip, setTrip] = useState<Trip>(initialTrip);
    const [loading, setLoading] = useState(false);

    const refreshTripData = async () => {
        setLoading(true);
        try {
            const response = await fetch(`/transport/trip-completion/${trip.id}`);
            const data = await response.json();
            setTrip(data.trip);
        } catch (error) {
            console.error('Failed to refresh trip data:', error);
        } finally {
            setLoading(false);
        }
    };

    const handleVerifyCompletion = async () => {
        if (!trip.completion) return;
        
        try {
            const response = await fetch(`/transport/trip-completion/completions/${trip.completion.id}/verify`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
            });

            const result = await response.json();
            
            if (result.success) {
                refreshTripData();
                alert('Trip completion verified successfully!');
            } else {
                alert('Failed to verify completion: ' + result.message);
            }
        } catch (error) {
            console.error('Failed to verify completion:', error);
            alert('Failed to verify completion');
        }
    };

    const getStatusColor = (status: string) => {
        switch (status) {
            case 'scheduled': return 'bg-blue-100 text-blue-800';
            case 'dispatched': return 'bg-yellow-100 text-yellow-800';
            case 'in_transit': case 'in_progress': return 'bg-purple-100 text-purple-800';
            case 'completed': return 'bg-green-100 text-green-800';
            case 'cancelled': return 'bg-red-100 text-red-800';
            case 'delayed': return 'bg-orange-100 text-orange-800';
            case 'incident': return 'bg-red-100 text-red-800';
            default: return 'bg-gray-100 text-gray-800';
        }
    };

    const getVarianceColor = (status: string) => {
        switch (status) {
            case 'early': return 'text-green-600';
            case 'on-time': return 'text-blue-600';
            case 'late': return 'text-red-600';
            default: return 'text-gray-600';
        }
    };

    const getConditionColor = (condition: string) => {
        switch (condition) {
            case 'excellent': return 'text-green-600';
            case 'good': return 'text-blue-600';
            case 'fair': return 'text-yellow-600';
            case 'poor': return 'text-red-600';
            default: return 'text-gray-600';
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title={`Trip ${trip.trip_number}`} />
            
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="flex justify-between items-center mb-6">
                        <div>
                            <h1 className="text-3xl font-bold text-gray-900">Trip {trip.trip_number}</h1>
                            <p className="text-gray-600">{trip.origin} → {trip.destination}</p>
                        </div>
                        <div className="flex items-center gap-4">
                            <Badge className={getStatusColor(trip.status)} variant="outline">
                                {trip.status.replace('_', ' ').toUpperCase()}
                            </Badge>
                            <Button onClick={refreshTripData} variant="outline" disabled={loading}>
                                <RefreshCw className={`w-4 h-4 mr-2 ${loading ? 'animate-spin' : ''}`} />
                                Refresh
                            </Button>
                        </div>
                    </div>

                    {/* Action Buttons */}
                    <div className="flex gap-4 mb-6">
                        {can_complete && (
                            <Button 
                                onClick={() => router.visit(`/transport/trips/${trip.id}/complete`)}
                                className="bg-green-600 hover:bg-green-700"
                            >
                                <CheckCircle className="w-4 h-4 mr-2" />
                                Complete Trip
                            </Button>
                        )}
                        {can_verify && trip.completion && !trip.completion.is_verified && (
                            <Button 
                                onClick={handleVerifyCompletion}
                                className="bg-blue-600 hover:bg-blue-700"
                            >
                                <CheckCircle className="w-4 h-4 mr-2" />
                                Verify Completion
                            </Button>
                        )}
                        <Button 
                            onClick={() => router.visit(`/transport/trip-monitoring/${trip.id}`)}
                            variant="outline"
                        >
                            <Activity className="w-4 h-4 mr-2" />
                            View Monitoring
                        </Button>
                    </div>

                    <Tabs defaultValue="overview" className="space-y-4">
                        <TabsList>
                            <TabsTrigger value="overview">Overview</TabsTrigger>
                            <TabsTrigger value="completion">Completion</TabsTrigger>
                            <TabsTrigger value="logs">Activity Logs</TabsTrigger>
                        </TabsList>

                        {/* Overview Tab */}
                        <TabsContent value="overview">
                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                {/* Trip Details */}
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <MapPin className="w-5 h-5" />
                                            Trip Details
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-4">
                                        <div className="grid grid-cols-2 gap-4">
                                            <div>
                                                <p className="text-sm text-gray-600">Origin</p>
                                                <p className="font-semibold">{trip.origin}</p>
                                            </div>
                                            <div>
                                                <p className="text-sm text-gray-600">Destination</p>
                                                <p className="font-semibold">{trip.destination}</p>
                                            </div>
                                            <div>
                                                <p className="text-sm text-gray-600">Scheduled Departure</p>
                                                <p className="font-semibold">
                                                    {new Date(trip.scheduled_departure).toLocaleString()}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-sm text-gray-600">Scheduled Return</p>
                                                <p className="font-semibold">
                                                    {new Date(trip.scheduled_return).toLocaleString()}
                                                </p>
                                            </div>
                                            {trip.actual_departure && (
                                                <div>
                                                    <p className="text-sm text-gray-600">Actual Departure</p>
                                                    <p className="font-semibold">
                                                        {new Date(trip.actual_departure).toLocaleString()}
                                                    </p>
                                                </div>
                                            )}
                                            {trip.actual_return && (
                                                <div>
                                                    <p className="text-sm text-gray-600">Actual Return</p>
                                                    <p className="font-semibold">
                                                        {new Date(trip.actual_return).toLocaleString()}
                                                    </p>
                                                </div>
                                            )}
                                        </div>

                                        <div className="grid grid-cols-2 gap-4">
                                            <div>
                                                <p className="text-sm text-gray-600">Passengers</p>
                                                <p className="font-semibold">{trip.passenger_count}</p>
                                            </div>
                                            {trip.estimated_distance_km && (
                                                <div>
                                                    <p className="text-sm text-gray-600">Estimated Distance</p>
                                                    <p className="font-semibold">{trip.estimated_distance_km} km</p>
                                                </div>
                                            )}
                                        </div>

                                        {trip.trip_notes && (
                                            <div>
                                                <p className="text-sm text-gray-600">Trip Notes</p>
                                                <p className="text-sm bg-gray-50 p-3 rounded">{trip.trip_notes}</p>
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>

                                {/* Assignment Details */}
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <User className="w-5 h-5" />
                                            Assignment Details
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-4">
                                        <div>
                                            <p className="text-sm text-gray-600">Driver</p>
                                            <div className="flex items-center gap-2">
                                                <p className="font-semibold">{trip.assignment.driver.name}</p>
                                                <Badge variant="outline">{trip.assignment.driver.license_number}</Badge>
                                            </div>
                                            <p className="text-sm text-gray-500">{trip.assignment.driver.phone}</p>
                                        </div>

                                        <div>
                                            <p className="text-sm text-gray-600">Vehicle</p>
                                            <div className="flex items-center gap-2">
                                                <p className="font-semibold">
                                                    {trip.assignment.vehicle.make} {trip.assignment.vehicle.model}
                                                </p>
                                                <Badge variant="secondary">
                                                    {trip.assignment.vehicle.registration_number}
                                                </Badge>
                                            </div>
                                            {trip.assignment.vehicle.current_mileage && (
                                                <p className="text-sm text-gray-500">
                                                    Current Mileage: {trip.assignment.vehicle.current_mileage.toLocaleString()} km
                                                </p>
                                            )}
                                        </div>
                                    </CardContent>
                                </Card>
                            </div>
                        </TabsContent>

                        {/* Completion Tab */}
                        <TabsContent value="completion">
                            {trip.completion ? (
                                <div className="space-y-6">
                                    {/* Completion Status */}
                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <CheckCircle className="w-5 h-5" />
                                                Completion Status
                                                {trip.completion.is_verified ? (
                                                    <Badge className="bg-green-100 text-green-800">Verified</Badge>
                                                ) : (
                                                    <Badge variant="destructive">Unverified</Badge>
                                                )}
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                                                <div className="text-center">
                                                    <p className="text-2xl font-bold text-blue-600">
                                                        {trip.completion.total_distance_km}
                                                    </p>
                                                    <p className="text-sm text-gray-600">Distance (km)</p>
                                                </div>
                                                <div className="text-center">
                                                    <p className="text-2xl font-bold text-green-600">
                                                        {trip.completion.fuel_efficiency_kmpl}
                                                    </p>
                                                    <p className="text-sm text-gray-600">Efficiency (km/L)</p>
                                                </div>
                                                <div className="text-center">
                                                    <p className="text-2xl font-bold text-purple-600">
                                                        {trip.completion.duration_formatted}
                                                    </p>
                                                    <p className="text-sm text-gray-600">Duration</p>
                                                </div>
                                                <div className="text-center">
                                                    <p className="text-2xl font-bold text-orange-600">
                                                        KSh {trip.completion.total_cost}
                                                    </p>
                                                    <p className="text-sm text-gray-600">Total Cost</p>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    {/* Detailed Metrics */}
                                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                        <Card>
                                            <CardHeader>
                                                <CardTitle className="flex items-center gap-2">
                                                    <Activity className="w-5 h-5" />
                                                    Performance Metrics
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent className="space-y-4">
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Start Odometer</span>
                                                    <span className="font-semibold">{trip.completion.start_odometer_km} km</span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">End Odometer</span>
                                                    <span className="font-semibold">{trip.completion.end_odometer_km} km</span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Fuel Used</span>
                                                    <span className="font-semibold">{trip.completion.fuel_used_litres} L</span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Cost per KM</span>
                                                    <span className="font-semibold">KSh {trip.completion.cost_per_km}</span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Time Variance</span>
                                                    <Badge className={getVarianceColor(trip.completion.variance_status)}>
                                                        {trip.completion.variance_status}
                                                    </Badge>
                                                </div>
                                            </CardContent>
                                        </Card>

                                        <Card>
                                            <CardHeader>
                                                <CardTitle className="flex items-center gap-2">
                                                    <Car className="w-5 h-5" />
                                                    Vehicle Condition
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent className="space-y-4">
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Start Condition</span>
                                                    <span className={`font-semibold ${getConditionColor(trip.completion.vehicle_condition_start)}`}>
                                                        {trip.completion.condition_start_label}
                                                    </span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">End Condition</span>
                                                    <span className={`font-semibold ${getConditionColor(trip.completion.vehicle_condition_end)}`}>
                                                        {trip.completion.condition_end_label}
                                                    </span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Condition Change</span>
                                                    <Badge variant={trip.completion.condition_change === 'deteriorated' ? 'destructive' : 'default'}>
                                                        {trip.completion.condition_change || 'unchanged'}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Maintenance Required</span>
                                                    <Badge variant={trip.completion.maintenance_required ? 'destructive' : 'default'}>
                                                        {trip.completion.maintenance_required ? 'Yes' : 'No'}
                                                    </Badge>
                                                </div>
                                            </CardContent>
                                        </Card>
                                    </div>

                                    {/* Issues and Notes */}
                                    {(trip.completion.issues_reported || trip.completion.maintenance_notes || trip.completion.completion_remarks) && (
                                        <Card>
                                            <CardHeader>
                                                <CardTitle className="flex items-center gap-2">
                                                    <FileText className="w-5 h-5" />
                                                    Notes & Issues
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent className="space-y-4">
                                                {trip.completion.issues_reported && (
                                                    <Alert>
                                                        <AlertTriangle className="h-4 w-4" />
                                                        <AlertDescription>
                                                            <strong>Issues Reported:</strong> {trip.completion.issues_reported}
                                                        </AlertDescription>
                                                    </Alert>
                                                )}
                                                {trip.completion.maintenance_notes && (
                                                    <div>
                                                        <p className="text-sm font-medium text-gray-700 mb-2">Maintenance Notes:</p>
                                                        <p className="text-sm bg-blue-50 p-3 rounded border border-blue-200">
                                                            {trip.completion.maintenance_notes}
                                                        </p>
                                                    </div>
                                                )}
                                                {trip.completion.completion_remarks && (
                                                    <div>
                                                        <p className="text-sm font-medium text-gray-700 mb-2">Completion Remarks:</p>
                                                        <p className="text-sm bg-gray-50 p-3 rounded">
                                                            {trip.completion.completion_remarks}
                                                        </p>
                                                    </div>
                                                )}
                                            </CardContent>
                                        </Card>
                                    )}

                                    {/* Completion Info */}
                                    <Card>
                                        <CardHeader>
                                            <CardTitle>Completion Information</CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                                <div>
                                                    <p className="text-gray-600">Completed By</p>
                                                    <p className="font-semibold">{trip.completion.completed_by.name}</p>
                                                    <p className="text-gray-500">
                                                        {new Date(trip.completion.completed_at).toLocaleString()}
                                                    </p>
                                                </div>
                                                {trip.completion.is_verified && trip.completion.verified_by && (
                                                    <div>
                                                        <p className="text-gray-600">Verified By</p>
                                                        <p className="font-semibold">{trip.completion.verified_by.name}</p>
                                                        <p className="text-gray-500">
                                                            {trip.completion.verified_at && new Date(trip.completion.verified_at).toLocaleString()}
                                                        </p>
                                                    </div>
                                                )}
                                            </div>
                                        </CardContent>
                                    </Card>
                                </div>
                            ) : (
                                <Card>
                                    <CardContent className="text-center py-8">
                                        <FileText className="w-12 h-12 text-gray-400 mx-auto mb-4" />
                                        <p className="text-gray-500 mb-4">Trip has not been completed yet</p>
                                        {can_complete && (
                                            <Button 
                                                onClick={() => router.visit(`/transport/trips/${trip.id}/complete`)}
                                                className="bg-green-600 hover:bg-green-700"
                                            >
                                                <CheckCircle className="w-4 h-4 mr-2" />
                                                Complete Trip
                                            </Button>
                                        )}
                                    </CardContent>
                                </Card>
                            )}
                        </TabsContent>

                        {/* Activity Logs Tab */}
                        <TabsContent value="logs">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2">
                                        <Activity className="w-5 h-5" />
                                        Activity Logs
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    {trip.logs && trip.logs.length > 0 ? (
                                        <div className="space-y-4">
                                            {trip.logs.map((log, index) => (
                                                <div key={`log-${log.id}-${index}`} className="flex items-start gap-4 p-3 border rounded-lg">
                                                    <div className="flex-shrink-0 mt-1">
                                                        <div className={`w-3 h-3 rounded-full bg-${log.status_color}-500`}></div>
                                                    </div>
                                                    <div className="flex-1">
                                                        <div className="flex items-center gap-2 mb-1">
                                                            <Badge className={`bg-${log.status_color}-100 text-${log.status_color}-800`}>
                                                                {log.status_label}
                                                            </Badge>
                                                            <span className="text-sm text-gray-500">{log.time_since}</span>
                                                        </div>
                                                        {log.location && (
                                                            <p className="text-sm text-gray-600 mb-1">📍 {log.location}</p>
                                                        )}
                                                        {log.remarks && (
                                                            <p className="text-sm text-gray-600 mb-1">{log.remarks}</p>
                                                        )}
                                                        <p className="text-xs text-gray-500">by {log.logged_by.name}</p>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    ) : (
                                        <div className="text-center py-8">
                                            <Activity className="w-12 h-12 text-gray-400 mx-auto mb-4" />
                                            <p className="text-gray-500">No activity logs available</p>
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        </TabsContent>
                    </Tabs>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}