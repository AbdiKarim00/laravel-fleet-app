import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { FlashMessages } from '@/components/FlashMessages';
import { 
  Cpu, 
  RefreshCw,
  Play,
  CheckCircle,
  XCircle,
  AlertTriangle,
  Database,
  HardDrive,
  Wifi,
  Mail,
  Activity,
  Settings,
  Wrench,
  Shield,
  Info,
  Clock
} from 'lucide-react';

interface DiagnosticsData {
  system_checks: Record<string, any>;
  performance_metrics: Record<string, any>;
  storage_analysis: Record<string, any>;
  service_status: Record<string, any>;
  configuration_check: Record<string, any>;
  security_scan: Record<string, any>;
}

interface AutoFixOption {
  name: string;
  description: string;
  safe: boolean;
}

interface DiagnosticsIndexProps extends PageProps {
  diagnosticsData: DiagnosticsData;
  autoFixOptions: Record<string, AutoFixOption>;
  lastUpdated: string;
  error?: string;
  diagnostic_results?: any;
  diagnostic_timestamp?: string;
}

export default function DiagnosticsIndex({ auth, diagnosticsData, autoFixOptions, lastUpdated, error, diagnostic_results, diagnostic_timestamp }: DiagnosticsIndexProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [isRunningDiagnostics, setIsRunningDiagnostics] = useState(false);
  const [selectedTests, setSelectedTests] = useState<string[]>([]);
  const [autoFix, setAutoFix] = useState(false);
  
  // Use diagnostic results from flash data if available
  const diagnosticResults = diagnostic_results || null;

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const runDiagnostics = () => {
    setIsRunningDiagnostics(true);
    
    router.post('/admin/support/diagnostics/run', {
      tests: selectedTests.length > 0 ? selectedTests : undefined,
      auto_fix: autoFix,
    }, {
      onFinish: () => setIsRunningDiagnostics(false),
      preserveScroll: true,
    });
  };

  const handleTestSelection = (testId: string, checked: boolean) => {
    if (checked) {
      setSelectedTests([...selectedTests, testId]);
    } else {
      setSelectedTests(selectedTests.filter(id => id !== testId));
    }
  };

  const availableTests = [
    { id: 'database', name: 'Database Connection', icon: Database, description: 'Test database connectivity and performance' },
    { id: 'cache', name: 'Cache System', icon: Activity, description: 'Verify cache system functionality' },
    { id: 'storage', name: 'Storage & Permissions', icon: HardDrive, description: 'Check file system permissions and disk space' },
    { id: 'mail', name: 'Email System', icon: Mail, description: 'Test email configuration and delivery' },
    { id: 'queue', name: 'Queue System', icon: Settings, description: 'Verify background job processing' },
    { id: 'permissions', name: 'File Permissions', icon: Shield, description: 'Check critical file and directory permissions' },
    { id: 'performance', name: 'Performance Metrics', icon: Cpu, description: 'Analyze system performance indicators' },
  ];

  const getStatusIcon = (status: string) => {
    switch (status?.toLowerCase()) {
      case 'healthy':
      case 'passed':
      case 'good':
        return <CheckCircle className="h-5 w-5 text-green-600" />;
      case 'warning':
        return <AlertTriangle className="h-5 w-5 text-yellow-600" />;
      case 'error':
      case 'failed':
      case 'critical':
        return <XCircle className="h-5 w-5 text-red-600" />;
      default:
        return <Activity className="h-5 w-5 text-gray-600" />;
    }
  };

  const getStatusColor = (status: string) => {
    switch (status?.toLowerCase()) {
      case 'healthy':
      case 'passed':
      case 'good':
        return 'text-green-600 bg-green-100';
      case 'warning':
        return 'text-yellow-600 bg-yellow-100';
      case 'error':
      case 'failed':
      case 'critical':
        return 'text-red-600 bg-red-100';
      default:
        return 'text-gray-600 bg-gray-100';
    }
  };

  return (
    <DashboardLayout
      title="System Diagnostics"
      subtitle="Run comprehensive system health checks with automated resolution"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Support & Maintenance', href: '/admin/support' },
        { label: 'System Diagnostics' }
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
      <Head title="System Diagnostics - Support" />
      
      <FlashMessages />
      
      <div className="space-y-6 support-page">
        {error && (
          <Card className="border-red-200 bg-red-50">
            <CardHeader>
              <CardTitle className="flex items-center space-x-2 text-red-600">
                <AlertTriangle className="h-5 w-5" />
                <span>Error Loading Diagnostics</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-red-600">{error}</p>
            </CardContent>
          </Card>
        )}

        {/* Diagnostic Controls */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <Play className="h-5 w-5" />
              <span>Run Diagnostics</span>
            </CardTitle>
            <CardDescription>
              Select tests to run and configure automated resolution options
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="space-y-6">
              {/* Test Selection */}
              <div>
                <div className="flex items-center justify-between mb-3">
                  <h4 className="font-medium">Select Tests to Run</h4>
                  <div className="text-sm text-muted-foreground">
                    {selectedTests.length} of {availableTests.length} selected
                  </div>
                </div>
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                  {availableTests.map((test) => {
                    const Icon = test.icon;
                    const isSelected = selectedTests.includes(test.id);
                    return (
                      <div 
                        key={test.id} 
                        className={`flex items-start space-x-3 p-3 border rounded-lg cursor-pointer transition-colors ${
                          isSelected ? 'border-primary bg-primary/5' : 'hover:border-primary/50'
                        }`}
                        onClick={() => handleTestSelection(test.id, !isSelected)}
                      >
                        <Checkbox
                          id={test.id}
                          checked={isSelected}
                          onCheckedChange={(checked) => handleTestSelection(test.id, checked as boolean)}
                        />
                        <div className="flex-1">
                          <div className="flex items-center space-x-2 mb-1">
                            <Icon className={`h-4 w-4 ${isSelected ? 'text-primary' : ''}`} />
                            <label htmlFor={test.id} className="text-sm font-medium cursor-pointer">
                              {test.name}
                            </label>
                          </div>
                          <p className="text-xs text-muted-foreground">{test.description}</p>
                        </div>
                      </div>
                    );
                  })}
                </div>
                <div className="mt-4 flex items-center justify-between">
                  <div className="space-x-2">
                    <Button
                      variant="outline"
                      size="sm"
                      onClick={() => setSelectedTests(availableTests.map(t => t.id))}
                      disabled={selectedTests.length === availableTests.length}
                    >
                      Select All
                    </Button>
                    <Button
                      variant="outline"
                      size="sm"
                      onClick={() => setSelectedTests([])}
                      disabled={selectedTests.length === 0}
                    >
                      Clear All
                    </Button>
                  </div>
                  <div className="text-xs text-muted-foreground">
                    {selectedTests.length === 0 ? 'All tests will run if none selected' : ''}
                  </div>
                </div>
              </div>

              {/* Auto-fix Option */}
              <div className="p-4 border rounded-lg bg-muted/30">
                <div className="flex items-start space-x-3">
                  <Checkbox
                    id="auto-fix"
                    checked={autoFix}
                    onCheckedChange={setAutoFix}
                  />
                  <div className="flex-1">
                    <label htmlFor="auto-fix" className="text-sm font-medium cursor-pointer flex items-center space-x-2">
                      <Wrench className="h-4 w-4" />
                      <span>Enable automatic fixes for safe issues</span>
                    </label>
                    <p className="text-xs text-muted-foreground mt-1">
                      When enabled, the system will automatically attempt to fix issues that are considered safe to resolve automatically.
                      High-risk issues will still require manual intervention.
                    </p>
                  </div>
                </div>
              </div>

              {/* Run Button */}
              <Button
                onClick={runDiagnostics}
                disabled={isRunningDiagnostics}
                className="gap-2"
              >
                {isRunningDiagnostics ? (
                  <RefreshCw className="h-4 w-4 animate-spin" />
                ) : (
                  <Play className="h-4 w-4" />
                )}
                {isRunningDiagnostics ? 'Running Diagnostics...' : 'Run Diagnostics'}
              </Button>
            </div>
          </CardContent>
        </Card>

        {/* Auto-Fix Options */}
        {autoFixOptions && Object.keys(autoFixOptions).length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <Wrench className="h-5 w-5" />
                <span>Auto-Fix Options</span>
              </CardTitle>
              <CardDescription>
                Available automated fixes for common system issues
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {Object.entries(autoFixOptions).map(([optionId, option]) => (
                  <div key={optionId} className="p-4 border rounded-lg">
                    <div className="flex items-start justify-between mb-2">
                      <h4 className="font-medium">{option.name}</h4>
                      <Badge 
                        variant={option.safe ? "default" : "secondary"}
                        className="text-xs"
                      >
                        {option.safe ? 'Safe' : 'Caution'}
                      </Badge>
                    </div>
                    <p className="text-sm text-muted-foreground">
                      {option.description}
                    </p>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        )}

        {/* Diagnostic Results */}
        {diagnosticResults && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center justify-between">
                <div className="flex items-center space-x-2">
                  <CheckCircle className="h-5 w-5" />
                  <span>Diagnostic Results</span>
                </div>
                {diagnostic_timestamp && (
                  <div className="flex items-center space-x-2 text-sm text-muted-foreground">
                    <Clock className="h-4 w-4" />
                    <span>Run at {new Date(diagnostic_timestamp).toLocaleString()}</span>
                  </div>
                )}
              </CardTitle>
              <CardDescription>
                Latest diagnostic test results with detailed analysis and recommendations
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {Object.entries(diagnosticResults).map(([testId, result]: [string, any]) => (
                  <div key={testId} className="border rounded-lg p-4">
                    <div className="flex items-start space-x-3">
                      {getStatusIcon(result.status)}
                      <div className="flex-1">
                        <div className="flex items-center justify-between mb-2">
                          <h4 className="font-medium capitalize">{result.test || testId} Test</h4>
                          <div className="flex items-center space-x-2">
                            {result.auto_fixed && (
                              <Badge variant="default" className="text-xs">
                                Auto-fixed
                              </Badge>
                            )}
                            <Badge variant="outline" className={`text-xs ${getStatusColor(result.status)}`}>
                              {result.status}
                            </Badge>
                          </div>
                        </div>
                        
                        <p className="text-sm text-muted-foreground mb-3">{result.message}</p>
                        
                        {/* Detailed Information */}
                        {result.details && (
                          <div className="bg-muted/50 rounded-lg p-3">
                            <h5 className="text-sm font-medium mb-2">Details:</h5>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm">
                              {Object.entries(result.details).map(([key, value]: [string, any]) => (
                                <div key={key} className="flex justify-between">
                                  <span className="text-muted-foreground capitalize">
                                    {key.replace(/_/g, ' ')}:
                                  </span>
                                  <span className="font-mono">
                                    {Array.isArray(value) ? value.join(', ') : String(value)}
                                  </span>
                                </div>
                              ))}
                            </div>
                          </div>
                        )}
                        
                        {/* Suggestions */}
                        {result.details?.suggestion && (
                          <div className="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                            <div className="flex items-start space-x-2">
                              <Info className="h-4 w-4 text-blue-600 mt-0.5" />
                              <div>
                                <h6 className="text-sm font-medium text-blue-900">Suggestion:</h6>
                                <p className="text-sm text-blue-700">{result.details.suggestion}</p>
                              </div>
                            </div>
                          </div>
                        )}
                        
                        {/* Issues */}
                        {result.details?.issues && result.details.issues.length > 0 && (
                          <div className="mt-3 p-3 bg-red-50 border border-red-200 rounded-lg">
                            <div className="flex items-start space-x-2">
                              <AlertTriangle className="h-4 w-4 text-red-600 mt-0.5" />
                              <div>
                                <h6 className="text-sm font-medium text-red-900">Issues Found:</h6>
                                <ul className="text-sm text-red-700 list-disc list-inside">
                                  {result.details.issues.map((issue: string, index: number) => (
                                    <li key={index}>{issue}</li>
                                  ))}
                                </ul>
                              </div>
                            </div>
                          </div>
                        )}
                      </div>
                    </div>
                  </div>
                ))}
              </div>
              
              {/* Summary */}
              <div className="mt-6 p-4 bg-muted/30 rounded-lg">
                <h4 className="font-medium mb-2">Test Summary</h4>
                <div className="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                  <div className="text-center">
                    <div className="text-lg font-bold text-blue-600">
                      {Object.keys(diagnosticResults).length}
                    </div>
                    <div className="text-muted-foreground">Total Tests</div>
                  </div>
                  <div className="text-center">
                    <div className="text-lg font-bold text-green-600">
                      {Object.values(diagnosticResults).filter((r: any) => r.status === 'passed').length}
                    </div>
                    <div className="text-muted-foreground">Passed</div>
                  </div>
                  <div className="text-center">
                    <div className="text-lg font-bold text-red-600">
                      {Object.values(diagnosticResults).filter((r: any) => r.status === 'failed').length}
                    </div>
                    <div className="text-muted-foreground">Failed</div>
                  </div>
                  <div className="text-center">
                    <div className="text-lg font-bold text-purple-600">
                      {Object.values(diagnosticResults).filter((r: any) => r.auto_fixed).length}
                    </div>
                    <div className="text-muted-foreground">Auto-fixed</div>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        )}

        {/* Current System Status */}
        {diagnosticsData && (
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {/* System Checks */}
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center space-x-2">
                  <CheckCircle className="h-5 w-5" />
                  <span>System Checks</span>
                </CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  {Object.keys(diagnosticsData.system_checks || {}).length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                      Run diagnostics to see system check results.
                    </p>
                  ) : (
                    Object.entries(diagnosticsData.system_checks).map(([check, status]: [string, any]) => (
                      <div key={check} className="flex items-center justify-between">
                        <span className="text-sm capitalize">{check.replace('_', ' ')}</span>
                        <Badge variant="outline" className={`text-xs ${getStatusColor(status.status || 'unknown')}`}>
                          {status.status || 'Unknown'}
                        </Badge>
                      </div>
                    ))
                  )}
                </div>
              </CardContent>
            </Card>

            {/* Performance Metrics */}
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center space-x-2">
                  <Activity className="h-5 w-5" />
                  <span>Performance Metrics</span>
                </CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  {Object.keys(diagnosticsData.performance_metrics || {}).length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                      Run diagnostics to see performance metrics.
                    </p>
                  ) : (
                    <p className="text-sm text-muted-foreground">
                      Performance metrics will be displayed here after running diagnostics.
                    </p>
                  )}
                </div>
              </CardContent>
            </Card>

            {/* Storage Analysis */}
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center space-x-2">
                  <HardDrive className="h-5 w-5" />
                  <span>Storage Analysis</span>
                </CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  {Object.keys(diagnosticsData.storage_analysis || {}).length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                      Run diagnostics to see storage analysis.
                    </p>
                  ) : (
                    <p className="text-sm text-muted-foreground">
                      Storage analysis will be displayed here after running diagnostics.
                    </p>
                  )}
                </div>
              </CardContent>
            </Card>

            {/* Service Status */}
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center space-x-2">
                  <Settings className="h-5 w-5" />
                  <span>Service Status</span>
                </CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-3">
                  {Object.keys(diagnosticsData.service_status || {}).length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                      Run diagnostics to see service status.
                    </p>
                  ) : (
                    <p className="text-sm text-muted-foreground">
                      Service status will be displayed here after running diagnostics.
                    </p>
                  )}
                </div>
              </CardContent>
            </Card>
          </div>
        )}

        <div className="text-sm text-muted-foreground text-center">
          Last updated: {new Date(lastUpdated).toLocaleString()}
        </div>
      </div>
    </DashboardLayout>
  );
}