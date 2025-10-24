import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
  SAPPagination,
  SAPAlert
} from '@/components/sap';
import {
  Inbox,
  Plus,
  Download,
  AlertTriangle,
  CheckCircle,
  Clock,
  Users,
  RefreshCw,
  Loader2,
  Eye,
  UserCheck,
  UserX,
  FileText,
  Calendar,
  MapPin
} from 'lucide-react';
import { useState, useMemo } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

// Assignment Request Interface following driver page pattern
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
  priority: 'low' | 'normal' | 'high' | 'urgent' | 'emergency';
  request_type: 'regular' | 'emergency' | 'temporary' | 'recurring' | 'special';
  urgency_level: 'routine' | 'urgent' | 'critical' | 'emergency';
  passenger_count: number;
  luggage_required: boolean;
  pickup_address: string | null;
  destination_address: string;
  route_stops: any[] | null;
  special_instructions: string | null;
  justification: string | null;
  business_justification: string | null;
  cost_center: string | null;
  status: 'pending' | 'approved' | 'rejected' | 'cancelled';
  approval_status: 'pending' | 'approved' | 'rejected' | 'needs_review';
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

interface AssignmentInboxProps extends PageProps {
  requests: {
    data: AssignmentRequest[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  statistics: {
    total: number;
    pending: number;
    approved: number;
    rejected: number;
    overdue: number;
    today: number;
    this_week: number;
  };
  priorityBreakdown: Record<string, { label: string; count: number }>;
  departmentBreakdown: Array<{ department_name: string; count: number }>;
  overdueRequests: AssignmentRequest[];
  upcomingRequests: AssignmentRequest[];
  filters: {
    search?: string;
    status?: string;
    approval_status?: string;
    priority?: string;
    request_type?: string;
    department_id?: string;
    requester_id?: string;
    start_date?: string;
    end_date?: string;
  };
  requestTypes: Record<string, string>;
  priorities: Record<string, string>;
  statuses: Record<string, string>;
  approvalStatuses: Record<string, string>;
  overdueView?: boolean; // Flag to indicate if this is the overdue view
}

export default function AssignmentInbox({ 
  requests, 
  statistics, 
  priorityBreakdown, 
  departmentBreakdown,
  overdueRequests,
  upcomingRequests,
  filters, 
  requestTypes,
  priorities,
  statuses,
  approvalStatuses,
  overdueView = false
}: AssignmentInboxProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || 'all');
  const [selectedApprovalStatus, setSelectedApprovalStatus] = useState(filters.approval_status || 'all');
  const [selectedPriority, setSelectedPriority] = useState(filters.priority || 'all');
  const [selectedRequestType, setSelectedRequestType] = useState(filters.request_type || 'all');
  const [selectedDepartment, setSelectedDepartment] = useState(filters.department_id || '');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Ensure requests is properly structured following driver page pattern
  const requestsData = requests?.data || [];
  const totalRequests = requests?.total || requests?.meta?.total || requestsData.length;
  const currentPage = requests?.current_page || requests?.meta?.current_page || 1;
  const lastPage = requests?.last_page || requests?.meta?.last_page || 1;
  const fromRecord = requests?.from || requests?.meta?.from || (requestsData.length > 0 ? 1 : 0);
  const toRecord = requests?.to || requests?.meta?.to || requestsData.length;
  const perPage = requests?.per_page || 20;

  // Calculate metrics from data if not provided by backend (ensuring consistency)
  const displayMetrics = statistics || {
    total: totalRequests,
    pending: requestsData.filter(request => request.status === 'pending').length,
    approved: requestsData.filter(request => request.status === 'approved').length,
    rejected: requestsData.filter(request => request.status === 'rejected').length,
    overdue: overdueRequests?.length || 0,
    today: requestsData.filter(request => {
      const requestDate = new Date(request.requested_start_date);
      const today = new Date();
      return requestDate.toDateString() === today.toDateString();
    }).length,
    this_week: requestsData.filter(request => {
      const requestDate = new Date(request.requested_start_date);
      const weekStart = new Date();
      weekStart.setDate(weekStart.getDate() - weekStart.getDay());
      return requestDate >= weekStart;
    }).length,
  };

  const handleSearch = () => {
    const params: any = {};

    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    if (selectedApprovalStatus !== 'all') params.approval_status = selectedApprovalStatus;
    if (selectedPriority !== 'all') params.priority = selectedPriority;
    if (selectedRequestType !== 'all') params.request_type = selectedRequestType;
    if (selectedDepartment) params.department_id = selectedDepartment;

    router.get('/transport/assignments', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedStatus('all');
    setSelectedApprovalStatus('all');
    setSelectedPriority('all');
    setSelectedRequestType('all');
    setSelectedDepartment('');

    router.get('/transport/assignments', {}, {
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
    const params: any = { page };

    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    if (selectedApprovalStatus !== 'all') params.approval_status = selectedApprovalStatus;
    if (selectedPriority !== 'all') params.priority = selectedPriority;
    if (selectedRequestType !== 'all') params.request_type = selectedRequestType;
    if (selectedDepartment) params.department_id = selectedDepartment;

    router.get('/transport/assignments', params, {
      preserveState: true,
      replace: true,
    });
  };

  const getPriorityBadge = (priority: string) => {
    const variants = {
      low: 'neutral',
      normal: 'neutral', 
      high: 'warning',
      urgent: 'error',
      emergency: 'error',
    } as const;

    const colors = {
      low: '#6B7280',
      normal: '#6B7280',
      high: '#F59E0B',
      urgent: '#EF4444',
      emergency: '#DC2626',
    };

    return (
      <SAPBadge variant={variants[priority as keyof typeof variants] || 'neutral'}>
        {priorities[priority] || priority.charAt(0).toUpperCase() + priority.slice(1)}
      </SAPBadge>
    );
  };

  const getStatusBadge = (status: string) => {
    const variants = {
      pending: 'warning',
      approved: 'success', 
      rejected: 'error',
      cancelled: 'neutral',
    } as const;

    return (
      <SAPBadge variant={variants[status as keyof typeof variants] || 'neutral'}>
        {statuses[status] || status.charAt(0).toUpperCase() + status.slice(1)}
      </SAPBadge>
    );
  };

  const getApprovalStatusBadge = (approvalStatus: string) => {
    const variants = {
      pending: 'warning',
      approved: 'success',
      rejected: 'error', 
      needs_review: 'neutral',
    } as const;

    return (
      <SAPBadge variant={variants[approvalStatus as keyof typeof variants] || 'neutral'}>
        {approvalStatuses[approvalStatus] || approvalStatus.replace('_', ' ').charAt(0).toUpperCase() + approvalStatus.replace('_', ' ').slice(1)}
      </SAPBadge>
    );
  };

  const handleApprove = async (requestId: number) => {
    setActionLoading(requestId);
    try {
      await router.post(`/transport/assignments/${requestId}/approve`, {}, {
        onFinish: () => setActionLoading(null)
      });
    } catch (error) {
      setActionLoading(null);
    }
  };

  const handleReject = async (requestId: number) => {
    const reason = prompt('Please provide a reason for rejection:');
    if (!reason) return;

    setActionLoading(requestId);
    try {
      await router.post(`/transport/assignments/${requestId}/reject`, {
        reason
      }, {
        onFinish: () => setActionLoading(null)
      });
    } catch (error) {
      setActionLoading(null);
    }
  };

  // Table columns following driver page pattern
  const tableColumns = [
    {
      key: 'requester',
      label: 'Requester',
      render: (_: any, request: AssignmentRequest) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {request.requested_by_user?.name || 'Unknown User'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {request.department?.name || 'No Department'}
          </div>
          {request.requested_by_user?.email && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
              {request.requested_by_user.email}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'request_details',
      label: 'Request Details',
      render: (_: any, request: AssignmentRequest) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {request.purpose}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            <MapPin size={12} style={{ display: 'inline', marginRight: '4px' }} />
            {request.destination_address}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
            <Calendar size={12} style={{ display: 'inline', marginRight: '4px' }} />
            {format(parseISO(request.requested_start_date), 'MMM dd, yyyy HH:mm')}
          </div>
        </div>
      )
    },
    {
      key: 'priority_type',
      label: 'Priority & Type',
      render: (_: any, request: AssignmentRequest) => (
        <div>
          <div style={{ marginBottom: 'var(--sap-space-xs)' }}>
            {getPriorityBadge(request.priority)}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {requestTypes[request.request_type] || request.request_type}
          </div>
          {request.urgency_level !== 'routine' && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-orange-600)', marginTop: '2px' }}>
              {request.urgency_level.charAt(0).toUpperCase() + request.urgency_level.slice(1)}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (_: any, request: AssignmentRequest) => (
        <div>
          <div style={{ marginBottom: 'var(--sap-space-xs)' }}>
            {getStatusBadge(request.status)}
          </div>
          <div>
            {getApprovalStatusBadge(request.approval_status)}
          </div>
        </div>
      )
    },
    {
      key: 'resources',
      label: 'Requested Resources',
      render: (_: any, request: AssignmentRequest) => (
        <div>
          {request.vehicle && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
              Vehicle: {request.vehicle.registration_number}
            </div>
          )}
          {request.driver && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
              Driver: {request.driver.name}
            </div>
          )}
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
            Passengers: {request.passenger_count}
            {request.luggage_required && ' • Luggage Required'}
          </div>
        </div>
      )
    },
    {
      key: 'timeline',
      label: 'Timeline',
      render: (_: any, request: AssignmentRequest) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
            Created: {format(parseISO(request.created_at), 'MMM dd, HH:mm')}
          </div>
          {request.approved_at && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-green-600)', marginBottom: '2px' }}>
              Approved: {format(parseISO(request.approved_at), 'MMM dd, HH:mm')}
            </div>
          )}
          {request.reviewed_at && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-blue-600)' }}>
              Reviewed: {format(parseISO(request.reviewed_at), 'MMM dd, HH:mm')}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (_: any, request: AssignmentRequest) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/assignments/${request.id}`)}
            title="View Request Details"
          >
            <Eye size={16} />
          </SAPButton>

          {request.status === 'pending' && (
            <>
              <SAPButton
                variant="action"
                actionType="implement"
                onClick={() => handleApprove(request.id)}
                disabled={actionLoading === request.id}
                title="Approve Request"
              >
                {actionLoading === request.id ? (
                  <Loader2 size={16} className="animate-spin" />
                ) : (
                  <UserCheck size={16} />
                )}
              </SAPButton>

              <SAPButton
                variant="action"
                actionType="reject"
                onClick={() => handleReject(request.id)}
                disabled={actionLoading === request.id}
                title="Reject Request"
              >
                {actionLoading === request.id ? (
                  <Loader2 size={16} className="animate-spin" />
                ) : (
                  <UserX size={16} />
                )}
              </SAPButton>
            </>
          )}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Assignment Request Inbox"
      subtitle="Review and manage assignment requests from departments"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Request Inbox' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>

          <ExportButton
            reportType="Assignment Requests"
            exportEndpoint="/transport/assignments/export"
            availableSections={[
              {
                key: 'request_info',
                label: 'Request Information',
                description: 'Basic request details and purpose'
              },
              {
                key: 'requester_data',
                label: 'Requester Data',
                description: 'Information about the person making the request'
              },
              {
                key: 'timeline_data',
                label: 'Timeline Data',
                description: 'Request dates and processing timeline'
              },
              {
                key: 'resource_data',
                label: 'Resource Data',
                description: 'Requested vehicles and drivers'
              }
            ]}
            availableFilters={[
              {
                key: 'search',
                label: 'Search Filter',
                options: searchTerm ? [{ value: searchTerm, label: `Search: "${searchTerm}"` }] : []
              },
              {
                key: 'status',
                label: 'Status Filter',
                options: selectedStatus && selectedStatus !== 'all' ? [{ value: selectedStatus, label: `Status: ${selectedStatus}` }] : []
              },
              {
                key: 'priority',
                label: 'Priority Filter',
                options: selectedPriority && selectedPriority !== 'all' ? [{ value: selectedPriority, label: `Priority: ${selectedPriority}` }] : []
              }
            ].filter(filter => filter.options.length > 0)}
            variant="secondary"
          >
            Export
          </ExportButton>

          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/assignments/requests/create')}
            icon={<Plus size={16} />}
          >
            Create Request
          </SAPButton>
        </>
      }
    >
      <Head title={overdueView ? "Overdue Assignment Requests - Transport" : "Assignment Request Inbox - Transport"} />

      {/* Alert for overdue requests */}
      {overdueRequests && overdueRequests.length > 0 && !overdueView && (
        <SAPAlert
          variant="warning"
          title="Overdue Requests"
          actions={
            <SAPButton
              variant="secondary"
              onClick={() => router.visit('/transport/assignments/overdue')}
            >
              View Overdue
            </SAPButton>
          }
        >
          {`You have ${overdueRequests.length} overdue assignment requests that require immediate attention.`}
        </SAPAlert>
      )}

      {/* Special header for overdue view */}
      {overdueView && (
        <SAPAlert
          variant="error"
          title="Overdue Assignment Requests"
          icon={<AlertTriangle size={20} />}
        >
          These requests require immediate attention. Please review and take action as needed.
        </SAPAlert>
      )}

      {/* Metrics Overview following driver page pattern */}
      {!overdueView && (
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Total Requests"
            value={displayMetrics.total}
            icon={<Inbox size={16} />}
            variant="primary"
          />

          <SAPMetricTile
            title="Pending Approval"
            value={displayMetrics.pending}
            icon={<Clock size={16} />}
            variant="warning"
          />

          <SAPMetricTile
            title="Approved"
            value={displayMetrics.approved}
            icon={<CheckCircle size={16} />}
            variant="success"
          />

          <SAPMetricTile
            title="Overdue"
            value={displayMetrics.overdue}
            icon={<AlertTriangle size={16} />}
            variant="error"
          />
        </div>
      )}

      {overdueView && (
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Overdue Requests"
            value={displayMetrics.total}
            icon={<AlertTriangle size={16} />}
            variant="error"
          />

          <SAPMetricTile
            title="Pending Approval"
            value={displayMetrics.pending}
            icon={<Clock size={16} />}
            variant="warning"
          />

          <SAPMetricTile
            title="High Priority"
            value={requestsData.filter(r => ['emergency', 'urgent'].includes(r.priority)).length}
            icon={<AlertTriangle size={16} />}
            variant="error"
          />

          <SAPMetricTile
            title="Requires Action"
            value={displayMetrics.total}
            icon={<UserCheck size={16} />}
            variant="primary"
          />
        </div>
      )}

      {/* Filters following driver page pattern */}
      {!overdueView && (
        <SAPFilterCard
          title="Filters"
          subtitle="Search and filter assignment requests by status, priority, and department"
          fields={[
            {
              name: 'search',
              label: 'Search',
              type: 'search',
              placeholder: 'Search requests by purpose or destination...',
              value: searchTerm,
              onChange: setSearchTerm,
              onKeyDown: (e) => e.key === 'Enter' && handleSearch()
            },
            {
              name: 'status',
              label: 'Status',
              type: 'select',
              value: selectedStatus,
              onChange: setSelectedStatus,
              options: [
                { value: 'all', label: 'All statuses' },
                ...Object.entries(statuses).map(([value, label]) => ({ value, label }))
              ]
            },
            {
              name: 'approval_status',
              label: 'Approval Status',
              type: 'select',
              value: selectedApprovalStatus,
              onChange: setSelectedApprovalStatus,
              options: [
                { value: 'all', label: 'All approval statuses' },
                ...Object.entries(approvalStatuses).map(([value, label]) => ({ value, label }))
              ]
            },
            {
              name: 'priority',
              label: 'Priority',
              type: 'select',
              value: selectedPriority,
              onChange: setSelectedPriority,
              options: [
                { value: 'all', label: 'All priorities' },
                ...Object.entries(priorities).map(([value, label]) => ({ value, label }))
              ]
            },
            {
              name: 'request_type',
              label: 'Request Type',
              type: 'select',
              value: selectedRequestType,
              onChange: setSelectedRequestType,
              options: [
                { value: 'all', label: 'All request types' },
                ...Object.entries(requestTypes).map(([value, label]) => ({ value, label }))
              ]
            }
          ]}
          onSearch={handleSearch}
          onReset={handleReset}
        />
      )}

      {overdueView && (
        <SAPFilterCard
          title="Overdue Request Filters"
          subtitle="Filter overdue requests by priority and type"
          fields={[
            {
              name: 'search',
              label: 'Search',
              type: 'search',
              placeholder: 'Search overdue requests...',
              value: searchTerm,
              onChange: setSearchTerm,
              onKeyDown: (e) => e.key === 'Enter' && handleSearch()
            },
            {
              name: 'priority',
              label: 'Priority',
              type: 'select',
              value: selectedPriority,
              onChange: setSelectedPriority,
              options: [
                { value: 'all', label: 'All priorities' },
                ...Object.entries(priorities).map(([value, label]) => ({ value, label }))
              ]
            },
            {
              name: 'request_type',
              label: 'Request Type',
              type: 'select',
              value: selectedRequestType,
              onChange: setSelectedRequestType,
              options: [
                { value: 'all', label: 'All request types' },
                ...Object.entries(requestTypes).map(([value, label]) => ({ value, label }))
              ]
            }
          ]}
          onSearch={handleSearch}
          onReset={handleReset}
        />
      )}

      {/* Assignment Requests Table following driver page pattern */}
      <SAPCard
        title={overdueView ? `Overdue Assignment Requests (${totalRequests})` : `Assignment Requests (${totalRequests})`}
        subtitle={overdueView ? "Requests requiring immediate attention" : "Manage incoming assignment requests and track their approval status"}
      >
        <SAPTable
          columns={tableColumns}
          data={requestsData}
          emptyMessage="No assignment requests found"
          emptyIcon={<Inbox size={48} style={{ opacity: 0.5 }} />}
        />

        {/* Pagination following driver page pattern */}
        {totalRequests > perPage && (
          <SAPPagination
            currentPage={currentPage}
            lastPage={lastPage}
            total={totalRequests}
            from={fromRecord}
            to={toRecord}
            perPage={perPage}
            onPageChange={handlePageChange}
          />
        )}
      </SAPCard>
    </DashboardLayout>
  );
}