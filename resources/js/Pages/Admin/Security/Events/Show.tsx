import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, Link, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import { 
  Shield, 
  ArrowLeft, 
  User, 
  MapPin, 
  Clock, 
  CheckCircle,
  AlertTriangle,
  FileText,
  Settings
} from 'lucide-react';

interface SecurityEvent {
  id: number;
  event_type: string;
  severity: string;
  description: string;
  user_id?: number;
  user?: {
    id: number;
    name: string;
    email: string;
  };
  ip_address: string;
  user_agent?: string;
  details?: any;
  resolved: boolean;
  resolved_at?: string;
  resolved_by?: number;
  resolvedBy?: {
    id: number;
    name: string;
    email: string;
  };
  resolution_notes?: string;
  created_at: string;
  updated_at: string;
}

interface SecurityEventShowProps extends PageProps {
  event: SecurityEvent;
  eventTypes: Record<string, string>;
  severities: Record<string, string>;
}

export default function SecurityEventShow({ 
  auth, 
  event, 
  eventTypes, 
  severities 
}: SecurityEventShowProps) {
  const getSeverityBadgeVariant = (severity: string) => {
    switch (severity.toLowerCase()) {
      case 'critical':
        return 'destructive';
      case 'high':
        return 'destructive';
      case 'medium':
        return 'secondary';
      case 'low':
        return 'outline';
      default:
        return 'outline';
    }
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleString();
  };

  const handleResolve = () => {
    const notes = prompt('Please provide resolution notes:', 'Event resolved - no further action required');
    
    if (notes !== null && notes.trim() !== '') {
      router.post(`/admin/security/events/${event.id}/resolve`, {
        resolution_notes: notes.trim()
      }, {
        preserveScroll: true,
        onSuccess: () => {
          // Success message will be handled by flash messages
        },
        onError: (errors) => {
          console.error('Error resolving event:', errors);
          const errorMessage = errors.error || 'Failed to resolve event. Please try again.';
          alert(errorMessage);
        }
      });
    }
  };

  return (
    <DashboardLayout
      title="Security Event Details"
      subtitle={`Event #${event.id} - ${eventTypes[event.event_type] || event.event_type}`}
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Security', href: '/admin/security' },
        { label: 'Events', href: '/admin/security/events' },
        { label: `Event #${event.id}` }
      ]}
      actions={
        <div className="flex space-x-2">
          {!event.resolved && (
            <Button 
              onClick={handleResolve}
              className="cursor-pointer hover:bg-primary/90 transition-colors"
            >
              <CheckCircle className="h-4 w-4 mr-2" />
              Mark as Resolved
            </Button>
          )}
          <Link href="/admin/security/events">
            <Button variant="outline" className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors">
              <ArrowLeft className="h-4 w-4 mr-2" />
              Back to Events
            </Button>
          </Link>
        </div>
      }
    >
      <Head title={`Security Event #${event.id} - Admin`} />
      
      <div className="max-w-4xl mx-auto space-y-6">
        {/* Event Overview */}
        <Card>
          <CardHeader>
            <div className="flex items-center justify-between">
              <div className="flex items-center space-x-2">
                <Shield className="h-5 w-5" />
                <CardTitle>Event Overview</CardTitle>
              </div>
              <div className="flex items-center space-x-2">
                <Badge variant={getSeverityBadgeVariant(event.severity)}>
                  {severities[event.severity] || event.severity}
                </Badge>
                <Badge variant="outline">
                  {eventTypes[event.event_type] || event.event_type}
                </Badge>
                {event.resolved ? (
                  <Badge variant="default">
                    <CheckCircle className="h-3 w-3 mr-1" />
                    Resolved
                  </Badge>
                ) : (
                  <Badge variant="secondary">
                    <AlertTriangle className="h-3 w-3 mr-1" />
                    Open
                  </Badge>
                )}
              </div>
            </div>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              <div>
                <h4 className="font-medium mb-2">Description</h4>
                <p className="text-muted-foreground">{event.description || 'No description available'}</p>
              </div>
              
              <Separator />
              
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div className="space-y-3">
                  <div className="flex items-center space-x-2">
                    <Clock className="h-4 w-4 text-muted-foreground" />
                    <div>
                      <p className="text-sm font-medium">Occurred At</p>
                      <p className="text-sm text-muted-foreground">{formatDate(event.created_at)}</p>
                    </div>
                  </div>
                  
                  <div className="flex items-center space-x-2">
                    <MapPin className="h-4 w-4 text-muted-foreground" />
                    <div>
                      <p className="text-sm font-medium">IP Address</p>
                      <p className="text-sm text-muted-foreground">{event.ip_address}</p>
                    </div>
                  </div>
                </div>
                
                <div className="space-y-3">
                  {event.user && (
                    <div className="flex items-center space-x-2">
                      <User className="h-4 w-4 text-muted-foreground" />
                      <div>
                        <p className="text-sm font-medium">Associated User</p>
                        <p className="text-sm text-muted-foreground">
                          {event.user.name} ({event.user.email})
                        </p>
                      </div>
                    </div>
                  )}
                  
                  {event.user_agent && (
                    <div className="flex items-center space-x-2">
                      <Settings className="h-4 w-4 text-muted-foreground" />
                      <div>
                        <p className="text-sm font-medium">User Agent</p>
                        <p className="text-sm text-muted-foreground break-all">{event.user_agent}</p>
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Event Details */}
        {event.details && Object.keys(event.details).length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <FileText className="h-5 w-5" />
                <span>Event Details</span>
              </CardTitle>
              <CardDescription>
                Additional information about this security event
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="space-y-3">
                {Object.entries(event.details).map(([key, value]) => (
                  <div key={key} className="flex justify-between items-start">
                    <span className="text-sm font-medium capitalize">
                      {key.replace('_', ' ')}:
                    </span>
                    <span className="text-sm text-muted-foreground text-right max-w-xs break-words">
                      {typeof value === 'object' ? JSON.stringify(value, null, 2) : String(value)}
                    </span>
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        )}

        {/* Resolution Information */}
        {event.resolved && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <CheckCircle className="h-5 w-5 text-green-600" />
                <span>Resolution Information</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="space-y-3">
                <div className="flex justify-between">
                  <span className="text-sm font-medium">Resolved At:</span>
                  <span className="text-sm text-muted-foreground">
                    {event.resolved_at ? formatDate(event.resolved_at) : 'Unknown'}
                  </span>
                </div>
                
                {event.resolvedBy && (
                  <div className="flex justify-between">
                    <span className="text-sm font-medium">Resolved By:</span>
                    <span className="text-sm text-muted-foreground">
                      {event.resolvedBy.name} ({event.resolvedBy.email})
                    </span>
                  </div>
                )}
                
                {event.resolution_notes && (
                  <div>
                    <p className="text-sm font-medium mb-1">Resolution Notes:</p>
                    <p className="text-sm text-muted-foreground bg-muted p-3 rounded">
                      {event.resolution_notes}
                    </p>
                  </div>
                )}
              </div>
            </CardContent>
          </Card>
        )}

        {/* Actions */}
        <Card>
          <CardHeader>
            <CardTitle>Actions</CardTitle>
            <CardDescription>
              Available actions for this security event
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="flex space-x-2">
              {!event.resolved && (
                <Button 
                  onClick={handleResolve}
                  className="cursor-pointer hover:bg-primary/90 transition-colors"
                >
                  <CheckCircle className="h-4 w-4 mr-2" />
                  Mark as Resolved
                </Button>
              )}
              
              <Button 
                variant="outline"
                onClick={() => router.get(`/admin/security/events/${event.id}/incident-report`)}
                className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors"
              >
                <FileText className="h-4 w-4 mr-2" />
                Generate Report
              </Button>
              
              <Link href="/admin/security/events">
                <Button variant="outline" className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors">
                  <ArrowLeft className="h-4 w-4 mr-2" />
                  Back to Events
                </Button>
              </Link>
            </div>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}