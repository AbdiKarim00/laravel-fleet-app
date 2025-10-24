import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Plus, Search, Filter, Download, Clock, CheckCircle, XCircle, AlertCircle } from 'lucide-react';
import { Request, PageProps } from '@/types';
import { useState } from 'react';

interface Props extends PageProps {
  requests: {
    data: Request[];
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

export default function VehicleRequestsIndex({ requests, filters }: Props) {
  const [search, setSearch] = useState(filters.search || '');

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    router.get('/vehicle-requests', { search }, { preserveState: true });
  };

  const getStatusBadge = (status: string) => {
    const config = {
      'pending': { variant: 'secondary' as const, icon: <Clock className="h-3 w-3" />, label: 'Pending' },
      'approved': { variant: 'default' as const, icon: <CheckCircle className="h-3 w-3" />, label: 'Approved' },
      'rejected': { variant: 'destructive' as const, icon: <XCircle className="h-3 w-3" />, label: 'Rejected' },
      'in_progress': { variant: 'outline' as const, icon: <AlertCircle className="h-3 w-3" />, label: 'In Progress' },
      'completed': { variant: 'default' as const, icon: <CheckCircle className="h-3 w-3" />, label: 'Completed' },
      'cancelled': { variant: 'secondary' as const, icon: <XCircle className="h-3 w-3" />, label: 'Cancelled' },
    };

    const statusConfig = config[status as keyof typeof config] || config.pending;

    return (
      <Badge variant={statusConfig.variant} className="flex items-center gap-1">
        {statusConfig.icon}
        {statusConfig.label}
      </Badge>
    );
  };

  const getPriorityBadge = (priority: string) => {
    const variants = {
      'low': 'outline',
      'medium': 'secondary',
      'high': 'default',
      'urgent': 'destructive'
    } as const;

    return (
      <Badge variant={variants[priority as keyof typeof variants] || 'outline'}>
        {priority.charAt(0).toUpperCase() + priority.slice(1)}
      </Badge>
    );
  };

  const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-KE');
  };

  return (
    <DashboardLayout title="Vehicle Requests">
      <Head title="Vehicle Requests" />
      
      <div className="space-y-6">
        <PageHeader
          title="Vehicle Requests"
          description="Manage vehicle requests and approvals"
        >
          <div className="flex gap-2">
            <Button variant="outline" size="sm">
              <Download className="h-4 w-4 mr-2" />
              Export
            </Button>
            <Button asChild>
              <Link href="/vehicle-requests/create">
                <Plus className="h-4 w-4 mr-2" />
                New Request
              </Link>
            </Button>
          </div>
        </PageHeader>

        <Card>
          <CardHeader>
            <CardTitle>Request Overview</CardTitle>
            <CardDescription>
              Total: {requests.total} requests
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="flex gap-4 mb-6">
              <form onSubmit={handleSearch} className="flex gap-2 flex-1">
                <div className="relative flex-1">
                  <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                  <Input
                    placeholder="Search requests..."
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
                    <TableHead>Request ID</TableHead>
                    <TableHead>Title</TableHead>
                    <TableHead>Requester</TableHead>
                    <TableHead>Priority</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Date</TableHead>
                    <TableHead>Actions</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {requests.data.map((request) => (
                    <TableRow key={request.id}>
                      <TableCell className="font-medium">
                        <Link 
                          href={`/vehicle-requests/${request.id}`}
                          className="text-blue-600 hover:underline"
                        >
                          #{request.id.slice(0, 8)}
                        </Link>
                      </TableCell>
                      <TableCell>
                        <div>
                          <p className="font-medium">{request.title}</p>
                          {request.description && (
                            <p className="text-sm text-muted-foreground truncate max-w-xs">
                              {request.description}
                            </p>
                          )}
                        </div>
                      </TableCell>
                      <TableCell>
                        {request.user_id ? `User ${request.user_id}` : 'Unknown'}
                      </TableCell>
                      <TableCell>
                        {getPriorityBadge(request.priority)}
                      </TableCell>
                      <TableCell>
                        {getStatusBadge(request.status)}
                      </TableCell>
                      <TableCell>
                        <div>
                          <p>{formatDate(request.created_at)}</p>
                          {request.due_date && (
                            <p className="text-sm text-muted-foreground">
                              Due: {formatDate(request.due_date)}
                            </p>
                          )}
                        </div>
                      </TableCell>
                      <TableCell>
                        <div className="flex gap-2">
                          <Button variant="outline" size="sm" asChild>
                            <Link href={`/vehicle-requests/${request.id}`}>View</Link>
                          </Button>
                          {request.status === 'pending' && (
                            <Button variant="outline" size="sm" asChild>
                              <Link href={`/vehicle-requests/${request.id}/edit`}>Edit</Link>
                            </Button>
                          )}
                        </div>
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>

            {requests.data.length === 0 && (
              <div className="text-center py-12">
                <p className="text-muted-foreground mb-4">No requests found</p>
                <Button asChild>
                  <Link href="/vehicle-requests/create">Create your first request</Link>
                </Button>
              </div>
            )}
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}