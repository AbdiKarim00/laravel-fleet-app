import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import DashboardLayout from '@/layouts/DashboardLayout';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
} from '@/components/sap';
import AccessRequestApprovalModal from '@/components/modals/AccessRequestApprovalModal';
import AccessRequestRejectionModal from '@/components/modals/AccessRequestRejectionModal';
import AccessRequestStatusIndicator from '@/components/AccessRequestStatusIndicator';
import { AccessRequest, ApprovalData, RejectionData } from '@/types/AccessRequestTypes';
import {
  Shield,
  Clock,
  CheckCircle,
  AlertTriangle,
  Download,
  Eye,
  ThumbsUp,
  ThumbsDown,
  Zap,
  FileText,
  Calendar,
} from 'lucide-react';

interface AccessRequestWithFormatting extends AccessRequest {
  formatted_request_type: string;
  formatted_priority: string;
  priority_color: string;
  formatted_status: string;
  status_color: string;
  approved_at?: string;
  approved_by?: string;
  rejected_at?: string;
  rejected_by?: string;
  security_team_approval_required: boolean;
}

interface AccessRequestsIndexProps extends PageProps {
  accessRequests: {
    data: AccessRequestWithFormatting[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    first_page_url: string;
    last_page_url: string;
    links: unknown[];
    path: string;
  };

  stats: {
    total: number;
    pending: number;
    approved: number;
    rejected: number;
    urgent: number;
    requiring_admin_approval: number;
    pending_implementation: number;
    recent_submissions: number;
  };
  filters: {
    status?: string;
    priority?: string;
    request_type?: string;
    search?: string;
    sort_by: string;
    sort_order: string;
  };
  filterOptions: {
    statuses: Record<string, string>;
    priorities: Record<string, string>;
    requestTypes: Record<string, string>;
  };
}

export default function AccessRequestsIndex({
  accessRequests,
  stats,
  filters,
  filterOptions,
}: AccessRequestsIndexProps) {
  const [selectedRequests, setSelectedRequests] = useState<number[]>([]);
  const [bulkApprovalNotes, setBulkApprovalNotes] = useState('');
  const [showBulkApproval, setShowBulkApproval] = useState(false);

  // Modal state for individual request actions
  const [showApprovalModal, setShowApprovalModal] = useState(false);
  const [showRejectionModal, setShowRejectionModal] = useState(false);
  const [selectedRequest, setSelectedRequest] = useState<AccessRequest | null>(null);
  const [modalLoading, setModalLoading] = useState(false);

  const handleFilter = (newFilters: Record<string, unknown>) => {
    router.get(
      '/admin/access-requests',
      {
        ...filters,
        ...newFilters,
      },
      {
        preserveState: true,
        preserveScroll: true,
      }
    );
  };

  const handleBulkApprove = () => {
    if (selectedRequests.length === 0) return;

    router.post(
      '/admin/access-requests/bulk-approve',
      {
        request_ids: selectedRequests,
        notes: bulkApprovalNotes,
      },
      {
        onSuccess: () => {
          setSelectedRequests([]);
          setBulkApprovalNotes('');
          setShowBulkApproval(false);
        },
      }
    );
  };

  const handleExport = () => {
    const params = new URLSearchParams(filters).toString();
    window.location.href = `/admin/access-requests/export?${params}`;
  };

  // Modal handlers for individual request actions
  const handleApproveClick = (request: AccessRequestWithFormatting) => {
    setSelectedRequest(request);
    setShowApprovalModal(true);
  };

  const handleRejectClick = (request: AccessRequestWithFormatting) => {
    setSelectedRequest(request);
    setShowRejectionModal(true);
  };

  const handleApprove = async (data: ApprovalData): Promise<void> => {
    if (!selectedRequest) return;

    setModalLoading(true);

    return new Promise((resolve, reject) => {
      router.post(
        `/admin/access-requests/${selectedRequest.id}/approve`,
        {
          admin_notes: data.adminNotes,
        },
        {
          onSuccess: () => {
            setModalLoading(false);
            closeModals();
            resolve();
          },
          onError: errors => {
            console.error('Approval error:', errors);
            setModalLoading(false);
            reject(new Error(errors.message || 'Failed to approve request'));
          },
        }
      );
    });
  };

  const handleReject = async (data: RejectionData): Promise<void> => {
    if (!selectedRequest) return;

    setModalLoading(true);

    return new Promise((resolve, reject) => {
      router.post(
        `/admin/access-requests/${selectedRequest.id}/reject`,
        {
          rejection_reason: data.rejectionReason,
          admin_notes: data.adminNotes,
        },
        {
          onSuccess: () => {
            setModalLoading(false);
            closeModals();
            resolve();
          },
          onError: errors => {
            console.error('Rejection error:', errors);
            setModalLoading(false);
            reject(new Error(errors.message || 'Failed to reject request'));
          },
        }
      );
    });
  };

  const closeModals = () => {
    setShowApprovalModal(false);
    setShowRejectionModal(false);
    setSelectedRequest(null);
  };

  // Status functions are now imported from AccessRequestStatusIndicator component

  const getPriorityIcon = (priority: string) => {
    switch (priority.toLowerCase()) {
      case 'urgent':
        return <Zap size={16} style={{ color: '#EF4444' }} />;
      case 'high':
        return <AlertTriangle size={16} style={{ color: '#F59E0B' }} />;
      default:
        return <Clock size={16} style={{ color: '#6B7280' }} />;
    }
  };

  const tableColumns = [
    {
      key: 'select',
      label: (
        <input
          type='checkbox'
          checked={
            selectedRequests.length === accessRequests.data.length && accessRequests.data.length > 0
          }
          onChange={e => {
            if (e.target.checked) {
              setSelectedRequests(accessRequests.data.map(r => r.id));
            } else {
              setSelectedRequests([]);
            }
          }}
        />
      ),
      render: (value: unknown, request: AccessRequestWithFormatting) => (
        <input
          type='checkbox'
          checked={selectedRequests.includes(request.id)}
          onChange={e => {
            if (e.target.checked) {
              setSelectedRequests([...selectedRequests, request.id]);
            } else {
              setSelectedRequests(selectedRequests.filter(id => id !== request.id));
            }
          }}
        />
      ),
    },
    {
      key: 'request',
      label: 'Request',
      sortable: true,
      render: (value: unknown, request: AccessRequestWithFormatting) => (
        <div>
          <div
            style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}
          >
            #{request.id} - {request.name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {request.email}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {request.department} • {request.position}
          </div>
        </div>
      ),
    },
    {
      key: 'type',
      label: 'Type & Role',
      render: (value: unknown, request: AccessRequestWithFormatting) => (
        <div>
          <div
            style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}
          >
            {request.formatted_request_type}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Role: {request.requested_role.replace('_', ' ')}
          </div>
          {request.is_temporary && (
            <SAPBadge variant='warning' size='sm'>
              Temporary
            </SAPBadge>
          )}
        </div>
      ),
    },
    {
      key: 'priority',
      label: 'Priority',
      sortable: true,
      render: (value: unknown, request: AccessRequestWithFormatting) => (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
          {getPriorityIcon(request.priority || 'medium')}
          <SAPBadge
            variant={
              request.priority === 'urgent'
                ? 'error'
                : request.priority === 'high'
                  ? 'warning'
                  : 'neutral'
            }
          >
            {request.formatted_priority}
          </SAPBadge>
        </div>
      ),
    },
    {
      key: 'status',
      label: 'Status',
      sortable: true,
      render: (value: unknown, request: AccessRequestWithFormatting) => (
        <AccessRequestStatusIndicator status={request.status} size='sm' />
      ),
    },
    {
      key: 'created_at',
      label: 'Submitted',
      sortable: true,
      render: (value: unknown, request: AccessRequestWithFormatting) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
            {new Date(request.created_at).toLocaleDateString()}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {new Date(request.created_at).toLocaleTimeString()}
          </div>
        </div>
      ),
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (value: unknown, request: AccessRequestWithFormatting) => (
        <div className='sap-action-group'>
          <SAPButton
            variant='action'
            actionType='view'
            onClick={() => router.get(`/admin/access-requests/${request.id}`)}
            title='View Details'
          >
            <Eye size={16} />
          </SAPButton>

          {request.status === 'pending' && (
            <>
              <SAPButton
                variant='action'
                actionType='approve'
                onClick={() => handleApproveClick(request)}
                title='Approve Request'
              >
                <ThumbsUp size={16} />
              </SAPButton>

              <SAPButton
                variant='action'
                actionType='reject'
                onClick={() => handleRejectClick(request)}
                title='Reject Request'
              >
                <ThumbsDown size={16} />
              </SAPButton>
            </>
          )}
        </div>
      ),
    },
  ];

  return (
    <DashboardLayout
      title='Access Requests'
      subtitle='Manage system access requests and approvals'
      breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Access Requests' }]}
      actions={
        <>
          <SAPButton variant='secondary' icon={<Download size={16} />} onClick={handleExport}>
            Export
          </SAPButton>

          {selectedRequests.length > 0 && (
            <SAPButton
              variant='primary'
              icon={<ThumbsUp size={16} />}
              onClick={() => setShowBulkApproval(true)}
            >
              Bulk Approve ({selectedRequests.length})
            </SAPButton>
          )}
        </>
      }
    >
      <Head title='Access Requests - Admin' />

      {/* Statistics Overview */}
      <div className='sap-metrics-grid'>
        <SAPMetricTile
          title='Total Requests'
          value={stats.total.toString()}
          icon={<FileText size={16} />}
          variant='neutral'
        />

        <SAPMetricTile
          title='Pending Review'
          value={stats.pending.toString()}
          icon={<Clock size={16} />}
          variant={stats.pending > 0 ? 'warning' : 'neutral'}
        />

        <SAPMetricTile
          title='Approved'
          value={stats.approved.toString()}
          icon={<CheckCircle size={16} />}
          variant='success'
        />

        <SAPMetricTile
          title='Urgent'
          value={stats.urgent.toString()}
          icon={<Zap size={16} />}
          variant={stats.urgent > 0 ? 'error' : 'neutral'}
        />

        <SAPMetricTile
          title='Admin Review'
          value={stats.requiring_admin_approval.toString()}
          icon={<Shield size={16} />}
          variant={stats.requiring_admin_approval > 0 ? 'warning' : 'neutral'}
        />

        <SAPMetricTile
          title='Recent (7 days)'
          value={stats.recent_submissions.toString()}
          icon={<Calendar size={16} />}
          variant='neutral'
        />
      </div>

      {/* Filters */}
      <SAPFilterCard
        title='Filter Requests'
        fields={[
          {
            name: 'search',
            label: 'Search',
            type: 'search',
            placeholder: 'Name, email, department...',
            value: filters.search || '',
            onChange: value => handleFilter({ search: value }),
          },
          {
            name: 'status',
            label: 'Status',
            type: 'select',
            value: filters.status || 'all',
            onChange: value => handleFilter({ status: value === 'all' ? '' : value }),
            options: [
              { value: 'all', label: 'All' },
              { value: 'pending', label: 'Pending' },
              { value: 'processed', label: 'Processed' },
            ],
          },
          {
            name: 'priority',
            label: 'Priority',
            type: 'select',
            value: filters.priority || 'all',
            onChange: value => handleFilter({ priority: value === 'all' ? '' : value }),
            options: [
              { value: 'all', label: 'All priorities' },
              ...Object.entries(filterOptions.priorities).map(([key, label]) => ({
                value: key,
                label,
              })),
            ],
          },
          {
            name: 'request_type',
            label: 'Type',
            type: 'select',
            value: filters.request_type || 'all',
            onChange: value => handleFilter({ request_type: value === 'all' ? '' : value }),
            options: [
              { value: 'all', label: 'All types' },
              ...Object.entries(filterOptions.requestTypes).map(([key, label]) => ({
                value: key,
                label,
              })),
            ],
          },
        ]}
        onSearch={() => {}} // Search is handled by onChange callbacks
        onReset={() => handleFilter({ status: '', priority: '', request_type: '', search: '' })}
      />

      {/* Access Requests Table */}
      <SAPCard
        title={`Access Requests (${accessRequests.total})`}
        subtitle='Manage and review access requests'
      >
        <SAPTable
          columns={tableColumns}
          data={accessRequests.data}
          emptyMessage='No access requests found'
          emptyIcon={<FileText size={48} style={{ opacity: 0.5 }} />}
        />
      </SAPCard>

      {/* Bulk Approval Modal */}
      {showBulkApproval && (
        <div className='sap-modal-overlay' onClick={() => setShowBulkApproval(false)}>
          <div className='sap-modal' onClick={e => e.stopPropagation()}>
            <div className='sap-modal-header'>
              <h3>Bulk Approve Requests</h3>
            </div>
            <div className='sap-modal-body'>
              <p>You are about to approve {selectedRequests.length} access request(s).</p>

              <div style={{ marginTop: 'var(--sap-space-md)' }}>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)' }}>
                  Approval Notes (Optional)
                </label>
                <textarea
                  value={bulkApprovalNotes}
                  onChange={e => setBulkApprovalNotes(e.target.value)}
                  placeholder='Add notes for this bulk approval...'
                  rows={3}
                  style={{
                    width: '100%',
                    padding: 'var(--sap-space-sm)',
                    border: '1px solid var(--sap-color-border)',
                    borderRadius: 'var(--sap-border-radius)',
                    resize: 'vertical',
                  }}
                />
              </div>
            </div>
            <div className='sap-modal-footer'>
              <SAPButton variant='secondary' onClick={() => setShowBulkApproval(false)}>
                Cancel
              </SAPButton>
              <SAPButton
                variant='primary'
                onClick={handleBulkApprove}
                icon={<ThumbsUp size={16} />}
              >
                Approve All
              </SAPButton>
            </div>
          </div>
        </div>
      )}

      {/* Approval Modal */}
      {showApprovalModal && selectedRequest && (
        <AccessRequestApprovalModal
          isOpen={showApprovalModal}
          onClose={closeModals}
          request={selectedRequest}
          onApprove={handleApprove}
          loading={modalLoading}
        />
      )}

      {/* Rejection Modal */}
      {showRejectionModal && selectedRequest && (
        <AccessRequestRejectionModal
          isOpen={showRejectionModal}
          onClose={closeModals}
          request={selectedRequest}
          onReject={handleReject}
          loading={modalLoading}
        />
      )}
    </DashboardLayout>
  );
}
