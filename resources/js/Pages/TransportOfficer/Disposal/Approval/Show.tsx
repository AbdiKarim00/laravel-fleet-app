import React, { useState } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPBadge, SAPTextarea } from '@/components/sap';
import { PageProps } from '@/types';
import {
  ArrowLeft,
  ThumbsUp,
  ThumbsDown,
  Clock,
  CheckCircle,
  XCircle,
  AlertTriangle,
  User,
  Calendar,
  FileText,
  Eye,
  MessageSquare,
  History
} from 'lucide-react';

interface ApprovalHistory {
  id: number;
  approver: {
    id: number;
    name: string;
    role: string;
  };
  action: string;
  action_label: string;
  comments?: string;
  created_at: string;
  level: number;
}

interface ApprovalItem {
  id: number;
  type: 'evaluation' | 'disposal' | 'valuation';
  type_label: string;
  item_id: number;
  item_data: {
    id: number;
    recommendation?: string;
    condition_score?: number;
    estimated_value?: number;
    disposal_method?: string;
    reason?: string;
    notes?: string;
  };
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
    year: number;
    current_mileage: number;
    book_value: number;
  };
  submitted_by: {
    id: number;
    name: string;
    department: string;
    email: string;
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
  approved_at?: string;
  rejected_at?: string;
  rejection_reason?: string;
  days_pending: number;
  approval_history: ApprovalHistory[];
  next_approvers: Array<{
    id: number;
    name: string;
    role: string;
    level: number;
  }>;
}

interface ApprovalShowProps extends PageProps {
  approval: ApprovalItem;
  canApprove: boolean;
  canComment: boolean;
}

export default function ApprovalShow({
  auth,
  approval,
  canApprove,
  canComment,
}: ApprovalShowProps) {
  const [showApprovalForm, setShowApprovalForm] = useState(false);
  const [showRejectionForm, setShowRejectionForm] = useState(false);
  const [showCommentForm, setShowCommentForm] = useState(false);

  const { data: approvalData, setData: setApprovalData, post: postApproval, processing: approvalProcessing } = useForm({
    action: '',
    comments: '',
  });

  const { data: commentData, setData: setCommentData, post: postComment, processing: commentProcessing } = useForm({
    comment: '',
  });

  const handleApprove = () => {
    setApprovalData('action', 'approve');
    setShowApprovalForm(true);
  };

  const handleReject = () => {
    setApprovalData('action', 'reject');
    setShowRejectionForm(true);
  };

  const submitApproval = (e: React.FormEvent) => {
    e.preventDefault();
    postApproval(route('transport.disposal.approval.process', approval.id), {
      onSuccess: () => {
        setShowApprovalForm(false);
        setShowRejectionForm(false);
      },
    });
  };

  const submitComment = (e: React.FormEvent) => {
    e.preventDefault();
    postComment(route('transport.disposal.approval.comment', approval.id), {
      onSuccess: () => {
        setShowCommentForm(false);
        setCommentData('comment', '');
      },
    });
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
          {approval.status_label}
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
        {approval.priority_label}
      </SAPBadge>
    );
  };

  const getActionIcon = (action: string) => {
    switch (action) {
      case 'approved':
        return <CheckCircle size={16} color="#10b981" />;
      case 'rejected':
        return <XCircle size={16} color="#ef4444" />;
      case 'commented':
        return <MessageSquare size={16} color="#6b7280" />;
      case 'escalated':
        return <AlertTriangle size={16} color="#f59e0b" />;
      default:
        return <Clock size={16} color="#6b7280" />;
    }
  };

  const isOverdue = approval.due_date && approval.status === 'pending' && new Date(approval.due_date) < new Date();

  return (
    <DashboardLayout
      title="Approval Details"
      subtitle={`${approval.type_label} approval for ${approval.vehicle.registration_number}`}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title={`Approval - ${approval.type_label} #${approval.item_id}`} />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
            <SAPButton
              variant="ghost"
              size="sm"
              icon={<ArrowLeft size={16} />}
              onClick={() => router.get(route('transport.disposal.approval.index'))}
            >
              Back to Approvals
            </SAPButton>
            
            <div>
              <h1 style={{ fontSize: '1.5rem', fontWeight: '700', margin: 0 }}>
                {approval.type_label} Approval #{approval.id}
              </h1>
              <div style={{ fontSize: '0.875rem', color: '#6b7280', marginTop: '4px' }}>
                Submitted {new Date(approval.submitted_at).toLocaleDateString()}
                {isOverdue && (
                  <span style={{ color: '#ef4444', fontWeight: '600', marginLeft: '8px' }}>
                    • OVERDUE
                  </span>
                )}
              </div>
            </div>
          </div>

          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
            {canComment && (
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<MessageSquare size={16} />}
                onClick={() => setShowCommentForm(true)}
              >
                Add Comment
              </SAPButton>
            )}
            
            {canApprove && approval.status === 'pending' && (
              <>
                <SAPButton
                  variant="primary"
                  size="sm"
                  icon={<ThumbsUp size={16} />}
                  onClick={handleApprove}
                  style={{ backgroundColor: '#10b981', color: 'white' }}
                >
                  Approve
                </SAPButton>
                <SAPButton
                  variant="secondary"
                  size="sm"
                  icon={<ThumbsDown size={16} />}
                  onClick={handleReject}
                  style={{ backgroundColor: '#ef4444', color: 'white' }}
                >
                  Reject
                </SAPButton>
              </>
            )}
          </div>
        </div>

        <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
          {/* Main Content */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Approval Overview */}
            <SAPCard title="Approval Overview">
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-lg)' }}>
                <div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                    <FileText size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Request Type</div>
                      <div style={{ fontWeight: '600' }}>{approval.type_label}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>ID: {approval.item_id}</div>
                    </div>
                  </div>

                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                    <User size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Submitted By</div>
                      <div style={{ fontWeight: '600' }}>{approval.submitted_by.name}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        {approval.submitted_by.department}
                      </div>
                    </div>
                  </div>

                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Calendar size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Submitted Date</div>
                      <div style={{ fontWeight: '600' }}>
                        {new Date(approval.submitted_at).toLocaleDateString()}
                      </div>
                    </div>
                  </div>
                </div>

                <div>
                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>Status</div>
                    {getStatusBadge(approval.status)}
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>Priority</div>
                    {getPriorityBadge(approval.priority)}
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Days Pending</div>
                    <div style={{ 
                      fontSize: '1.5rem', 
                      fontWeight: '700', 
                      color: isOverdue ? '#ef4444' : '#111827' 
                    }}>
                      {approval.days_pending}
                    </div>
                  </div>

                  {approval.due_date && (
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Due Date</div>
                      <div style={{ 
                        fontWeight: '600',
                        color: isOverdue ? '#ef4444' : '#111827'
                      }}>
                        {new Date(approval.due_date).toLocaleDateString()}
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </SAPCard>

            {/* Approval Progress */}
            <SAPCard title="Approval Progress">
              <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                    Level {approval.approval_level} of {approval.total_levels}
                  </div>
                  <div style={{
                    flex: 1,
                    height: '8px',
                    backgroundColor: '#e5e7eb',
                    borderRadius: '4px',
                    overflow: 'hidden'
                  }}>
                    <div style={{
                      width: `${(approval.approval_level / approval.total_levels) * 100}%`,
                      height: '100%',
                      backgroundColor: '#10b981',
                      transition: 'width 0.3s ease'
                    }} />
                  </div>
                  <div style={{ fontSize: '0.875rem', fontWeight: '600' }}>
                    {Math.round((approval.approval_level / approval.total_levels) * 100)}%
                  </div>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <User size={20} color="#6b7280" />
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Approver</div>
                    <div style={{ fontWeight: '600' }}>{approval.current_approver.name}</div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                      {approval.current_approver.role}
                    </div>
                  </div>
                </div>
              </div>

              {/* Next Approvers */}
              {approval.next_approvers.length > 0 && (
                <div>
                  <div style={{ fontSize: '0.875rem', fontWeight: '600', marginBottom: 'var(--sap-space-md)' }}>
                    Next Approvers
                  </div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    {approval.next_approvers.map((approver) => (
                      <div key={approver.id} style={{ 
                        display: 'flex', 
                        alignItems: 'center', 
                        gap: 'var(--sap-space-sm)',
                        padding: 'var(--sap-space-sm)',
                        backgroundColor: '#f9fafb',
                        borderRadius: 'var(--sap-border-radius)'
                      }}>
                        <div style={{
                          width: '24px',
                          height: '24px',
                          backgroundColor: '#e5e7eb',
                          borderRadius: '50%',
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'center',
                          fontSize: '0.75rem',
                          fontWeight: '600'
                        }}>
                          {approver.level}
                        </div>
                        <div>
                          <div style={{ fontWeight: '600' }}>{approver.name}</div>
                          <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                            {approver.role}
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </SAPCard>

            {/* Item Details */}
            <SAPCard title={`${approval.type_label} Details`}>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-lg)' }}>
                {approval.item_data.recommendation && (
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Recommendation</div>
                    <div style={{ fontWeight: '600' }}>{approval.item_data.recommendation}</div>
                  </div>
                )}
                
                {approval.item_data.condition_score && (
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Condition Score</div>
                    <div style={{ fontWeight: '600' }}>{approval.item_data.condition_score}/10</div>
                  </div>
                )}
                
                {approval.item_data.estimated_value && (
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Estimated Value</div>
                    <div style={{ fontWeight: '600' }}>${approval.item_data.estimated_value.toLocaleString()}</div>
                  </div>
                )}
                
                {approval.item_data.disposal_method && (
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Disposal Method</div>
                    <div style={{ fontWeight: '600' }}>{approval.item_data.disposal_method}</div>
                  </div>
                )}
                
                {approval.item_data.reason && (
                  <div style={{ gridColumn: '1 / -1' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Reason</div>
                    <div>{approval.item_data.reason}</div>
                  </div>
                )}
              </div>

              {approval.item_data.notes && (
                <div style={{ marginTop: 'var(--sap-space-lg)' }}>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: 'var(--sap-space-sm)' }}>
                    Additional Notes
                  </div>
                  <div style={{ 
                    padding: 'var(--sap-space-md)', 
                    backgroundColor: '#f9fafb', 
                    borderRadius: 'var(--sap-border-radius)',
                    lineHeight: '1.6'
                  }}>
                    {approval.item_data.notes}
                  </div>
                </div>
              )}

              <div style={{ marginTop: 'var(--sap-space-lg)' }}>
                <SAPButton variant="secondary" size="sm" icon={<Eye size={16} />}>
                  View Full {approval.type_label}
                </SAPButton>
              </div>
            </SAPCard>

            {/* Approval History */}
            <SAPCard title="Approval History" icon={<History size={20} />}>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                {approval.approval_history.map((history, index) => (
                  <div key={history.id} style={{ 
                    display: 'flex', 
                    gap: 'var(--sap-space-md)',
                    paddingBottom: index < approval.approval_history.length - 1 ? 'var(--sap-space-md)' : 0,
                    borderBottom: index < approval.approval_history.length - 1 ? '1px solid #f3f4f6' : 'none'
                  }}>
                    <div style={{ display: 'flex', alignItems: 'center', minWidth: '24px' }}>
                      {getActionIcon(history.action)}
                    </div>
                    <div style={{ flex: 1 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: '4px' }}>
                        <span style={{ fontWeight: '600' }}>{history.approver.name}</span>
                        <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {history.action_label}
                        </span>
                        <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          Level {history.level}
                        </span>
                      </div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>
                        {history.approver.role} • {new Date(history.created_at).toLocaleString()}
                      </div>
                      {history.comments && (
                        <div style={{ 
                          padding: 'var(--sap-space-sm)', 
                          backgroundColor: '#f9fafb', 
                          borderRadius: 'var(--sap-border-radius)',
                          fontSize: '0.875rem',
                          lineHeight: '1.5'
                        }}>
                          {history.comments}
                        </div>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            </SAPCard>
          </div>

          {/* Sidebar */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Vehicle Information */}
            <SAPCard title="Vehicle Information">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Registration Number</div>
                  <div style={{ fontSize: '1.125rem', fontWeight: '700' }}>
                    {approval.vehicle.registration_number}
                  </div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Make & Model</div>
                  <div style={{ fontWeight: '600' }}>{approval.vehicle.make_model}</div>
                </div>
                
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Year</div>
                    <div>{approval.vehicle.year}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Mileage</div>
                    <div>{approval.vehicle.current_mileage?.toLocaleString()} km</div>
                  </div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Book Value</div>
                  <div style={{ fontSize: '1.125rem', fontWeight: '700', color: '#059669' }}>
                    ${approval.vehicle.book_value?.toLocaleString()}
                  </div>
                </div>
              </div>
            </SAPCard>

            {/* Quick Actions */}
            <SAPCard title="Quick Actions">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <SAPButton variant="secondary" size="sm" style={{ width: '100%' }}>
                  View Vehicle Details
                </SAPButton>
                
                <SAPButton variant="secondary" size="sm" style={{ width: '100%' }}>
                  View {approval.type_label}
                </SAPButton>
                
                <SAPButton 
                  variant="secondary" 
                  size="sm" 
                  style={{ width: '100%' }}
                  onClick={() => router.get(route('transport.disposal.approval.index', { 
                    vehicle_id: approval.vehicle.id 
                  }))}
                >
                  View All Approvals
                </SAPButton>
              </div>
            </SAPCard>
          </div>
        </div>

        {/* Approval Form Modal */}
        {showApprovalForm && (
          <div style={{
            position: 'fixed',
            top: 0,
            left: 0,
            right: 0,
            bottom: 0,
            backgroundColor: 'rgba(0, 0, 0, 0.5)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            zIndex: 1000
          }}>
            <div style={{
              backgroundColor: 'white',
              borderRadius: 'var(--sap-border-radius)',
              padding: 'var(--sap-space-lg)',
              maxWidth: '500px',
              width: '90%'
            }}>
              <h3 style={{ margin: '0 0 var(--sap-space-md) 0' }}>Approve Request</h3>
              <form onSubmit={submitApproval}>
                <SAPTextarea
                  label="Comments (Optional)"
                  value={approvalData.comments}
                  onChange={(e) => setApprovalData('comments', e.target.value)}
                  placeholder="Add any comments about your approval..."
                  rows={3}
                />
                <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', marginTop: 'var(--sap-space-md)' }}>
                  <SAPButton
                    type="submit"
                    loading={approvalProcessing}
                    icon={<ThumbsUp size={16} />}
                  >
                    Approve
                  </SAPButton>
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={() => setShowApprovalForm(false)}
                  >
                    Cancel
                  </SAPButton>
                </div>
              </form>
            </div>
          </div>
        )}

        {/* Rejection Form Modal */}
        {showRejectionForm && (
          <div style={{
            position: 'fixed',
            top: 0,
            left: 0,
            right: 0,
            bottom: 0,
            backgroundColor: 'rgba(0, 0, 0, 0.5)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            zIndex: 1000
          }}>
            <div style={{
              backgroundColor: 'white',
              borderRadius: 'var(--sap-border-radius)',
              padding: 'var(--sap-space-lg)',
              maxWidth: '500px',
              width: '90%'
            }}>
              <h3 style={{ margin: '0 0 var(--sap-space-md) 0' }}>Reject Request</h3>
              <form onSubmit={submitApproval}>
                <SAPTextarea
                  label="Rejection Reason (Required)"
                  value={approvalData.comments}
                  onChange={(e) => setApprovalData('comments', e.target.value)}
                  placeholder="Please provide a reason for rejection..."
                  rows={3}
                  required
                />
                <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', marginTop: 'var(--sap-space-md)' }}>
                  <SAPButton
                    type="submit"
                    variant="secondary"
                    loading={approvalProcessing}
                    icon={<ThumbsDown size={16} />}
                    style={{ backgroundColor: '#ef4444', color: 'white' }}
                  >
                    Reject
                  </SAPButton>
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={() => setShowRejectionForm(false)}
                  >
                    Cancel
                  </SAPButton>
                </div>
              </form>
            </div>
          </div>
        )}

        {/* Comment Form Modal */}
        {showCommentForm && (
          <div style={{
            position: 'fixed',
            top: 0,
            left: 0,
            right: 0,
            bottom: 0,
            backgroundColor: 'rgba(0, 0, 0, 0.5)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            zIndex: 1000
          }}>
            <div style={{
              backgroundColor: 'white',
              borderRadius: 'var(--sap-border-radius)',
              padding: 'var(--sap-space-lg)',
              maxWidth: '500px',
              width: '90%'
            }}>
              <h3 style={{ margin: '0 0 var(--sap-space-md) 0' }}>Add Comment</h3>
              <form onSubmit={submitComment}>
                <SAPTextarea
                  label="Comment"
                  value={commentData.comment}
                  onChange={(e) => setCommentData('comment', e.target.value)}
                  placeholder="Add your comment..."
                  rows={3}
                  required
                />
                <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', marginTop: 'var(--sap-space-md)' }}>
                  <SAPButton
                    type="submit"
                    loading={commentProcessing}
                    icon={<MessageSquare size={16} />}
                  >
                    Add Comment
                  </SAPButton>
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={() => setShowCommentForm(false)}
                  >
                    Cancel
                  </SAPButton>
                </div>
              </form>
            </div>
          </div>
        )}
      </div>
    </DashboardLayout>
  );
}