import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Plus, Search, Filter, Download, AlertTriangle, Clock, CheckCircle, XCircle } from 'lucide-react';
import { PageProps } from '@/types';
import { useState } from 'react';

interface MaintenanceRecord {
  id: string;
  vehicle_id: string;
  registration_number: string;
  make_model: string;
  maintenance_type: string;
  description: string;
  scheduled_date: string;
  completed_date: string | null;
  status: 'PENDING' | 'IN_PROGRESS' | 'COMPLETED' | 'OVERDUE';
  priority: 'LOW' | 'MEDIUM' | 'HIGH';
  cost: number | null;
  notes: string | null;
}

interface Props extends PageProps {
  maintenanceRecords: {
    data: MaintenanceRecord[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  filters: {
    search?: string;
    status?: string;
    priority?: string;
  };
}

export default function VehicleMaintenance({ maintenanceRecords, filters }: Props) {
  const [search, setSearch] = useState(filters.search || '');

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    router.get('/vehicles/maintenance', { search }, { preserveState: true });
  };

  const getStatusBadge = (status: string) => {
    const variants = {
      'PENDING': { variant: 'default', icon: <Clock className="h-3 w-3 mr-1" /> },
      'IN_PROGRESS': { variant: 'secondary', icon: <Clock className="h-3 w-3 mr-1" /> },
      'COMPLETED': { variant: 'success', icon: <CheckCircle className="h-3 w-3 mr-1" /> },
      'OVERDUE': { variant: 'destructive', icon: <XCircle className="h-3 w-3 mr-1" /> },
    } as const;

    const { variant, icon } = variants[status as keyof typeof variants] || { variant: 'outline', icon: null };

    return (
      <Badge variant={variant} className="inline-flex items-center">
        {icon}
        {status.replace('_', ' ')}
      </Badge>
    );
  };

  const getPriorityBadge = (priority: string) => {
    const variants = {
      'LOW': 'default',
      'MEDIUM': 'secondary',
      'HIGH': 'destructive',
    } as const;

    return (
      <Badge variant={variants[priority as keyof typeof variants] || 'outline'}>
        {priority}
      </Badge>
    );
  };

  return (
    <DashboardLayout title="Vehicle Maintenance">
      <Head title="Vehicle Maintenance" />
      
      <div className="space-y-6">
        <PageHeader
          title="Vehicle Maintenance"
          description="Schedule and track maintenance activities for your fleet"
        >
          <div className="flex gap-2">
            <Button variant="outline" size="sm">
              <Download className="h-4 w-4 mr-2" />
              Export
            </Button>
            <Button asChild>
              <Link href="/vehicles/maintenance/schedule">
                <Plus className="h-4 w-4 mr-2" />
                Schedule Maintenance
              </Link>
            </Button>
          </div>
        </PageHeader>

        <Card>
          <CardHeader>
            <div className="flex justify-between items-center">
              <div>
                <CardTitle>Maintenance Schedule</CardTitle>
                <CardDescription>
                  {maintenanceRecords.total} total records
                </CardDescription>
              </div>
              <div className="flex items-center gap-2">
                <Badge variant="outline" className="bg-blue-50 text-blue-700 border-blue-200">
                  <AlertTriangle className="h-3 w-3 mr-1" />
                  {maintenanceRecords.data.filter(r => r.status === 'OVERDUE').length} Overdue
                </Badge>
                <Badge variant="outline" className="bg-yellow-50 text-yellow-700 border-yellow-200">
                  <Clock className="h-3 w-3 mr-1" />
                  {maintenanceRecords.data.filter(r => ['PENDING', 'IN_PROGRESS'].includes(r.status)).length} Pending
                </Badge>
              </div>
            </div>
          </CardHeader>
          <CardContent>
            <div className="flex gap-4 mb-6">
              <form onSubmit={handleSearch} className="flex gap-2 flex-1">
                <div className="relative flex-1">
                  <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                  <Input
                    placeholder="Search maintenance records..."
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    className="pl-10"
                  />
                </div>
                <Button type="submit" variant="outline">
                  Search
                </Button>
              </form>
              <Button variant="outline" size="sm">
                <Filter className="h-4 w-4 mr-2" />
                Filters
              </Button>
            </div>

            <div className="rounded-md border">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Vehicle</TableHead>
                    <TableHead>Maintenance Type</TableHead>
                    <TableHead>Description</TableHead>
                    <TableHead>Scheduled Date</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Priority</TableHead>
                    <TableHead>Actions</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {maintenanceRecords.data.length > 0 ? (
                    maintenanceRecords.data.map((record, index) => (
                      <TableRow key={`record-${record.id}-${index}`}>
                        <TableCell className="font-medium">
                          <Link 
                            href={`/vehicles/${record.vehicle_id}`}
                            className="text-blue-600 hover:underline"
                          >
                            {record.registration_number}
                          </Link>
                          <div className="text-sm text-muted-foreground">
                            {record.make_model}
                          </div>
                        </TableCell>
                        <TableCell>{record.maintenance_type}</TableCell>
                        <TableCell className="max-w-[200px] truncate">
                          {record.description || 'No description'}
                        </TableCell>
                        <TableCell>
                          {new Date(record.scheduled_date).toLocaleDateString()}
                        </TableCell>
                        <TableCell>
                          {getStatusBadge(record.status)}
                        </TableCell>
                        <TableCell>
                          {getPriorityBadge(record.priority)}
                        </TableCell>
                        <TableCell>
                          <div className="flex gap-2">
                            <Button variant="outline" size="sm" asChild>
                              <Link href={`/vehicles/maintenance/${record.id}`}>View</Link>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                              <Link href={`/vehicles/maintenance/${record.id}/edit`}>Update</Link>
                            </Button>
                          </div>
                        </TableCell>
                      </TableRow>
                    ))
                  ) : (
                    <TableRow>
                      <TableCell colSpan={7} className="text-center py-12">
                        <p className="text-muted-foreground mb-4">No maintenance records found</p>
                        <Button asChild>
                          <Link href="/vehicles/maintenance/schedule">
                            Schedule Maintenance
                          </Link>
                        </Button>
                      </TableCell>
                    </TableRow>
                  )}
                </TableBody>
              </Table>
            </div>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}
