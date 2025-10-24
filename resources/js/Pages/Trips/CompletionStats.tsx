import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Badge } from '@/components/ui/badge';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { 
    BarChart3, 
    TrendingUp, 
    TrendingDown,
    Activity, 
    Fuel, 
    DollarSign, 
    Clock,
    CheckCircle,
    AlertTriangle,
    RefreshCw,
    Calendar,
    Target,
    Gauge
} from 'lucide-react';

interface Statistics {
    total_completions: number;
    verified_completions: number;
    maintenance_required: number;
    total_distance_km: number;
    total_fuel_used: number;
    total_cost: number;
    average_efficiency: number;
    average_duration: number;
    on_time_rate: number;
    condition_deterioration: number;
}

interface TrendData {
    period: string;
    completions: number;
    efficiency: number;
    cost: number;
    on_time_rate: number;
}

export default function CompletionStats() {
    const [statistics, setStatistics] = useState<Statistics | null>(null);
    const [trends, setTrends] = useState<TrendData[]>([]);
    const [loading, setLoading] = useState(true);
    const [selectedPeriod, setSelectedPeriod] = useState('month');
    const [selectedDate, setSelectedDate] = useState(new Date().toISOString().split('T')[0]);

    const fetchStatistics = async () => {
        try {
            const response = await fetch(`/transport/trip-completion/statistics?period=${selectedPeriod}&date=${selectedDate}`);
            const data = await response.json();
            setStatistics(data);
        } catch (error) {
            console.error('Failed to fetch statistics:', error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchStatistics();
    }, [selectedPeriod, selectedDate]);

    const getEfficiencyStatus = (efficiency: number) => {
        if (efficiency >= 12) return { status: 'excellent', color: 'text-green-600', icon: TrendingUp };
        if (efficiency >= 10) return { status: 'good', color: 'text-blue-600', icon: TrendingUp };
        if (efficiency >= 8) return { status: 'fair', color: 'text-yellow-600', icon: Activity };
        return { status: 'poor', color: 'text-red-600', icon: TrendingDown };
    };

    const getOnTimeStatus = (rate: number) => {
        if (rate >= 90) return { status: 'excellent', color: 'text-green-600' };
        if (rate >= 80) return { status: 'good', color: 'text-blue-600' };
        if (rate >= 70) return { status: 'fair', color: 'text-yellow-600' };
        return { status: 'poor', color: 'text-red-600' };
    };

    if (loading) {
        return (
            <AuthenticatedLayout>
                <Head title="Completion Statistics" />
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
            <Head title="Completion Statistics" />
            
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="flex justify-between items-center mb-6">
                        <div>
                            <h1 className="text-3xl font-bold text-gray-900">Trip Completion Statistics</h1>
                            <p className="text-gray-600">Analyze fleet performance and completion metrics</p>
                        </div>
                        <div className="flex gap-4">
                            <Select value={selectedPeriod} onValueChange={setSelectedPeriod}>
                                <SelectTrigger className="w-32">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="day">Daily</SelectItem>
                                    <SelectItem value="week">Weekly</SelectItem>
                                    <SelectItem value="month">Monthly</SelectItem>
                                    <SelectItem value="quarter">Quarterly</SelectItem>
                                    <SelectItem value="year">Yearly</SelectItem>
                                </SelectContent>
                            </Select>
                            <Button onClick={fetchStatistics} variant="outline">
                                <RefreshCw className="w-4 h-4 mr-2" />
                                Refresh
                            </Button>
                        </div>
                    </div>

                    {statistics && (
                        <Tabs defaultValue="overview" className="space-y-4">
                            <TabsList>
                                <TabsTrigger value="overview">Overview</TabsTrigger>
                                <TabsTrigger value="performance">Performance</TabsTrigger>
                                <TabsTrigger value="efficiency">Efficiency</TabsTrigger>
                                <TabsTrigger value="issues">Issues</TabsTrigger>
                            </TabsList>

                            {/* Overview Tab */}
                            <TabsContent value="overview">
                                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                                    <Card>
                                        <CardContent className="p-6">
                                            <div className="flex items-center justify-between">
                                                <div>
                                                    <p className="text-sm font-medium text-gray-600">Total Completions</p>
                                                    <p className="text-3xl font-bold text-blue-600">
                                                        {statistics.total_completions}
                                                    </p>
                                                </div>
                                                <CheckCircle className="w-8 h-8 text-blue-500" />
                                            </div>
                                            <div className="mt-4">
                                                <div className="flex items-center text-sm">
                                                    <span className="text-green-600 font-medium">
                                                        {statistics.verified_completions} verified
                                                    </span>
                                                    <span className="text-gray-500 ml-2">
                                                        ({Math.round((statistics.verified_completions / statistics.total_completions) * 100)}%)
                                                    </span>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    <Card>
                                        <CardContent className="p-6">
                                            <div className="flex items-center justify-between">
                                                <div>
                                                    <p className="text-sm font-medium text-gray-600">Distance Covered</p>
                                                    <p className="text-3xl font-bold text-purple-600">
                                                        {Math.round(statistics.total_distance_km).toLocaleString()}
                                                    </p>
                                                    <p className="text-sm text-gray-500">kilometers</p>
                                                </div>
                                                <Activity className="w-8 h-8 text-purple-500" />
                                            </div>
                                            <div className="mt-4">
                                                <div className="text-sm text-gray-600">
                                                    Avg: {Math.round(statistics.total_distance_km / statistics.total_completions)} km/trip
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    <Card>
                                        <CardContent className="p-6">
                                            <div className="flex items-center justify-between">
                                                <div>
                                                    <p className="text-sm font-medium text-gray-600">Total Cost</p>
                                                    <p className="text-3xl font-bold text-green-600">
                                                        KSh {Math.round(statistics.total_cost).toLocaleString()}
                                                    </p>
                                                </div>
                                                <DollarSign className="w-8 h-8 text-green-500" />
                                            </div>
                                            <div className="mt-4">
                                                <div className="text-sm text-gray-600">
                                                    Avg: KSh {Math.round(statistics.total_cost / statistics.total_completions)} per trip
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    <Card>
                                        <CardContent className="p-6">
                                            <div className="flex items-center justify-between">
                                                <div>
                                                    <p className="text-sm font-medium text-gray-600">On-Time Rate</p>
                                                    <p className={`text-3xl font-bold ${getOnTimeStatus(statistics.on_time_rate).color}`}>
                                                        {Math.round(statistics.on_time_rate)}%
                                                    </p>
                                                </div>
                                                <Clock className="w-8 h-8 text-orange-500" />
                                            </div>
                                            <div className="mt-4">
                                                <Badge variant={statistics.on_time_rate >= 80 ? "default" : "destructive"}>
                                                    {getOnTimeStatus(statistics.on_time_rate).status}
                                                </Badge>
                                            </div>
                                        </CardContent>
                                    </Card>
                                </div>

                                {/* Quick Summary */}
                                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <Target className="w-5 h-5" />
                                                Performance Summary
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="space-y-4">
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Average Duration</span>
                                                    <span className="font-semibold">
                                                        {Math.floor(statistics.average_duration / 60)}h {Math.round(statistics.average_duration % 60)}m
                                                    </span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Fuel Efficiency</span>
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-semibold">
                                                            {Math.round(statistics.average_efficiency * 10) / 10} km/L
                                                        </span>
                                                        <Badge variant={statistics.average_efficiency >= 10 ? "default" : "destructive"}>
                                                            {getEfficiencyStatus(statistics.average_efficiency).status}
                                                        </Badge>
                                                    </div>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Total Fuel Used</span>
                                                    <span className="font-semibold">
                                                        {Math.round(statistics.total_fuel_used)} L
                                                    </span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Cost per KM</span>
                                                    <span className="font-semibold">
                                                        KSh {Math.round((statistics.total_cost / statistics.total_distance_km) * 100) / 100}
                                                    </span>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <AlertTriangle className="w-5 h-5" />
                                                Issues & Alerts
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="space-y-4">
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Maintenance Required</span>
                                                    <Badge variant={statistics.maintenance_required > 0 ? "destructive" : "default"}>
                                                        {statistics.maintenance_required} vehicles
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Condition Deterioration</span>
                                                    <Badge variant={statistics.condition_deterioration > 0 ? "destructive" : "default"}>
                                                        {statistics.condition_deterioration} cases
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Unverified Completions</span>
                                                    <Badge variant={(statistics.total_completions - statistics.verified_completions) > 0 ? "destructive" : "default"}>
                                                        {statistics.total_completions - statistics.verified_completions}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Verification Rate</span>
                                                    <span className="font-semibold">
                                                        {Math.round((statistics.verified_completions / statistics.total_completions) * 100)}%
                                                    </span>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>
                                </div>
                            </TabsContent>

                            {/* Performance Tab */}
                            <TabsContent value="performance">
                                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <Clock className="w-5 h-5" />
                                                Time Performance
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="text-center">
                                                <div className={`text-4xl font-bold mb-2 ${getOnTimeStatus(statistics.on_time_rate).color}`}>
                                                    {Math.round(statistics.on_time_rate)}%
                                                </div>
                                                <p className="text-gray-600 mb-4">On-Time Completion Rate</p>
                                                <div className="space-y-2">
                                                    <div className="flex justify-between text-sm">
                                                        <span>Target: 85%</span>
                                                        <span className={statistics.on_time_rate >= 85 ? 'text-green-600' : 'text-red-600'}>
                                                            {statistics.on_time_rate >= 85 ? '✓ Met' : '✗ Below Target'}
                                                        </span>
                                                    </div>
                                                    <div className="w-full bg-gray-200 rounded-full h-2">
                                                        <div 
                                                            className={`h-2 rounded-full ${statistics.on_time_rate >= 85 ? 'bg-green-500' : 'bg-red-500'}`}
                                                            style={{ width: `${Math.min(statistics.on_time_rate, 100)}%` }}
                                                        ></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <CheckCircle className="w-5 h-5" />
                                                Completion Rate
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="text-center">
                                                <div className="text-4xl font-bold mb-2 text-blue-600">
                                                    {Math.round((statistics.verified_completions / statistics.total_completions) * 100)}%
                                                </div>
                                                <p className="text-gray-600 mb-4">Verified Completions</p>
                                                <div className="space-y-2">
                                                    <div className="flex justify-between text-sm">
                                                        <span>Verified: {statistics.verified_completions}</span>
                                                        <span>Total: {statistics.total_completions}</span>
                                                    </div>
                                                    <div className="w-full bg-gray-200 rounded-full h-2">
                                                        <div 
                                                            className="bg-blue-500 h-2 rounded-full"
                                                            style={{ width: `${(statistics.verified_completions / statistics.total_completions) * 100}%` }}
                                                        ></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <Activity className="w-5 h-5" />
                                                Average Duration
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="text-center">
                                                <div className="text-4xl font-bold mb-2 text-purple-600">
                                                    {Math.floor(statistics.average_duration / 60)}h
                                                </div>
                                                <div className="text-2xl font-semibold mb-2 text-purple-500">
                                                    {Math.round(statistics.average_duration % 60)}m
                                                </div>
                                                <p className="text-gray-600 mb-4">Average Trip Duration</p>
                                                <div className="text-sm text-gray-500">
                                                    Based on {statistics.total_completions} completed trips
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>
                                </div>
                            </TabsContent>

                            {/* Efficiency Tab */}
                            <TabsContent value="efficiency">
                                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <Fuel className="w-5 h-5" />
                                                Fuel Efficiency Analysis
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="space-y-6">
                                                <div className="text-center">
                                                    <div className={`text-5xl font-bold mb-2 ${getEfficiencyStatus(statistics.average_efficiency).color}`}>
                                                        {Math.round(statistics.average_efficiency * 10) / 10}
                                                    </div>
                                                    <p className="text-gray-600 mb-4">km/L Average Efficiency</p>
                                                    <Badge variant={statistics.average_efficiency >= 10 ? "default" : "destructive"} className="text-lg px-4 py-2">
                                                        {getEfficiencyStatus(statistics.average_efficiency).status.toUpperCase()}
                                                    </Badge>
                                                </div>

                                                <div className="space-y-4">
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Total Fuel Used</span>
                                                        <span className="font-semibold">{Math.round(statistics.total_fuel_used)} L</span>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Fuel per Trip</span>
                                                        <span className="font-semibold">
                                                            {Math.round((statistics.total_fuel_used / statistics.total_completions) * 10) / 10} L
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Fuel per KM</span>
                                                        <span className="font-semibold">
                                                            {Math.round((statistics.total_fuel_used / statistics.total_distance_km) * 1000) / 1000} L/km
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>

                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <DollarSign className="w-5 h-5" />
                                                Cost Efficiency Analysis
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="space-y-6">
                                                <div className="text-center">
                                                    <div className="text-4xl font-bold mb-2 text-green-600">
                                                        KSh {Math.round((statistics.total_cost / statistics.total_distance_km) * 100) / 100}
                                                    </div>
                                                    <p className="text-gray-600 mb-4">Cost per Kilometer</p>
                                                </div>

                                                <div className="space-y-4">
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Total Cost</span>
                                                        <span className="font-semibold">KSh {Math.round(statistics.total_cost).toLocaleString()}</span>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Cost per Trip</span>
                                                        <span className="font-semibold">
                                                            KSh {Math.round(statistics.total_cost / statistics.total_completions)}
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Distance Covered</span>
                                                        <span className="font-semibold">
                                                            {Math.round(statistics.total_distance_km).toLocaleString()} km
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>
                                </div>
                            </TabsContent>

                            {/* Issues Tab */}
                            <TabsContent value="issues">
                                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <AlertTriangle className="w-5 h-5" />
                                                Maintenance Alerts
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="text-center mb-6">
                                                <div className={`text-5xl font-bold mb-2 ${statistics.maintenance_required > 0 ? 'text-red-600' : 'text-green-600'}`}>
                                                    {statistics.maintenance_required}
                                                </div>
                                                <p className="text-gray-600">Vehicles Requiring Maintenance</p>
                                            </div>

                                            <div className="space-y-4">
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Condition Deterioration</span>
                                                    <Badge variant={statistics.condition_deterioration > 0 ? "destructive" : "default"}>
                                                        {statistics.condition_deterioration} cases
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Maintenance Rate</span>
                                                    <span className="font-semibold">
                                                        {Math.round((statistics.maintenance_required / statistics.total_completions) * 100)}%
                                                    </span>
                                                </div>
                                            </div>

                                            {statistics.maintenance_required > 0 && (
                                                <div className="mt-6">
                                                    <Button 
                                                        className="w-full" 
                                                        variant="outline"
                                                        onClick={() => window.location.href = '/transport/trip-completion/maintenance-alerts'}
                                                    >
                                                        View Maintenance Alerts
                                                    </Button>
                                                </div>
                                            )}
                                        </CardContent>
                                    </Card>

                                    <Card>
                                        <CardHeader>
                                            <CardTitle className="flex items-center gap-2">
                                                <CheckCircle className="w-5 h-5" />
                                                Verification Status
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent>
                                            <div className="text-center mb-6">
                                                <div className="text-5xl font-bold mb-2 text-blue-600">
                                                    {statistics.total_completions - statistics.verified_completions}
                                                </div>
                                                <p className="text-gray-600">Unverified Completions</p>
                                            </div>

                                            <div className="space-y-4">
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Verification Rate</span>
                                                    <span className="font-semibold">
                                                        {Math.round((statistics.verified_completions / statistics.total_completions) * 100)}%
                                                    </span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Verified</span>
                                                    <Badge variant="default">
                                                        {statistics.verified_completions}
                                                    </Badge>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="text-gray-600">Pending</span>
                                                    <Badge variant="destructive">
                                                        {statistics.total_completions - statistics.verified_completions}
                                                    </Badge>
                                                </div>
                                            </div>

                                            <div className="mt-6">
                                                <div className="w-full bg-gray-200 rounded-full h-3">
                                                    <div 
                                                        className="bg-blue-500 h-3 rounded-full"
                                                        style={{ width: `${(statistics.verified_completions / statistics.total_completions) * 100}%` }}
                                                    ></div>
                                                </div>
                                            </div>
                                        </CardContent>
                                    </Card>
                                </div>
                            </TabsContent>
                        </Tabs>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}