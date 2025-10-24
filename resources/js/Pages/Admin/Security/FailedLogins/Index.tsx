import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { 
  AlertTriangle, 
  Search, 
  Filter,
  Clock,
  User,
  MapPin,
  RefreshCw,
  Loader2,
  ChevronLeft,
  ChevronRight,
  Shield,
  TrendingUp,
  Globe,
  UserX,
  Calendar
} from 'lucide-react';

interface FailedLogin {
  id: number;
  user_id?: number;
  user_name?: string;
  user_email?: string;
  ip_address: string;
  user_agent?: string;
  created_at: string;
  details?: any;
}

interface FailedLoginsProps extends PageProps {
  failedLogins: {
    data: FailedLogin[];
    total: number;
    current_page?: number;
    last_page?: number;
  };
  users: Array<{
    id: number;
    name: string;
    email: string;
  }>;
  filters: {
    user_id: number | null;
    search: string | null;
    date_from: string | null;
    date_to: string | null;
  };
  metrics: {
    totalFailedLogins: number;
    last24Hours: number;
    last7Days: number;
    uniqueIPs: number;
    topFailedUsers: Array<{
      name: string;
      email: string;
      failed_count: number;
    }>;
    topFailedIPs: Array<{
      ip_address: string;
      failed_count: number;
    }>;
  };
  error?: string;
}

export default function FailedLogins({ 
  auth, 
  failedLogins, 
  users, 
  filters,
  metrics,
  error 
}: FailedLoginsProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedUser, setSelectedUser] = useState(filters.user_id?.toString() || 'all');
  const [dateFrom, setDateFrom] = useState(filters.date_from || '');
  const [dateTo, setDateTo] = useState(filters.date_to || '');
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleSearch = () => {
    const params: any = {};
    
    if (searchTerm) params.search = searchTerm;
    if (selectedUser !== 'all') params.user_id = selectedUser;
    if (dateFrom) params.date_from = dateFrom;
    if (dateTo) params.date_to = dateTo;

    router.get('/admin/security/failed-logins', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedUser('all');
    setDateFrom('');
    setDateTo('');
    
    router.get('/admin/security/failed-logins', {}, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const handlePageChange = (page: number) => {
    const params: any = {};
    
    if (searchTerm) params.search = searchTerm;
    if (selectedUser !== 'all') params.user_id = selectedUser;
    if (dateFrom) params.date_from = dateFrom;
    if (dateTo) params.date_to = dateTo;
    params.page = page;

    router.get('/admin/security/failed-logins', params, {
      preserveState: true,
      replace: true,
    });
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleString();
  };

  const parseDetails = (details: any) => {
    if (typeof details === 'string') {
      try {
        return JSON.parse(details);
      } catch {
        return {};
      }
    }
    return details || {};
  };

  const failedLoginsData = failedLogins?.data || [];
  const totalLogs = failedLogins?.total || 0;
  const currentPage = failedLogins?.current_page || 1;
  const lastPage = failedLogins?.last_page || 1;

  return (
    <DashboardLayout
      title="Failed Logins"
      subtitle="Monitor and analyze failed login attempts"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Security', href: '/admin/security' },
        { label: 'Failed Logins' }
      ]}
      actions={
        <Button 
          onClick={handleRefresh}
          disabled={isRefreshing}
          className="cursor-pointer hover:bg-primary/90 transition-colors disabled:opacity-50"
        >
          {isRefreshing ? (
            <Loader2 className="h-4 w-4 mr-2 animate-spin" />
          ) : (
            <RefreshCw className="h-4 w-4 mr-2" />
          )}
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </Button>
      }
    >
      <Head title="Failed Logins - Admin" />
      
      <div className="space-y-6">
        {/* Error State */}
        {error && (
          <Card className="border-red-200 bg-red-50">
            <CardContent className="pt-6">
              <div className="flex items-center space-x-2">
                <AlertTriangle className="h-5 w-5 text-red-600" />
                <p className="text-red-800">{error}</p>
              </div>
            </CardContent>
          </Card>
        )}

        {/* Metrics Overview */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <Shield className="h-5 w-5" />
              <span>Failed Login Statistics</span>
            </CardTitle>
            <CardDescription>
              Overview of failed login attempts and security metrics
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
              <div className="flex items-center justify-between p-4 bg-red-50 rounded-lg">
                <div>
                  <div className="text-2xl font-bold text-red-600">{metrics.totalFailedLogins}</div>
                  <div className="text-sm text-muted-foreground">Total Failed Logins</div>
                </div>
                <div className="p-2 bg-red-100 rounded-full">
                  <AlertTriangle className="h-4 w-4 text-red-600" />
                </div>
              </div>
              
              <div className="flex items-center justify-between p-4 bg-orange-50 rounded-lg">
                <div>
                  <div className="text-2xl font-bold text-orange-600">{metrics.last24Hours}</div>
                  <div className="text-sm text-muted-foreground">Last 24 Hours</div>
                </div>
                <div className="p-2 bg-orange-100 rounded-full">
                  <Calendar className="h-4 w-4 text-orange-600" />
                </div>
              </div>
              
              <div className="flex items-center justify-between p-4 bg-yellow-50 rounded-lg">
                <div>
                  <div className="text-2xl font-bold text-yellow-600">{metrics.last7Days}</div>
                  <div className="text-sm text-muted-foreground">Last 7 Days</div>
                </div>
                <div className="p-2 bg-yellow-100 rounded-full">
                  <TrendingUp className="h-4 w-4 text-yellow-600" />
                </div>
              </div>
              
              <div className="flex items-center justify-between p-4 bg-purple-50 rounded-lg">
                <div>
                  <div className="text-2xl font-bold text-purple-600">{metrics.uniqueIPs}</div>
                  <div className="text-sm text-muted-foreground">Unique IP Addresses</div>
                </div>
                <div className="p-2 bg-purple-100 rounded-full">
                  <Globe className="h-4 w-4 text-purple-600" />
                </div>
              </div>
            </div>

            {/* Top Failed Users and IPs */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <h4 className="font-semibold mb-3 flex items-center space-x-2">
                  <UserX className="h-4 w-4" />
                  <span>Top Failed Users (Last 30 Days)</span>
                </h4>
                <div className="space-y-2">
                  {metrics.topFailedUsers.length > 0 ? (
                    metrics.topFailedUsers.map((user, index) => (
                      <div key={index} className="flex items-center justify-between p-2 bg-gray-50 rounded">
                        <div className="flex-1">
                          <div className="font-medium text-sm">{user.name}</div>
                          <div className="text-xs text-muted-foreground">{user.email}</div>
                        </div>
                        <Badge variant="destructive">{user.failed_count} attempts</Badge>
                      </div>
                    ))
                  ) : (
                    <p className="text-sm text-muted-foreground">No failed login users found</p>
                  )}
                </div>
              </div>
              
              <div>
                <h4 className="font-semibold mb-3 flex items-center space-x-2">
                  <MapPin className="h-4 w-4" />
                  <span>Top Failed IP Addresses (Last 30 Days)</span>
                </h4>
                <div className="space-y-2">
                  {metrics.topFailedIPs.length > 0 ? (
                    metrics.topFailedIPs.map((ip, index) => (
                      <div key={index} className="flex items-center justify-between p-2 bg-gray-50 rounded">
                        <div className="font-mono text-sm">{ip.ip_address}</div>
                        <Badge variant="destructive">{ip.failed_count} attempts</Badge>
                      </div>
                    ))
                  ) : (
                    <p className="text-sm text-muted-foreground">No failed login IPs found</p>
                  )}
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Filters */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <Filter className="h-5 w-5" />
              <span>Filters</span>
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-5 gap-4">
              <div className="space-y-2">
                <label className="text-sm font-medium">Search</label>
                <div className="relative">
                  <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                  <Input
                    placeholder="Search IP, user..."
                    value={searchTerm}
                    onChange={(e) => setSearchTerm(e.target.value)}
                    className="pl-9 cursor-pointer"
                    onKeyDown={(e) => e.key === 'Enter' && handleSearch()}
                  />
                </div>
              </div>
              
              <div className="space-y-2">
                <label className="text-sm font-medium">User</label>
                <Select value={selectedUser} onValueChange={setSelectedUser}>
                  <SelectTrigger className="cursor-pointer">
                    <SelectValue placeholder="All users" />
                  </SelectTrigger>
                  <SelectContent className="corporate-dropdown">
                    <SelectItem value="all" className="cursor-pointer">All users</SelectItem>
                    {users.map((user) => (
                      <SelectItem key={user.id} value={user.id.toString()} className="cursor-pointer hover:bg-accent/30 transition-colors">
                        {user.name}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
              
              <div className="space-y-2">
                <label className="text-sm font-medium">From Date</label>
                <Input
                  type="date"
                  value={dateFrom}
                  onChange={(e) => setDateFrom(e.target.value)}
                  className="cursor-pointer"
                />
              </div>
              
              <div className="space-y-2">
                <label className="text-sm font-medium">To Date</label>
                <Input
                  type="date"
                  value={dateTo}
                  onChange={(e) => setDateTo(e.target.value)}
                  className="cursor-pointer"
                />
              </div>
              
              <div className="space-y-2">
                <label className="text-sm font-medium invisible">Actions</label>
                <div className="flex space-x-2">
                  <Button onClick={handleSearch} className="cursor-pointer">
                    Search
                  </Button>
                  <Button variant="outline" onClick={handleReset} className="cursor-pointer">
                    Reset
                  </Button>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Failed Logins Table */}
        <Card>
          <CardHeader>
            <div className="flex items-center justify-between">
              <div>
                <CardTitle className="flex items-center space-x-2">
                  <AlertTriangle className="h-5 w-5" />
                  <span>Failed Login Attempts ({totalLogs})</span>
                </CardTitle>
                <CardDescription>
                  Detailed log of failed authentication attempts
                </CardDescription>
              </div>
            </div>
          </CardHeader>
          <CardContent>
            {failedLoginsData.length > 0 ? (
              <div className="space-y-4">
                <div className="rounded-md border">
                  <Table>
                    <TableHeader>
                      <TableRow>
                        <TableHead>User</TableHead>
                        <TableHead>IP Address</TableHead>
                        <TableHead>Attempted Credentials</TableHead>
                        <TableHead>Timestamp</TableHead>
                        <TableHead>User Agent</TableHead>
                      </TableRow>
                    </TableHeader>
                    <TableBody>
                      {failedLoginsData.map((login) => {
                        const details = parseDetails(login.details);
                        return (
                          <TableRow key={login.id} className="hover:bg-accent/50">
                            <TableCell>
                              {login.user_name ? (
                                <div className="flex flex-col">
                                  <span className="font-medium">{login.user_name}</span>
                                  <span className="text-xs text-muted-foreground">{login.user_email}</span>
                                </div>
                              ) : (
                                <div className="flex flex-col">
                                  <span className="text-muted-foreground">Unknown User</span>
                                  {details.personal_number && (
                                    <span className="text-xs text-red-600">
                                      Attempted: {details.personal_number}
                                    </span>
                                  )}
                                </div>
                              )}
                            </TableCell>
                            <TableCell>
                              <div className="flex items-center space-x-1">
                                <MapPin className="h-3 w-3 text-muted-foreground" />
                                <span className="font-mono text-sm">{login.ip_address}</span>
                              </div>
                            </TableCell>
                            <TableCell>
                              {details.personal_number ? (
                                <Badge variant="outline" className="font-mono text-xs">
                                  {details.personal_number}
                                </Badge>
                              ) : (
                                <span className="text-muted-foreground text-xs">N/A</span>
                              )}
                            </TableCell>
                            <TableCell>
                              <div className="flex items-center space-x-1">
                                <Clock className="h-3 w-3 text-muted-foreground" />
                                <span className="text-sm">{formatDate(login.created_at)}</span>
                              </div>
                            </TableCell>
                            <TableCell>
                              <div className="max-w-xs truncate text-xs text-muted-foreground" title={login.user_agent}>
                                {login.user_agent || 'N/A'}
                              </div>
                            </TableCell>
                          </TableRow>
                        );
                      })}
                    </TableBody>
                  </Table>
                </div>

                {/* Pagination */}
                {lastPage > 1 && (
                  <div className="flex items-center justify-between">
                    <div className="text-sm text-muted-foreground">
                      Showing page {currentPage} of {lastPage} ({totalLogs} total entries)
                    </div>
                    <div className="flex items-center space-x-2">
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() => handlePageChange(currentPage - 1)}
                        disabled={currentPage <= 1}
                        className="cursor-pointer"
                      >
                        <ChevronLeft className="h-4 w-4" />
                        Previous
                      </Button>
                      
                      <div className="flex items-center space-x-1">
                        {Array.from({ length: Math.min(5, lastPage) }, (_, i) => {
                          const page = i + 1;
                          return (
                            <Button
                              key={page}
                              variant={currentPage === page ? "default" : "outline"}
                              size="sm"
                              onClick={() => handlePageChange(page)}
                              className="cursor-pointer w-8 h-8 p-0"
                            >
                              {page}
                            </Button>
                          );
                        })}
                        {lastPage > 5 && (
                          <>
                            <span className="text-muted-foreground">...</span>
                            <Button
                              variant={currentPage === lastPage ? "default" : "outline"}
                              size="sm"
                              onClick={() => handlePageChange(lastPage)}
                              className="cursor-pointer w-8 h-8 p-0"
                            >
                              {lastPage}
                            </Button>
                          </>
                        )}
                      </div>
                      
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() => handlePageChange(currentPage + 1)}
                        disabled={currentPage >= lastPage}
                        className="cursor-pointer"
                      >
                        Next
                        <ChevronRight className="h-4 w-4" />
                      </Button>
                    </div>
                  </div>
                )}
              </div>
            ) : (
              <div className="text-center py-8">
                <AlertTriangle className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
                <p className="text-muted-foreground">
                  {error ? 'Unable to load failed logins' : 'No failed login attempts found'}
                </p>
                {!error && (
                  <p className="text-sm text-muted-foreground mt-2">
                    This is good news! No failed login attempts have been recorded.
                  </p>
                )}
              </div>
            )}
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}