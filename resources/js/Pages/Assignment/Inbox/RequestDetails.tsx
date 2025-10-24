import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPBadge, SAPModal, SAPTextarea, SAPSelect, useToast } from '@/components/sap';
import { ArrowLeft, Edit, FileText, User, MapPin, Calendar, DollarSign, Clock, AlertTriangle, Check, X, MessageSquare, Car, UserCheck, History } from 'lucide-react';
import { PageProps } from '@/types';

// Assignment Request Interface (from the inbox page)
interface AssignmentRequest {
  id: number;
  requested_by: number;
  department_id: number | null;
  driver_id: number | null;
  vehicle_id: number | null;
  requested_start_date: string;
  requested_end_date: string | null;
  requested_end_time: string | null;
  purpose: string;
  priority?: 'low' | 'normal' | 'high' | 'urgent' | 'emergency';
  request_type?: 'regular' | 'emergency' | 'temporary' | 'recurring' | 'special';
  urgency_level?: 'routine' | 'urgent' | 'critical' | 'emergency';
  passenger_count: number;
  luggage_required: boolean;
  pickup_address: string | null;
  destination_address: string;
  route_stops: any[] | null;
  special_instructions: string | null;
  justification: string | null;
  business_justification: string | null;
  cost_center: string | null;
  status?: 'pending' | 'approved' | 'rejected' | 'cancelled';
  approval_status?: 'pending' | 'approved' | 'rejected' | 'needs_review';
  approved_by: number | null;
  approved_at: string | null;
  reviewed_by: number | null;
  reviewed_at: string | null;
  rejected_reason: string | null;
  assignment_id: number | null;
  notes: string | null;
  created_at: string;
  updated_at: string;
  // Relationships
  requested_by_user?: { id: number; name: string; email: string; department?: string };
  department?: { id: number; name: string };
  driver?: { id: number; name: string; personal_number: string };
  vehicle?: { id: number; registration_number: string; make_model: string };
  approved_by_user?: { id: number; name: string };
  reviewed_by_user?: { id: number; name: string };
  assignment?: any;
}

// Additional interfaces for advanced features
interface Driver {
  id: number;
  name: string;
  personal_number: string;
  license_number: string;
  phone?: string;
  status: 'available' | 'assigned' | 'unavailable';
}

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  fuel_type: string;
  capacity: number;
  status: 'available' | 'assigned' | 'maintenance';
}

interface TimelineEvent {
  id: number;
  action: string;
  user: { name: string };
  timestamp: string;
  notes?: string;
  type: 'created' | 'reviewed' | 'approved' | 'rejected' | 'assigned' | 'modified';
}

interface CostEstimate {
  fuel_cost: number;
  driver_allowance: number;
  vehicle_cost: number;
  total_estimated_cost: number;
  distance_km?: number;
  duration_hours?: number;
}

interface RequestDetailsProps extends PageProps {
  request: AssignmentRequest;
  canApprove?: boolean;
  canReject?: boolean;
  canAssignResources?: boolean;
  availableDrivers?: Driver[];
  availableVehicles?: Vehicle[];
  timeline?: TimelineEvent[];
  costEstimate?: CostEstimate;
}

export default function RequestDetails({ 
  request, 
  canApprove = false, 
  canReject = false, 
  canAssignResources = false,
  availableDrivers = [],
  availableVehicles = [],
  timeline = [],
  costEstimate
}: RequestDetailsProps) {
  const { toast } = useToast();
  
  // Modal states
  const [showApprovalModal, setShowApprovalModal] = useState(false);
  const [showRejectionModal, setShowRejectionModal] = useState(false);
  const [showResourceAssignmentModal, setShowResourceAssignmentModal] = useState(false);

  const [isProcessing, setIsProcessing] = useState(false);
  const [selectedDriver, setSelectedDriver] = useState<Driver | null>(null);
  const [selectedVehicle, setSelectedVehicle] = useState<Vehicle | null>(null);

  // Form handling for approval
  const approvalForm = useForm({
    reason: '',
    notes: '',
    assign_resources: false,
    vehicle_id: '',
    driver_id: ''
  });

  // Form handling for rejection
  const rejectionForm = useForm({
    reason: '',
    notes: ''
  });

  // Form handling for resource assignment
  const resourceForm = useForm({
    vehicle_id: '',
    driver_id: '',
    assignment_notes: '',
    estimated_cost: 0,
    schedule_immediately: false
  });

  // Handle approval submission
  const handleApproval = () => {
    if (!approvalForm.data.reason.trim()) {
      toast({
        title: 'Approval Reason Required',
        description: 'Please provide a reason for approval.',
        variant: 'destructive'
      });
      return;
    }

    setIsProcessing(true);
    approvalForm.post(`/transport/assignments/inbox/${request.id}/approve`, {
      onSuccess: () => {
        toast({
          title: 'Request Approved',
          description: `Assignment request #${request.id} has been approved successfully.`,
          variant: 'default'
        });
        setShowApprovalModal(false);
        setIsProcessing(false);
      },
      onError: (errors) => {
        toast({
          title: 'Approval Failed',
          description: 'There was an error approving the request. Please try again.',
          variant: 'destructive'
        });
        setIsProcessing(false);
      }
    });
  };

  // Handle rejection submission
  const handleRejection = () => {
    if (!rejectionForm.data.reason.trim()) {
      toast({
        title: 'Rejection Reason Required',
        description: 'Please provide a reason for rejection.',
        variant: 'destructive'
      });
      return;
    }

    setIsProcessing(true);
    rejectionForm.post(`/transport/assignments/inbox/${request.id}/reject`, {
      onSuccess: () => {
        toast({
          title: 'Request Rejected',
          description: `Assignment request #${request.id} has been rejected.`,
          variant: 'default'
        });
        setShowRejectionModal(false);
        setIsProcessing(false);
      },
      onError: (errors) => {
        toast({
          title: 'Rejection Failed',
          description: 'There was an error rejecting the request. Please try again.',
          variant: 'destructive'
        });
        setIsProcessing(false);
      }
    });
  };

  // Handle resource assignment
  const handleResourceAssignment = () => {
    setShowResourceAssignmentModal(true);
  };

  // Handle resource assignment submission
  const handleResourceAssignmentSubmit = () => {
    if (!resourceForm.data.vehicle_id || !resourceForm.data.driver_id) {
      toast({
        title: 'Resources Required',
        description: 'Please select both a vehicle and driver.',
        variant: 'destructive'
      });
      return;
    }

    setIsProcessing(true);
    resourceForm.post(`/transport/assignments/inbox/${request.id}/assign-resources`, {
      onSuccess: () => {
        toast({
          title: 'Resources Assigned',
          description: `Resources have been assigned to request #${request.id}.`,
          variant: 'default'
        });
        setShowResourceAssignmentModal(false);
        setIsProcessing(false);
      },
      onError: (errors) => {
        toast({
          title: 'Assignment Failed',
          description: 'There was an error assigning resources. Please try again.',
          variant: 'destructive'
        });
        setIsProcessing(false);
      }
    });
  };

  // Calculate estimated cost
  const calculateEstimatedCost = () => {
    if (!selectedVehicle || !selectedDriver) return 0;
    
    // Basic cost calculation (this would be more sophisticated in real implementation)
    const baseFuelCost = 50; // Base fuel cost
    const driverAllowance = 200; // Daily driver allowance
    const vehicleCost = selectedVehicle.fuel_type === 'diesel' ? 30 : 40; // Per day
    
    return baseFuelCost + driverAllowance + vehicleCost;
  };

  // Format currency
  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  // Calculate duration between dates
  const calculateDuration = (start: string, end: string | null) => {
    if (!end) return 'Single trip';
    const startDate = new Date(start);
    const endDate = new Date(end);
    const diffTime = Math.abs(endDate.getTime() - startDate.getTime());
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return `${diffDays} day${diffDays > 1 ? 's' : ''}`;
  };

  // Check if request can be acted upon
  const canTakeAction = request.status === 'pending' && request.approval_status === 'pending';
  
  const formatDate = (date: string | null) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('en-KE');
  };

  const formatDateTime = (date: string | null) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleString('en-KE');
  };

  const getStatusVariant = (status: string | null | undefined) => {
    if (!status) return 'neutral';
    const statusMap: Record<string, string> = {
      'pending': 'warning',
      'approved': 'success',
      'rejected': 'error',
      'cancelled': 'neutral',
      'in_review': 'info'
    };
    return statusMap[status] || 'neutral';
  };

  const getPriorityVariant = (priority: string | null | undefined) => {
    if (!priority) return 'neutral';
    const priorityMap: Record<string, string> = {
      'low': 'neutral',
      'normal': 'neutral',
      'high': 'warning',
      'urgent': 'error',
      'emergency': 'error'
    };
    return priorityMap[priority] || 'neutral';
  };

  const getApprovalStatusVariant = (approvalStatus: string | null | undefined) => {
    if (!approvalStatus) return 'neutral';
    const variants: Record<string, string> = {
      'pending': 'warning',
      'approved': 'success',
      'rejected': 'error',
      'needs_review': 'info'
    };
    return variants[approvalStatus] || 'neutral';
  };

  return (
    <DashboardLayout
      title="Request Details"
      subtitle={`Request #${request.id} - ${request.purpose}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Request Inbox', href: '/transport/assignments' },
        { label: `Request #${request.id}` }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div className="flex gap-2">
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/assignments')}
            icon={<ArrowLeft size={16} />}
          >
            Back to Inbox
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={() => router.visit(`/transport/assignments/inbox/${request.id}/edit`)}
            icon={<Edit size={16} />}
          >
            Edit Request
          </SAPButton>
        </div>
      }
    >
      <Head title={`Request #${request.id} - Transport`} />
      
      <div className="space-y-6">
        {/* Request Status Header */}
        <div className="flex items-center gap-4 p-4 bg-white rounded-lg border">
          <div className="flex-1">
            <h2 className="text-2xl font-bold">Request #{request.id}</h2>
            <p className="text-gray-600">{request.purpose}</p>
          </div>
          <div className="flex gap-2">
            <SAPBadge variant={getStatusVariant(request.status)}>
              {request.status ? request.status.replace('_', ' ').toUpperCase() : 'UNKNOWN'}
            </SAPBadge>
            <SAPBadge variant={getApprovalStatusVariant(request.approval_status)}>
              {request.approval_status ? request.approval_status.replace('_', ' ').toUpperCase() : 'UNKNOWN'}
            </SAPBadge>
            <SAPBadge variant={getPriorityVariant(request.priority)}>
              {request.priority ? request.priority.toUpperCase() : 'UNKNOWN'}
            </SAPBadge>
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Main Information */}
          <div className="lg:col-span-2 space-y-6">
            {/* Request Information */}
            <SAPCard
              title="Request Information"
              subtitle="Core request details and requirements"
              icon={<FileText size={20} />}
            >
              <div className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Purpose</p>
                    <p className="font-semibold">{request.purpose}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Request Type</p>
                    <p>{request.request_type ? request.request_type.charAt(0).toUpperCase() + request.request_type.slice(1) : 'Unknown'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Priority</p>
                    <SAPBadge variant={getPriorityVariant(request.priority)}>
                      {request.priority ? request.priority.toUpperCase() : 'UNKNOWN'}
                    </SAPBadge>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Urgency Level</p>
                    <p>{request.urgency_level ? request.urgency_level.charAt(0).toUpperCase() + request.urgency_level.slice(1) : 'Unknown'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Passenger Count</p>
                    <p>{request.passenger_count}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Luggage Required</p>
                    <p>{request.luggage_required ? 'Yes' : 'No'}</p>
                  </div>
                </div>

                {(request.special_instructions || request.business_justification) && (
                  <div className="pt-4 border-t space-y-3">
                    {request.special_instructions && (
                      <div>
                        <p className="text-sm font-medium text-muted-foreground mb-2">Special Instructions</p>
                        <p className="text-sm">{request.special_instructions}</p>
                      </div>
                    )}
                    {request.business_justification && (
                      <div>
                        <p className="text-sm font-medium text-muted-foreground mb-2">Business Justification</p>
                        <p className="text-sm">{request.business_justification}</p>
                      </div>
                    )}
                  </div>
                )}
              </div>
            </SAPCard>

            {/* Requester Information */}
            <SAPCard
              title="Requester Information"
              subtitle="Details about the person making the request"
              icon={<User size={20} />}
            >
              <div className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Requester Name</p>
                    <p className="font-semibold">{request.requested_by_user?.name || 'Unknown User'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Email</p>
                    <p>{request.requested_by_user?.email || 'N/A'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Department</p>
                    <p>{request.department?.name || 'N/A'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Cost Center</p>
                    <p>{request.cost_center || 'N/A'}</p>
                  </div>
                </div>
              </div>
            </SAPCard>

            {/* Location & Route Information */}
            <SAPCard
              title="Location & Route Information"
              subtitle="Pickup, destination, and route details"
              icon={<MapPin size={20} />}
            >
              <div className="space-y-4">
                <div className="grid grid-cols-1 gap-4">
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Pickup Location</p>
                    <p>{request.pickup_address || 'Not specified'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Destination</p>
                    <p className="font-semibold">{request.destination_address}</p>
                  </div>
                  {request.route_stops && request.route_stops.length > 0 && (
                    <div>
                      <p className="text-sm font-medium text-muted-foreground">Route Stops</p>
                      <div className="text-sm">
                        {request.route_stops.map((stop, index) => (
                          <p key={index}>• {stop}</p>
                        ))}
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </SAPCard>

            {/* Resource Requirements */}
            <SAPCard
              title="Resource Requirements"
              subtitle="Requested vehicles and drivers"
              icon={<Calendar size={20} />}
            >
              <div className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Requested Start Date</p>
                    <p className="font-semibold">{formatDateTime(request.requested_start_date)}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Requested End Date</p>
                    <p>{formatDateTime(request.requested_end_date)}</p>
                  </div>
                </div>

                {(request.vehicle || request.driver) && (
                  <div className="pt-4 border-t">
                    <p className="text-sm font-medium text-muted-foreground mb-3">Specific Resource Requests</p>
                    <div className="space-y-3">
                      {request.vehicle && (
                        <div className="flex justify-between items-center p-3 border rounded-lg">
                          <div>
                            <p className="font-medium">Vehicle: {request.vehicle.registration_number}</p>
                            <p className="text-sm text-muted-foreground">{request.vehicle.make_model}</p>
                          </div>
                        </div>
                      )}
                      {request.driver && (
                        <div className="flex justify-between items-center p-3 border rounded-lg">
                          <div>
                            <p className="font-medium">Driver: {request.driver.name}</p>
                            <p className="text-sm text-muted-foreground">{request.driver.personal_number}</p>
                          </div>
                        </div>
                      )}
                    </div>
                  </div>
                )}
              </div>
            </SAPCard>

            {/* Timeline & History */}
            <SAPCard
              title="Timeline & History"
              subtitle="Request activity and status changes"
              icon={<History size={20} />}
            >
              <div className="space-y-4">
                {timeline.length > 0 ? (
                  <div className="space-y-3">
                    {timeline.slice(0, 3).map((event, index) => (
                      <div key={event.id} className="flex items-start gap-3 p-3 border rounded-lg">
                        <div className={`w-2 h-2 rounded-full mt-2 ${
                          event.type === 'approved' ? 'bg-green-500' :
                          event.type === 'rejected' ? 'bg-red-500' :
                          event.type === 'created' ? 'bg-blue-500' :
                          'bg-gray-400'
                        }`} />
                        <div className="flex-1">
                          <div className="flex justify-between items-start">
                            <div>
                              <p className="font-medium text-sm">{event.action}</p>
                              <p className="text-xs text-muted-foreground">by {event.user.name}</p>
                            </div>
                            <p className="text-xs text-muted-foreground">
                              {formatDateTime(event.timestamp)}
                            </p>
                          </div>
                          {event.notes && (
                            <p className="text-sm text-gray-600 mt-1">{event.notes}</p>
                          )}
                        </div>
                      </div>
                    ))}
                    
                    {timeline.length > 3 && (
                      <SAPButton
                        variant="secondary"
                        className="w-full"
                        onClick={() => setShowTimelineModal(true)}
                      >
                        View Full Timeline ({timeline.length} events)
                      </SAPButton>
                    )}
                  </div>
                ) : (
                  <div className="text-center py-6">
                    <History size={32} className="mx-auto text-gray-400 mb-2" />
                    <p className="text-muted-foreground text-sm">No timeline events available</p>
                    <SAPButton
                      variant="secondary"
                      className="mt-3"
                      onClick={() => setShowTimelineModal(true)}
                    >
                      View Timeline
                    </SAPButton>
                  </div>
                )}
              </div>
            </SAPCard>
          </div>

          {/* Sidebar */}
          <div className="space-y-6">
            {/* Approval Actions */}
            {canTakeAction && (canApprove || canReject || canAssignResources) && (
              <SAPCard
                title="Approval Actions"
                subtitle="Review and approve or reject this request"
                icon={<Check size={20} />}
              >
                <div className="space-y-3">
                  {canApprove && (
                    <SAPButton
                      variant="primary"
                      className="w-full"
                      icon={<Check size={16} />}
                      onClick={() => setShowApprovalModal(true)}
                      disabled={isProcessing}
                    >
                      Approve Request
                    </SAPButton>
                  )}
                  
                  {canReject && (
                    <SAPButton
                      variant="destructive"
                      className="w-full"
                      icon={<X size={16} />}
                      onClick={() => setShowRejectionModal(true)}
                      disabled={isProcessing}
                    >
                      Reject Request
                    </SAPButton>
                  )}

                  {canAssignResources && (
                    <SAPButton
                      variant="secondary"
                      className="w-full"
                      icon={<Car size={16} />}
                      onClick={handleResourceAssignment}
                      disabled={isProcessing}
                    >
                      Assign Resources
                    </SAPButton>
                  )}

                  {request.priority === 'emergency' && (
                    <div className="flex items-center gap-2 p-3 bg-red-50 border border-red-200 rounded-lg">
                      <AlertTriangle size={16} className="text-red-600" />
                      <p className="text-sm text-red-700">Emergency request - requires immediate attention</p>
                    </div>
                  )}
                </div>
              </SAPCard>
            )}

            {/* Request Status */}
            <SAPCard
              title="Request Status"
              subtitle="Current status and approval information"
              icon={<Clock size={20} />}
            >
              <div className="space-y-4">
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Current Status</p>
                  <div className="mt-1">
                    <SAPBadge variant={getStatusVariant(request.status)}>
                      {request.status ? request.status.replace('_', ' ').toUpperCase() : 'UNKNOWN'}
                    </SAPBadge>
                  </div>
                </div>
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Approval Status</p>
                  <div className="mt-1">
                    <SAPBadge variant={getApprovalStatusVariant(request.approval_status)}>
                      {request.approval_status ? request.approval_status.replace('_', ' ').toUpperCase() : 'UNKNOWN'}
                    </SAPBadge>
                  </div>
                </div>
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Created</p>
                  <p className="text-sm">{formatDateTime(request.created_at)}</p>
                </div>
                {request.approved_at && (
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Approved</p>
                    <p className="text-sm">{formatDateTime(request.approved_at)}</p>
                  </div>
                )}
                
                {/* Next Steps */}
                {canTakeAction && (
                  <div className="pt-3 border-t">
                    <p className="text-sm font-medium text-muted-foreground mb-2">Next Steps</p>
                    <div className="text-sm text-gray-600">
                      {request.priority === 'emergency' ? (
                        <p className="text-red-600 font-medium">⚠️ Immediate approval required</p>
                      ) : request.priority === 'urgent' ? (
                        <p className="text-orange-600">🔥 Review within 24 hours</p>
                      ) : (
                        <p>📋 Standard review process</p>
                      )}
                    </div>
                  </div>
                )}
              </div>
            </SAPCard>

            {/* Approval Information */}
            {(request.approved_by_user || request.reviewed_by_user) && (
              <SAPCard
                title="Approval Information"
                subtitle="Approval and review details"
                icon={<User size={20} />}
              >
                <div className="space-y-4">
                  {request.approved_by_user && (
                    <div>
                      <p className="text-sm font-medium text-muted-foreground">Approved By</p>
                      <p>{request.approved_by_user.name}</p>
                      {request.approved_at && (
                        <p className="text-xs text-gray-500">{formatDateTime(request.approved_at)}</p>
                      )}
                    </div>
                  )}
                  {request.reviewed_by_user && (
                    <div>
                      <p className="text-sm font-medium text-muted-foreground">Reviewed By</p>
                      <p>{request.reviewed_by_user.name}</p>
                      {request.reviewed_at && (
                        <p className="text-xs text-gray-500">{formatDateTime(request.reviewed_at)}</p>
                      )}
                    </div>
                  )}
                  {request.rejected_reason && (
                    <div>
                      <p className="text-sm font-medium text-muted-foreground">Rejection Reason</p>
                      <p className="text-sm text-red-600">{request.rejected_reason}</p>
                    </div>
                  )}
                </div>
              </SAPCard>
            )}

            {/* Cost Information */}
            <SAPCard
              title="Cost Information"
              subtitle="Estimated costs and budget details"
              icon={<DollarSign size={20} />}
            >
              <div className="space-y-4">
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Cost Center</p>
                  <p>{request.cost_center || 'Not specified'}</p>
                </div>
                
                {costEstimate ? (
                  <div className="space-y-3">
                    <div className="pt-3 border-t">
                      <p className="text-sm font-medium text-muted-foreground mb-3">Cost Breakdown</p>
                      <div className="space-y-2">
                        <div className="flex justify-between text-sm">
                          <span>Fuel Cost</span>
                          <span>{formatCurrency(costEstimate.fuel_cost)}</span>
                        </div>
                        <div className="flex justify-between text-sm">
                          <span>Driver Allowance</span>
                          <span>{formatCurrency(costEstimate.driver_allowance)}</span>
                        </div>
                        <div className="flex justify-between text-sm">
                          <span>Vehicle Cost</span>
                          <span>{formatCurrency(costEstimate.vehicle_cost)}</span>
                        </div>
                        <div className="flex justify-between font-semibold pt-2 border-t">
                          <span>Total Estimated</span>
                          <span>{formatCurrency(costEstimate.total_estimated_cost)}</span>
                        </div>
                      </div>
                    </div>
                    
                    {costEstimate.distance_km && (
                      <div className="text-xs text-muted-foreground">
                        <p>Distance: {costEstimate.distance_km} km</p>
                        {costEstimate.duration_hours && (
                          <p>Duration: {costEstimate.duration_hours} hours</p>
                        )}
                      </div>
                    )}
                  </div>
                ) : (
                  <div className="text-center py-4">
                    <DollarSign size={24} className="mx-auto text-gray-400 mb-2" />
                    <p className="text-muted-foreground text-sm">Cost estimation will be available after resource assignment</p>
                  </div>
                )}
              </div>
            </SAPCard>


          </div>
        </div>

        {/* Approval Modal */}
        <SAPModal
          isOpen={showApprovalModal}
          onClose={() => setShowApprovalModal(false)}
          title="Approve Assignment Request"
          description={`Approve request #${request.id} for ${request.purpose}`}
        >
          <div className="space-y-4">
            <div>
              <label className="block text-sm font-medium mb-2">
                Approval Reason <span className="text-red-500">*</span>
              </label>
              <SAPSelect
                value={approvalForm.data.reason}
                onValueChange={(value) => approvalForm.setData('reason', value)}
                placeholder="Select approval reason"
              >
                <option value="">Select a reason...</option>
                <option value="business_justified">Business need justified</option>
                <option value="budget_approved">Budget allocation approved</option>
                <option value="emergency_approved">Emergency request approved</option>
                <option value="routine_approval">Routine operational approval</option>
                <option value="management_directive">Management directive</option>
                <option value="other">Other (specify in notes)</option>
              </SAPSelect>
              {approvalForm.errors.reason && (
                <p className="text-sm text-red-600 mt-1">{approvalForm.errors.reason}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium mb-2">Additional Notes</label>
              <SAPTextarea
                value={approvalForm.data.notes}
                onChange={(e) => approvalForm.setData('notes', e.target.value)}
                placeholder="Add any additional notes or conditions for this approval..."
                rows={3}
              />
            </div>

            <div className="flex items-center gap-2 p-3 bg-blue-50 border border-blue-200 rounded-lg">
              <input
                type="checkbox"
                id="assign_resources"
                checked={approvalForm.data.assign_resources}
                onChange={(e) => approvalForm.setData('assign_resources', e.target.checked)}
                className="rounded border-gray-300"
              />
              <label htmlFor="assign_resources" className="text-sm text-blue-700">
                Proceed to resource assignment after approval
              </label>
            </div>

            <div className="flex gap-3 pt-4">
              <SAPButton
                variant="secondary"
                onClick={() => setShowApprovalModal(false)}
                disabled={isProcessing}
                className="flex-1"
              >
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={handleApproval}
                disabled={isProcessing || !approvalForm.data.reason}
                className="flex-1"
                icon={<Check size={16} />}
              >
                {isProcessing ? 'Approving...' : 'Approve Request'}
              </SAPButton>
            </div>
          </div>
        </SAPModal>

        {/* Rejection Modal */}
        <SAPModal
          isOpen={showRejectionModal}
          onClose={() => setShowRejectionModal(false)}
          title="Reject Assignment Request"
          description={`Reject request #${request.id} for ${request.purpose}`}
        >
          <div className="space-y-4">
            <div>
              <label className="block text-sm font-medium mb-2">
                Rejection Reason <span className="text-red-500">*</span>
              </label>
              <SAPSelect
                value={rejectionForm.data.reason}
                onValueChange={(value) => rejectionForm.setData('reason', value)}
                placeholder="Select rejection reason"
              >
                <option value="">Select a reason...</option>
                <option value="insufficient_justification">Insufficient business justification</option>
                <option value="budget_constraints">Budget constraints</option>
                <option value="resource_unavailable">Resources not available</option>
                <option value="policy_violation">Policy violation</option>
                <option value="duplicate_request">Duplicate or conflicting request</option>
                <option value="incomplete_information">Incomplete information provided</option>
                <option value="other">Other (specify in notes)</option>
              </SAPSelect>
              {rejectionForm.errors.reason && (
                <p className="text-sm text-red-600 mt-1">{rejectionForm.errors.reason}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium mb-2">
                Additional Notes <span className="text-red-500">*</span>
              </label>
              <SAPTextarea
                value={rejectionForm.data.notes}
                onChange={(e) => rejectionForm.setData('notes', e.target.value)}
                placeholder="Provide detailed explanation for the rejection. This will be sent to the requester..."
                rows={4}
              />
              {rejectionForm.errors.notes && (
                <p className="text-sm text-red-600 mt-1">{rejectionForm.errors.notes}</p>
              )}
            </div>

            <div className="flex items-center gap-2 p-3 bg-red-50 border border-red-200 rounded-lg">
              <AlertTriangle size={16} className="text-red-600" />
              <p className="text-sm text-red-700">
                The requester will be notified via email about this rejection.
              </p>
            </div>

            <div className="flex gap-3 pt-4">
              <SAPButton
                variant="secondary"
                onClick={() => setShowRejectionModal(false)}
                disabled={isProcessing}
                className="flex-1"
              >
                Cancel
              </SAPButton>
              <SAPButton
                variant="destructive"
                onClick={handleRejection}
                disabled={isProcessing || !rejectionForm.data.reason || !rejectionForm.data.notes}
                className="flex-1"
                icon={<X size={16} />}
              >
                {isProcessing ? 'Rejecting...' : 'Reject Request'}
              </SAPButton>
            </div>
          </div>
        </SAPModal>

        {/* Resource Assignment Modal */}
        <SAPModal
          isOpen={showResourceAssignmentModal}
          onClose={() => setShowResourceAssignmentModal(false)}
          title="Assign Resources"
          description={`Assign vehicle and driver to request #${request.id}`}
          size="lg"
        >
          <div className="space-y-6">
            {/* Vehicle Selection */}
            <div>
              <label className="block text-sm font-medium mb-3">
                Select Vehicle <span className="text-red-500">*</span>
              </label>
              <div className="grid grid-cols-1 gap-3 max-h-48 overflow-y-auto">
                {availableVehicles.map((vehicle) => (
                  <div
                    key={vehicle.id}
                    className={`p-3 border rounded-lg cursor-pointer transition-colors ${
                      selectedVehicle?.id === vehicle.id
                        ? 'border-blue-500 bg-blue-50'
                        : 'border-gray-200 hover:border-gray-300'
                    }`}
                    onClick={() => {
                      setSelectedVehicle(vehicle);
                      resourceForm.setData('vehicle_id', vehicle.id.toString());
                    }}
                  >
                    <div className="flex justify-between items-start">
                      <div>
                        <p className="font-medium">{vehicle.registration_number}</p>
                        <p className="text-sm text-muted-foreground">{vehicle.make_model}</p>
                        <p className="text-xs text-gray-500">
                          {vehicle.fuel_type} • Capacity: {vehicle.capacity} passengers
                        </p>
                      </div>
                      <SAPBadge variant={vehicle.status === 'available' ? 'success' : 'warning'}>
                        {vehicle.status}
                      </SAPBadge>
                    </div>
                  </div>
                ))}
              </div>
              {availableVehicles.length === 0 && (
                <p className="text-sm text-muted-foreground text-center py-4">
                  No vehicles available for the requested dates
                </p>
              )}
            </div>

            {/* Driver Selection */}
            <div>
              <label className="block text-sm font-medium mb-3">
                Select Driver <span className="text-red-500">*</span>
              </label>
              <div className="grid grid-cols-1 gap-3 max-h-48 overflow-y-auto">
                {availableDrivers.map((driver) => (
                  <div
                    key={driver.id}
                    className={`p-3 border rounded-lg cursor-pointer transition-colors ${
                      selectedDriver?.id === driver.id
                        ? 'border-blue-500 bg-blue-50'
                        : 'border-gray-200 hover:border-gray-300'
                    }`}
                    onClick={() => {
                      setSelectedDriver(driver);
                      resourceForm.setData('driver_id', driver.id.toString());
                    }}
                  >
                    <div className="flex justify-between items-start">
                      <div>
                        <p className="font-medium">{driver.name}</p>
                        <p className="text-sm text-muted-foreground">
                          Personal No: {driver.personal_number}
                        </p>
                        <p className="text-xs text-gray-500">
                          License: {driver.license_number}
                          {driver.phone && ` • ${driver.phone}`}
                        </p>
                      </div>
                      <SAPBadge variant={driver.status === 'available' ? 'success' : 'warning'}>
                        {driver.status}
                      </SAPBadge>
                    </div>
                  </div>
                ))}
              </div>
              {availableDrivers.length === 0 && (
                <p className="text-sm text-muted-foreground text-center py-4">
                  No drivers available for the requested dates
                </p>
              )}
            </div>

            {/* Cost Estimate */}
            {selectedVehicle && selectedDriver && (
              <div className="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <div className="flex items-center gap-2 mb-3">
                  <Calculator size={16} className="text-blue-600" />
                  <p className="font-medium text-blue-800">Estimated Cost</p>
                </div>
                <div className="space-y-2 text-sm">
                  <div className="flex justify-between">
                    <span>Duration:</span>
                    <span>{calculateDuration(request.requested_start_date, request.requested_end_date)}</span>
                  </div>
                  <div className="flex justify-between">
                    <span>Vehicle:</span>
                    <span>{selectedVehicle.registration_number}</span>
                  </div>
                  <div className="flex justify-between">
                    <span>Driver:</span>
                    <span>{selectedDriver.name}</span>
                  </div>
                  <div className="flex justify-between font-semibold pt-2 border-t border-blue-300">
                    <span>Total Estimate:</span>
                    <span>{formatCurrency(calculateEstimatedCost())}</span>
                  </div>
                </div>
              </div>
            )}

            {/* Assignment Notes */}
            <div>
              <label className="block text-sm font-medium mb-2">Assignment Notes</label>
              <SAPTextarea
                value={resourceForm.data.assignment_notes}
                onChange={(e) => resourceForm.setData('assignment_notes', e.target.value)}
                placeholder="Add any special instructions or notes for this assignment..."
                rows={3}
              />
            </div>

            {/* Schedule Options */}
            <div className="flex items-center gap-2 p-3 bg-green-50 border border-green-200 rounded-lg">
              <input
                type="checkbox"
                id="schedule_immediately"
                checked={resourceForm.data.schedule_immediately}
                onChange={(e) => resourceForm.setData('schedule_immediately', e.target.checked)}
                className="rounded border-gray-300"
              />
              <label htmlFor="schedule_immediately" className="text-sm text-green-700">
                Create assignment and schedule immediately
              </label>
            </div>

            <div className="flex gap-3 pt-4">
              <SAPButton
                variant="secondary"
                onClick={() => setShowResourceAssignmentModal(false)}
                disabled={isProcessing}
                className="flex-1"
              >
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={handleResourceAssignmentSubmit}
                disabled={isProcessing || !selectedVehicle || !selectedDriver}
                className="flex-1"
                icon={<UserCheck size={16} />}
              >
                {isProcessing ? 'Assigning...' : 'Assign Resources'}
              </SAPButton>
            </div>
          </div>
        </SAPModal>

        {/* Timeline Modal */}
        <SAPModal
          isOpen={showTimelineModal}
          onClose={() => setShowTimelineModal(false)}
          title="Request Timeline"
          description={`Complete activity history for request #${request.id}`}
          size="lg"
        >
          <div className="space-y-4">
            {timeline.length > 0 ? (
              <div className="space-y-4 max-h-96 overflow-y-auto">
                {timeline.map((event, index) => (
                  <div key={event.id} className="flex items-start gap-4 p-4 border rounded-lg">
                    <div className={`w-3 h-3 rounded-full mt-1 flex-shrink-0 ${
                      event.type === 'approved' ? 'bg-green-500' :
                      event.type === 'rejected' ? 'bg-red-500' :
                      event.type === 'created' ? 'bg-blue-500' :
                      event.type === 'assigned' ? 'bg-purple-500' :
                      'bg-gray-400'
                    }`} />
                    <div className="flex-1">
                      <div className="flex justify-between items-start mb-2">
                        <div>
                          <p className="font-medium">{event.action}</p>
                          <p className="text-sm text-muted-foreground">by {event.user.name}</p>
                        </div>
                        <p className="text-sm text-muted-foreground">
                          {formatDateTime(event.timestamp)}
                        </p>
                      </div>
                      {event.notes && (
                        <div className="p-3 bg-gray-50 rounded-lg">
                          <p className="text-sm">{event.notes}</p>
                        </div>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            ) : (
              <div className="text-center py-8">
                <History size={48} className="mx-auto text-gray-400 mb-4" />
                <p className="text-muted-foreground">No timeline events available</p>
              </div>
            )}
          </div>
        </SAPModal>

        {/* Cost Calculator Modal */}
        <SAPModal
          isOpen={showCostCalculatorModal}
          onClose={() => setShowCostCalculatorModal(false)}
          title="Cost Calculator"
          description="Estimate costs for this assignment request"
        >
          <div className="space-y-4">
            <div className="p-4 bg-blue-50 border border-blue-200 rounded-lg">
              <div className="flex items-center gap-2 mb-3">
                <Calculator size={20} className="text-blue-600" />
                <p className="font-medium text-blue-800">Cost Estimation</p>
              </div>
              
              <div className="space-y-3 text-sm">
                <div className="flex justify-between">
                  <span>Trip Duration:</span>
                  <span>{calculateDuration(request.requested_start_date, request.requested_end_date)}</span>
                </div>
                <div className="flex justify-between">
                  <span>Passenger Count:</span>
                  <span>{request.passenger_count}</span>
                </div>
                <div className="flex justify-between">
                  <span>Distance (estimated):</span>
                  <span>~50 km</span>
                </div>
                
                <div className="pt-3 border-t border-blue-300 space-y-2">
                  <div className="flex justify-between">
                    <span>Base Fuel Cost:</span>
                    <span>{formatCurrency(50)}</span>
                  </div>
                  <div className="flex justify-between">
                    <span>Driver Allowance:</span>
                    <span>{formatCurrency(200)}</span>
                  </div>
                  <div className="flex justify-between">
                    <span>Vehicle Cost:</span>
                    <span>{formatCurrency(35)}</span>
                  </div>
                  <div className="flex justify-between font-semibold pt-2 border-t border-blue-300">
                    <span>Total Estimate:</span>
                    <span>{formatCurrency(285)}</span>
                  </div>
                </div>
              </div>
            </div>
            
            <div className="text-xs text-muted-foreground">
              <p>* This is a preliminary estimate. Actual costs may vary based on:</p>
              <ul className="list-disc list-inside mt-1 space-y-1">
                <li>Actual distance traveled</li>
                <li>Fuel prices at time of travel</li>
                <li>Additional stops or route changes</li>
                <li>Overtime or extended duration</li>
              </ul>
            </div>
          </div>
        </SAPModal>

        {/* Contact Modal */}
        <SAPModal
          isOpen={showContactModal}
          onClose={() => setShowContactModal(false)}
          title="Contact Requester"
          description={`Contact ${request.requested_by_user?.name || 'requester'} about this request`}
        >
          <div className="space-y-4">
            <div className="p-4 border rounded-lg">
              <div className="flex items-center gap-3 mb-3">
                <User size={20} className="text-gray-600" />
                <div>
                  <p className="font-medium">{request.requested_by_user?.name || 'Unknown User'}</p>
                  <p className="text-sm text-muted-foreground">{request.department?.name || 'No Department'}</p>
                </div>
              </div>
              
              <div className="space-y-3">
                <div className="flex items-center gap-3">
                  <Mail size={16} className="text-gray-500" />
                  <div>
                    <p className="text-sm font-medium">Email</p>
                    <p className="text-sm text-blue-600">{request.requested_by_user?.email || 'N/A'}</p>
                  </div>
                </div>
                
                <div className="flex items-center gap-3">
                  <Phone size={16} className="text-gray-500" />
                  <div>
                    <p className="text-sm font-medium">Phone</p>
                    <p className="text-sm">Not available</p>
                  </div>
                </div>
              </div>
            </div>

            <div className="space-y-3">
              <SAPButton
                variant="primary"
                className="w-full"
                icon={<Mail size={16} />}
                onClick={() => window.location.href = `mailto:${request.requested_by_user?.email}?subject=Assignment Request #${request.id}&body=Regarding your transport assignment request for: ${request.purpose}`}
              >
                Send Email
              </SAPButton>
              
              <SAPButton
                variant="secondary"
                className="w-full"
                icon={<MessageSquare size={16} />}
                onClick={() => router.visit(`/transport/assignments/inbox/${request.id}/message`)}
              >
                Send Internal Message
              </SAPButton>
            </div>

            <div className="p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
              <p className="text-sm text-yellow-800">
                <strong>Request Summary:</strong> {request.purpose} - {request.priority} priority
              </p>
              <p className="text-xs text-yellow-700 mt-1">
                Requested for {formatDate(request.requested_start_date)}
              </p>
            </div>
          </div>
        </SAPModal>
      </div>
    </DashboardLayout>
  );
}