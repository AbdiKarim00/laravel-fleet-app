import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, Link } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import { 
  FileText, 
  ArrowLeft, 
  Download, 
  Shield, 
  AlertTriangle,
  Clock,
  User,
  MapPin,
  TrendingUp
} from 'lucide-react';

interface IncidentReport {
  event: {
    id: number;
    event_type: string;
    severity: string;
    description: string;
    ip_address: string;
    user_agent?: string;
    created_at: string;
    user?: {
      name: string;
      email: string;
    };
  };
  related_events: any[];
  user_activity: any[];
  timeline: any[];
  risk_assessment: {
    score: number;
    level: string;
    factors: string[];
  };
  recommendations: string[];
}

interface IncidentReportProps extends PageProps {
  report: IncidentReport;
  eventId: number;
}

export default function IncidentReport({ auth, report, eventId }: IncidentReportProps) {
  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleString();
  };

  const getRiskLevelColor = (level: string) => {
    switch (level.toLowerCase()) {
      case 'critical':
        return 'text-red-600 bg-red-50 border-red-200';
      case 'high':
        return 'text-red-500 bg-red-50 border-red-200';
      case 'medium':
        return 'text-yellow-600 bg-yellow-50 border-yellow-200';
      case 'low':
        return 'text-green-600 bg-green-50 border-green-200';
      default:
        return 'text-gray-600 bg-gray-50 border-gray-200';
    }
  };

  const handleExport = () => {
    // This would typically generate a PDF or export the report
    window.print();
  };

  return (
    <DashboardLayout
      title="Security Incident Report"
      subtitle={`Detailed analysis for Event #${eventId}`}
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Security', href: '/admin/security' },
        { label: 'Events', href: '/admin/security/events' },
        { label: `Event #${eventId}`, href: `/admin/security/events/${eventId}` },
        { label: 'Report' }
      ]}
      actions={
        <div className="flex space-x-2">
          <Button 
            onClick={handleExport}
            className="cursor-pointer hover:bg-primary/90 transition-colors"
          >
            <Download className="h-4 w-4 mr-2" />
            Export Report
          </Button>
          <Link href={`/admin/security/events/${eventId}`}>
            <Button variant="outline" className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors">
              <ArrowLeft className="h-4 w-4 mr-2" />
              Back to Event
            </Button>
          </Link>
        </div>
      }
    >
      <Head title={`Incident Report #${eventId} - Admin`} />
      
      <div className="max-w-4xl mx-auto space-y-6 print:max-w-none print:space-y-4">
        {/* Report Header */}
        <Card className="print:shadow-none print:border-gray-300">
          <CardHeader>
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-2">
                <FileText className="h-5 w-5" />
                <CardTitle>Security Incident Report</CardTitle>
              </div>
              <div className="text-sm text-muted-foreground">
                Generated: {formatDate(new Date().toISOString())}
              </div>
            </div>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <p className="text-sm font-medium">Event ID</p>
                <p className="text-sm text-muted-foreground">#{report.event.id}</p>
              </div>
              <div>
                <p className="text-sm font-medium">Event Type</p>
                <p className="text-sm text-muted-foreground">{report.event.event_type}</p>
              </div>
              <div>
                <p className="text-sm font-medium">Severity</p>
                <p className="text-sm text-muted-foreground capitalize">{report.event.severity}</p>
              </div>
              <div>
                <p className="text-sm font-medium">Occurred At</p>
                <p className="text-sm text-muted-foreground">{formatDate(report.event.created_at)}</p>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Event Details */}
        <Card className="print:shadow-none print:border-gray-300">
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <Shield className="h-5 w-5" />
              <span>Event Details</span>
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              <div>
                <p className="text-sm font-medium mb-1">Description</p>
                <p className="text-sm text-muted-foreground">{report.event.description}</p>
              </div>
              
              <Separator />
              
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div className="flex items-center space-x-2">
                  <MapPin className="h-4 w-4 text-muted-foreground" />
                  <div>
                    <p className="text-sm font-medium">Source IP</p>
                    <p className="text-sm text-muted-foreground">{report.event.ip_address}</p>
                  </div>
                </div>
                
                {report.event.user && (
                  <div className="flex items-center space-x-2">
                    <User className="h-4 w-4 text-muted-foreground" />
                    <div>
                      <p className="text-sm font-medium">Associated User</p>
                      <p className="text-sm text-muted-foreground">
                        {report.event.user.name} ({report.event.user.email})
                      </p>
                    </div>
                  </div>
                )}
              </div>
              
              {report.event.user_agent && (
                <div>
                  <p className="text-sm font-medium mb-1">User Agent</p>
                  <p className="text-sm text-muted-foreground break-all">{report.event.user_agent}</p>
                </div>
              )}
            </div>
          </CardContent>
        </Card>

        {/* Risk Assessment */}
        <Card className="print:shadow-none print:border-gray-300">
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <TrendingUp className="h-5 w-5" />
              <span>Risk Assessment</span>
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              <div className="flex items-center justify-between">
                <span className="text-sm font-medium">Risk Score</span>
                <div className="flex items-center space-x-2">
                  <span className="text-2xl font-bold">{report.risk_assessment.score}</span>
                  <Badge className={getRiskLevelColor(report.risk_assessment.level)}>
                    {report.risk_assessment.level.toUpperCase()}
                  </Badge>
                </div>
              </div>
              
              {report.risk_assessment.factors.length > 0 && (
                <div>
                  <p className="text-sm font-medium mb-2">Risk Factors</p>
                  <ul className="space-y-1">
                    {report.risk_assessment.factors.map((factor, index) => (
                      <li key={index} className="text-sm text-muted-foreground flex items-center space-x-2">
                        <AlertTriangle className="h-3 w-3" />
                        <span>{factor}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
            </div>
          </CardContent>
        </Card>

        {/* Timeline */}
        {report.timeline.length > 0 && (
          <Card className="print:shadow-none print:border-gray-300">
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <Clock className="h-5 w-5" />
                <span>Event Timeline</span>
              </CardTitle>
              <CardDescription>
                Chronological sequence of related security events
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {report.timeline.map((item, index) => (
                  <div key={index} className="flex items-start space-x-3 pb-3 border-b last:border-b-0">
                    <div className="w-2 h-2 bg-primary rounded-full mt-2 flex-shrink-0"></div>
                    <div className="flex-1">
                      <div className="flex items-center justify-between mb-1">
                        <p className="text-sm font-medium">{item.description}</p>
                        <span className="text-xs text-muted-foreground">
                          {formatDate(item.timestamp)}
                        </span>
                      </div>
                      <p className="text-xs text-muted-foreground">
                        {item.event_type} - {item.severity}
                      </p>
                    </div>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        )}

        {/* Related Events */}
        {report.related_events.length > 0 && (
          <Card className="print:shadow-none print:border-gray-300">
            <CardHeader>
              <CardTitle>Related Events</CardTitle>
              <CardDescription>
                Other security events that may be connected to this incident
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="space-y-3">
                {report.related_events.slice(0, 5).map((event) => (
                  <div key={event.id} className="p-3 border rounded-lg">
                    <div className="flex items-center justify-between mb-2">
                      <span className="text-sm font-medium">Event #{event.id}</span>
                      <div className="flex items-center space-x-2">
                        <Badge variant="outline" className="text-xs">
                          {event.event_type}
                        </Badge>
                        <Badge variant="secondary" className="text-xs">
                          {event.severity}
                        </Badge>
                      </div>
                    </div>
                    <div className="text-xs text-muted-foreground">
                      {event.ip_address} • {formatDate(event.created_at)}
                    </div>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        )}

        {/* Recommendations */}
        {report.recommendations.length > 0 && (
          <Card className="print:shadow-none print:border-gray-300">
            <CardHeader>
              <CardTitle>Security Recommendations</CardTitle>
              <CardDescription>
                Suggested actions to prevent similar incidents
              </CardDescription>
            </CardHeader>
            <CardContent>
              <ul className="space-y-2">
                {report.recommendations.map((recommendation, index) => (
                  <li key={index} className="text-sm flex items-start space-x-2">
                    <span className="text-primary font-bold">•</span>
                    <span>{recommendation}</span>
                  </li>
                ))}
              </ul>
            </CardContent>
          </Card>
        )}

        {/* Report Footer */}
        <Card className="print:shadow-none print:border-gray-300">
          <CardContent className="pt-6">
            <div className="text-center text-sm text-muted-foreground">
              <p>This report was automatically generated by the Security Monitoring System</p>
              <p>Generated on {formatDate(new Date().toISOString())} by {auth.user.name}</p>
            </div>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}