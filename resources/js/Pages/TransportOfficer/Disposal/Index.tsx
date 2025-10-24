import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPTable,
  SAPMetricTile,
  SAPSelect,
  SAPInput
} from '@/components/sap';
import {
  Plus,
  Archive,
  AlertTriangle,
  CheckCircle,
  Clock,
  DollarSign,
  Search,
  Eye
} from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  year: number;
  current_mileage: number;
}

interface DisposalRequest {
  id: number;
  vehicle: Vehicle;
  disposal_reason: string;
  disposal_method: string;
  estimated_value: number;
  status: string;
  created_by: string;
  created_at: string;
  approval_status: {
    total_required: number;
    approved_count: number;
    rejected_count: number;
    pending_count: number;
    is_fully_approved: boolean;
    is_rejected: boolean;
  };
  can_approve: boolean;
}

interface DisposalStats {
  total_requests: number;
  pending_approval: number;
  approved: number;
  completed: number;
  total_estimated_value: number;
}

interface DisposalIndexProps extends PageProps {
  disposals: DisposalRequest[];
  stats: DisposalStats;
  disposalReasons: Record<string, string>;
  disposalMethods: Record<string, string>;
  statuses: Record<string, string>;
}

export default function DisposalIndex({
  disposals,
  stats,
  disposalReasons,
  disposalMethods,
  statuses
}: DisposalIndexProps) {
  const [searchTerm, setSearchTerm] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [reasonFilter, setReasonFilter] = useState('');

  const formatCurrency = (amount: number) => {
    return amount.toLocaleString('en-KE', {
      style: 'currency',
      currency: 'KES',
      minimumFractionDigits: 0
    });
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'pending': return 'warning';
      case 'approved': return 'success';
      case 'rejected': return 'error';
      case 'completed': return 'success';
      case 'in_progress': return 'info';
      default: return 'neutral';
    }
  };

  const getApprovalBadge = (approvalStatus: DisposalRequest['approval_status']) => {
    if (approvalStatus.is_rejected) {
      return <SAPBadge variant="error" size="sm">Rejected</SAPBadge>;
    }
    if (approvalStatus.is_fully_approved) {
      return <SAPBadge variant="success" size="sm">Fully Approved</SAPBadge>;
    }
    return (
      <SAPBadge variant="warning" size="sm">
        {approvalStatus.approved_count}/{approvalStatus.total_required} Approved
      </SAPBadge>
    );
  };

  const filteredDisposals = disposals.filter(disposal => {
    const matchesSearch = !searchTerm || 
      disposal.vehicle.registration_number.toLowerCase().includes(searchTerm.toLowerCase()) ||
      disposal.vehicle.make_model.toLowerCase().includes(searchTerm.toLowerCase());
    
    const matchesStatus = !statusFilter || disposal.status === statusFilter;
    const matchesReason = !reasonFilter || disposal.disposal_reason === reasonFilter;
    
    return matchesSearch && matchesStatus && matchesReason;
  });

  const columns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (disposal: DisposalRequest) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {disposal.vehicle.registration_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {disposal.vehicle.make_model} ({disposal.vehicle.year})
          </div>
        </div>
      )
    },
    {
      key: 'reason',
      label: 'Disposal Reason',
      render: (disposal: DisposalRequest) => (
        <div>
          <div>{disposalReasons[disposal.disposal_reason]}</div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {disposalMethods[disposal.disposal_method]}
          </div>
        </div>
      )
    },
    {
      key: 'value',
      label: 'Estimated Value',
      render: (disposal: DisposalRequest) => (
        <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
          {formatCurrency(disposal.estimated_value)}
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (disposal: DisposalRequest) => (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
          <SAPBadge variant={getStatusBadgeVariant(disposal.status)}>
            {statuses[disposal.status]}
          </SAPBadge>
          {getApprovalBadge(disposal.approval_status)}
        </div>
      )
    },
    {
      key: 'created',
      label: 'Created',
      render: (disposal: DisposalRequest) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)' }}>
            {new Date(disposal.created_at).toLocaleDateString()}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            by {disposal.created_by}
          </div>
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (disposal: DisposalRequest) => (
        <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
          <SAPButton
            variant="ghost"
            size="sm"
            icon={<Eye size={14} />}
            onClick={() => router.visit(`/transport/disposal/${disposal.id}`)}
          >
            View
          </SAPButton>
          {disposal.can_approve && (
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit('/transport/disposal/approvals')}
            >
              Approve
            </SAPButton>
          )}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Vehicle Disposal Management"
      subtitle="Manage vehicle disposal requests and approvals"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Vehicle Disposal' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="primary"
          icon={<Plus size={16} />}
          onClick={() => router.visit('/transport/disposal/create')}
        >
          Create Disposal Request
        </SAPButton>
      }
    >
      <Head title="Vehicle Disposal - Transport" />

      {/* Statistics Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Total Requests"
          value={stats.total_requests.toString()}
          icon={<Archive size={24} />}
          trend={{ value: 0, label: 'All time' }}
        />
        
        <SAPMetricTile
          title="Pending Approval"
          value={stats.pending_approval.toString()}
          icon={<Clock size={24} />}
          trend={{ value: 0, label: 'Awaiting review' }}
          variant={stats.pending_approval > 0 ? 'warning' : 'success'}
        />
        
        <SAPMetricTile
          title="Approved"
          value={stats.approved.toString()}
          icon={<CheckCircle size={24} />}
          trend={{ value: 0, label: 'Ready for disposal' }}
          variant="success"
        />
        
        <SAPMetricTile
          title="Total Est. Value"
          value={formatCurrency(stats.total_estimated_value)}
          icon={<DollarSign size={24} />}
          trend={{ value: 0, label: 'Asset value' }}
        />
      </div>

      {/* Disposal Requests Table */}
      <SAPCard
        title="Disposal Requests"
        subtitle="All vehicle disposal requests and their current status"
      >
        {/* Filters */}
        <div style={{ display: 'flex', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-lg)', flexWrap: 'wrap' }}>
          <div style={{ flex: '2', minWidth: '300px' }}>
            <SAPInput
              placeholder="Search by vehicle registration or model..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              icon={<Search size={16} />}
            />
          </div>
          
          <div style={{ flex: '1', minWidth: '200px' }}>
            <SAPSelect
              placeholder="All Statuses"
              value={statusFilter}
              onChange={(value) => setStatusFilter(value)}
              options={[
                { value: '', label: 'All Statuses' },
                ...Object.entries(statuses).map(([key, label]) => ({ value: key, label }))
              ]}
            />
          </div>
          
          <div style={{ flex: '1', minWidth: '200px' }}>
            <SAPSelect
              placeholder="All Reasons"
              value={reasonFilter}
              onChange={(value) => setReasonFilter(value)}
              options={[
                { value: '', label: 'All Reasons' },
                ...Object.entries(disposalReasons).map(([key, label]) => ({ value: key, label }))
              ]}
            />
          </div>
        </div>

        {/* Results Summary */}
        <div style={{ 
          display: 'flex', 
          justifyContent: 'space-between', 
          alignItems: 'center',
          marginBottom: 'var(--sap-space-md)',
          padding: 'var(--sap-space-sm)',
          backgroundColor: 'var(--sap-background-1)',
          borderRadius: 'var(--sap-border-radius)'
        }}>
          <span style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
            Showing {filteredDisposals.length} of {disposals.length} disposal requests
          </span>
          
          {(searchTerm || statusFilter || reasonFilter) && (
            <SAPButton
              variant="ghost"
              size="sm"
              onClick={() => {
                setSearchTerm('');
                setStatusFilter('');
                setReasonFilter('');
              }}
            >
              Clear Filters
            </SAPButton>
          )}
        </div>

        {/* Disposal Requests Table */}
        <SAPTable
          columns={columns}
          data={filteredDisposals}
          emptyMessage="No disposal requests found matching your criteria"
        />
      </SAPCard>
    </DashboardLayout>
  );
}