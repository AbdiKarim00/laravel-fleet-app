import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPMetricTile
} from '@/components/sap';
import { 
  Shield, 
  ArrowLeft,
  Clock,
  User,
  CheckCircle,
  XCircle,
  AlertTriangle,
  Settings,
  Key,
  UserCheck,
  Calendar,
  FileText,
  Loader2,
  ThumbsUp,
  ThumbsDown,
  Wrench
} from 'lucide-react';

interface AccessRequest {
  id: number;
  user_id: number;
  requested_by: number;
  request_type: string;
  status: string;
  priority: string;
  current_role?: string;
  requested_role?: string;
  title: string;
  name?: string;
  email?: string;
  business_justification: string;
  is_temporary: boolean;
  requested_start_date?: string;
  requested_end_date?: string;
  security_clearance_required: string;
  background_check_required: boolean;
  manager_approval_required: boolean;
  security_team_approval_required: boolean;
  is_implemented: boolean;
  created_at: string;
  updated_at?: string;
  user?: {
    id: number;
    name: string;
    email: string;
  } | null;
  requested_by_user?: {
    id: number;
    name: string;
    email: string;
  } | null;
  approved_by?: {
    id: number;
    name: string;
  } | null;
  rejected_by?: {
    id: number;
    name: string;
  } | null;
  implemented_by?: {
    id: number;
    name: string;
  } | null;
  approved_at?: string;
  rejected_at?: string;
  implemented_at?: string;
  approval_notes?: string;
  rejection_reason?: string;
  implementation_notes?: string;
}

interface AccessRequestShowProps extends PageProps {
  accessRequest: AccessRequest;
  requestTypes: Record<string, string>;
  statuses: Record<string, string>;
  priorities: Record<string, string>;
  flash: {
    success?: string;
    error?: string;
  };
}

export default function AccessRequestShow({ 
  auth, 
  accessRequest,
  requestTypes,
  statuses,
  priorities,
  flash 
}: AccessRequestShowProps) {
  const [actionLoading, setActionLoading] = useState<string | null>(null);

  const handleAction = (action: string, data?: any) => {
    setActionLoading(action);
    
    router.post(`/admin/security/access/${accessRequest.id}/${action}`, data || {}, {
      onFinish: () => {
        setActionLoading(null);
      },
      onSuccess: () => {
        router.reload({ only: ['accessRequest'] });
      }
    });
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'pending':
        return 'warning';
      case 'approved':
        return 'success';
      case 'rejected':
        return 'error';
      case 'expired':
        return 'neutral';

      default:
        return 'neutral';
    }
  };

  const getPriorityBadgeVariant = (priority: string) => {
    switch (priority) {
      case 'urgent':
        return 'error';
      case 'high':
        return 'warning';
      case 'medium':
        return 'info';
      case 'low':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const getRequestTypeIcon = (type: string) => {
    switch (type) {
      case 'role_change':
        return <UserCheck size={16} />;
      case 'permission_grant':
        return <Key size={16} />;
      case 'temporary_access':
        return <Clock size={16} />;
      case 'system_access':
        return <Settings size={16} />;
      case 'resource_access':
        return <FileText size={16} />;
      default:
        return <Shield size={16} />;
    }
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleString();
  };

  return (
    <DashboardLayout title="Access Request Details"
      subtitle="View and manage access request information"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Security', href: '/admin/security' },
        { label: 'Access Control', href: '/admin/security/access' },
        { label: 'Request Details' }
      ]}
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/security/access')}
            icon={<ArrowLeft size={16} />}
          >
            Back to List
          </SAPButton>

          {accessRequest.status === 'pending' && (
            <>
              <SAPButton
                variant="primary"
                onClick={() => handleAction('approve', { approval_notes: 'Approved from header' })}
                disabled={actionLoading === 'approve'}
                icon={actionLoading === 'approve' ? <Loader2 size={16} className="animate-spin" /> : <CheckCircle size={16} />}
              >
                {actionLoading === 'approve' ? 'Approving...' : 'Approve'}
              </SAPButton>
              
              <SAPButton
                variant="secondary"
                onClick={() => handleAction('reject', { rejection_reason: 'Rejected from header' })}
                disabled={actionLoading === 'reject'}
                icon={actionLoading === 'reject' ? <Loader2 size={16} className="animate-spin" /> : <XCircle size={16} />}
              >
                {actionLoading === 'reject' ? 'Rejecting...' : 'Reject'}
              </SAPButton>
            </>
          )}
          
          {accessRequest.status === 'approved' && !accessRequest.is_implemented && (
            <SAPButton
              variant="primary"
              onClick={() => handleAction('implement', { implementation_notes: 'Implemented from header' })}
              disabled={actionLoading === 'implement'}
              icon={actionLoading === 'implement' ? <Loader2 size={16} className="animate-spin" /> : <Wrench size={16} />}
            >
              {actionLoading === 'implement' ? 'Implementing...' : 'Implement'}
            </SAPButton>
          )}
        </>
      }
    >
      <Head title="Access Request Details - Admin" />
      
      {/* Success/Error Messages */}
      {flash?.success && (
        <SAPAlert
          variant="success"
          title="Success"
          icon={<CheckCircle size={16} />}
        >
          {flash.success}
        </SAPAlert>
      )}

      {flash?.error && (
        <SAPAlert
          variant="error"
          title="Error"
          icon={<AlertTriangle size={16} />}
        >
          {flash.error}
        </SAPAlert>
      )}

      {/* Request Overview Metrics */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Request Status"
          value={statuses[accessRequest.status]}
          icon={getStatusBadgeVariant(accessRequest.status) === 'success' ? <CheckCircle size={16} /> : 
                getStatusBadgeVariant(accessRequest.status) === 'warning' ? <Clock size={16} /> : 
                getStatusBadgeVariant(accessRequest.status) === 'error' ? <XCircle size={16} /> : <AlertTriangle size={16} />}
          variant={getStatusBadgeVariant(accessRequest.status)}
        />

        <SAPMetricTile
          title="Priority Level"
          value={priorities[accessRequest.priority]}
          icon={accessRequest.priority === 'urgent' ? <AlertTriangle size={16} /> : 
                accessRequest.priority === 'high' ? <Clock size={16} /> : 
                accessRequest.priority === 'medium' ? <Settings size={16} /> : <User size={16} />}
          variant={getPriorityBadgeVariant(accessRequest.priority)}
        />

        <SAPMetricTile
          title="Request Type"
          value={requestTypes[accessRequest.request_type]}
          icon={getRequestTypeIcon(accessRequest.request_type)}
          variant="neutral"
        />

        <SAPMetricTile
          title="Days Since Created"
          value={Math.floor((new Date().getTime() - new Date(accessRequest.created_at).getTime()) / (1000 * 60 * 60 * 24))}
          icon={<Calendar size={16} />}
          variant="info"
        />
      </div>

      {/* Status Banner with Quick Actions */}
      <SAPCard
        title={accessRequest.title || accessRequest.requested_role || 'Access Request'}
        subtitle={`${requestTypes[accessRequest.request_type]} • ${priorities[accessRequest.priority]} Priority • Created ${formatDate(accessRequest.created_at)}`}
      >
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 'var(--sap-space-lg)' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <SAPBadge variant={getStatusBadgeVariant(accessRequest.status)}>
              {statuses[accessRequest.status]}
            </SAPBadge>
            <SAPBadge variant={getPriorityBadgeVariant(accessRequest.priority)}>
              {priorities[accessRequest.priority]}
            </SAPBadge>
            <SAPBadge variant="neutral" icon={getRequestTypeIcon(accessRequest.request_type)}>
              {requestTypes[accessRequest.request_type]}
            </SAPBadge>
            {accessRequest.is_temporary && (
              <SAPBadge variant="accent" icon={<Clock size={12} />}>
                Temporary
              </SAPBadge>
            )}
          </div>
          
          {/* Quick Actions */}
          {(accessRequest.status === 'pending' || (accessRequest.status === 'approved' && !accessRequest.is_implemented)) && (
            <div className="sap-action-group">
              {accessRequest.status === 'pending' && (
                <>
                  <SAPButton
                    variant="primary"
                    onClick={() => handleAction('approve', { approval_notes: 'Quick approved' })}
                    disabled={actionLoading === 'approve'}
                    icon={actionLoading === 'approve' ? <Loader2 size={16} className="animate-spin" /> : <ThumbsUp size={16} />}
                  >
                    {actionLoading === 'approve' ? 'Approving...' : 'Approve'}
                  </SAPButton>
                  
                  <SAPButton
                    variant="secondary"
                    onClick={() => handleAction('reject', { rejection_reason: 'Quick rejected' })}
                    disabled={actionLoading === 'reject'}
                    icon={actionLoading === 'reject' ? <Loader2 size={16} className="animate-spin" /> : <ThumbsDown size={16} />}
                  >
                    {actionLoading === 'reject' ? 'Rejecting...' : 'Reject'}
                  </SAPButton>
                </>
              )}
              
              {accessRequest.status === 'approved' && !accessRequest.is_implemented && (
                <SAPButton
                  variant="primary"
                  onClick={() => handleAction('implement', { implementation_notes: 'Quick implemented' })}
                  disabled={actionLoading === 'implement'}
                  icon={actionLoading === 'implement' ? <Loader2 size={16} className="animate-spin" /> : <Wrench size={16} />}
                >
                  {actionLoading === 'implement' ? 'Implementing...' : 'Implement'}
                </SAPButton>
              )}
            </div>
          )}
        </div>
      </SAPCard>

      {/* Key Information Cards */}
      <div className="sap-metrics-grid">
        {/* User Information */}
        <SAPCard
          title="User Information"
          subtitle="Details about the user and requester"
        >
          <div style={{ display: 'grid', gap: 'var(--sap-space-md)' }}>
            <div>
              <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                User
              </label>
              <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                {accessRequest.user?.name || accessRequest.name || 'Unknown User'}
              </p>
              <p style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
                {accessRequest.user?.email || accessRequest.email || 'No email'}
              </p>
            </div>
            
            {accessRequest.requested_by_user && (
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                  Requested By
                </label>
                <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                  {accessRequest.requested_by_user.name}
                </p>
                <p style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-700)' }}>
                  {accessRequest.requested_by_user.email}
                </p>
              </div>
            )}
            
            <div>
              <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                Created
              </label>
              <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                {formatDate(accessRequest.created_at)}
              </p>
            </div>
          </div>
        </SAPCard>

        {/* Business Justification */}
        <SAPCard
          title="Business Justification"
          subtitle="Reason for this access request"
        >
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            backgroundColor: 'var(--auth-gray-50)', 
            borderRadius: 'var(--sap-border-radius-medium)',
            border: '1px solid var(--auth-gray-200)'
          }}>
            <p style={{ fontSize: 'var(--sap-font-body)', lineHeight: 'var(--auth-leading-relaxed)', color: 'var(--auth-gray-900)', margin: 0 }}>
              {accessRequest.business_justification}
            </p>
          </div>
        </SAPCard>
      </div>

      {/* Additional Information */}
      <div className="sap-metrics-grid">
        {/* Security & Compliance */}
        <SAPCard
          title="Security & Compliance"
          subtitle="Security requirements and compliance checks"
        >
          <div style={{ display: 'grid', gap: 'var(--sap-space-md)' }}>
            <div>
              <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                Security Clearance Required
              </label>
              <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                {accessRequest.security_clearance_required || 'None'}
              </p>
            </div>
            <div>
              <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                Background Check Required
              </label>
              <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                {accessRequest.background_check_required ? 'Yes' : 'No'}
              </p>
            </div>
            <div>
              <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                Manager Approval Required
              </label>
              <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                {accessRequest.manager_approval_required ? 'Yes' : 'No'}
              </p>
            </div>
          </div>
        </SAPCard>

        {/* Temporal Access Information */}
        {accessRequest.is_temporary && (
          <SAPCard
            title="Temporary Access Details"
            subtitle="Time-limited access information"
          >
            <div style={{ display: 'grid', gap: 'var(--sap-space-md)' }}>
              {accessRequest.requested_start_date && (
                <div>
                  <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                    Start Date
                  </label>
                  <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                    {formatDate(accessRequest.requested_start_date)}
                  </p>
                </div>
              )}
              {accessRequest.requested_end_date && (
                <div>
                  <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                    End Date
                  </label>
                  <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                    {formatDate(accessRequest.requested_end_date)}
                  </p>
                </div>
              )}
            </div>
          </SAPCard>
        )}

        {/* Request Details */}
        <SAPCard
          title="Request Details"
          subtitle="Additional request information"
        >
          <div style={{ display: 'grid', gap: 'var(--sap-space-md)' }}>
            {accessRequest.current_role && (
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                  Current Role
                </label>
                <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                  {accessRequest.current_role}
                </p>
              </div>
            )}
            {accessRequest.requested_role && (
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                  Requested Role
                </label>
                <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                  {accessRequest.requested_role}
                </p>
              </div>
            )}
            <div>
              <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                Temporary Access
              </label>
              <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                {accessRequest.is_temporary ? 'Yes' : 'No'}
              </p>
            </div>
          </div>
        </SAPCard>
      </div>

      {/* Decision & Implementation History */}
      {(accessRequest.approved_by || accessRequest.rejected_by || (accessRequest.is_implemented && accessRequest.implemented_by)) && (
        <SAPCard
          title="Decision & Implementation History"
          subtitle="Timeline of approvals, rejections, and implementations"
        >
          <div style={{ display: 'grid', gap: 'var(--sap-space-lg)' }}>
            
            {/* Approval Information */}
            {accessRequest.approved_by && (
              <SAPAlert
                variant="success"
                title="Request Approved"
                icon={<CheckCircle size={16} />}
              >
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)', marginTop: 'var(--sap-space-sm)' }}>
                  <div>
                    <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                      Approved By
                    </label>
                    <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                      {accessRequest.approved_by.name}
                    </p>
                  </div>
                  {accessRequest.approved_at && (
                    <div>
                      <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                        Approval Date
                      </label>
                      <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                        {formatDate(accessRequest.approved_at)}
                      </p>
                    </div>
                  )}
                </div>
                {accessRequest.approval_notes && (
                  <div style={{ marginTop: 'var(--sap-space-md)' }}>
                    <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                      Approval Notes
                    </label>
                    <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                      {accessRequest.approval_notes}
                    </p>
                  </div>
                )}
              </SAPAlert>
            )}
            
            {/* Rejection Information */}
            {accessRequest.rejected_by && (
              <SAPAlert
                variant="error"
                title="Request Rejected"
                icon={<XCircle size={16} />}
              >
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)', marginTop: 'var(--sap-space-sm)' }}>
                  <div>
                    <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                      Rejected By
                    </label>
                    <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                      {accessRequest.rejected_by.name}
                    </p>
                  </div>
                  {accessRequest.rejected_at && (
                    <div>
                      <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                        Rejection Date
                      </label>
                      <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                        {formatDate(accessRequest.rejected_at)}
                      </p>
                    </div>
                  )}
                </div>
                {accessRequest.rejection_reason && (
                  <div style={{ marginTop: 'var(--sap-space-md)' }}>
                    <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                      Rejection Reason
                    </label>
                    <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                      {accessRequest.rejection_reason}
                    </p>
                  </div>
                )}
              </SAPAlert>
            )}

            {/* Implementation Information */}
            {accessRequest.is_implemented && accessRequest.implemented_by && (
              <SAPAlert
                variant="info"
                title="Request Implemented"
                icon={<Wrench size={16} />}
              >
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)', marginTop: 'var(--sap-space-sm)' }}>
                  <div>
                    <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                      Implemented By
                    </label>
                    <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                      {accessRequest.implemented_by.name}
                    </p>
                  </div>
                  {accessRequest.implemented_at && (
                    <div>
                      <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                        Implementation Date
                      </label>
                      <p style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                        {formatDate(accessRequest.implemented_at)}
                      </p>
                    </div>
                  )}
                </div>
                {accessRequest.implementation_notes && (
                  <div style={{ marginTop: 'var(--sap-space-md)' }}>
                    <label style={{ fontSize: 'var(--sap-font-caption)', fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-800)', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                      Implementation Notes
                    </label>
                    <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-900)', marginTop: 'var(--sap-space-xs)' }}>
                      {accessRequest.implementation_notes}
                    </p>
                  </div>
                )}
              </SAPAlert>
            )}
          </div>
        </SAPCard>
      )}
    </DashboardLayout>
  );
}