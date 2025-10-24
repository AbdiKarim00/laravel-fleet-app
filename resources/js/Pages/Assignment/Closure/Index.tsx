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
  SAPAlert,
  SAPTabsNew as SAPTabs,
  SAPTabsContent,
  SAPTabsList,
  SAPTabsTrigger,
  SAPModal,
  SAPSelect,
  SAPTextarea,
  SAPInput
} from '@/components/sap';
import {
  CheckCircle,
  Clock,
  FileCheck,
  Star,
  Plus,
  RefreshCw,
  Loader2,
  Eye,
  CheckSquare,
  XSquare,
  AlertTriangle,
  Award,
  TrendingUp,
  Users,
  Car,
  ThumbsUp,
  MessageSquare
} from 'lucide-react';
import { useState } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

// Interfaces following driver page pattern
interface Assignment {
  id: number;
  status: string;
  priority: string;
  created_at: string;
  vehicle?: { registration_number: string; make_model: string };
  driver?: { name: string; personal_number: string };
  request?: { purpose: string; destination_address: string; requested_by_user?: { name: string } };
  closure?: AssignmentClosure;
  tracking?: any;
}

interface AssignmentClosure {
  id: number;
  completion_status: string;
  quality_rating: number;
  closure_status: string;
  completion_notes: string | null;
  vehicle_condition: string;
  closed_at: string;
  verified_at: string | null;
}

interface ClosureProps extends PageProps {
  pendingClosures: Assignment[];
  recentCompletions: Assignment[];
  verificationQueue: Assignment[];
  statistics: {
    pending_closures: number;
    closed_today: number;
    verified_this_week: number;
    average_quality_rating: number;
    completion_rate: number;
    verification_backlog: number;
    quality_score: number;
    customer_satisfaction: number;
  };
  qualityMetrics: any;
  filters: Record<string, any>;
  statusOptions: Record<string, string>;
  priorityOptions: Record<string, string>;
  closureStatuses: Record<string, string>;
}

export default function AssignmentClosure({
  pendingClosures,
  recentCompletions,
  verificationQueue,
  statistics,
  qualityMetrics,
  filters,
  statusOptions,
  priorityOptions,
  closureStatuses
}: ClosureProps) {
  const [selectedView, setSelectedView] = useState('pending');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [showClosureModal, setShowClosureModal] = useState(false);
  const [selectedAssignment, setSelectedAssignment] = useState<Assignment | null>(null);
  const [closureData, setClosureData] = useState({
    completion_status: 'completed',
    quality_rating: 8,
    completion_notes: '',
    vehicle_condition: 'good',
    driver_feedback: ''
  });

  // Ensure data consistency following driver page pattern
  const pendingData = pendingClosures || [];
  const recentData = recentCompletions || [];
  const verificationData = verificationQueue || [];

  const displayStatistics = statistics || {
    pending_closures: pendingData.length,
    closed_today: 0,
    verified_this_week: 0,
    average_quality_rating: 8.0,
    completion_rate: 85.0,
    verification_backlog: verificationData.length,
    quality_score: 8.5,
    customer_satisfaction: 4.2,
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const handleCloseAssignment = async () => {
    if (!selectedAssignment) return;

    try {
      await router.post(`/transport/assignments/closure/${selectedAssignment.id}/close`, closureData, {
        onSuccess: () => {
          setShowClosureModal(false);
          setSelectedAssignment(null);
        }
      });
    } catch (error) {
      console.error('Failed to close assignment:', error);
    }
  };

  const handleVerifyAssignment = async (assignment: Assignment, status: string) => {
    try {
      await router.post(`/transport/assignments/closure/${assignment.id}/verify`, {
        verification_status: status,
        verification_notes: status === 'rejected' ? 'Requires additional review' : 'Approved for closure'
      });
    } catch (error) {
      console.error('Failed to verify assignment:', error);
    }
  };

  const getStatusBadge = (status: string) => {
    const variants = {
      completed: 'success',
      pending_closure: 'warning',
      verified: 'success',
      rejected: 'error',
    } as const;

    return (
      <SAPBadge variant={variants[status as keyof typeof variants] || 'neutral'}>
        {status.replace('_', ' ').charAt(0).toUpperCase() + status.replace('_', ' ').slice(1)}
      </SAPBadge>
    );
  };

  const getQualityRating = (rating: number) => {
    const color = rating >= 8 ? 'var(--auth-green-600)' : rating >= 6 ? 'var(--auth-orange-600)' : 'var(--auth-red-600)';
    return (
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
        <Star size={14} style={{ color }} />
        <span style={{ color, fontWeight: '500' }}>{rating}/10</span>
      </div>
    );
  };

  // Table columns for pending closures
  const pendingClosureColumns = [
    {
      key: 'assignment_info',
      label: 'Assignment Details',
      render: (assignment: Assignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {assignment?.request?.purpose || 'No purpose specified'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Assignment #{assignment?.id}
          </div>
        </div>
      )
    },
    {
      key: 'resources',
      label: 'Vehicle & Driver',
      render: (assignment: Assignment) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
            Vehicle: {assignment?.vehicle?.registration_number || 'N/A'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Driver: {assignment?.driver?.name || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (assignment: Assignment) => (
        <div>
          {getStatusBadge(assignment?.status)}
          {assignment?.closure?.quality_rating && (
            <div style={{ marginTop: 'var(--sap-space-xs)' }}>
              {getQualityRating(assignment.closure.quality_rating)}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'timeline',
      label: 'Timeline',
      render: (assignment: Assignment) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Completed: {assignment?.created_at ? format(parseISO(assignment.created_at), 'MMM dd, HH:mm') : 'N/A'}
          </div>
          {assignment?.closure?.closed_at && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-green-600)' }}>
              Closed: {format(parseISO(assignment.closure.closed_at), 'MMM dd, HH:mm')}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (assignment: Assignment) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/assignments/closure/${assignment?.id}`)}
            title="View Details"
          >
            <Eye size={16} />
          </SAPButton>

          {!assignment?.closure && (
            <SAPButton
              variant="action"
              actionType="implement"
              onClick={() => {
                setSelectedAssignment(assignment);
                setShowClosureModal(true);
              }}
              title="Close Assignment"
            >
              <CheckSquare size={16} />
            </SAPButton>
          )}

          {assignment?.closure?.closure_status === 'pending_verification' && (
            <>
              <SAPButton
                variant="action"
                actionType="implement"
                onClick={() => handleVerifyAssignment(assignment, 'approved')}
                title="Approve"
              >
                <CheckCircle size={16} />
              </SAPButton>
              <SAPButton
                variant="action"
                actionType="reject"
                onClick={() => handleVerifyAssignment(assignment, 'rejected')}
                title="Reject"
              >
                <XSquare size={16} />
              </SAPButton>
            </>
          )}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Assignment Closure & Verification"
      subtitle="Manage assignment closures, quality verification, and performance tracking"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Closure & Verification' }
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
            reportType="Assignment Closures"
            exportEndpoint="/transport/assignments/closure/export"
            availableSections={[
              {
                key: 'closure_data',
                label: 'Closure Data',
                description: 'Assignment closure information and quality ratings'
              },
              {
                key: 'quality_feedback',
                label: 'Quality Feedback',
                description: 'Customer satisfaction and feedback data'
              }
            ]}
            variant="secondary"
          >
            Export
          </ExportButton>

          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/assignments/requests/create')}
            icon={<Plus size={16} />}
          >
            Create Assignment
          </SAPButton>
        </>
      }
    >
      <Head title="Assignment Closure & Verification - Transport" />

      {/* Alert for pending verifications */}
      {verificationData.length > 0 && (
        <SAPAlert
          variant="warning"
          title="Pending Verifications"
          message={`You have ${verificationData.length} assignments pending verification.`}
        >
          {`You have ${verificationData.length} assignments pending verification.`}
          <div className="sap-alert-actions">
            <SAPButton
              variant="secondary"
              onClick={() => setSelectedView('verification')}
            >
              View Queue
            </SAPButton>
          </div>
        </SAPAlert>
      )}

      {/* Metrics Overview following driver page pattern */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Pending Closures"
          value={displayStatistics.pending_closures}
          icon={<Clock size={16} />}
          variant="warning"
        />

        <SAPMetricTile
          title="Closed Today"
          value={displayStatistics.closed_today}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Avg Quality Rating"
          value={`${displayStatistics.average_quality_rating.toFixed(1)}/10`}
          icon={<Star size={16} />}
          variant="info"
        />

        <SAPMetricTile
          title="Completion Rate"
          value={`${displayStatistics.completion_rate.toFixed(1)}%`}
          icon={<TrendingUp size={16} />}
          variant="success"
        />
      </div>

      {/* Main Closure View */}
      <SAPTabs value={selectedView} onValueChange={setSelectedView}>
        <SAPTabsList>
          <SAPTabsTrigger value="pending">Pending Closures</SAPTabsTrigger>
          <SAPTabsTrigger value="verification">Verification Queue ({verificationData.length})</SAPTabsTrigger>
          <SAPTabsTrigger value="recent">Recent Completions</SAPTabsTrigger>
          <SAPTabsTrigger value="analytics">Quality Analytics</SAPTabsTrigger>
        </SAPTabsList>

        <SAPTabsContent value="pending">
          <SAPCard
            title={`Pending Closures (${pendingData.length})`}
            subtitle="Assignments completed and awaiting closure processing"
          >
            <SAPTable
              columns={pendingClosureColumns}
              data={pendingData}
              emptyMessage="No pending closures"
              emptyIcon={<CheckCircle size={48} style={{ opacity: 0.5 }} />}
            />
          </SAPCard>
        </SAPTabsContent>

        <SAPTabsContent value="verification">
          <SAPCard
            title={`Verification Queue (${verificationData.length})`}
            subtitle="Closures pending verification and approval"
          >
            <SAPTable
              columns={pendingClosureColumns}
              data={verificationData}
              emptyMessage="No pending verifications"
              emptyIcon={<FileCheck size={48} style={{ opacity: 0.5 }} />}
            />
          </SAPCard>
        </SAPTabsContent>

        <SAPTabsContent value="recent">
          <SAPCard
            title={`Recent Completions (${recentData.length})`}
            subtitle="Recently completed and verified assignments"
          >
            <SAPTable
              columns={pendingClosureColumns}
              data={recentData}
              emptyMessage="No recent completions"
              emptyIcon={<Award size={48} style={{ opacity: 0.5 }} />}
            />
          </SAPCard>
        </SAPTabsContent>

        <SAPTabsContent value="analytics">
          <SAPCard
            title="Quality Analytics Dashboard"
            subtitle="Performance metrics and quality trends"
          >
            <div className="sap-metrics-grid" style={{ marginBottom: 'var(--sap-space-lg)' }}>
              <SAPMetricTile
                title="Quality Score"
                value={`${displayStatistics.quality_score.toFixed(1)}/10`}
                icon={<Award size={16} />}
                variant="success"
              />

              <SAPMetricTile
                title="Customer Satisfaction"
                value={`${displayStatistics.customer_satisfaction.toFixed(1)}/5`}
                icon={<ThumbsUp size={16} />}
                variant="info"
              />

              <SAPMetricTile
                title="Verification Backlog"
                value={displayStatistics.verification_backlog}
                icon={<FileCheck size={16} />}
                variant="warning"
              />

              <SAPMetricTile
                title="Verified This Week"
                value={displayStatistics.verified_this_week}
                icon={<CheckSquare size={16} />}
                variant="success"
              />
            </div>

            <div style={{ textAlign: 'center', padding: 'var(--sap-space-lg)' }}>
              <TrendingUp size={48} style={{ opacity: 0.5, marginBottom: 'var(--sap-space-md)' }} />
              <h3>Analytics Dashboard</h3>
              <p style={{ color: 'var(--auth-gray-600)' }}>
                Detailed quality analytics and performance charts will be displayed here.
              </p>
            </div>
          </SAPCard>
        </SAPTabsContent>
      </SAPTabs>

      {/* Assignment Closure Modal */}
      {showClosureModal && selectedAssignment && (
        <SAPModal
          isOpen={showClosureModal}
          onClose={() => setShowClosureModal(false)}
          title="Close Assignment"
          subtitle={`Assignment #${selectedAssignment?.id} - ${selectedAssignment?.request?.purpose || 'Unknown'}`}
        >
          <div style={{ padding: 'var(--sap-space-md)' }}>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-md)' }}>
              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: '500' }}>
                  Completion Status
                </label>
                <SAPSelect
                  value={closureData.completion_status}
                  onChange={(value) => setClosureData(prev => ({ ...prev, completion_status: value }))}
                >
                  {/* Options would be populated */}
                </SAPSelect>
              </div>
              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: '500' }}>
                  Quality Rating (1-10)
                </label>
                <SAPInput
                  type="number"
                  min="1"
                  max="10"
                  value={closureData.quality_rating}
                  onChange={(e) => setClosureData(prev => ({ ...prev, quality_rating: parseInt(e.target.value) }))}
                />
              </div>
            </div>

            <div style={{ marginBottom: 'var(--sap-space-md)' }}>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: '500' }}>
                Completion Notes
              </label>
              <SAPTextarea
                value={closureData.completion_notes}
                onChange={(e) => setClosureData(prev => ({ ...prev, completion_notes: e.target.value }))}
                placeholder="Add any notes about the assignment completion..."
                rows={3}
              />
            </div>

            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', justifyContent: 'flex-end' }}>
              <SAPButton variant="secondary" onClick={() => setShowClosureModal(false)}>
                Cancel
              </SAPButton>
              <SAPButton variant="primary" onClick={handleCloseAssignment}>
                Close Assignment
              </SAPButton>
            </div>
          </div>
        </SAPModal>
      )}
    </DashboardLayout>
  );
}