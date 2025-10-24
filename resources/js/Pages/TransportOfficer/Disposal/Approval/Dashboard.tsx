import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPSelect, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  BarChart3,
  TrendingUp,
  Clock,
  CheckCircle,
  XCircle,
  AlertTriangle,
  Users,
  Calendar,
  Filter,
  Download,
  RefreshCw,
  Eye
} from 'lucide-react';

interface ApprovalMetrics {
  total_requests: number;
  pending_approvals: number;
  approved_today: number;
  rejected_today: number;
  overdue_approvals: number;
  avg_approval_time: number;
  approval_rate: number;
  escalated_requests: number;
}

interface ApprovalTrend {
  date: string;
  submitted: number;
  approved: number;
  rejected: number;
  pending: number;
}

interface ApproverPerformance {
  approver: {
    id: number;
    name: string;
    role: string;
    department: string;
  };
  pending_count: number;
  approved_count: number;
  rejected_count: number;
  avg_response_time: number;
  overdue_count: number;
  approval_rate: number;
}

interface TypeBreakdown {
  type: string;
  type_label: string;
  total: number;
  pending: number;
  approved: number;
  rejected: number;
  avg_processing_time: number;
}

interface RecentActivity {
  id: number;
  type: string;
  type_label: string;
  vehicle_registration: string;
  approver: {
    name: string;
    role: string;
  };
  action: string;
  action_label: string;
  created_at: string;
  priority: string;
}

interface ApprovalDashboardProps extends PageProps {
  metrics: ApprovalMetrics;
  trends: ApprovalTrend[];
  approver_performance: ApproverPerformance[];
  type_breakdown: TypeBreakdown[];
  recent_activity: RecentActivity[];
  filters: {
    period?: string;
    department?: string;
    type?: string;
  };
  departments: Array<{ id: number; name: string }>;
  types: Record<string, string>;
}

export default function ApprovalDashboard({
  auth,
  metrics,
  trends,
  approver_performance,
  type_breakdown,
  recent_activity,
  filters,
  departments,
  types,
}: ApprovalDashboardProps) {
  const [selectedPeriod, setSelectedPeriod] = useState(filters.period || '30');
  const [selectedDepartment, setSelectedDepartment] = useState(filters.department || '');
  const [selectedType, setSelectedType] = useState(filters.type || '');

  const handleFilterChange = () => {
    router.get(route('transport.disposal.approval.dashboard'), {
      period: selectedPeriod,
      department: selectedDepartment,
      type: selectedType,
    });
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'approved':
        return '#10b981';
      case 'rejected':
        return '#ef4444';
      case 'pending':
        return '#f59e0b';
      case 'escalated':
        return '#7c3aed';
      default:
        return '#6b7280';
    }
  };

  const getPerformanceColor = (rate: number) => {
    if (rate >= 90) return '#10b981';
    if (rate >= 75) return '#f59e0b';
    return '#ef4444';
  };

  const formatDuration = (hours: number) => {
    if (hours < 24) return `${Math.round(hours)}h`;
    const days = Math.round(hours / 24);
    return `${days}d`;
  };

  return (
    <DashboardLayout
      title="Approval Status Dashboard"
      subtitle="Real-time approval workflow monitoring and analytics"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Approval Status Dashboard" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Filters */}
        <SAPCard>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
            <Filter size={20} color="#6b7280" />
            <div style={{ display: 'flex', gap: 'var(--sap-space-md)', flex: 1 }}>
              <SAPSelect
                value={selectedPeriod}
                onChange={(e) => setSelectedPeriod(e.target.value)}
                options={[
                  { value: '7', label: 'Last 7 days' },
                  { value: '30', label: 'Last 30 days' },
                  { value: '90', label: 'Last 90 days' },
                  { value: '365', label: 'Last year' },
                ]}
              />
              
              <SAPSelect
                value={selectedDepartment}
                onChange={(e) => setSelectedDepartment(e.target.value)}
                options={[
                  { value: '', label: 'All Departments' },
                  ...departments.map(dept => ({ value: dept.id.toString(), label: dept.name }))
                ]}
              />
              
              <SAPSelect
                value={selectedType}
                onChange={(e) => setSelectedType(e.target.value)}
                options={[
                  { value: '', label: 'All Types' },
                  ...Object.entries(types).map(([key, label]) => ({ value: key, label }))
                ]}
              />
            </div>
            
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
                onClick={() => router.get(route('transport.disposal.approval.export-dashboard'))}
              >
                Export
              </SAPButton>
              
              <SAPButton
                size="sm"
                onClick={handleFilterChange}
              >
                Apply Filters
              </SAPButton>
            </div>
          </div>
        </SAPCard>

        {/* Key Metrics */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#111827' }}>
                  {metrics.total_requests}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Total Requests</div>
              </div>
              <BarChart3 size={32} color="#6b7280" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#f59e0b' }}>
                  {metrics.pending_approvals}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Pending</div>
              </div>
              <Clock size={32} color="#f59e0b" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#10b981' }}>
                  {metrics.approval_rate}%
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Approval Rate</div>
              </div>
              <TrendingUp size={32} color="#10b981" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#7c3aed' }}>
                  {formatDuration(metrics.avg_approval_time)}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Avg Processing</div>
              </div>
              <Calendar size={32} color="#7c3aed" />
            </div>
          </SAPCard>
        </div>

        {/* Secondary Metrics */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#10b981' }}>
                {metrics.approved_today}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Approved Today</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#ef4444' }}>
                {metrics.rejected_today}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Rejected Today</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#dc2626' }}>
                {metrics.overdue_approvals}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Overdue</div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#7c3aed' }}>
                {metrics.escalated_requests}
              </div>
              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Escalated</div>
            </div>
          </SAPCard>
        </div>

        <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
          {/* Main Content */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Approval Trends Chart */}
            <SAPCard title="Approval Trends" subtitle="Daily approval activity over time">
              <div style={{ height: '300px', display: 'flex', alignItems: 'end', gap: '4px', padding: 'var(--sap-space-md)' }}>
                {trends.map((trend, index) => {
                  const maxValue = Math.max(...trends.map(t => t.submitted + t.approved + t.rejected));
                  const totalHeight = 250;
                  
                  return (
                    <div key={index} style={{ 
                      display: 'flex', 
                      flexDirection: 'column', 
                      alignItems: 'center',
                      flex: 1,
                      minWidth: '40px'
                    }}>
                      <div style={{ 
                        display: 'flex', 
                        flexDirection: 'column', 
                        alignItems: 'center',
                        height: `${totalHeight}px`,
                        justifyContent: 'end',
                        gap: '1px'
                      }}>
                        {trend.approved > 0 && (
                          <div style={{
                            width: '100%',
                            height: `${(trend.approved / maxValue) * totalHeight}px`,
                            backgroundColor: '#10b981',
                            borderRadius: '2px 2px 0 0'
                          }} />
                        )}
                        {trend.rejected > 0 && (
                          <div style={{
                            width: '100%',
                            height: `${(trend.rejected / maxValue) * totalHeight}px`,
                            backgroundColor: '#ef4444'
                          }} />
                        )}
                        {trend.pending > 0 && (
                          <div style={{
                            width: '100%',
                            height: `${(trend.pending / maxValue) * totalHeight}px`,
                            backgroundColor: '#f59e0b',
                            borderRadius: '0 0 2px 2px'
                          }} />
                        )}
                      </div>
                      <div style={{ 
                        fontSize: '0.75rem', 
                        color: '#6b7280', 
                        marginTop: '8px',
                        transform: 'rotate(-45deg)',
                        transformOrigin: 'center'
                      }}>
                        {new Date(trend.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}
                      </div>
                    </div>
                  );
                })}
              </div>
              
              {/* Legend */}
              <div style={{ display: 'flex', justifyContent: 'center', gap: 'var(--sap-space-md)', marginTop: 'var(--sap-space-md)' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                  <div style={{ width: '12px', height: '12px', backgroundColor: '#10b981', borderRadius: '2px' }} />
                  <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Approved</span>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                  <div style={{ width: '12px', height: '12px', backgroundColor: '#ef4444', borderRadius: '2px' }} />
                  <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Rejected</span>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                  <div style={{ width: '12px', height: '12px', backgroundColor: '#f59e0b', borderRadius: '2px' }} />
                  <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Pending</span>
                </div>
              </div>
            </SAPCard>

            {/* Type Breakdown */}
            <SAPCard title="Request Type Breakdown" subtitle="Performance by request type">
              <div style={{ overflowX: 'auto' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                  <thead>
                    <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Type</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Total</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Pending</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Approved</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Rejected</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Avg Time</th>
                    </tr>
                  </thead>
                  <tbody>
                    {type_breakdown.map((type) => (
                      <tr key={type.type} style={{ borderBottom: '1px solid #f3f4f6' }}>
                        <td style={{ padding: 'var(--sap-space-md)', fontWeight: '600' }}>
                          {type.type_label}
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          {type.total}
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          <SAPBadge variant="warning">{type.pending}</SAPBadge>
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          <SAPBadge variant="success">{type.approved}</SAPBadge>
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          <SAPBadge variant="error">{type.rejected}</SAPBadge>
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          {formatDuration(type.avg_processing_time)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </SAPCard>

            {/* Approver Performance */}
            <SAPCard title="Approver Performance" subtitle="Individual approver statistics">
              <div style={{ overflowX: 'auto' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                  <thead>
                    <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>Approver</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Pending</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Approved</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Rejected</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Overdue</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Avg Response</th>
                      <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>Rate</th>
                    </tr>
                  </thead>
                  <tbody>
                    {approver_performance.map((performance) => (
                      <tr key={performance.approver.id} style={{ borderBottom: '1px solid #f3f4f6' }}>
                        <td style={{ padding: 'var(--sap-space-md)' }}>
                          <div>
                            <div style={{ fontWeight: '600' }}>{performance.approver.name}</div>
                            <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                              {performance.approver.role} • {performance.approver.department}
                            </div>
                          </div>
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          <span style={{ 
                            fontWeight: '600',
                            color: performance.pending_count > 5 ? '#ef4444' : '#111827'
                          }}>
                            {performance.pending_count}
                          </span>
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          {performance.approved_count}
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          {performance.rejected_count}
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          <span style={{ 
                            fontWeight: '600',
                            color: performance.overdue_count > 0 ? '#ef4444' : '#111827'
                          }}>
                            {performance.overdue_count}
                          </span>
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          {formatDuration(performance.avg_response_time)}
                        </td>
                        <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                          <span style={{ 
                            fontWeight: '600',
                            color: getPerformanceColor(performance.approval_rate)
                          }}>
                            {performance.approval_rate}%
                          </span>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </SAPCard>
          </div>

          {/* Sidebar */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Recent Activity */}
            <SAPCard title="Recent Activity" subtitle="Latest approval actions">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)', maxHeight: '400px', overflowY: 'auto' }}>
                {recent_activity.map((activity) => (
                  <div key={activity.id} style={{ 
                    display: 'flex', 
                    gap: 'var(--sap-space-sm)',
                    padding: 'var(--sap-space-sm)',
                    backgroundColor: '#f9fafb',
                    borderRadius: 'var(--sap-border-radius)',
                    borderLeft: `3px solid ${getStatusColor(activity.action)}`
                  }}>
                    <div style={{ flex: 1 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)', marginBottom: '4px' }}>
                        <span style={{ fontSize: '0.875rem', fontWeight: '600' }}>
                          {activity.vehicle_registration}
                        </span>
                        <span style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                          {activity.type_label}
                        </span>
                      </div>
                      <div style={{ fontSize: '0.875rem', color: '#111827', marginBottom: '4px' }}>
                        {activity.action_label} by {activity.approver.name}
                      </div>
                      <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                        {new Date(activity.created_at).toLocaleString()}
                      </div>
                    </div>
                    {activity.priority === 'urgent' && (
                      <AlertTriangle size={16} color="#ef4444" />
                    )}
                  </div>
                ))}
              </div>
            </SAPCard>

            {/* Quick Actions */}
            <SAPCard title="Quick Actions">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <SAPButton 
                  variant="secondary" 
                  size="sm" 
                  style={{ width: '100%' }}
                  onClick={() => router.get(route('transport.disposal.approval.index', { status: 'pending' }))}
                >
                  View Pending Approvals
                </SAPButton>
                
                <SAPButton 
                  variant="secondary" 
                  size="sm" 
                  style={{ width: '100%' }}
                  onClick={() => router.get(route('transport.disposal.approval.index', { overdue: 'true' }))}
                >
                  View Overdue Items
                </SAPButton>
                
                <SAPButton 
                  variant="secondary" 
                  size="sm" 
                  style={{ width: '100%' }}
                  onClick={() => router.get(route('transport.disposal.approval.index', { priority: 'urgent' }))}
                >
                  View Urgent Requests
                </SAPButton>
                
                <SAPButton 
                  variant="secondary" 
                  size="sm" 
                  style={{ width: '100%' }}
                  onClick={() => router.get(route('transport.disposal.approval.analytics'))}
                >
                  Detailed Analytics
                </SAPButton>
              </div>
            </SAPCard>

            {/* Performance Alerts */}
            <SAPCard title="Performance Alerts">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                {metrics.overdue_approvals > 0 && (
                  <div style={{ 
                    padding: 'var(--sap-space-sm)', 
                    backgroundColor: '#fef2f2', 
                    borderRadius: 'var(--sap-border-radius)',
                    borderLeft: '3px solid #ef4444'
                  }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                      <AlertTriangle size={16} color="#ef4444" />
                      <span style={{ fontSize: '0.875rem', fontWeight: '600', color: '#dc2626' }}>
                        {metrics.overdue_approvals} Overdue Approvals
                      </span>
                    </div>
                  </div>
                )}
                
                {metrics.escalated_requests > 0 && (
                  <div style={{ 
                    padding: 'var(--sap-space-sm)', 
                    backgroundColor: '#fef3c7', 
                    borderRadius: 'var(--sap-border-radius)',
                    borderLeft: '3px solid #f59e0b'
                  }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                      <AlertTriangle size={16} color="#f59e0b" />
                      <span style={{ fontSize: '0.875rem', fontWeight: '600', color: '#d97706' }}>
                        {metrics.escalated_requests} Escalated Requests
                      </span>
                    </div>
                  </div>
                )}
                
                {metrics.approval_rate < 75 && (
                  <div style={{ 
                    padding: 'var(--sap-space-sm)', 
                    backgroundColor: '#fef3c7', 
                    borderRadius: 'var(--sap-border-radius)',
                    borderLeft: '3px solid #f59e0b'
                  }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                      <TrendingUp size={16} color="#f59e0b" />
                      <span style={{ fontSize: '0.875rem', fontWeight: '600', color: '#d97706' }}>
                        Low Approval Rate ({metrics.approval_rate}%)
                      </span>
                    </div>
                  </div>
                )}
              </div>
            </SAPCard>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}