import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  Search,
  Filter,
  Clock,
  CheckCircle,
  XCircle,
  AlertTriangle,
  Eye,
  ThumbsUp,
  ThumbsDown,
  User,
  Calendar,
  FileText,
  Download,
  RefreshCw
} from 'lucide-react';

interface ApprovalItem {
  id: number;
  type: 'evaluation' | 'disposal' | 'valuation';
  type_label: string;
  item_id: number;
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
    year: number;
  };
  submitted_by: {
    id: number;
    name: string;
    department: string;
  };
  current_approver: {
    id: number;
    name: string;
    role: string;
  };
  approval_level: number;
  total_levels: number;
  status: string;
  status_label: string;
  priority: string;
  priority_label: string;
  submitted_at: string;
  due_date?: string;
  estimated_value?: number;
  recommendation?: string;
  notes?: string;
  days_pending: number;
}

interface ApprovalStats {
  total_pending: number;
  my_pending: number;
  overdue: number;
  approved_today: number;
  avg_approval_time: number;
}

interface ApprovalIndexProps extends PageProps {
  approvals: {
    data: ApprovalItem[];
    links: any[];
    meta: any;
  };
  filters: {
    search?: string;
    type?: string;
    status?: string;
    priority?: string;
    approver?: string;
    sort?: string;
    direction?: string;
  };
  types: Record<string, string>;
  statuses: Record<string, string>;
  priorities: Record<string, string>;
  approvers: Array<{ id: number; name: string; role: string }>;
  stats: ApprovalStats;
  canApprove: boolean;
}

export default function ApprovalIndex({
  auth,
  approvals,
  filters,
  types,
  statuses,
  priorities,
  approvers,
  stats,
  canApprove,
}: ApprovalIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedType, setSelectedType] = useState(filters.type || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || '');
  const [selectedPriority, setSelectedPriority] = useState(filters.priority || '');
  const [selectedApprover, setSelectedApprover] = useState(filters.approver || '');

  const handleSearch = () => {
    router.get(route('transport.disposal.approval.index'), {
      ...filters,
      search: searchTerm,
      type: selectedType,
      status: selectedStatus,
      priority: selectedPriority,
      approver: selectedApprover,
    });
  };

  const handleSort = (field: string) => {
    const direction = filters.sort === field && filters.direction === 'asc' ? 'desc' : 'asc';
    router.get(route('transport.disposal.approval.index'), {
      ...filters,
      sort: field,
      direction,
    });
  };

  const handleBulkApprove = (approvalIds: number[]) => {
    if (confirm(`Are you sure you want to approve ${approvalIds.length} items?`)) {
      router.post(route('transport.disposal.approval.bulk-approve'), {
        approval_ids: approvalIds,
      });
    }
  };

  const handleBulkReject = (approvalIds: number[]) => {
    const reason = prompt('Please provide a reason for rejection:');
    if (reason) {
      router.post(route('transport.disposal.approval.bulk-reject'), {
        approval_ids: approvalIds,
        reason,
      });
    }
  };

  const getStatusBadge = (status: string) => {
    const variants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      pending: { variant: 'warning', icon: <Clock size={14} /> },
      approved: { variant: 'success', icon: <CheckCircle size={14} /> },
      rejected: { variant: 'error', icon: <XCircle size={14} /> },
      escalated: { variant: 'info', icon: <AlertTriangle size={14} /> },
    };
    
    const config = variants[status] || { variant: 'info', icon: <FileText size={14} /> };
    
    return (
      <SAPBadge variant={config.variant}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
          {config.icon}
          {statuses[status] || status}
        </div>
      </SAPBadge>
    );
  };

  const getPriorityBadge = (priority: string) => {
    const variants: Record<string, 'success' | 'warning' | 'error' | 'info'> = {
      low: 'info',
      normal: 'success',
      high: 'warning',
      urgent: 'error',
    };
    
    return (
      <SAPBadge variant={variants[priority] || 'info'}>
        {priorities[priority] || priority}
      </SAPBadge>
    );
  };

  const isOverdue = (dueDate: string | undefined, status: string) => {
    if (!dueDate || status !== 'pending') return false;
    return new Date(dueDate) < new Date();
  };

  return (
    <DashboardLayout
      title="Approval Workflow"
      subtitle="Multi-level approval management for disposal requests"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Approval Workflow" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Stats Overview */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(5, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#111827' }}>
                  {stats.total_pending}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Total Pending</div>
              </div>
              <Clock size={32} color="#6b7280" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#0284c7' }}>
                  {stats.my_pending}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>My Queue</div>
              </div>
              <User size={32} color="#0284c7" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#ef4444' }}>
                  {stats.overdue}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Overdue</div>
              </div>
              <AlertTriangle size={32} color="#ef4444" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#10b981' }}>
                  {stats.approved_today}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Approved Today</div>
              </div>
              <CheckCircle size={32} color="#10b981" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#7c3aed' }}>
                  {stats.avg_approval_time}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Avg Days</div>
              </div>
              <Calendar size={32} color="#7c3aed" />
            </div>
          </SAPCard>
        </div>

        {/* Main Content */}
        <SAPCard
          title="Approval Queue"
          subtitle="Manage pending approvals and workflow status"
          actions={
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<RefreshCw size={16} />}
                onClick={() => router.reload()}
              >
                Refresh
              </SAPButton>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Download size={16} />}
                onClick={() => router.get(route('transport.disposal.approval.export'))}
              >
                Export
              </SAPButton>
            </div>
          }
        >
          {/* Filters */}
          <div style={{ 
            display: 'grid', 
            gridTemplateColumns: 'repeat(6, 1fr)', 
            gap: 'var(--sap-space-md)',
            marginBottom: 'var(--sap-space-lg)'
          }}>
            <SAPInput
              placeholder="Search items..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              onKeyPress={(e) => e.key === 'Enter' && handleSearch()}
              icon={<Search size={16} />}
            />
            
            <SAPSelect
              value={selectedType}
              onChange={(e) => setSelectedType(e.target.value)}
              options={[
                { value: '', label: 'All Types' },
                ...Object.entries(types).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            
            <SAPSelect
              value={selectedStatus}
              onChange={(e) => setSelectedStatus(e.target.value)}
              options={[
                { value: '', label: 'All Statuses' },
                ...Object.entries(statuses).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            
            <SAPSelect
              value={selectedPriority}
              onChange={(e) => setSelectedPriority(e.target.value)}
              options={[
                { value: '', label: 'All Priorities' },
                ...Object.entries(priorities).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            
            <SAPSelect
              value={selectedApprover}
              onChange={(e) => setSelectedApprover(e.target.value)}
              options={[
                { value: '', label: 'All Approvers' },
                ...approvers.map(approver => ({ 
                  value: approver.id.toString(), 
                  label: `${approver.name} (${approver.role})` 
                }))
              ]}
            />
            
            <SAPButton onClick={handleSearch} icon={<Search size={16} />}>
              Search
            </SAPButton>
          </div>

          {/* Bulk Actions */}
          {canApprove && (
            <div style={{ 
              display: 'flex', 
              gap: 'var(--sap-space-sm)', 
              marginBottom: 'var(--sap-space-lg)',
              padding: 'var(--sap-space-md)',
              backgroundColor: '#f9fafb',
              borderRadius: 'var(--sap-border-radius)'
            }}>
              <SAPButton
                variant="primary"
                size="sm"
                icon={<ThumbsUp size={16} />}
                onClick={() => {
                  const selectedIds = Array.from(document.querySelectorAll('input[name="approval_ids"]:checked'))
                    .map(input => parseInt((input as HTMLInputElement).value));
                  if (selectedIds.length > 0) {
                    handleBulkApprove(selectedIds);
                  } else {
                    alert('Please select items to approve');
                  }
                }}
                style={{ backgroundColor: '#10b981', color: 'white' }}
              >
                Bulk Approve
              </SAPButton>
              
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<ThumbsDown size={16} />}
                onClick={() => {
                  const selectedIds = Array.from(document.querySelectorAll('input[name="approval_ids"]:checked'))
                    .map(input => parseInt((input as HTMLInputElement).value));
                  if (selectedIds.length > 0) {
                    handleBulkReject(selectedIds);
                  } else {
                    alert('Please select items to reject');
                  }
                }}
                style={{ backgroundColor: '#ef4444', color: 'white' }}
              >
                Bulk Reject
              </SAPButton>
            </div>
          )}

          {/* Table */}
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                  {canApprove && (
                    <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', width: '40px' }}>
                      <input
                        type="checkbox"
                        onChange={(e) => {
                          const checkboxes = document.querySelectorAll('input[name="approval_ids"]');
                          checkboxes.forEach(checkbox => {
                            (checkbox as HTMLInputElement).checked = e.target.checked;
                          });
                        }}
                      />
                    </th>
                  )}
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('type')}>
                    Type
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('vehicle.registration_number')}>
                    Vehicle
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Submitted By
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Current Approver
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Progress
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Priority
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Status
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('days_pending')}>
                    Days Pending
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody>
                {approvals.data.map((approval) => (
                  <tr 
                    key={approval.id} 
                    style={{ 
                      borderBottom: '1px solid #f3f4f6',
                      backgroundColor: isOverdue(approval.due_date, approval.status) ? '#fef2f2' : 'transparent'
                    }}
                  >
                    {canApprove && (
                      <td style={{ padding: 'var(--sap-space-md)' }}>
                        <input
                          type="checkbox"
                          name="approval_ids"
                          value={approval.id}
                          disabled={approval.status !== 'pending'}
                        />
                      </td>
                    )}
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ fontWeight: '600' }}>{approval.type_label}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        ID: {approval.item_id}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ fontWeight: '600' }}>{approval.vehicle.registration_number}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        {approval.vehicle.make_model} ({approval.vehicle.year})
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ fontWeight: '600' }}>{approval.submitted_by.name}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        {approval.submitted_by.department}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ fontWeight: '600' }}>{approval.current_approver.name}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        {approval.current_approver.role}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                        <div style={{
                          width: '60px',
                          height: '6px',
                          backgroundColor: '#e5e7eb',
                          borderRadius: '3px',
                          overflow: 'hidden'
                        }}>
                          <div style={{
                            width: `${(approval.approval_level / approval.total_levels) * 100}%`,
                            height: '100%',
                            backgroundColor: '#10b981'
                          }} />
                        </div>
                        <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {approval.approval_level}/{approval.total_levels}
                        </span>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {getPriorityBadge(approval.priority)}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {getStatusBadge(approval.status)}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ 
                        fontWeight: '600',
                        color: isOverdue(approval.due_date, approval.status) ? '#ef4444' : '#111827'
                      }}>
                        {approval.days_pending} days
                      </div>
                      {approval.due_date && (
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          Due: {new Date(approval.due_date).toLocaleDateString()}
                        </div>
                      )}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                      <div style={{ display: 'flex', gap: 'var(--sap-space-xs)', justifyContent: 'center' }}>
                        <Link href={route('transport.disposal.approval.show', approval.id)}>
                          <SAPButton variant="ghost" size="sm" icon={<Eye size={14} />} />
                        </Link>
                        {canApprove && approval.status === 'pending' && (
                          <>
                            <SAPButton
                              variant="ghost"
                              size="sm"
                              icon={<ThumbsUp size={14} />}
                              onClick={() => router.get(route('transport.disposal.approval.approve', approval.id))}
                            />
                            <SAPButton
                              variant="ghost"
                              size="sm"
                              icon={<ThumbsDown size={14} />}
                              onClick={() => router.get(route('transport.disposal.approval.reject', approval.id))}
                            />
                          </>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          {approvals.links && (
            <div style={{
              display: 'flex',
              justifyContent: 'center',
              gap: '8px',
              marginTop: 'var(--sap-space-lg)',
            }}>
              {approvals.links.map((link, index) => (
                <button
                  key={index}
                  onClick={() => link.url && router.get(link.url)}
                  disabled={!link.url}
                  style={{
                    padding: '8px 12px',
                    border: '1px solid #d1d5db',
                    borderRadius: '6px',
                    backgroundColor: link.active ? '#0284c7' : 'white',
                    color: link.active ? 'white' : '#374151',
                    cursor: link.url ? 'pointer' : 'not-allowed',
                    opacity: link.url ? 1 : 0.5,
                  }}
                  dangerouslySetInnerHTML={{ __html: link.label }}
                />
              ))}
            </div>
          )}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}