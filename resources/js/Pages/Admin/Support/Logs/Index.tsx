import React, { useState, useMemo } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { FlashMessages } from '@/components/FlashMessages';
import { 
  Terminal, 
  Search, 
  Download, 
  Trash2, 
  RefreshCw,
  AlertTriangle,
  Info,
  AlertCircle,
  CheckCircle,
  Filter,
  Settings,
  Play,
  ChevronLeft,
  ChevronRight,
  Eye,
  EyeOff,
  Loader2
} from 'lucide-react';

interface LogEntry {
  timestamp: string;
  level: string;
  environment: string;
  message: string;
  full_message: string;
  severity: string;
}

interface LogsData {
  logs: LogEntry[];
  summary: {
    total: number;
    by_level: Record<string, number>;
    by_hour: Record<string, number>;
    recent_errors: number;
  };
  available_files: Array<{
    name: string;
    size: string;
    modified: string;
    path: string;
  }>;
  filters_applied: Record<string, any>;
}

interface ResolutionAction {
  name: string;
  description: string;
  parameters: Record<string, any>;
  risk_level: string;
}

interface LogsIndexProps extends PageProps {
  logsData: LogsData;
  filters: Record<string, any>;
  resolutionActions: Record<string, ResolutionAction>;
  lastUpdated: string;
  error?: string;
}

export default function LogsIndex({ auth, logsData, filters, resolutionActions, lastUpdated, error }: LogsIndexProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedLevel, setSelectedLevel] = useState(filters.level || 'all');
  const [selectedDate, setSelectedDate] = useState(filters.date || '');
  const [expandedLog, setExpandedLog] = useState<number | null>(null);
  const [isExecutingAction, setIsExecutingAction] = useState<string | null>(null);
  const [currentPage, setCurrentPage] = useState(1);
  const [isDownloading, setIsDownloading] = useState(false);
  const [isClearingLogs, setIsClearingLogs] = useState(false);
  
  const itemsPerPage = 5;

  // Pagination logic
  const paginatedLogs = useMemo(() => {
    if (!logsData?.logs) return [];
    const startIndex = (currentPage - 1) * itemsPerPage;
    return logsData.logs.slice(startIndex, startIndex + itemsPerPage);
  }, [logsData?.logs, currentPage, itemsPerPage]);

  const totalPages = useMemo(() => {
    if (!logsData?.logs) return 0;
    return Math.ceil(logsData.logs.length / itemsPerPage);
  }, [logsData?.logs, itemsPerPage]);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const handleFilter = () => {
    const params = new URLSearchParams();
    if (searchTerm) params.append('search', searchTerm);
    if (selectedLevel && selectedLevel !== 'all') params.append('level', selectedLevel);
    if (selectedDate) params.append('date', selectedDate);
    
    setCurrentPage(1); // Reset to first page when filtering
    router.get('/admin/support/logs', Object.fromEntries(params), {
      preserveState: true,
    });
  };

  const handleClearFilters = () => {
    setSearchTerm('');
    setSelectedLevel('all');
    setSelectedDate('');
    setCurrentPage(1);
    router.get('/admin/support/logs');
  };

  const executeResolutionAction = (actionKey: string) => {
    setIsExecutingAction(actionKey);
    
    router.post('/admin/support/logs/resolve', {
      action: actionKey,
      parameters: resolutionActions[actionKey]?.parameters || {},
    }, {
      onFinish: () => setIsExecutingAction(null),
      preserveScroll: true,
    });
  };

  const handleDownloadLogs = () => {
    setIsDownloading(true);
    
    // Create a download link for the latest log file
    const latestFile = logsData?.available_files?.[0];
    if (latestFile) {
      const params = new URLSearchParams({ file: latestFile.name });
      window.location.href = `/admin/support/logs/download?${params.toString()}`;
    }
    
    setTimeout(() => setIsDownloading(false), 2000);
  };

  const handleClearLogs = () => {
    setIsClearingLogs(true);
    
    router.post('/admin/support/logs/clear', {
      older_than_days: 30,
      backup_before_clear: true,
    }, {
      onFinish: () => setIsClearingLogs(false),
      preserveScroll: true,
    });
  };

  const handlePageChange = (page: number) => {
    setCurrentPage(page);
  };

  const getLevelIcon = (level: string) => {
    switch (level.toLowerCase()) {
      case 'emergency':
      case 'alert':
      case 'critical':
        return <AlertTriangle className="h-4 w-4 text-red-600" />;
      case 'error':
        return <AlertCircle className="h-4 w-4 text-red-500" />;
      case 'warning':
        return <AlertTriangle className="h-4 w-4 text-yellow-500" />;
      case 'info':
      case 'notice':
        return <Info className="h-4 w-4 text-blue-500" />;
      case 'debug':
        return <Terminal className="h-4 w-4 text-gray-500" />;
      default:
        return <CheckCircle className="h-4 w-4 text-green-500" />;
    }
  };

  const getLevelBadgeVariant = (level: string) => {
    switch (level.toLowerCase()) {
      case 'emergency':
      case 'alert':
      case 'critical':
      case 'error':
        return 'destructive';
      case 'warning':
        return 'secondary';
      default:
        return 'outline';
    }
  };

  const getRiskLevelColor = (riskLevel: string) => {
    switch (riskLevel) {
      case 'high':
        return 'text-red-600 bg-red-100';
      case 'medium':
        return 'text-yellow-600 bg-yellow-100';
      case 'low':
        return 'text-green-600 bg-green-100';
      default:
        return 'text-gray-600 bg-gray-100';
    }
  };

  return (
    <DashboardLayout
      title="System Logs"
      subtitle="View and analyze system logs with resolution workflows"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Support & Maintenance', href: '/admin/support' },
        { label: 'System Logs' }
      ]}
      actions={
        <Button 
          onClick={handleRefresh} 
          disabled={isRefreshing}
          variant="outline"
          size="sm"
          className="gap-2"
        >
          <RefreshCw className={`h-4 w-4 ${isRefreshing ? 'animate-spin' : ''}`} />
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </Button>
      }
    >
      <Head title="System Logs - Support" />
      
      <FlashMessages />
      
      <div className="space-y-6 support-page">
        {error && (
          <Card className="border-red-200 bg-red-50">
            <CardHeader>
              <CardTitle className="flex items-center space-x-2 text-red-600">
                <AlertTriangle className="h-5 w-5" />
                <span>Error Loading Logs</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-red-600">{error}</p>
            </CardContent>
          </Card>
        )}

        {/* Log Summary */}
        {logsData && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <Terminal className="h-5 w-5" />
                <span>Log Summary</span>
              </CardTitle>
              <CardDescription>
                Overview of system logs and error patterns
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-blue-600 mb-2">
                    {logsData.summary.total}
                  </div>
                  <div className="font-medium">Total Entries</div>
                  <div className="text-sm text-muted-foreground">All log levels</div>
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-red-600 mb-2">
                    {logsData.summary.recent_errors}
                  </div>
                  <div className="font-medium">Recent Errors</div>
                  <div className="text-sm text-muted-foreground">Last 24 hours</div>
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-green-600 mb-2">
                    {logsData.available_files.length}
                  </div>
                  <div className="font-medium">Log Files</div>
                  <div className="text-sm text-muted-foreground">Available files</div>
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-purple-600 mb-2">
                    {Object.keys(resolutionActions).length}
                  </div>
                  <div className="font-medium">Resolution Actions</div>
                  <div className="text-sm text-muted-foreground">Available fixes</div>
                </div>
              </div>
            </CardContent>
          </Card>
        )}

        {/* Resolution Actions */}
        {resolutionActions && Object.keys(resolutionActions).length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <Settings className="h-5 w-5" />
                <span>Resolution Actions</span>
              </CardTitle>
              <CardDescription>
                Automated actions to resolve common log-related issues
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {Object.entries(resolutionActions).map(([key, action]) => (
                  <div key={key} className="p-4 border rounded-lg">
                    <div className="flex items-start justify-between mb-2">
                      <h4 className="font-medium">{action.name}</h4>
                      <Badge 
                        variant="outline" 
                        className={`text-xs ${getRiskLevelColor(action.risk_level)}`}
                      >
                        {action.risk_level} risk
                      </Badge>
                    </div>
                    <p className="text-sm text-muted-foreground mb-3">
                      {action.description}
                    </p>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => executeResolutionAction(key)}
                      disabled={isExecutingAction === key}
                      className="gap-2"
                    >
                      {isExecutingAction === key ? (
                        <RefreshCw className="h-4 w-4 animate-spin" />
                      ) : (
                        <Play className="h-4 w-4" />
                      )}
                      {isExecutingAction === key ? 'Executing...' : 'Execute'}
                    </Button>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        )}

        {/* Filters */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <Filter className="h-5 w-5" />
              <span>Log Filters</span>
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
              <div>
                <label className="text-sm font-medium mb-2 block">Search</label>
                <div className="relative">
                  <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                  <Input
                    placeholder="Search logs..."
                    value={searchTerm}
                    onChange={(e) => setSearchTerm(e.target.value)}
                    className="pl-10"
                  />
                </div>
              </div>
              
              <div>
                <label className="text-sm font-medium mb-2 block">Level</label>
                <Select value={selectedLevel} onValueChange={setSelectedLevel}>
                  <SelectTrigger>
                    <SelectValue placeholder="All levels" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="all">All levels</SelectItem>
                    <SelectItem value="emergency">Emergency</SelectItem>
                    <SelectItem value="alert">Alert</SelectItem>
                    <SelectItem value="critical">Critical</SelectItem>
                    <SelectItem value="error">Error</SelectItem>
                    <SelectItem value="warning">Warning</SelectItem>
                    <SelectItem value="notice">Notice</SelectItem>
                    <SelectItem value="info">Info</SelectItem>
                    <SelectItem value="debug">Debug</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              
              <div>
                <label className="text-sm font-medium mb-2 block">Date</label>
                <Input
                  type="date"
                  value={selectedDate}
                  onChange={(e) => setSelectedDate(e.target.value)}
                />
              </div>
              
              <div className="flex items-end space-x-2">
                <Button onClick={handleFilter} className="gap-2">
                  <Filter className="h-4 w-4" />
                  Apply Filters
                </Button>
                <Button variant="outline" onClick={handleClearFilters}>
                  Clear
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Log Entries */}
        {logsData && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center justify-between">
                <div className="flex items-center space-x-2">
                  <Terminal className="h-5 w-5" />
                  <span>Log Entries</span>
                  <Badge variant="outline" className="ml-2">
                    {logsData.logs.length} total
                  </Badge>
                </div>
                <div className="flex items-center space-x-2">
                  <Button 
                    variant="outline" 
                    size="sm" 
                    className="gap-2"
                    onClick={handleDownloadLogs}
                    disabled={isDownloading || !logsData.available_files.length}
                  >
                    {isDownloading ? (
                      <Loader2 className="h-4 w-4 animate-spin" />
                    ) : (
                      <Download className="h-4 w-4" />
                    )}
                    Download
                  </Button>
                  <Button 
                    variant="outline" 
                    size="sm" 
                    className="gap-2"
                    onClick={handleClearLogs}
                    disabled={isClearingLogs}
                  >
                    {isClearingLogs ? (
                      <Loader2 className="h-4 w-4 animate-spin" />
                    ) : (
                      <Trash2 className="h-4 w-4" />
                    )}
                    Clear Old
                  </Button>
                </div>
              </CardTitle>
            </CardHeader>
            <CardContent>
              {logsData.logs.length === 0 ? (
                <div className="text-center py-8 text-muted-foreground">
                  <Terminal className="h-12 w-12 mx-auto mb-4 opacity-50" />
                  <p className="text-lg font-medium mb-2">No log entries found</p>
                  <p className="text-sm">Try adjusting your filters or check if logs are being generated.</p>
                </div>
              ) : (
                <>
                  {/* Log Table */}
                  <div className="border rounded-lg">
                    <Table>
                      <TableHeader>
                        <TableRow>
                          <TableHead className="w-[100px]">Level</TableHead>
                          <TableHead className="w-[180px]">Timestamp</TableHead>
                          <TableHead className="w-[100px]">Environment</TableHead>
                          <TableHead>Message</TableHead>
                          <TableHead className="w-[100px]">Severity</TableHead>
                          <TableHead className="w-[80px]">Actions</TableHead>
                        </TableRow>
                      </TableHeader>
                      <TableBody>
                        {paginatedLogs.map((log, index) => {
                          const globalIndex = (currentPage - 1) * itemsPerPage + index;
                          const isExpanded = expandedLog === globalIndex;
                          
                          return (
                            <TableRow key={globalIndex} className="hover:bg-muted/50">
                              <TableCell>
                                <div className="flex items-center space-x-2">
                                  {getLevelIcon(log.level)}
                                  <Badge variant={getLevelBadgeVariant(log.level)} className="text-xs">
                                    {log.level.toUpperCase()}
                                  </Badge>
                                </div>
                              </TableCell>
                              <TableCell className="text-sm text-muted-foreground">
                                {new Date(log.timestamp).toLocaleString()}
                              </TableCell>
                              <TableCell>
                                <Badge variant="outline" className="text-xs">
                                  {log.environment}
                                </Badge>
                              </TableCell>
                              <TableCell className="max-w-md">
                                <div className="font-mono text-sm">
                                  {isExpanded ? (
                                    <div className="whitespace-pre-wrap break-words">
                                      {log.full_message}
                                    </div>
                                  ) : (
                                    <div className="truncate">
                                      {log.message}
                                    </div>
                                  )}
                                </div>
                              </TableCell>
                              <TableCell>
                                <Badge variant="outline" className="text-xs">
                                  {log.severity}
                                </Badge>
                              </TableCell>
                              <TableCell>
                                <Button
                                  variant="ghost"
                                  size="sm"
                                  onClick={() => setExpandedLog(isExpanded ? null : globalIndex)}
                                  className="h-8 w-8 p-0"
                                >
                                  {isExpanded ? (
                                    <EyeOff className="h-4 w-4" />
                                  ) : (
                                    <Eye className="h-4 w-4" />
                                  )}
                                </Button>
                              </TableCell>
                            </TableRow>
                          );
                        })}
                      </TableBody>
                    </Table>
                  </div>

                  {/* Pagination */}
                  {totalPages > 1 && (
                    <div className="flex items-center justify-between mt-4">
                      <div className="text-sm text-muted-foreground">
                        Showing {((currentPage - 1) * itemsPerPage) + 1} to {Math.min(currentPage * itemsPerPage, logsData.logs.length)} of {logsData.logs.length} entries
                      </div>
                      <div className="flex items-center space-x-2">
                        <Button
                          variant="outline"
                          size="sm"
                          onClick={() => handlePageChange(currentPage - 1)}
                          disabled={currentPage === 1}
                          className="gap-2"
                        >
                          <ChevronLeft className="h-4 w-4" />
                          Previous
                        </Button>
                        
                        <div className="flex items-center space-x-1">
                          {Array.from({ length: totalPages }, (_, i) => i + 1).map((page) => (
                            <Button
                              key={page}
                              variant={currentPage === page ? "default" : "outline"}
                              size="sm"
                              onClick={() => handlePageChange(page)}
                              className="w-8 h-8 p-0"
                            >
                              {page}
                            </Button>
                          ))}
                        </div>
                        
                        <Button
                          variant="outline"
                          size="sm"
                          onClick={() => handlePageChange(currentPage + 1)}
                          disabled={currentPage === totalPages}
                          className="gap-2"
                        >
                          Next
                          <ChevronRight className="h-4 w-4" />
                        </Button>
                      </div>
                    </div>
                  )}
                </>
              )}
            </CardContent>
          </Card>
        )}

        <div className="text-sm text-muted-foreground text-center">
          Last updated: {new Date(lastUpdated).toLocaleString()}
        </div>
      </div>
    </DashboardLayout>
  );
}