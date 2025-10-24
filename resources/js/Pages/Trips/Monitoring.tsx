import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { 
    MapPin, 
    Clock, 
    AlertTriangle, 
    CheckCircle, 
    Navigation,
    RefreshCw,
    Eye,
    Plus,
    FileText,
    BarChart3
} from 'lucide-react';

interface TripLog {
    id: number;
    status_update: string;
    status_label: string;
    status_color: string;
    status_icon: string;
    location?: string;
    logged_at: string;
    time_since: string;
    remarks?: string;
    logged_by?: {
        name: string;
    };
    trip: {
        id: number;
        driver?: {
            name: string;
        };
        vehicle?: {
            registration_number: string;
        };
    };
}

interface Trip {
    id: number;
    trip_number: string;
    status: string;
    origin: string;
    destination: string;
    departure_time: string;
    assignment: {
        driver?: {
            name: string;
        };
        vehicle?: {
            registration_number: string;
        };
    };
    latest_log?: TripLog;
}

interface Statistics {
    active_trips: number;
    completed_today: number;
    delayed_trips: number;
    incidents_today: number;
    unverified_logs: number;
}

interface MonitoringData {
    active_trips: Trip[];
    recent_logs: TripLog[];
    statistics: Statistics;
}

export default function TripMonitoring() {
    const [data, setData] = useState<MonitoringData | null>(null);
    const [loading, setLoading] = useState(true);
    const [refreshing, setRefreshing] = useState(false);

    const fetchData = async () => {
        try {
            const response = await fetch('/transport/trip-monitoring');
            const result = await response.json();
            setData(result);
        } catch (error) {
            console.error('Failed to fetch monitoring data:', error);
        } finally {
            setLoading(false);
            setRefreshing(false);
        }
    };

    const handleRefresh = () => {
        setRefreshing(true);
        fetchData();
    };

    useEffect(() => {
        fetchData();
        
        // Auto-refresh every 30 seconds
        const interval = setInterval(fetchData, 30000);
        return () => clearInterval(interval);
    }, []);

    const getStatusColor = (status: string) => {
        const colors: Record<string, string> = {
            'info': 'bg-blue-100 text-blue-800',
            'primary': 'bg-indigo-100 text-indigo-800',
            'success': 'bg-green-100 text-green-800',
            'warning': 'bg-yellow-100 text-yellow-800',
            'error': 'bg-red-100 text-red-800',
            'neutral': 'bg-gray-100 text-gray-800',
        };
        return colors[status] || colors.neutral;
    };

    const getStatusIcon = (icon: string) => {
        const icons: Record<string, React.ReactNode> = {
            'play-circle': <CheckCircle className="w-4 h-4" />,
            'navigation': <Navigation className="w-4 h-4" />,
            'map-pin': <MapPin className="w-4 h-4" />,
            'clock': <Clock className="w-4 h-4" />,
            'alert-triangle': <AlertTriangle className="w-4 h-4" />,
            'check-circle': <CheckCircle className="w-4 h-4" />,
        };
        return icons[icon] || <CheckCircle className="w-4 h-4" />;
    };

    if (loading) {
        return (
            <AuthenticatedLayout>
                <Head title="Trip Monitoring" />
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
            <Head title="Trip Monitoring" />
            
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="flex justify-between items-center mb-6">
                        <div>
                            <h1 className="text-3xl font-bold text-gray-900">Trip Monitoring</h1>
                            <div className="flex gap-4 mt-2">
                                <Button 
                                    variant="outline" 
                                    size="sm"
                                    onClick={() => window.location.href = '/transport/trips/reports'}
                                >
                                    <FileText className="w-4 h-4 mr-1" />
                                    Reports
                                </Button>
                                <Button 
                                    variant="outline" 
                                    size="sm"
                                    onClick={() => window.location.href = '/transport/trips/completion-stats'}
                                >
                                    <BarChart3 className="w-4 h-4 mr-1" />
                                    Statistics
                                </Button>
                                <Button 
                                    variant="outline" 
                                    size="sm"
                                    onClick={() => window.location.href = '/transport/trips/maintenance-alerts'}
                                >
                                    <AlertTriangle className="w-4 h-4 mr-1" />
                                    Maintenance
                                </Button>
                            </div>
                        </div>
                        <Button 
                            onClick={handleRefresh} 
                            disabled={refreshing}
                            variant="outline"
                        >
                            <RefreshCw className={`w-4 h-4 mr-2 ${refreshing ? 'animate-spin' : ''}`} />
                            Refresh
                        </Button>
                    </div>

                    {/* Statistics Cards */}
                    {data?.statistics && (
                        <div className="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-blue-600">
                                                {data.statistics.active_trips}
                                            </p>
                                            <p className="text-sm text-gray-600">Active Trips</p>
                                        </div>
                                        <Navigation className="w-8 h-8 text-blue-500" />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-green-600">
                                                {data.statistics.completed_today}
                                            </p>
                                            <p className="text-sm text-gray-600">Completed Today</p>
                                        </div>
                                        <CheckCircle className="w-8 h-8 text-green-500" />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-yellow-600">
                                                {data.statistics.delayed_trips}
                                            </p>
                                            <p className="text-sm text-gray-600">Delayed</p>
                                        </div>
                                        <Clock className="w-8 h-8 text-yellow-500" />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-red-600">
                                                {data.statistics.incidents_today}
                                            </p>
                                            <p className="text-sm text-gray-600">Incidents</p>
                                        </div>
                                        <AlertTriangle className="w-8 h-8 text-red-500" />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="p-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-2xl font-bold text-gray-600">
                                                {data.statistics.unverified_logs}
                                            </p>
                                            <p className="text-sm text-gray-600">Unverified</p>
                                        </div>
                                        <Eye className="w-8 h-8 text-gray-500" />
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    )}

                    <Tabs defaultValue="active-trips" className="space-y-4">
                        <TabsList>
                            <TabsTrigger value="active-trips">Active Trips</TabsTrigger>
                            <TabsTrigger value="recent-activity">Recent Activity</TabsTrigger>
                        </TabsList>

                        <TabsContent value="active-trips">
                            <Card>
                                <CardHeader>
                                    <CardTitle>Active Trips</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    {data?.active_trips?.length === 0 ? (
                                        <div className="text-center py-8">
                                            <Navigation className="w-12 h-12 text-gray-400 mx-auto mb-4" />
                                            <p className="text-gray-500">No active trips at the moment</p>
                                        </div>
                                    ) : (
                                        <div className="space-y-4">
                                            {data?.active_trips?.map((trip) => (
                                                <div key={trip.id} className="border rounded-lg p-4 hover:bg-gray-50">
                                                    <div className="flex items-center justify-between">
                                                        <div className="flex-1">
                                                            <div className="flex items-center gap-4 mb-2">
                                                                <h3 className="font-semibold">#{trip.trip_number}</h3>
                                                                <Badge variant="secondary">
                                                                    {trip.assignment?.vehicle?.registration_number || 'N/A'}
                                                                </Badge>
                                                                <span className="text-sm text-gray-600">
                                                                    {trip.assignment?.driver?.name || 'N/A'}
                                                                </span>
                                                            </div>
                                                            
                                                            <div className="text-sm text-gray-600 mb-2">
                                                                <strong>From:</strong> {trip.origin} → <strong>To:</strong> {trip.destination}
                                                            </div>
                                                            
                                                            <div className="flex items-center gap-4">
                                                                {trip.latest_log ? (
                                                                    <>
                                                                        <Badge className={getStatusColor(trip.latest_log.status_color)}>
                                                                            {getStatusIcon(trip.latest_log.status_icon)}
                                                                            <span className="ml-1">{trip.latest_log.status_label}</span>
                                                                        </Badge>
                                                                        <span className="text-xs text-gray-500">
                                                                            {trip.latest_log.time_since}
                                                                        </span>
                                                                        {trip.latest_log.location && (
                                                                            <span className="text-xs text-gray-500">
                                                                                📍 {trip.latest_log.location}
                                                                            </span>
                                                                        )}
                                                                    </>
                                                                ) : (
                                                                    <Badge variant="secondary">{trip.status}</Badge>
                                                                )}
                                                            </div>
                                                        </div>
                                                        
                                                        <div className="flex gap-2">
                                                            <Button 
                                                                size="sm" 
                                                                variant="outline"
                                                                onClick={() => window.location.href = `/transport/trips/${trip.id}`}
                                                            >
                                                                <Eye className="w-4 h-4" />
                                                            </Button>
                                                            {(trip.status === 'in_transit' || trip.status === 'in_progress') && (
                                                                <Button 
                                                                    size="sm" 
                                                                    className="bg-green-600 hover:bg-green-700"
                                                                    onClick={() => window.location.href = `/transport/trips/${trip.id}/complete`}
                                                                >
                                                                    <CheckCircle className="w-4 h-4" />
                                                                </Button>
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        </TabsContent>

                        <TabsContent value="recent-activity">
                            <Card>
                                <CardHeader>
                                    <CardTitle>Recent Activity</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    {data?.recent_logs?.length === 0 ? (
                                        <div className="text-center py-8">
                                            <Clock className="w-12 h-12 text-gray-400 mx-auto mb-4" />
                                            <p className="text-gray-500">No recent activity</p>
                                        </div>
                                    ) : (
                                        <div className="space-y-4">
                                            {data?.recent_logs?.map((log) => (
                                                <div key={log.id} className="flex items-start gap-4 p-3 border rounded-lg">
                                                    <div className="flex-shrink-0 mt-1">
                                                        {getStatusIcon(log.status_icon)}
                                                    </div>
                                                    <div className="flex-1">
                                                        <div className="flex items-center gap-2 mb-1">
                                                            <Badge className={getStatusColor(log.status_color)}>
                                                                {log.status_label}
                                                            </Badge>
                                                            <span className="text-sm font-medium">
                                                                Trip #{log.trip.id}
                                                            </span>
                                                            <span className="text-sm text-gray-500">
                                                                {log.trip.driver?.name || 'Unknown Driver'}
                                                            </span>
                                                        </div>
                                                        
                                                        {log.location && (
                                                            <p className="text-sm text-gray-600 mb-1">
                                                                📍 {log.location}
                                                            </p>
                                                        )}
                                                        
                                                        {log.remarks && (
                                                            <p className="text-sm text-gray-600 mb-1">
                                                                {log.remarks}
                                                            </p>
                                                        )}
                                                        
                                                        <div className="flex items-center gap-4 text-xs text-gray-500">
                                                            <span>{log.time_since}</span>
                                                            {log.logged_by && (
                                                                <span>by {log.logged_by.name}</span>
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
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