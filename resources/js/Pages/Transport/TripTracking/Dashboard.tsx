import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { 
    MapPin, 
    Clock, 
    AlertTriangle, 
    Car, 
    Users, 
    Activity,
    Phone,
    MessageSquare,
    Navigation,
    Fuel,
    Settings
} from 'lucide-react';

interface TripTrackingDashboardProps {
    activeTrips: any[];
    emergencyAlerts: any[];
    routeDeviations: any[];
    fleetSummary: any;
}

export default function TripTrackingDashboard({ 
    activeTrips: initialActiveTrips,
    emergencyAlerts: initialEmergencyAlerts,
    routeDeviations: initialRouteDeviations,
    fleetSummary: initialFleetSummary
}: TripTrackingDashboardProps) {
    const [activeTrips, setActiveTrips] = useState(initialActiveTrips);
    const [emergencyAlerts, setEmergencyAlerts] = useState(initialEmergencyAlerts);
    const [routeDeviations, setRouteDeviations] = useState(initialRouteDeviations);
    const [fleetSummary, setFleetSummary] = useState(initialFleetSummary);
    const [lastUpdated, setLastUpdated] = useState(new Date());
    const [selectedTrip, setSelectedTrip] = useState<any>(null);

    // Auto-refresh every 30 seconds
    useEffect(() => {
        const interval = setInterval(async () => {
            try {
                const response = await fetch('/transport/trip-tracking/data');
                const data = await response.json();
                
                setActiveTrips(data.activeTrips);
                setEmergencyAlerts(data.emergencyAlerts);
                setRouteDeviations(data.routeDeviations);
                setFleetSummary(data.fleetSummary);
                setLastUpdated(new Date(data.lastUpdated));
            } catch (error) {
                console.error('Failed to refresh tracking data:', error);
            }
        }, 30000);

        return () => clearInterval(interval);
    }, []);

    const getStatusColor = (status: string) => {
        switch (status) {
            case 'dispatched': return 'bg-blue-500';
            case 'in_transit': return 'bg-green-500';
            case 'delayed': return 'bg-yellow-500';
            case 'incident': return 'bg-red-500';
            default: return 'bg-gray-500';
        }
    };

    const getSeverityColor = (severity: string) => {
        switch (severity) {
            case 'emergency': return 'bg-red-500 text-white';
            case 'critical': return 'bg-orange-500 text-white';
            case 'warning': return 'bg-yellow-500 text-black';
            default: return 'bg-blue-500 text-white';
        }
    };

    const acknowledgeAlert = async (alertId: number) => {
        try {
            await fetch(`/transport/trip-tracking/alerts/${alertId}/acknowledge`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
            });
            
            setEmergencyAlerts(prev => 
                prev.map(alert => 
                    alert.id === alertId 
                        ? { ...alert, dispatcher_notified: true }
                        : alert
                )
            );
        } catch (error) {
            console.error('Failed to acknowledge alert:', error);
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="font-semibold text-xl text-gray-800 leading-tight">
                        Fleet Dispatcher Dashboard
                    </h2>
                    <div className="flex items-center space-x-4">
                        <Badge variant="outline" className="text-sm">
                            Last Updated: {lastUpdated.toLocaleTimeString()}
                        </Badge>
                        <div className="flex items-center space-x-2">
                            <div className="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                            <span className="text-sm text-gray-600">Live</span>
                        </div>
                    </div>
                </div>
            }
        >
            <Head title="Fleet Dispatcher Dashboard" />

            <div className="py-6">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    
                    {/* Fleet Summary Cards */}
                    <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <Card>
                            <CardContent className="p-4">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-sm font-medium text-gray-600">Active Trips</p>
                                        <p className="text-2xl font-bold text-blue-600">{fleetSummary.active_trips}</p>
                                    </div>
                                    <Car className="h-8 w-8 text-blue-500" />
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="p-4">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-sm font-medium text-gray-600">Available Vehicles</p>
                                        <p className="text-2xl font-bold text-green-600">{fleetSummary.available_vehicles}</p>
                                    </div>
                                    <Activity className="h-8 w-8 text-green-500" />
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="p-4">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-sm font-medium text-gray-600">Emergency Alerts</p>
                                        <p className="text-2xl font-bold text-red-600">{fleetSummary.emergency_alerts_24h}</p>
                                    </div>
                                    <AlertTriangle className="h-8 w-8 text-red-500" />
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="p-4">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-sm font-medium text-gray-600">Fleet Utilization</p>
                                        <p className="text-2xl font-bold text-purple-600">{fleetSummary.utilization_rate}%</p>
                                    </div>
                                    <Users className="h-8 w-8 text-purple-500" />
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    {/* Emergency Alerts Section */}
                    {emergencyAlerts.length > 0 && (
                        <Card className="border-red-200 bg-red-50">
                            <CardHeader>
                                <CardTitle className="text-red-800 flex items-center">
                                    <AlertTriangle className="h-5 w-5 mr-2" />
                                    Emergency Alerts Requiring Attention
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="space-y-3">
                                    {emergencyAlerts.map((alert) => (
                                        <Alert key={alert.id} className="border-red-300">
                                            <AlertDescription>
                                                <div className="flex justify-between items-start">
                                                    <div className="flex-1">
                                                        <div className="flex items-center space-x-2 mb-2">
                                                            <Badge className={getSeverityColor(alert.severity)}>
                                                                {alert.event_label}
                                                            </Badge>
                                                            <span className="text-sm text-gray-600">{alert.time_ago}</span>
                                                        </div>
                                                        <p className="font-medium">
                                                            {alert.vehicle.registration_number} - {alert.driver.name}
                                                        </p>
                                                        <p className="text-sm text-gray-600">{alert.description}</p>
                                                        <p className="text-sm text-gray-500 flex items-center mt-1">
                                                            <MapPin className="h-3 w-3 mr-1" />
                                                            {alert.location}
                                                        </p>
                                                    </div>
                                                    <div className="flex space-x-2">
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => window.open(`tel:${alert.driver.phone}`)}
                                                        >
                                                            <Phone className="h-4 w-4" />
                                                        </Button>
                                                        {!alert.dispatcher_notified && (
                                                            <Button
                                                                size="sm"
                                                                onClick={() => acknowledgeAlert(alert.id)}
                                                            >
                                                                Acknowledge
                                                            </Button>
                                                        )}
                                                    </div>
                                                </div>
                                            </AlertDescription>
                                        </Alert>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        
                        {/* Active Trips */}
                        <div className="lg:col-span-2">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center">
                                        <Navigation className="h-5 w-5 mr-2" />
                                        Active Trips ({activeTrips.length})
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div className="space-y-4">
                                        {activeTrips.map((trip) => (
                                            <div 
                                                key={trip.id} 
                                                className="border rounded-lg p-4 hover:bg-gray-50 cursor-pointer"
                                                onClick={() => setSelectedTrip(trip)}
                                            >
                                                <div className="flex justify-between items-start mb-3">
                                                    <div>
                                                        <div className="flex items-center space-x-2 mb-1">
                                                            <Badge className={getStatusColor(trip.status)}>
                                                                {trip.status.replace('_', ' ').toUpperCase()}
                                                            </Badge>
                                                            <span className="font-medium">{trip.trip_number}</span>
                                                        </div>
                                                        <p className="text-sm text-gray-600">
                                                            {trip.vehicle.registration_number} - {trip.driver.name}
                                                        </p>
                                                    </div>
                                                    <div className="text-right text-sm">
                                                        {trip.current_position && (
                                                            <div className="flex items-center text-green-600">
                                                                <div className="w-2 h-2 bg-green-500 rounded-full mr-1"></div>
                                                                {trip.current_position.speed_kph} km/h
                                                            </div>
                                                        )}
                                                    </div>
                                                </div>

                                                <div className="grid grid-cols-2 gap-4 text-sm">
                                                    <div>
                                                        <p className="text-gray-500">From:</p>
                                                        <p className="font-medium">{trip.route.departure}</p>
                                                    </div>
                                                    <div>
                                                        <p className="text-gray-500">To:</p>
                                                        <p className="font-medium">{trip.route.primary_destination}</p>
                                                    </div>
                                                </div>

                                                {trip.current_position && (
                                                    <div className="mt-3 text-sm text-gray-600">
                                                        <div className="flex items-center">
                                                            <MapPin className="h-3 w-3 mr-1" />
                                                            {trip.current_position.address}
                                                        </div>
                                                        <div className="flex items-center mt-1">
                                                            <Clock className="h-3 w-3 mr-1" />
                                                            Last update: {new Date(trip.current_position.timestamp).toLocaleTimeString()}
                                                        </div>
                                                    </div>
                                                )}

                                                {trip.progress && (
                                                    <div className="mt-3">
                                                        <div className="flex justify-between text-sm mb-1">
                                                            <span>Progress</span>
                                                            <span>{trip.progress.percentage}%</span>
                                                        </div>
                                                        <div className="w-full bg-gray-200 rounded-full h-2">
                                                            <div 
                                                                className={`h-2 rounded-full ${
                                                                    trip.progress.status === 'overdue' ? 'bg-red-500' :
                                                                    trip.progress.status === 'approaching_deadline' ? 'bg-yellow-500' :
                                                                    'bg-green-500'
                                                                }`}
                                                                style={{ width: `${Math.min(trip.progress.percentage, 100)}%` }}
                                                            ></div>
                                                        </div>
                                                    </div>
                                                )}

                                                {trip.alerts && trip.alerts.length > 0 && (
                                                    <div className="mt-3 flex flex-wrap gap-1">
                                                        {trip.alerts.map((alert: any, index: number) => (
                                                            <Badge 
                                                                key={index} 
                                                                variant="outline" 
                                                                className={`text-xs ${getSeverityColor(alert.severity)}`}
                                                            >
                                                                {alert.event_label}
                                                            </Badge>
                                                        ))}
                                                    </div>
                                                )}
                                            </div>
                                        ))}

                                        {activeTrips.length === 0 && (
                                            <div className="text-center py-8 text-gray-500">
                                                <Car className="h-12 w-12 mx-auto mb-4 opacity-50" />
                                                <p>No active trips at the moment</p>
                                            </div>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        </div>

                        {/* Route Deviations & Quick Actions */}
                        <div className="space-y-6">
                            
                            {/* Route Deviations */}
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center">
                                        <AlertTriangle className="h-5 w-5 mr-2 text-yellow-500" />
                                        Route Deviations
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div className="space-y-3">
                                        {routeDeviations.map((deviation) => (
                                            <div key={deviation.id} className="border-l-4 border-yellow-400 pl-3 py-2">
                                                <div className="flex justify-between items-start">
                                                    <div>
                                                        <p className="font-medium text-sm">
                                                            {deviation.registration_number}
                                                        </p>
                                                        <p className="text-xs text-gray-600">
                                                            {deviation.driver_name}
                                                        </p>
                                                        <p className="text-xs text-gray-500 mt-1">
                                                            {Math.round(deviation.deviation_distance)}m off route
                                                        </p>
                                                    </div>
                                                    <Badge 
                                                        variant="outline" 
                                                        className={deviation.severity === 'warning' ? 'border-yellow-400 text-yellow-700' : ''}
                                                    >
                                                        {deviation.time_ago}
                                                    </Badge>
                                                </div>
                                            </div>
                                        ))}

                                        {routeDeviations.length === 0 && (
                                            <div className="text-center py-4 text-gray-500">
                                                <p className="text-sm">All vehicles on route</p>
                                            </div>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>

                            {/* Quick Actions */}
                            <Card>
                                <CardHeader>
                                    <CardTitle>Quick Actions</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div className="space-y-2">
                                        <Button className="w-full justify-start" variant="outline">
                                            <MessageSquare className="h-4 w-4 mr-2" />
                                            Broadcast Message
                                        </Button>
                                        <Button className="w-full justify-start" variant="outline">
                                            <Fuel className="h-4 w-4 mr-2" />
                                            Fuel Status Report
                                        </Button>
                                        <Button className="w-full justify-start" variant="outline">
                                            <Settings className="h-4 w-4 mr-2" />
                                            System Settings
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}