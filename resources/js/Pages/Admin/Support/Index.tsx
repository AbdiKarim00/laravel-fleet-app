import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router, Link } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { 
  HelpCircle, 
  Terminal, 
  AlertTriangle,
  Cpu,
  RefreshCw,
  ArrowRight,
  CheckCircle,
  XCircle,
  Clock,
  Activity,
  FileText,
  Settings
} from 'lucide-react';

interface SupportSummary {
  system_health: {
    status: string;
  };
  recent_logs: {
    recent_errors: number;
  };
  error_summary: {
    total_errors: number;
  };
  support_tickets: {
    open_tickets: number;
  };
  system_info: {
    php_version: string;
  };
}

interface SupportIndexProps extends PageProps {
  supportSummary: SupportSummary;
  lastUpdated: string;
  error?: string;
}

export default function SupportIndex({ auth, supportSummary, lastUpdated, error }: SupportIndexProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const supportSections = [
    {
      title: 'System Logs',
      description: 'View and analyze system logs for troubleshooting',
      icon: Terminal,
      href: '/admin/support/logs',
      color: 'text-blue-600',
      bgColor: 'bg-blue-100',
      status: 'Available',
      count: supportSummary?.recent_logs?.recent_errors || 0,
      countLabel: 'Recent Errors',
    },
    {
      title: 'Error Tracking',
      description: 'Monitor and track system errors with resolution workflows',
      icon: AlertTriangle,
      href: '/admin/support/errors',
      color: 'text-red-600',
      bgColor: 'bg-red-100',
      status: 'Available',
      count: supportSummary?.error_summary?.total_errors || 0,
      countLabel: 'Total Errors',
    },
    {
      title: 'Support Tickets',
      description: 'Manage support tickets with resolution tracking',
      icon: HelpCircle,
      href: '/admin/support/tickets',
      color: 'text-green-600',
      bgColor: 'bg-green-100',
      status: 'Available',
      count: supportSummary?.support_tickets?.open_tickets || 0,
      countLabel: 'Open Tickets',
    },
    {
      title: 'System Diagnostics',
      description: 'Run comprehensive system health checks with auto-fix options',
      icon: Cpu,
      href: '/admin/support/diagnostics',
      color: 'text-purple-600',
      bgColor: 'bg-purple-100',
      status: 'Available',
      count: null,
      countLabel: null,
    },
  ];

  const quickActions = [
    {
      title: 'View Latest Logs',
      description: 'Check recent system activity',
      icon: Terminal,
      href: '/admin/support/logs',
      color: 'text-blue-600',
    },
    {
      title: 'Run Diagnostics',
      description: 'Perform system health check',
      icon: Cpu,
      href: '/admin/support/diagnostics',
      color: 'text-purple-600',
    },
    {
      title: 'Create Ticket',
      description: 'Report an issue or request',
      icon: HelpCircle,
      href: '/admin/support/tickets',
      color: 'text-green-600',
    },
    {
      title: 'Export System Info',
      description: 'Download system information',
      icon: FileText,
      href: '/admin/support/system-info/export',
      color: 'text-orange-600',
    },
  ];

  return (
    <DashboardLayout
      title="Support & Maintenance"
      subtitle="System support tools and maintenance utilities with resolution workflows"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Support & Maintenance' }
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
      className="support-page"
    >
      <Head title="Support & Maintenance - Admin" />
      
      <div className="space-y-6 support-page">
        {error && (
          <Card className="border-red-200 bg-red-50">
            <CardHeader>
              <CardTitle className="flex items-center space-x-2 text-red-600">
                <AlertTriangle className="h-5 w-5" />
                <span>Error Loading Support Data</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-red-600">{error}</p>
            </CardContent>
          </Card>
        )}

        {/* System Health Overview */}
        {supportSummary && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <Activity className="h-5 w-5" />
                <span>System Health Overview</span>
              </CardTitle>
              <CardDescription>
                Current system status and key metrics with resolution capabilities
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div className="text-center p-4 border rounded-lg">
                  <div className="flex items-center justify-center mb-2">
                    {supportSummary.system_health.status === 'healthy' ? (
                      <CheckCircle className="h-8 w-8 text-green-600" />
                    ) : (
                      <XCircle className="h-8 w-8 text-red-600" />
                    )}
                  </div>
                  <div className="font-medium">System Status</div>
                  <div className="text-sm text-muted-foreground capitalize">
                    {supportSummary.system_health.status}
                  </div>
                  <Badge 
                    variant={supportSummary.system_health.status === 'healthy' ? 'default' : 'destructive'}
                    className="mt-2"
                  >
                    {supportSummary.system_health.status === 'healthy' ? 'Operational' : 'Issues Detected'}
                  </Badge>
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-blue-600 mb-2">
                    {supportSummary.recent_logs.recent_errors}
                  </div>
                  <div className="font-medium">Recent Errors</div>
                  <div className="text-sm text-muted-foreground">Last 24 hours</div>
                  {supportSummary.recent_logs.recent_errors > 0 && (
                    <Badge variant="outline" className="mt-2">
                      Needs Attention
                    </Badge>
                  )}
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-orange-600 mb-2">
                    {supportSummary.support_tickets.open_tickets}
                  </div>
                  <div className="font-medium">Open Tickets</div>
                  <div className="text-sm text-muted-foreground">Pending resolution</div>
                  {supportSummary.support_tickets.open_tickets > 0 && (
                    <Badge variant="secondary" className="mt-2">
                      In Progress
                    </Badge>
                  )}
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-lg font-bold text-purple-600 mb-2">
                    {supportSummary.system_info.php_version}
                  </div>
                  <div className="font-medium">PHP Version</div>
                  <div className="text-sm text-muted-foreground">Runtime version</div>
                  <Badge variant="outline" className="mt-2">
                    Active
                  </Badge>
                </div>
              </div>
            </CardContent>
          </Card>
        )}

        {/* Support Tools */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <Settings className="h-5 w-5" />
              <span>Support Tools with Resolution Workflows</span>
            </CardTitle>
            <CardDescription>
              Access comprehensive support and maintenance tools with automated resolution capabilities
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              {supportSections.map((section) => {
                const Icon = section.icon;
                return (
                  <Link
                    key={section.title}
                    href={section.href}
                    className="block group hover:shadow-md transition-shadow duration-200"
                  >
                    <div className="p-6 border rounded-lg hover:border-primary/50">
                      <div className="flex items-start justify-between mb-4">
                        <div className={`w-12 h-12 ${section.bgColor} rounded-lg flex items-center justify-center`}>
                          <Icon className={`h-6 w-6 ${section.color}`} />
                        </div>
                        <ArrowRight className="h-5 w-5 text-muted-foreground group-hover:text-primary transition-colors" />
                      </div>
                      
                      <h3 className="font-semibold text-lg mb-2 group-hover:text-primary transition-colors">
                        {section.title}
                      </h3>
                      
                      <p className="text-muted-foreground text-sm mb-4">
                        {section.description}
                      </p>
                      
                      <div className="flex items-center justify-between">
                        <Badge variant="outline" className="text-xs">
                          {section.status}
                        </Badge>
                        {section.count !== null && (
                          <div className="text-right">
                            <div className="text-lg font-bold">{section.count}</div>
                            <div className="text-xs text-muted-foreground">{section.countLabel}</div>
                          </div>
                        )}
                      </div>
                    </div>
                  </Link>
                );
              })}
            </div>
          </CardContent>
        </Card>

        {/* Quick Actions */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <Clock className="h-5 w-5" />
              <span>Quick Actions</span>
            </CardTitle>
            <CardDescription>
              Common maintenance and support tasks with one-click resolution
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
              {quickActions.map((action) => {
                const Icon = action.icon;
                return (
                  <Link
                    key={action.title}
                    href={action.href}
                    className="block group"
                  >
                    <Button 
                      variant="outline" 
                      className="h-auto p-4 flex flex-col items-center gap-2 w-full group-hover:border-primary/50 transition-colors"
                    >
                      <Icon className={`h-6 w-6 ${action.color}`} />
                      <span className="font-medium">{action.title}</span>
                      <span className="text-xs text-muted-foreground text-center">
                        {action.description}
                      </span>
                    </Button>
                  </Link>
                );
              })}
            </div>
          </CardContent>
        </Card>

        {/* Resolution Features */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <CheckCircle className="h-5 w-5" />
              <span>Resolution Features</span>
            </CardTitle>
            <CardDescription>
              Automated issue resolution and systematic troubleshooting workflows
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div className="p-4 border rounded-lg">
                <div className="flex items-center space-x-2 mb-2">
                  <Terminal className="h-5 w-5 text-blue-600" />
                  <span className="font-medium">Log Analysis</span>
                </div>
                <p className="text-sm text-muted-foreground">
                  Automated log parsing with resolution suggestions and one-click fixes
                </p>
              </div>
              
              <div className="p-4 border rounded-lg">
                <div className="flex items-center space-x-2 mb-2">
                  <AlertTriangle className="h-5 w-5 text-red-600" />
                  <span className="font-medium">Error Resolution</span>
                </div>
                <p className="text-sm text-muted-foreground">
                  Systematic error tracking with guided resolution workflows
                </p>
              </div>
              
              <div className="p-4 border rounded-lg">
                <div className="flex items-center space-x-2 mb-2">
                  <Cpu className="h-5 w-5 text-purple-600" />
                  <span className="font-medium">Auto Diagnostics</span>
                </div>
                <p className="text-sm text-muted-foreground">
                  Comprehensive system checks with automated fix recommendations
                </p>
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