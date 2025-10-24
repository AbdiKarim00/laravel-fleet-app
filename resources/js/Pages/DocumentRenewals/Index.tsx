import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { 
  Plus, 
  Search, 
  Filter, 
  Download, 
  FileText, 
  User, 
  Car, 
  Calendar,
  CheckCircle,
  XCircle,
  Clock,
  Eye,
  MoreHorizontal
} from 'lucide-react';
import { PageProps } from '@/types';
import { DocumentRenewal, PaginatedDocumentRenewals, DocumentRenewalFilters } from '@/types/document-renewal';
import { useState } from 'react';
import { format } from 'date-fns';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

interface Props extends PageProps {
  renewals: PaginatedDocumentRenewals;
  filters: DocumentRenewalFilters;
  stats: {
    total: number;
    pending: number;
    approved: number;
    rejected: number;
  };
}

export default function DocumentRenewalsIndex({ renewals, filters, stats }: Props) {
  const [search, setSearch] = useState(filters.search || '');
  const [statusFilter, setStatusFilter] = useState(filters.status || '');
  const [documentTypeFilter, setDocumentTypeFilter] = useState(filters.document_type || '');
  const [renewableTypeFilter, setRenewableTypeFilter] = useState(filters.renewable_type || '');

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    applyFilters();
  };

  const applyFilters = () => {
    const params: any = {};
    if (search) params.search = search;
    if (statusFilter) params.status = statusFilter;
    if (documentTypeFilter) params.document_type = documentTypeFilter;
    if (renewableTypeFilter) params.renewable_type = renewableTypeFilter;

    router.get('/document-renewals', params, { preserveState: true });
  };

  const clearFilters = () => {
    setSearch('');
    setStatusFilter('');
    setDocumentTypeFilter('');
    setRenewableTypeFilter('');
    router.get('/document-renewals', {}, { preserveState: true });
  };

  const getStatusBadge = (status: DocumentRenewal['status']) => {
    const variants = {
      'pending': { variant: 'maintenance', label: 'Pending', icon: Clock },
      'approved': { variant: 'available', label: 'Approved', icon: CheckCircle },
      'rejected': { variant: 'damaged', label: 'Rejected', icon: XCircle },
    } as const;

    const { variant, label, icon: Icon } = variants[status];
    return (
      <Badge variant={variant} className="flex items-center gap-1">
        <Icon className="h-3 w-3" />
        {label}
      </Badge>
    );
  };

  const getDocumentTypeBadge = (type: DocumentRenewal['document_type']) => {
    const variants = {
      'license': { variant: 'secondary', label: 'License' },
      'insurance': { variant: 'outline', label: 'Insurance' },
    } as const;

    const { variant, label } = variants[type];
    return <Badge variant={variant}>{label}</Badge>;
  };

  const getRenewableTypeIcon = (type: string) => {
    return type === 'Driver' ? <User className="h-4 w-4" /> : <Car className="h-4 w-4" />;
  };

  const formatDate = (dateString: string) => {
    return format(new Date(dateString), 'MMM dd, yyyy');
  };

  const handleApprove = (renewal: DocumentRenewal) => {
    router.post(`/document-renewals/${renewal.id}/approve`, {}, {
      onSuccess: () => {
        // Handle success
      }
    });
  };

  const handleReject = (renewal: DocumentRenewal) => {
    router.post(`/document-renewals/${renewal.id}/reject`, {}, {
      onSuccess: () => {
        // Handle success
      }
    });
  };

  return (
    <DashboardLayout title="Document Renewals">
      <Head title="Document Renewals" />
      
      <div className="space-y-6">
        <PageHeader
          title="Document Renewals"
          description="Manage license and insurance document renewal requests"
        >
          <div className="flex gap-2">
            <Button variant="outline" size="sm">
              <Download className="h-4 w-4 mr-2" />
              Export
            </Button>
            <Button asChild>
              <Link href="/document-renewals/create">
                <Plus className="h-4 w-4 mr-2" />
                Submit Renewal
              </Link>
            </Button>
          </div>
        </PageHeader>

        {/* Stats Cards */}
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <Card>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
              <CardTitle className="text-sm font-medium">Total Renewals</CardTitle>
              <FileText className="h-4 w-4 text-muted-foreground" />
            </CardHeader>
            <CardContent>
              <div className="text-2xl font-bold">{stats.total}</div>
            </CardContent>
          </Card>
          <Card>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
              <CardTitle className="text-sm font-medium">Pending</CardTitle>
              <Clock className="h-4 w-4 text-yellow-600" />
            </CardHeader>
            <CardContent>
              <div className="text-2xl font-bold text-yellow-600">{stats.pending}</div>
            </CardContent>
          </Card>
          <Card>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
              <CardTitle className="text-sm font-medium">Approved</CardTitle>
              <CheckCircle className="h-4 w-4 text-green-600" />
            </CardHeader>
            <CardContent>
              <div className="text-2xl font-bold text-green-600">{stats.approved}</div>
            </CardContent>
          </Card>
          <Card>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
              <CardTitle className="text-sm font-medium">Rejected</CardTitle>
              <XCircle className="h-4 w-4 text-red-600" />
            </CardHeader>
            <CardContent>
              <div className="text-2xl font-bold text-red-600">{stats.rejected}</div>
            </CardContent>
          </Card>
        </div>

        {/* Filters */}
        <Card>
          <CardHeader>
            <CardTitle className="text-lg">Filters</CardTitle>
          </CardHeader>
          <CardContent>
            <form onSubmit={handleSearch} className="space-y-4">
              <div className="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div className="relative">
                  <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                  <Input
                    placeholder="Search renewals..."
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    className="pl-10"
                  />
                </div>
                <Select value={statusFilter} onValueChange={setStatusFilter}>
                  <SelectTrigger>
                    <SelectValue placeholder="All Statuses" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="">All Statuses</SelectItem>
                    <SelectItem value="pending">Pending</SelectItem>
                    <SelectItem value="approved">Approved</SelectItem>
                    <SelectItem value="rejected">Rejected</SelectItem>
                  </SelectContent>
                </Select>
                <Select value={documentTypeFilter} onValueChange={setDocumentTypeFilter}>
                  <SelectTrigger>
                    <SelectValue placeholder="All Document Types" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="">All Document Types</SelectItem>
                    <SelectItem value="license">License</SelectItem>
                    <SelectItem value="insurance">Insurance</SelectItem>
                  </SelectContent>
                </Select>
                <Select value={renewableTypeFilter} onValueChange={setRenewableTypeFilter}>
                  <SelectTrigger>
                    <SelectValue placeholder="All Types" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="">All Types</SelectItem>
                    <SelectItem value="driver">Drivers</SelectItem>
                    <SelectItem value="vehicle">Vehicles</SelectItem>
                  </SelectContent>
                </Select>
                <div className="flex gap-2">
                  <Button type="submit" size="sm">
                    <Filter className="h-4 w-4 mr-2" />
                    Apply
                  </Button>
                  <Button type="button" variant="outline" size="sm" onClick={clearFilters}>
                    Clear
                  </Button>
                </div>
              </div>
            </form>
          </CardContent>
        </Card>

        {/* Renewals Table */}
        <Card>
          <CardHeader>
            <CardTitle>Document Renewals</CardTitle>
            <CardDescription>
              Showing {renewals.from} to {renewals.to} of {renewals.total} renewals
            </CardDescription>
          </CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Subject</TableHead>
                  <TableHead>Document Type</TableHead>
                  <TableHead>Previous Expiry</TableHead>
                  <TableHead>New Expiry</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Submitted By</TableHead>
                  <TableHead>Submitted Date</TableHead>
                  <TableHead className="text-right">Actions</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {renewals.data.length === 0 ? (
                  <TableRow>
                    <TableCell colSpan={8} className="text-center py-8 text-muted-foreground">
                      No document renewals found
                    </TableCell>
                  </TableRow>
                ) : (
                  renewals.data.map((renewal) => (
                    <TableRow key={renewal.id}>
                      <TableCell>
                        <div className="flex items-center gap-2">
                          {getRenewableTypeIcon(renewal.renewable.type)}
                          <div>
                            <div className="font-medium">{renewal.renewable.name}</div>
                            <div className="text-sm text-muted-foreground">
                              {renewal.renewable.type} #{renewal.renewable.id}
                            </div>
                          </div>
                        </div>
                      </TableCell>
                      <TableCell>{getDocumentTypeBadge(renewal.document_type)}</TableCell>
                      <TableCell>
                        <div className="flex items-center gap-1">
                          <Calendar className="h-4 w-4 text-muted-foreground" />
                          {formatDate(renewal.previous_expiry)}
                        </div>
                      </TableCell>
                      <TableCell>
                        <div className="flex items-center gap-1">
                          <Calendar className="h-4 w-4 text-muted-foreground" />
                          {formatDate(renewal.new_expiry)}
                        </div>
                      </TableCell>
                      <TableCell>{getStatusBadge(renewal.status)}</TableCell>
                      <TableCell>
                        <div>
                          <div className="font-medium">{renewal.submitted_by.name}</div>
                          <div className="text-sm text-muted-foreground">{renewal.submitted_by.email}</div>
                        </div>
                      </TableCell>
                      <TableCell>{formatDate(renewal.created_at)}</TableCell>
                      <TableCell className="text-right">
                        <DropdownMenu>
                          <DropdownMenuTrigger asChild>
                            <Button variant="ghost" className="h-8 w-8 p-0">
                              <span className="sr-only">Open menu</span>
                              <MoreHorizontal className="h-4 w-4" />
                            </Button>
                          </DropdownMenuTrigger>
                          <DropdownMenuContent align="end">
                            <DropdownMenuLabel>Actions</DropdownMenuLabel>
                            <DropdownMenuItem asChild>
                              <Link href={`/document-renewals/${renewal.id}`}>
                                <Eye className="h-4 w-4 mr-2" />
                                View Details
                              </Link>
                            </DropdownMenuItem>
                            {renewal.document_url && (
                              <DropdownMenuItem asChild>
                                <a href={renewal.document_url} target="_blank" rel="noopener noreferrer">
                                  <FileText className="h-4 w-4 mr-2" />
                                  View Document
                                </a>
                              </DropdownMenuItem>
                            )}
                            <DropdownMenuSeparator />
                            {renewal.status === 'pending' && (
                              <>
                                <DropdownMenuItem onClick={() => handleApprove(renewal)}>
                                  <CheckCircle className="h-4 w-4 mr-2" />
                                  Approve
                                </DropdownMenuItem>
                                <DropdownMenuItem onClick={() => handleReject(renewal)}>
                                  <XCircle className="h-4 w-4 mr-2" />
                                  Reject
                                </DropdownMenuItem>
                              </>
                            )}
                          </DropdownMenuContent>
                        </DropdownMenu>
                      </TableCell>
                    </TableRow>
                  ))
                )}
              </TableBody>
            </Table>
          </CardContent>
        </Card>

        {/* Pagination */}
        {renewals.last_page > 1 && (
          <div className="flex items-center justify-between">
            <div className="text-sm text-muted-foreground">
              Showing {renewals.from} to {renewals.to} of {renewals.total} results
            </div>
            <div className="flex items-center gap-2">
              {renewals.current_page > 1 && (
                <Button
                  variant="outline"
                  size="sm"
                  onClick={() => router.get(`/document-renewals?page=${renewals.current_page - 1}`)}
                >
                  Previous
                </Button>
              )}
              <span className="text-sm">
                Page {renewals.current_page} of {renewals.last_page}
              </span>
              {renewals.current_page < renewals.last_page && (
                <Button
                  variant="outline"
                  size="sm"
                  onClick={() => router.get(`/document-renewals?page=${renewals.current_page + 1}`)}
                >
                  Next
                </Button>
              )}
            </div>
          </div>
        )}
      </div>
    </DashboardLayout>
  );
}
