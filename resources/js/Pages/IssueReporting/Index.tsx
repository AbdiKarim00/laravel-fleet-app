import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { AlertTriangle, Clock, Wrench, CheckCircle, Plus, Search } from 'lucide-react';

interface Incident {
    id: string;
    category: string;
    category_label: string;
    description: string;
    status: string;
    priority: string;
    impact_level: string;
    created_at: string;
    reporter: {
        name: string;
    };
    vehicle?: {
        registration_number: string;
        make_model: string;
    };
    transport_officer?: {
        name: string;
    };
    requires_backup_vehicle: boolean;
    repair_duration?: number;
}

interface Stats {
    total: number;
    reported: number;
    in_progress: number;
    under_repair: number;
    requiring_attention: number;
    mechanical_issues: number;
}

interface Props {
    incidents: {
        data: Incident[];
        links: any[];
        meta: any;
    };
    stats: Stats;
    filters: {
        status?: string;
        category?: string;
        priority?: string;
    };
    categories: Record<string, string>;
    statuses: Record<string, string>;
    priorities: Record<string, string>;
}

export default function IssueReportingIndex({ incidents, stats, filters, categories, statuses, priorities }: Props) {
    const [searchTerm, setSearchTerm] = useState('');
    const [selectedStatus, setSelectedStatus] = useState(filters.status || '');
    const [selectedCategory, setSelectedCategory] = useState(filters.category || '');
    const [selectedPriority, setSelectedPriority] = useState(filters.priority || '');

    const handleFilter = () => {
        router.get('/issues', {
            status: selectedStatus,
            category: selectedCategory,
            priority: selectedPriority,
            search: searchTerm,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const clearFilters = () => {
        setSelectedStatus('');
        setSelectedCategory('');
        setSelectedPriority('');
        setSearchTerm('');
        router.get('/issues');
    };

    const getStatusBadgeVariant = (status: string) => {
        switch (status) {
            case 'reported': return 'destructive';
            case 'in_progress': return 'default';
            case 'resolved': return 'secondary';
            case 'closed': return 'outline';
            default: return 'default';
        }
    };

    const getPriorityBadgeVariant = (priority: string) => {
        switch (priority) {
            case 'critical': return 'destructive';
            case 'high': return 'destructive';
            case 'medium': return 'default';
            case 'low': return 'secondary';
            default: return 'default';
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="font-semibold text-xl text-gray-800 leading-tight">
                        Issue Reporting
                    </h2>
                    <Link href="/issues/create">
                        <Button>
                            <Plus className="w-4 h-4 mr-2" />
                            Report Issue
                        </Button>
                    </Link>
                </div>
            }
        >
            <Head title="Issue Reporting" />

            <div className="py-6">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    
                    {/* Statistics Cards */}
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium">Total Issues</CardTitle>
                                <AlertTriangle className="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold">{stats.total}</div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium">Reported</CardTitle>
                                <AlertTriangle className="h-4 w-4 text-red-500" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold text-red-600">{stats.reported}</div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium">In Progress</CardTitle>
                                <Clock className="h-4 w-4 text-blue-500" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold text-blue-600">{stats.in_progress}</div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium">Under Repair</CardTitle>
                                <Wrench className="h-4 w-4 text-orange-500" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold text-orange-600">{stats.under_repair}</div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium">Need Attention</CardTitle>
                                <AlertTriangle className="h-4 w-4 text-red-500" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold text-red-600">{stats.requiring_attention}</div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium">Mechanical</CardTitle>
                                <Wrench className="h-4 w-4 text-gray-500" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold">{stats.mechanical_issues}</div>
                            </CardContent>
                        </Card>
                    </div>

                    {/* Filters */}
                    <Card>
                        <CardHeader>
                            <CardTitle>Filter Issues</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div>
                                    <Input
                                        placeholder="Search issues..."
                                        value={searchTerm}
                                        onChange={(e) => setSearchTerm(e.target.value)}
                                        className="w-full"
                                    />
                                </div>
                                
                                <Select value={selectedStatus} onValueChange={setSelectedStatus}>
                                    <SelectTrigger>
                                        <SelectValue placeholder="All Statuses" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="">All Statuses</SelectItem>
                                        {Object.entries(statuses).map(([key, label]) => (
                                            <SelectItem key={key} value={key}>{label}</SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>

                                <Select value={selectedCategory} onValueChange={setSelectedCategory}>
                                    <SelectTrigger>
                                        <SelectValue placeholder="All Categories" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="">All Categories</SelectItem>
                                        {Object.entries(categories).map(([key, label]) => (
                                            <SelectItem key={key} value={key}>{label}</SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>

                                <Select value={selectedPriority} onValueChange={setSelectedPriority}>
                                    <SelectTrigger>
                                        <SelectValue placeholder="All Priorities" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="">All Priorities</SelectItem>
                                        {Object.entries(priorities).map(([key, label]) => (
                                            <SelectItem key={key} value={key}>{label}</SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            
                            <div className="flex gap-2 mt-4">
                                <Button onClick={handleFilter}>
                                    <Search className="w-4 h-4 mr-2" />
                                    Apply Filters
                                </Button>
                                <Button variant="outline" onClick={clearFilters}>
                                    Clear Filters
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Issues List */}
                    <Card>
                        <CardHeader>
                            <CardTitle>Recent Issues</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="space-y-4">
                                {incidents.data.map((incident) => (
                                    <div key={incident.id} className="border rounded-lg p-4 hover:bg-gray-50">
                                        <div className="flex justify-between items-start">
                                            <div className="flex-1">
                                                <div className="flex items-center gap-2 mb-2">
                                                    <Badge variant={getStatusBadgeVariant(incident.status)}>
                                                        {statuses[incident.status]}
                                                    </Badge>
                                                    <Badge variant={getPriorityBadgeVariant(incident.priority)}>
                                                        {priorities[incident.priority]}
                                                    </Badge>
                                                    <Badge variant="outline">
                                                        {incident.category_label}
                                                    </Badge>
                                                    {incident.requires_backup_vehicle && (
                                                        <Badge variant="secondary">Backup Vehicle Required</Badge>
                                                    )}
                                                </div>
                                                
                                                <h3 className="font-medium text-gray-900 mb-1">
                                                    {incident.description}
                                                </h3>
                                                
                                                <div className="text-sm text-gray-600 space-y-1">
                                                    <p>Reported by: {incident.reporter.name}</p>
                                                    {incident.vehicle && (
                                                        <p>Vehicle: {incident.vehicle.registration_number} ({incident.vehicle.make_model})</p>
                                                    )}
                                                    {incident.transport_officer && (
                                                        <p>Transport Officer: {incident.transport_officer.name}</p>
                                                    )}
                                                    <p>Reported: {new Date(incident.created_at).toLocaleString()}</p>
                                                    {incident.repair_duration && (
                                                        <p>Repair Duration: {incident.repair_duration} hours</p>
                                                    )}
                                                </div>
                                            </div>
                                            
                                            <div className="ml-4">
                                                <Link href={`/issues/${incident.id}`}>
                                                    <Button variant="outline" size="sm">
                                                        View Details
                                                    </Button>
                                                </Link>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                                
                                {incidents.data.length === 0 && (
                                    <div className="text-center py-8 text-gray-500">
                                        No issues found matching your criteria.
                                    </div>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}