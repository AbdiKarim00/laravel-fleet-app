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
    AlertTriangle, 
    Wrench, 
    Car, 
    Calendar, 
    User,
    MapPin,
    Fuel,
    Clock,
    CheckCircle,
    RefreshCw,
    FileText,
    Eye
} from 'lucide-react';

interface MaintenanceAlert {
    id: number;
    trip_id: number;
    total_distance_km: number;
    fuel_efficiency_kmpl: number;
    vehicle_condition_start: string;
    vehicle_condition_end: string;
    condition_start_label: string;
    condition_end_label: string;
    condition_change: string;
    issues_reported: string;
    maintenance_notes: string;
    completed_at: string;
    is_verified: boolean;
    trip: {
        id: number;
        trip_number: string;
        assignment: {
            driver: {
                id: number;
                name: string;
                phone: string;
            };
            vehicle: {
                id: number;
                registration_number: string;
                make: string;
                model: string;
                current_mileage: number;
            };
        };
    };
}

interface AlertSummary {
    total_count: number;
    by_severity: {
        critical: number;
        high: number;
        medium: number;
        low: number;
    };
    by_type: {
        condition_deterioration: number;
        fuel_efficiency: number;
        mileage_threshold: number;
        reported_issues: number;
    };
}

export default function MaintenanceAlerts() {
    const [alerts, setAlerts] = useState<MaintenanceAlert[]>([]);
    const [summary, setSummary] = useState<AlertSummary | null>(null);
    const [loading, setLoading] = useState(true);
    const [selectedAlert, setSelectedAlert] = useState<MaintenanceAlert | null>(null);

    const fetchAlerts = async () => {
        try {
            const response = await fetch('/transport/trip-completion/maintenance-alerts');
            const data = await response.json();
            setAlerts(data.alerts || []);
            
            // Calculate summary
            const totalCount = data.total_count || 0;
            const bySeverity = {
                critical: data.alerts?.filter((alert: MaintenanceAlert) => getSeverity(alert) === 'critical').length || 0,
                high: data.alerts?.filter((alert: MaintenanceAlert) => getSeverity(alert) === 'high').length || 0,
                medium: data.alerts?.filter((alert: MaintenanceAlert) => getSeverity(alert) === 'medium').length || 0,
                low: data.alerts?.filter((alert: MaintenanceAlert) => getSeverity(alert) === 'low').length || 0,
            };
            
            const byType = {
                condition_deterioration: data.alerts?.filter((alert: MaintenanceAlert) => alert.condition_change === 'deteriorated').length || 0,
                fuel_efficiency: data.alerts?.filter((alert: MaintenanceAlert) => alert.fuel_efficiency_kmpl < 8).length || 0,
                mileage_threshold: data.alerts?.filter((alert: MaintenanceAlert) => alert.trip.assignment.vehicle.current_mileage % 10000 < 100).length || 0,
                reported_issues: data.alerts?.filter((alert: MaintenanceAlert) => alert.issues_reported).length || 0,
            };
            
            setSummary({ total_count: totalCount, by_severity: bySeverity, by_type: byType });
        } catch (error) {
            console.error('Failed to fetch maintenance alerts:', error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchAlerts();
    }, []);

    const getSeverity = (alert: MaintenanceAlert): 'critical' | 'high' | 'medium' | 'low' => {
        let score = 0;
        
        // Condition deterioration
        if (alert.condition_change === 'deteriorated') {
            if (alert.vehicle_condition_end === 'poor') score += 3;
            else if (alert.vehicle_condition_end === 'fair') score += 2;
            else score += 1;
        }
        
        // Fuel efficiency
        if (alert.fuel_efficiency_kmpl < 6) score += 3;
        else if (alert.fuel_efficiency_kmpl < 8) score += 2;
        else if (alert.fuel_efficiency_kmpl < 10) score += 1;
        
        // Issues reported
        if (alert.issues_reported) score += 2;
        
        // Mileage threshold
        if (alert.trip.assignment.vehicle.current_mileage % 10000 < 100) score += 1;
        
        if (score >= 5) return 'critical';
        if (score >= 3) return 'high';
        if (score >= 2) return 'medium';
        return 'low';
    };

    const getSeverityColor = (severity: string) => {
        switch (severity) {
            case 'critical': return 'bg-red-100 text-red-800 border-red-200';
            case 'high': return 'bg-orange-100 text-orange-800 border-orange-200';
            case 'medium': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
            case 'low': return 'bg-blue-100 text-blue-800 border-blue-200';
            default: return 'bg-gray-100 text-gray-800 border-gray-200';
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

    if (loading) {
        return (
            <AuthenticatedLayout>
                <Head title="Maintenance Alerts" />
                <div className="py-12">
                    <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        <div className="flex items-center justify-center h-64">
                            <RefreshCw className="w-8 h-8 animate-spin text-gray-400" />
                        </div>
                    </div>
                </div>
            </AuthenticatedLayout>
        );
    }

    return (
        <AuthenticatedLayout>
            <Head title="Maintenance Alerts" />
            
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="flex justify-between items-center mb-6">
                        <div>
                            <h1 className="text-3xl font-bold text-gray-900">Maintenance Alerts</h1>
                            <p className="text-gray-600">Monitor vehicles requiring maintenance attention</p>
                        </div>
                        <Button onClick={fetchAlerts} variant="outline">
                            <RefreshCw className="w-4 h-4 mr-2" />
                            Refresh
                        </Button>
                    </div>

                    {/* Summary Cards */}
                    {summary && (
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-red-600">
                                                {summary.total_count}
                                            </p>
                                            <p className="text-sm text-gray-600">Total Alerts</p>
                                        </div>
                                        <AlertTriangle className="w-8 h-8 text-red-500" />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-orange-600">
                                                {summary.by_severity.critical + summary.by_severity.high}
                                            </p>
                                            <p className="text-sm text-gray-600">High Priority</p>
                                        </div>
                                        <Wrench className="w-8 h-8 text-orange-500" />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-blue-600">
                                                {summary.by_type.condition_deterioration}
                                            </p>
                                            <p className="text-sm text-gray-600">Condition Issues</p>
                                        </div>
                                        <Car className="w-8 h-8 text-blue-500" />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-green-600">
                                                {summary.by_type.fuel_efficiency}
                                            </p>
                                            <p className="text-sm text-gray-600">Fuel Issues</p>
                                        </div>
                                        <Fuel className="w-8 h-8 text-green-500" />
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    )}

                    <Tabs defaultValue="alerts" className="space-y-4">
                        <TabsList>
                            <TabsTrigger value="alerts">Active Alerts</TabsTrigger>
                            <TabsTrigger value="summary">Summary</TabsTrigger>
                        </TabsList>

                        {/* Active Alerts Tab */}
                        <TabsContent value="alerts">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2">
                                        <AlertTriangle className="w-5 h-5" />
                                        Active Maintenance Alerts
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    {alerts.length === 0 ? (
                                        <div className="text-center py-8">
                                            <CheckCircle className="w-12 h-12 text-green-500 mx-auto mb-4" />
                                            <p className="text-gray-500">No maintenance alerts at the moment</p>
                                            <p className="text-sm text-gray-400">All vehicles are in good condition</p>
                                        </div>
                                    ) : (
                                        <div className="space-y-4">
                                            {alerts.map((alert, index) => {
                                                const severity = getSeverity(alert);
                                                return (
                                                    <div key={`alert-${alert.id}-${index}`} className="border rounded-lg p-4 hover:bg-gray-50">
                                                        <div className="flex items-start justify-between">
                                                            <div className="flex-1">
                                                                <div className="flex items-center gap-4 mb-3">
                                                                    <h3 className="font-semibold text-lg">
                                                                        {alert.trip.assignment.vehicle.make} {alert.trip.assignment.vehicle.model}
                                                                    </h3>
                                                                    <Badge variant="secondary">
                                                                        {alert.trip.assignment.vehicle.registration_number}
                                                                    </Badge>
                                                                    <Badge className={getSeverityColor(severity)}>
                                                                        {severity.toUpperCase()}
                                                                    </Badge>
                                                                    {!alert.is_verified && (
                                                                        <Badge variant="destructive">
                                                                            Unverified
                                                                        </Badge>
                                                                    )}
                                                                </div>

                                                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                                                    <div className="flex items-center gap-2">
                                                                        <User className="w-4 h-4 text-gray-500" />
                                                                        <span className="text-sm">
                                                                            <strong>Driver:</strong> {alert.trip.assignment.driver.name}
                                                                        </span>
                                                                    </div>
                                                                    <div className="flex items-center gap-2">
                                                                        <MapPin className="w-4 h-4 text-gray-500" />
                                                                        <span className="text-sm">
                                                                            <strong>Trip:</strong> #{alert.trip.trip_number}
                                                                        </span>
                                                                    </div>
                                                                    <div className="flex items-center gap-2">
                                                                        <Calendar className="w-4 h-4 text-gray-500" />
                                                                        <span className="text-sm">
                                                                            {new Date(alert.completed_at).toLocaleDateString()}
                                                                        </span>
                                                                    </div>
                                                                </div>

                                                                {/* Alert Details */}
                                                                <div className="bg-gray-50 rounded-lg p-3 mb-4">
                                                                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                                                                        <div>
                                                                            <p className="text-gray-600">Vehicle Condition</p>
                                                                            <div className="flex items-center gap-2">
                                                                                <span className={getConditionColor(alert.vehicle_condition_start)}>
                                                                                    {alert.condition_start_label}
                                                                                </span>
                                                                                <span>→</span>
                                                                                <span className={getConditionColor(alert.vehicle_condition_end)}>
                                                                                    {alert.condition_end_label}
                                                                                </span>
                                                                            </div>
                                                                        </div>
                                                                        <div>
                                                                            <p className="text-gray-600">Fuel Efficiency</p>
                                                                            <p className={`font-semibold ${alert.fuel_efficiency_kmpl < 8 ? 'text-red-600' : 'text-green-600'}`}>
                                                                                {alert.fuel_efficiency_kmpl} km/L
                                                                            </p>
                                                                        </div>
                                                                        <div>
                                                                            <p className="text-gray-600">Distance</p>
                                                                            <p className="font-semibold">{alert.total_distance_km} km</p>
                                                                        </div>
                                                                        <div>
                                                                            <p className="text-gray-600">Current Mileage</p>
                                                                            <p className="font-semibold">
                                                                                {alert.trip.assignment.vehicle.current_mileage?.toLocaleString()} km
                                                                            </p>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                {/* Issues and Notes */}
                                                                {(alert.issues_reported || alert.maintenance_notes) && (
                                                                    <div className="space-y-2">
                                                                        {alert.issues_reported && (
                                                                            <Alert>
                                                                                <AlertTriangle className="h-4 w-4" />
                                                                                <AlertDescription>
                                                                                    <strong>Issues Reported:</strong> {alert.issues_reported}
                                                                                </AlertDescription>
                                                                            </Alert>
                                                                        )}
                                                                        {alert.maintenance_notes && (
                                                                            <div className="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                                                                <p className="text-sm">
                                                                                    <strong>Maintenance Notes:</strong> {alert.maintenance_notes}
                                                                                </p>
                                                                            </div>
                                                                        )}
                                                                    </div>
                                                                )}
                                                            </div>

                                                            <div className="flex gap-2 ml-4">
                                                                <Button 
                                                                    size="sm" 
                                                                    variant="outline"
                                                                    onClick={() => router.visit(`/transport/trips/${alert.trip_id}`)}
                                                                >
                                                                    <Eye className="w-4 h-4 mr-1" />
                                                                    View Trip
                                                                </Button>
                                                                <Button 
                                                                    size="sm" 
                                                                    onClick={() => router.visit(`/transport/vehicles/${alert.trip.assignment.vehicle.id}`)}
                                                                >
                                                                    <Wrench className="w-4 h-4 mr-1" />
                                                                    Schedule Maintenance
                                                                </Button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        </TabsContent>

                        {/* Summary Tab */}
                        <TabsContent value="summary">
                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <AlertTriangle className="w-5 h-5" />
                                            Alerts by Severity
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        {summary && (
                                            <div className="space-y-4">
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Critical</span>
                                                    <Badge className="bg-red-100 text-red-800">
                                                        {summary.by_severity.critical}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">High</span>
                                                    <Badge className="bg-orange-100 text-orange-800">
                                                        {summary.by_severity.high}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Medium</span>
                                                    <Badge className="bg-yellow-100 text-yellow-800">
                                                        {summary.by_severity.medium}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Low</span>
                                                    <Badge className="bg-blue-100 text-blue-800">
                                                        {summary.by_severity.low}
                                                    </Badge>
                                                </div>
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>

                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <Wrench className="w-5 h-5" />
                                            Alerts by Type
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        {summary && (
                                            <div className="space-y-4">
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Condition Deterioration</span>
                                                    <Badge variant="destructive">
                                                        {summary.by_type.condition_deterioration}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Fuel Efficiency Issues</span>
                                                    <Badge variant="destructive">
                                                        {summary.by_type.fuel_efficiency}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Mileage Threshold</span>
                                                    <Badge variant="secondary">
                                                        {summary.by_type.mileage_threshold}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Reported Issues</span>
                                                    <Badge variant="destructive">
                                                        {summary.by_type.reported_issues}
                                                    </Badge>
                                                </div>
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>
                            </div>
                        </TabsContent>
                    </Tabs>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}