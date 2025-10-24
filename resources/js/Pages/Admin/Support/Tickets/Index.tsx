import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { 
  HelpCircle, 
  RefreshCw,
  Plus,
  Clock,
  CheckCircle,
  AlertTriangle,
  Bug,
  Lightbulb,
  Settings,
  Shield,
  User,
  Calendar
} from 'lucide-react';

interface TicketsData {
  tickets: any[];
  summary: {
    total: number;
    open: number;
    in_progress: number;
    resolved: number;
    closed: number;
  };
  by_priority: {
    critical: number;
    high: number;
    medium: number;
    low: number;
  };
  by_category: {
    bug: number;
    feature: number;
    support: number;
    maintenance: number;
  };
  recent_activity: any[];
}

interface ResolutionTemplate {
  title: string;
  steps: string[];
  estimated_time: string;
}

interface TicketsIndexProps extends PageProps {
  ticketsData: TicketsData;
  resolutionTemplates: Record<string, ResolutionTemplate>;
  lastUpdated: string;
  error?: string;
}

export default function TicketsIndex({ auth, ticketsData, resolutionTemplates, lastUpdated, error }: TicketsIndexProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);
  const [isCreatingTicket, setIsCreatingTicket] = useState(false);
  
  // Form state
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [priority, setPriority] = useState('medium');
  const [category, setCategory] = useState('support');
  const [affectedSystem, setAffectedSystem] = useState('');
  const [stepsToReproduce, setStepsToReproduce] = useState('');

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  const handleCreateTicket = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsCreatingTicket(true);

    try {
      await router.post('/admin/support/tickets', {
        title,
        description,
        priority,
        category,
        affected_system: affectedSystem,
        steps_to_reproduce: stepsToReproduce,
      });
      
      // Reset form
      setTitle('');
      setDescription('');
      setPriority('medium');
      setCategory('support');
      setAffectedSystem('');
      setStepsToReproduce('');
      setIsCreateDialogOpen(false);
    } catch (error) {
      console.error('Failed to create ticket:', error);
    } finally {
      setIsCreatingTicket(false);
    }
  };

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case 'critical':
        return 'text-red-600 bg-red-100';
      case 'high':
        return 'text-orange-600 bg-orange-100';
      case 'medium':
        return 'text-yellow-600 bg-yellow-100';
      case 'low':
        return 'text-green-600 bg-green-100';
      default:
        return 'text-gray-600 bg-gray-100';
    }
  };

  const getCategoryIcon = (category: string) => {
    switch (category) {
      case 'bug':
        return <Bug className="h-4 w-4" />;
      case 'feature':
        return <Lightbulb className="h-4 w-4" />;
      case 'maintenance':
        return <Settings className="h-4 w-4" />;
      case 'security':
        return <Shield className="h-4 w-4" />;
      default:
        return <HelpCircle className="h-4 w-4" />;
    }
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'open':
        return 'text-blue-600 bg-blue-100';
      case 'in_progress':
        return 'text-yellow-600 bg-yellow-100';
      case 'resolved':
        return 'text-green-600 bg-green-100';
      case 'closed':
        return 'text-gray-600 bg-gray-100';
      default:
        return 'text-gray-600 bg-gray-100';
    }
  };

  return (
    <DashboardLayout
      title="Support Tickets"
      subtitle="Manage support tickets with resolution tracking"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Support & Maintenance', href: '/admin/support' },
        { label: 'Support Tickets' }
      ]}
      actions={
        <div className="flex items-center space-x-2">
          <Dialog open={isCreateDialogOpen} onOpenChange={setIsCreateDialogOpen}>
            <DialogTrigger asChild>
              <Button className="gap-2">
                <Plus className="h-4 w-4" />
                Create Ticket
              </Button>
            </DialogTrigger>
            <DialogContent className="max-w-2xl">
              <DialogHeader>
                <DialogTitle>Create Support Ticket</DialogTitle>
                <DialogDescription>
                  Create a new support ticket with detailed information for faster resolution.
                </DialogDescription>
              </DialogHeader>
              <form onSubmit={handleCreateTicket} className="space-y-4">
                <div>
                  <label className="text-sm font-medium mb-2 block">Title</label>
                  <Input
                    placeholder="Brief description of the issue"
                    value={title}
                    onChange={(e) => setTitle(e.target.value)}
                    required
                  />
                </div>
                
                <div>
                  <label className="text-sm font-medium mb-2 block">Description</label>
                  <Textarea
                    placeholder="Detailed description of the issue or request"
                    value={description}
                    onChange={(e) => setDescription(e.target.value)}
                    rows={4}
                    required
                  />
                </div>
                
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <label className="text-sm font-medium mb-2 block">Priority</label>
                    <Select value={priority} onValueChange={setPriority}>
                      <SelectTrigger>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="low">Low</SelectItem>
                        <SelectItem value="medium">Medium</SelectItem>
                        <SelectItem value="high">High</SelectItem>
                        <SelectItem value="critical">Critical</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>
                  
                  <div>
                    <label className="text-sm font-medium mb-2 block">Category</label>
                    <Select value={category} onValueChange={setCategory}>
                      <SelectTrigger>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="bug">Bug Report</SelectItem>
                        <SelectItem value="feature">Feature Request</SelectItem>
                        <SelectItem value="support">General Support</SelectItem>
                        <SelectItem value="maintenance">Maintenance</SelectItem>
                        <SelectItem value="security">Security Issue</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>
                </div>
                
                <div>
                  <label className="text-sm font-medium mb-2 block">Affected System (Optional)</label>
                  <Input
                    placeholder="Which part of the system is affected?"
                    value={affectedSystem}
                    onChange={(e) => setAffectedSystem(e.target.value)}
                  />
                </div>
                
                <div>
                  <label className="text-sm font-medium mb-2 block">Steps to Reproduce (Optional)</label>
                  <Textarea
                    placeholder="If this is a bug, describe how to reproduce it"
                    value={stepsToReproduce}
                    onChange={(e) => setStepsToReproduce(e.target.value)}
                    rows={3}
                  />
                </div>
                
                <div className="flex justify-end space-x-2 pt-4">
                  <Button
                    type="button"
                    variant="outline"
                    onClick={() => setIsCreateDialogOpen(false)}
                  >
                    Cancel
                  </Button>
                  <Button type="submit" disabled={isCreatingTicket}>
                    {isCreatingTicket ? 'Creating...' : 'Create Ticket'}
                  </Button>
                </div>
              </form>
            </DialogContent>
          </Dialog>
          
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
        </div>
      }
    >
      <Head title="Support Tickets - Support" />
      
      <div className="space-y-6 support-page">
        {error && (
          <Card className="border-red-200 bg-red-50">
            <CardHeader>
              <CardTitle className="flex items-center space-x-2 text-red-600">
                <AlertTriangle className="h-5 w-5" />
                <span>Error Loading Tickets</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-red-600">{error}</p>
            </CardContent>
          </Card>
        )}

        {/* Tickets Summary */}
        {ticketsData && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <HelpCircle className="h-5 w-5" />
                <span>Tickets Overview</span>
              </CardTitle>
              <CardDescription>
                Support ticket status and resolution tracking
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-blue-600 mb-2">
                    {ticketsData.summary.total}
                  </div>
                  <div className="font-medium">Total Tickets</div>
                  <div className="text-sm text-muted-foreground">All time</div>
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-orange-600 mb-2">
                    {ticketsData.summary.open}
                  </div>
                  <div className="font-medium">Open</div>
                  <div className="text-sm text-muted-foreground">Awaiting response</div>
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-yellow-600 mb-2">
                    {ticketsData.summary.in_progress}
                  </div>
                  <div className="font-medium">In Progress</div>
                  <div className="text-sm text-muted-foreground">Being worked on</div>
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-green-600 mb-2">
                    {ticketsData.summary.resolved}
                  </div>
                  <div className="font-medium">Resolved</div>
                  <div className="text-sm text-muted-foreground">Fixed</div>
                </div>
                
                <div className="text-center p-4 border rounded-lg">
                  <div className="text-2xl font-bold text-gray-600 mb-2">
                    {ticketsData.summary.closed}
                  </div>
                  <div className="font-medium">Closed</div>
                  <div className="text-sm text-muted-foreground">Completed</div>
                </div>
              </div>
              
              {/* Priority and Category Breakdown */}
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <h4 className="font-medium mb-3">By Priority</h4>
                  <div className="space-y-2">
                    {Object.entries(ticketsData.by_priority).map(([priority, count]) => (
                      <div key={priority} className="flex items-center justify-between">
                        <div className="flex items-center space-x-2">
                          <Badge variant="outline" className={`text-xs ${getPriorityColor(priority)}`}>
                            {priority.charAt(0).toUpperCase() + priority.slice(1)}
                          </Badge>
                        </div>
                        <span className="text-sm font-medium">{count}</span>
                      </div>
                    ))}
                  </div>
                </div>
                
                <div>
                  <h4 className="font-medium mb-3">By Category</h4>
                  <div className="space-y-2">
                    {Object.entries(ticketsData.by_category).map(([category, count]) => (
                      <div key={category} className="flex items-center justify-between">
                        <div className="flex items-center space-x-2">
                          {getCategoryIcon(category)}
                          <span className="text-sm capitalize">{category}</span>
                        </div>
                        <span className="text-sm font-medium">{count}</span>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        )}

        {/* Resolution Templates */}
        {resolutionTemplates && Object.keys(resolutionTemplates).length > 0 && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <CheckCircle className="h-5 w-5" />
                <span>Resolution Templates</span>
              </CardTitle>
              <CardDescription>
                Pre-defined resolution workflows for common issues
              </CardDescription>
            </CardHeader>
            <CardContent>
              <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                {Object.entries(resolutionTemplates).map(([templateId, template]) => (
                  <div key={templateId} className="border rounded-lg p-4">
                    <div className="flex items-start justify-between mb-3">
                      <h4 className="font-medium">{template.title}</h4>
                      <Badge variant="outline" className="text-xs">
                        {template.estimated_time}
                      </Badge>
                    </div>
                    
                    <div className="space-y-2">
                      <h5 className="text-sm font-medium text-muted-foreground">Steps:</h5>
                      <ol className="list-decimal list-inside space-y-1">
                        {template.steps.map((step, index) => (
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

        {/* Recent Tickets */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center space-x-2">
              <Clock className="h-5 w-5" />
              <span>Recent Tickets</span>
            </CardTitle>
            <CardDescription>
              Latest support tickets and their resolution status
            </CardDescription>
          </CardHeader>
          <CardContent>
            {ticketsData?.tickets?.length === 0 ? (
              <div className="text-center py-8">
                <HelpCircle className="h-12 w-12 mx-auto mb-4 text-muted-foreground opacity-50" />
                <p className="text-muted-foreground mb-2">No support tickets found</p>
                <p className="text-sm text-muted-foreground">
                  Create your first support ticket to get started with issue tracking.
                </p>
              </div>
            ) : (
              <div className="space-y-4">
                <div className="text-center py-8 text-muted-foreground">
                  <p>Support ticket list will be displayed here when tickets are created.</p>
                </div>
              </div>
            )}
          </CardContent>
        </Card>

        <div className="text-sm text-muted-foreground text-center">
          Last updated: {new Date(lastUpdated).toLocaleString()}
        </div>
      </div>
    </DashboardLayout>
  );
}