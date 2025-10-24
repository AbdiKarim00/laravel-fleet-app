import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import { router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Badge } from '@/components/ui/badge';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { 
    FileText, 
    Download, 
    Calendar, 
    TrendingUp, 
    BarChart3,
    PieChart,
    Activity,
    Fuel,
    DollarSign,
    Clock,
    CheckCircle,
    AlertTriangle,
    RefreshCw
} from 'lucide-react';

interface Report {
    id: number;
    report_period: string;
    period_start: string;
    period_end: string;
    period_description: string;
    report_status: string;
    status_label: string;
    total_trips: number;
    completion_rate: number;
    total_distance_km: number;
    total_cost: number;
    average_fuel_efficiency_kmpl: number;
    vehicle_utilization_rate: number;
    maintenance_triggered: number;
    generated_at: string;
    generated_by: {
        name: string;
    };
}

interface ReportSummary {
    period: string;
    total_trips: number;
    completion_rate: number;
    total_distance: number;
    total_cost: number;
    fuel_efficiency: number;
    vehicle_utilization: number;
    maintenance_alerts: number;
}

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

export default function TripReports() {
    const [reports, setReports] = useState<Report[]>([]);
    const [statistics, setStatistics] = useState<Statistics | null>(null);
    const [loading, setLoading] = useState(true);
    const [generating, setGenerating] = useState(false);
    const [selectedPeriod, setSelectedPeriod] = useState('monthly');
    const [selectedStatus, setSelectedStatus] = useState('final');
    const [generateYear, setGenerateYear] = useState(new Date().getFullYear().toString());
    const [generateMonth, setGenerateMonth] = useState((new Date().getMonth() + 1).toString());

    const fetchReports = async () => {
        try {
            const response = await fetch(`/transport/trip-reports?period=${selectedPeriod}&status=${selectedStatus}`);
            const data = await response.json();
            setReports(data.data || []);
        } catch (error) {
            console.error('Failed to fetch reports:', error);
        }
    };

    const fetchStatistics = async () => {
        try {
            const response = await fetch('/transport/trip-completion/statistics');
            const data = await response.json();
            setStatistics(data);
        } catch (error) {
            console.error('Failed to fetch statistics:', error);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchReports();
        fetchStatistics();
    }, [selectedPeriod, selectedStatus]);

    const handleGenerateReport = async () => {
        setGenerating(true);
        try {
            const response = await fetch('/transport/trip-reports/generate-monthly', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify({
                    year: parseInt(generateYear),
                    month: parseInt(generateMonth),
                }),
            });

            const result = await response.json();
            
            if (result.success) {
                fetchReports(); // Refresh the reports list
                alert('Report generated successfully!');
            } else {
                alert('Failed to generate report: ' + result.message);
            }
        } catch (error) {
            console.error('Failed to generate report:', error);
            alert('Failed to generate report');
        } finally {
            setGenerating(false);
        }
    };

    const handleFinalizeReport = async (reportId: number) => {
        try {
            const response = await fetch(`/transport/trip-reports/${reportId}/finalize`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
            });

            const result = await response.json();
            
            if (result.success) {
                fetchReports(); // Refresh the reports list
                alert('Report finalized successfully!');
            } else {
                alert('Failed to finalize report: ' + result.message);
            }
        } catch (error) {
            console.error('Failed to finalize report:', error);
            alert('Failed to finalize report');
        }
    };

    const getStatusColor = (status: string) => {
        switch (status) {
            case 'draft': return 'bg-yellow-100 text-yellow-800';
            case 'final': return 'bg-green-100 text-green-800';
            case 'archived': return 'bg-gray-100 text-gray-800';
            default: return 'bg-gray-100 text-gray-800';
        }
    };

    if (loading) {
        return (
            <AuthenticatedLayout>
                <Head title="Trip Reports" />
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
            <Head title="Trip Reports" />
            
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="flex justify-between items-center mb-6">
                        <div>
                            <h1 className="text-3xl font-bold text-gray-900">Trip Reports</h1>
                            <p className="text-gray-600">Generate and manage fleet performance reports</p>
                        </div>
                        <Button 
                            onClick={() => fetchReports()}
                            variant="outline"
                        >
                            <RefreshCw className="w-4 h-4 mr-2" />
                            Refresh
                        </Button>
                    </div>

                    <Tabs defaultValue="overview" className="space-y-4">
                        <TabsList>
                            <TabsTrigger value="overview">Overview</TabsTrigger>
                            <TabsTrigger value="reports">Reports</TabsTrigger>
                            <TabsTrigger value="generate">Generate</TabsTrigger>
                        </TabsList>

                        {/* Overview Tab */}
                        <TabsContent value="overview">
                            {statistics && (
                                <>
                                    {/* Key Metrics */}
                                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
                                        <Card>
                                            <CardContent className="p-4">
                                                <div className="flex items-center justify-between">
                                                    <div>
                                                        <p className="text-2xl font-bold text-blue-600">
                                                            {statistics.total_completions}
                                                        </p>
                                                        <p className="text-sm text-gray-600">Total Completions</p>
                                                    </div>
                                                    <CheckCircle className="w-8 h-8 text-blue-500" />
                                                </div>
                                            </CardContent>
                                        </Card>

                                        <Card>
                                            <CardContent className="p-4">
                                                <div className="flex items-center justify-between">
                                                    <div>
                                                        <p className="text-2xl font-bold text-green-600">
                                                            {Math.round(statistics.on_time_rate)}%
                                                        </p>
                                                        <p className="text-sm text-gray-600">On-Time Rate</p>
                                                    </div>
                                                    <Clock className="w-8 h-8 text-green-500" />
                                                </div>
                                            </CardContent>
                                        </Card>

                                        <Card>
                                            <CardContent className="p-4">
                                                <div className="flex items-center justify-between">
                                                    <div>
                                                        <p className="text-2xl font-bold text-purple-600">
                                                            {Math.round(statistics.total_distance_km).toLocaleString()}
                                                        </p>
                                                        <p className="text-sm text-gray-600">Total Distance (km)</p>
                                                    </div>
                                                    <Activity className="w-8 h-8 text-purple-500" />
                                                </div>
                                            </CardContent>
                                        </Card>

                                        <Card>
                                            <CardContent className="p-4">
                                                <div className="flex items-center justify-between">
                                                    <div>
                                                        <p className="text-2xl font-bold text-orange-600">
                                                            {Math.round(statistics.average_efficiency * 10) / 10}
                                                        </p>
                                                        <p className="text-sm text-gray-600">Avg Efficiency (km/L)</p>
                                                    </div>
                                                    <Fuel className="w-8 h-8 text-orange-500" />
                                                </div>
                                            </CardContent>
                                        </Card>

                                        <Card>
                                            <CardContent className="p-4">
                                                <div className="flex items-center justify-between">
                                                    <div>
                                                        <p className="text-2xl font-bold text-red-600">
                                                            {statistics.maintenance_required}
                                                        </p>
                                                        <p className="text-sm text-gray-600">Maintenance Alerts</p>
                                                    </div>
                                                    <AlertTriangle className="w-8 h-8 text-red-500" />
                                                </div>
                                            </CardContent>
                                        </Card>
                                    </div>

                                    {/* Performance Summary */}
                                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                        <Card>
                                            <CardHeader>
                                                <CardTitle className="flex items-center gap-2">
                                                    <TrendingUp className="w-5 h-5" />
                                                    Performance Summary
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent>
                                                <div className="space-y-4">
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Verified Completions</span>
                                                        <span className="font-semibold">
                                                            {statistics.verified_completions} / {statistics.total_completions}
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Total Fuel Used</span>
                                                        <span className="font-semibold">
                                                            {Math.round(statistics.total_fuel_used)} L
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Total Cost</span>
                                                        <span className="font-semibold">
                                                            KSh {Math.round(statistics.total_cost).toLocaleString()}
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Average Duration</span>
                                                        <span className="font-semibold">
                                                            {Math.floor(statistics.average_duration / 60)}h {Math.round(statistics.average_duration % 60)}m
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
                                                        <Badge variant={statistics.maintenance_required > 0 ? "destructive" : "secondary"}>
                                                            {statistics.maintenance_required}
                                                        </Badge>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Condition Deterioration</span>
                                                        <Badge variant={statistics.condition_deterioration > 0 ? "destructive" : "secondary"}>
                                                            {statistics.condition_deterioration}
                                                        </Badge>
                                                    </div>
                                                    <div className="flex justify-between items-center">
                                                        <span className="text-gray-600">Unverified Completions</span>
                                                        <Badge variant={(statistics.total_completions - statistics.verified_completions) > 0 ? "destructive" : "secondary"}>
                                                            {statistics.total_completions - statistics.verified_completions}
                                                        </Badge>
                                                    </div>
                                                </div>
                                            </CardContent>
                                        </Card>
                                    </div>
                                </>
                            )}
                        </TabsContent>

                        {/* Reports Tab */}
                        <TabsContent value="reports">
                            <div className="space-y-4">
                                {/* Filters */}
                                <Card>
                                    <CardContent className="p-4">
                                        <div className="flex gap-4 items-end">
                                            <div>
                                                <Label htmlFor="period">Report Period</Label>
                                                <Select value={selectedPeriod} onValueChange={setSelectedPeriod}>
                                                    <SelectTrigger className="w-40">
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="daily">Daily</SelectItem>
                                                        <SelectItem value="weekly">Weekly</SelectItem>
                                                        <SelectItem value="monthly">Monthly</SelectItem>
                                                        <SelectItem value="quarterly">Quarterly</SelectItem>
                                                        <SelectItem value="yearly">Yearly</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                            <div>
                                                <Label htmlFor="status">Status</Label>
                                                <Select value={selectedStatus} onValueChange={setSelectedStatus}>
                                                    <SelectTrigger className="w-32">
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="draft">Draft</SelectItem>
                                                        <SelectItem value="final">Final</SelectItem>
                                                        <SelectItem value="archived">Archived</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>

                                {/* Reports List */}
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <FileText className="w-5 h-5" />
                                            Available Reports
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        {reports.length === 0 ? (
                                            <div className="text-center py-8">
                                                <FileText className="w-12 h-12 text-gray-400 mx-auto mb-4" />
                                                <p className="text-gray-500">No reports found for the selected criteria</p>
                                            </div>
                                        ) : (
                                            <div className="space-y-4">
                                                {reports.map((report) => (
                                                    <div key={report.id} className="border rounded-lg p-4">
                                                        <div className="flex items-center justify-between">
                                                            <div className="flex-1">
                                                                <div className="flex items-center gap-4 mb-2">
                                                                    <h3 className="font-semibold">
                                                                        {report.report_period.charAt(0).toUpperCase() + report.report_period.slice(1)} Report
                                                                    </h3>
                                                                    <Badge className={getStatusColor(report.report_status)}>
                                                                        {report.status_label}
                                                                    </Badge>
                                                                </div>
                                                                
                                                                <p className="text-sm text-gray-600 mb-2">
                                                                    {report.period_description}
                                                                </p>
                                                                
                                                                <div className="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                                                                    <div>
                                                                        <p className="text-gray-600">Total Trips</p>
                                                                        <p className="font-semibold">{report.total_trips}</p>
                                                                    </div>
                                                                    <div>
                                                                        <p className="text-gray-600">Completion Rate</p>
                                                                        <p className="font-semibold">{Math.round(report.completion_rate)}%</p>
                                                                    </div>
                                                                    <div>
                                                                        <p className="text-gray-600">Distance</p>
                                                                        <p className="font-semibold">{Math.round(report.total_distance_km).toLocaleString()} km</p>
                                                                    </div>
                                                                    <div>
                                                                        <p className="text-gray-600">Total Cost</p>
                                                                        <p className="font-semibold">KSh {Math.round(report.total_cost).toLocaleString()}</p>
                                                                    </div>
                                                                </div>
                                                                
                                                                <p className="text-xs text-gray-500 mt-2">
                                                                    Generated by {report.generated_by.name} on {new Date(report.generated_at).toLocaleDateString()}
                                                                </p>
                                                            </div>
                                                            
                                                            <div className="flex gap-2">
                                                                <Button 
                                                                    size="sm" 
                                                                    variant="outline"
                                                                    onClick={() => router.visit(`/transport/trip-reports/${report.id}`)}
                                                                >
                                                                    <FileText className="w-4 h-4 mr-1" />
                                                                    View
                                                                </Button>
                                                                {report.report_status === 'draft' && (
                                                                    <Button 
                                                                        size="sm" 
                                                                        onClick={() => handleFinalizeReport(report.id)}
                                                                        className="bg-green-600 hover:bg-green-700"
                                                                    >
                                                                        <CheckCircle className="w-4 h-4 mr-1" />
                                                                        Finalize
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
                            </div>
                        </TabsContent>

                        {/* Generate Tab */}
                        <TabsContent value="generate">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2">
                                        <Calendar className="w-5 h-5" />
                                        Generate New Report
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-6">
                                    <Alert>
                                        <AlertTriangle className="h-4 w-4" />
                                        <AlertDescription>
                                            Reports are generated based on completed trips within the selected period. 
                                            Ensure all trips for the period are completed and verified before generating the final report.
                                        </AlertDescription>
                                    </Alert>

                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <Label htmlFor="generate_year">Year</Label>
                                            <Select value={generateYear} onValueChange={setGenerateYear}>
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {Array.from({ length: 5 }, (_, i) => {
                                                        const year = new Date().getFullYear() - i;
                                                        return (
                                                            <SelectItem key={year} value={year.toString()}>
                                                                {year}
                                                            </SelectItem>
                                                        );
                                                    })}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        <div>
                                            <Label htmlFor="generate_month">Month</Label>
                                            <Select value={generateMonth} onValueChange={setGenerateMonth}>
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {Array.from({ length: 12 }, (_, i) => {
                                                        const month = i + 1;
                                                        const monthName = new Date(2024, i, 1).toLocaleDateString('en-US', { month: 'long' });
                                                        return (
                                                            <SelectItem key={month} value={month.toString()}>
                                                                {monthName}
                                                            </SelectItem>
                                                        );
                                                    })}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    </div>

                                    <div className="flex justify-end">
                                        <Button 
                                            onClick={handleGenerateReport}
                                            disabled={generating}
                                            className="bg-blue-600 hover:bg-blue-700"
                                        >
                                            {generating ? (
                                                <>
                                                    <RefreshCw className="w-4 h-4 mr-2 animate-spin" />
                                                    Generating...
                                                </>
                                            ) : (
                                                <>
                                                    <FileText className="w-4 h-4 mr-2" />
                                                    Generate Monthly Report
                                                </>
                                            )}
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        </TabsContent>
                    </Tabs>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}