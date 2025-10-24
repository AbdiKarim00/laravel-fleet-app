import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { 
  AlertTriangle, 
  RefreshCw,
  Database,
  Shield,
  Code,
  TrendingUp,
  CheckCircle,
  Play,
  Settings,
  Activity
} from 'lucide-react';

interface ErrorData {
  failed_jobs: any[];
  php_errors: any[];
  database_errors: any[];
  security_events: any[];
  error_trends: any[];
  error_resolution: any[];
}

interface ResolutionWorkflow {
  name: string;
  steps: string[];
  auto_fixable: boolean;
}

interface ErrorsIndexProps extends PageProps {
  errorData: ErrorData;
  resolutionWorkflows: Record<string, ResolutionWorkflow>;
  lastUpdated: string;
  error?: string;
}

export default function ErrorsIndex({ auth, errorData, resolutionWorkflows, lastUpdated, error }: ErrorsIndexProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [isExecutingWorkflow, setIsExecutingWorkflow] = useState<string | null>(null);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const executeWorkflow = async (workflowId: string) => {
    setIsExecutingWorkflow(workflowId);
    
    try {
      await router.post('/admin/support/errors/resolve', {
        workflow_id: workflowId,
        parameters: {},
      });
    } catch (error) {
      console.error('Failed to execute workflow:', error);
    } finally {
      setIsExecutingWorkflow(null);
    }
  };

  const errorCategories = [
    {
      title: 'Failed Jobs',
      description: 'Background job failures and queue issues',
      icon: Activity,
      color: 'text-red-600',
      bgColor: 'bg-red-100',
      count: errorData?.failed_jobs?.length || 0,
      data: errorData?.failed_jobs || [],
    },
    {
      title: 'PHP Errors',
      description: 'Runtime errors and exceptions',
      icon: Code,
      color: 'text-orange-600',
      bgColor: 'bg-orange-100',
      count: errorData?.php_errors?.length || 0,
      data: errorData?.php_errors || [],
    },
    {
      title: 'Database Errors',
      description: 'Database connection and query issues',
      icon: Database,
      color: 'text-blue-600',
      bgColor: 'bg-blue-100',
      count: errorData?.database_errors?.length || 0,
      data: errorData?.database_errors || [],
    },
    {
      title: 'Security Events',
      description: 'Security-related errors and alerts',
      icon: Shield,
      color: 'text-purple-600',
      bgColor: 'bg-purple-100',
      count: errorData?.security_events?.length || 0,
      data: errorData?.security_events || [],
    },
  ];

  return (
    <DashboardLayout
      title="Error Tracking"
      subtitle="Monitor and track system errors with resolution workflows"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Support & Maintenance', href: '/admin/support' },
        { label: 'Error Tracking' }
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
      <Head title="Error Tracking - Support" />
      
      <div className="space-y-6 support-page">
        {error && (
          <Card className="border-red-200 bg-red-50">
            <CardHeader>
              <CardTitle className="flex items-center space-x-2 text-red-600">
                <AlertTriangle className="h-5 w-5" />
                <span>Error Loading Error Data</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-red-600">{error}</p>
            </CardContent>
          </Card>
        )}

        {/* Error Overview */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <AlertTriangle className="h-5 w-5" />
              <span>Error Overview</span>
            </CardTitle>
            <CardDescription>
              System-wide error tracking and categorization
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
              {errorCategories.map((category) => {
                const Icon = category.icon;
                return (
                  <div key={category.title} className="p-4 border rounded-lg">
                    <div className="flex items-center justify-between mb-3">
                      <div className={`w-10 h-10 ${category.bgColor} rounded-lg flex items-center justify-center`}>
                        <Icon className={`h-5 w-5 ${category.color}`} />
                      </div>
                      <div className="text-2xl font-bold">{category.count}</div>
                    </div>
                    <h3 className="font-medium mb-1">{category.title}</h3>
                    <p className="text-sm text-muted-foreground">{category.description}</p>
                    {category.count > 0 && (
                      <Badge variant="outline" className="mt-2">
                        Needs Attention
                      </Badge>
                    )}
                  </div>
                );
              })}
            </div>
          </CardContent>
        </Card>

        {/* Resolution Workflows */}
        {resolutionWorkflows && Object.keys(resolutionWorkflows).length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <Settings className="h-5 w-5" />
                <span>Resolution Workflows</span>
              </CardTitle>
              <CardDescription>
                Systematic approaches to resolve common error patterns
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {Object.entries(resolutionWorkflows).map(([workflowId, workflow]) => (
                  <div key={workflowId} className="border rounded-lg p-4">
                    <div className="flex items-start justify-between mb-3">
                      <div>
                        <h4 className="font-medium mb-1">{workflow.name}</h4>
                        <div className="flex items-center space-x-2">
                          <Badge 
                            variant={workflow.auto_fixable ? "default" : "secondary"}
                            className="text-xs"
                          >
                            {workflow.auto_fixable ? 'Auto-fixable' : 'Manual'}
                          </Badge>
                          <span className="text-sm text-muted-foreground">
                            {workflow.steps.length} steps
                          </span>
                        </div>
                      </div>
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => executeWorkflow(workflowId)}
                        disabled={isExecutingWorkflow === workflowId}
                        className="gap-2"
                      >
                        {isExecutingWorkflow === workflowId ? (
                          <RefreshCw className="h-4 w-4 animate-spin" />
                        ) : (
                          <Play className="h-4 w-4" />
                        )}
                        {isExecutingWorkflow === workflowId ? 'Executing...' : 'Execute'}
                      </Button>
                    </div>
                    
                    <div className="space-y-2">
                      <h5 className="text-sm font-medium text-muted-foreground">Resolution Steps:</h5>
                      <ol className="list-decimal list-inside space-y-1">
                        {workflow.steps.map((step, index) => (
                          <li key={index} className="text-sm text-muted-foreground">
                            {step}
                          </li>
                        ))}
                      </ol>
                    </div>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        )}

        {/* Error Trends */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <TrendingUp className="h-5 w-5" />
              <span>Error Trends</span>
            </CardTitle>
            <CardDescription>
              Historical error patterns and resolution effectiveness
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="text-center py-8 text-muted-foreground">
              <TrendingUp className="h-12 w-12 mx-auto mb-4 opacity-50" />
              <p>Error trend analysis will be displayed here.</p>
              <p className="text-sm">Data collection in progress...</p>
            </div>
          </CardContent>
        </Card>

        {/* Error Categories Detail */}
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {errorCategories.map((category) => {
            const Icon = category.icon;
            return (
              <Card key={category.title}>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Icon className={`h-5 w-5 ${category.color}`} />
                    <span>{category.title}</span>
                  </CardTitle>
                  <CardDescription>
                    {category.description}
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  {category.count === 0 ? (
                    <div className="text-center py-6">
                      <CheckCircle className="h-8 w-8 mx-auto mb-2 text-green-600" />
                      <p className="text-sm text-muted-foreground">No {category.title.toLowerCase()} detected</p>
                    </div>
                  ) : (
                    <div className="space-y-2">
                      <div className="flex items-center justify-between">
                        <span className="text-sm font-medium">Recent Issues</span>
                        <Badge variant="outline">{category.count} total</Badge>
                      </div>
                      <div className="text-sm text-muted-foreground">
                        Detailed error analysis and resolution tracking will be displayed here.
                      </div>
                    </div>
                  )}
                </CardContent>
              </Card>
            );
          })}
        </div>

        {/* Resolution Statistics */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <CheckCircle className="h-5 w-5" />
              <span>Resolution Statistics</span>
            </CardTitle>
            <CardDescription>
              Track the effectiveness of automated and manual error resolution
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div className="text-center p-4 border rounded-lg">
                <div className="text-2xl font-bold text-green-600 mb-2">0</div>
                <div className="font-medium">Auto-Resolved</div>
                <div className="text-sm text-muted-foreground">This week</div>
              </div>
              
              <div className="text-center p-4 border rounded-lg">
                <div className="text-2xl font-bold text-blue-600 mb-2">0</div>
                <div className="font-medium">Manual Fixes</div>
                <div className="text-sm text-muted-foreground">This week</div>
              </div>
              
              <div className="text-center p-4 border rounded-lg">
                <div className="text-2xl font-bold text-purple-600 mb-2">0</div>
                <div className="font-medium">Pending</div>
                <div className="text-sm text-muted-foreground">Awaiting resolution</div>
              </div>
            </div>
          </CardContent>
        </Card>

        <div className="text-sm text-muted-foreground text-center">
          Last updated: {new Date(lastUpdated).toLocaleString()}
        </div>
      </div>
    </DashboardLayout>
  );
}