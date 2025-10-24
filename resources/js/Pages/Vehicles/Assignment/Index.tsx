import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
  SAPPagination,
  SAPAlert
} from '@/components/sap';
import {
  Car,
  Plus,
  Edit,
  Eye,
  User,
  Calendar,
  MapPin
} from 'lucide-react';

interface Assignment {
  id: string;
  vehicle?: {
    id: string;
    registration_number: string;
    make_model: string;
    year_of_purchase: number;
  };
  driver?: {
    id: string;
    name: string;
    personal_number: string;
  };
  start_date: string;
  end_date?: string;
  status: 'active' | 'ended' | 'transferred';
  purpose?: string;
  destination?: string;
  created_at: string;
}

interface AssignmentIndexProps extends PageProps {
  assignments: {
    data: Assignment[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  filters?: {
    search?: string;
    status?: string;
  };
}

export default function AssignmentIndex({ assignments, filters }: AssignmentIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters?.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters?.status || 'all');

  // Ensure assignments is properly structured
  const assignmentsData = assignments?.data || [];
  const totalAssignments = assignments?.total || assignments?.meta?.total || assignmentsData.length;
  const currentPage = assignments?.current_page || assignments?.meta?.current_page || 1;
  const lastPage = assignments?.last_page || assignments?.meta?.last_page || 1;
  const fromRecord = assignments?.from || assignments?.meta?.from || (assignmentsData.length > 0 ? 1 : 0);
  const toRecord = assignments?.to || assignments?.meta?.to || assignmentsData.length;
  const perPage = assignments?.per_page || 10;

  const handleFilter = () => {
    const params: Record<string, any> = {};
    
    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;

    router.get(route('vehicles.assignments.index'), params, {
      preserveState: true,
      preserveScroll: true,
    });
  };

  const handlePageChange = (page: number) => {
    const params: Record<string, any> = { page };
    
    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;

    router.get(route('vehicles.assignments.index'), params, {
      preserveState: true,
      preserveScroll: true,
    });
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'active': return 'success';
      case 'ended': return 'neutral';
      case 'transferred': return 'warning';
      default: return 'neutral';
    }
  };

  const columns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (assignment: Assignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {assignment.vehicle?.registration_number || 'N/A'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {assignment.vehicle?.make_model || 'Unknown'}
          </div>
        </div>
      )
    },
    {
      key: 'driver',
      label: 'Driver',
      render: (assignment: Assignment) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {assignment.driver?.name || 'Unassigned'}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {assignment.driver?.personal_number || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'dates',
      label: 'Assignment Period',
      render: (assignment: Assignment) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Start: {assignment.start_date ? new Date(assignment.start_date).toLocaleDateString() : 'N/A'}
          </div>
          {assignment.end_date && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              End: {new Date(assignment.end_date).toLocaleDateString()}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (assignment: Assignment) => (
        <SAPBadge variant={getStatusBadgeVariant(assignment.status)}>
          {assignment.status.charAt(0).toUpperCase() + assignment.status.slice(1)}
        </SAPBadge>
      )
    },
    {
      key: 'purpose',
      label: 'Purpose',
      render: (assignment: Assignment) => (
        <div>
          {assignment.purpose || 'Not specified'}
          {assignment.destination && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              To: {assignment.destination}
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
            size="sm"
            icon={<Eye size={14} />}
            onClick={() => router.visit(route('vehicles.assignments.show', assignment.id))}
          >
            View
          </SAPButton>
          {assignment.status === 'active' && (
            <SAPButton
              variant="action"
              size="sm"
              icon={<Edit size={14} />}
              onClick={() => router.visit(route('vehicles.assignments.edit', assignment.id))}
            >
              Edit
            </SAPButton>
          )}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout navigationConfig={transportNavigationConfig}>
      <Head title="Vehicle Assignments" />

      <div className="sap-page">
        <div className="sap-page-header">
          <div>
            <h1 className="sap-page-title">Vehicle Assignments</h1>
            <p className="sap-page-subtitle">
              Manage vehicle-driver assignments and track assignment history
            </p>
          </div>
          <div className="sap-page-actions">
            <SAPButton
              variant="primary"
              icon={<Plus size={16} />}
              onClick={() => router.visit(route('vehicles.assignments.create'))}
            >
              New Assignment
            </SAPButton>
          </div>
        </div>

        {/* Filters */}
        <SAPFilterCard>
          <div className="sap-filter-row">
            <div className="sap-filter-group">
              <input
                type="text"
                placeholder="Search assignments..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="sap-input"
              />
              <select
                value={selectedStatus}
                onChange={(e) => setSelectedStatus(e.target.value)}
                className="sap-select"
              >
                <option value="all">All Statuses</option>
                <option value="active">Active</option>
                <option value="ended">Ended</option>
                <option value="transferred">Transferred</option>
              </select>
            </div>
            <div className="sap-filter-actions">
              <SAPButton variant="secondary" onClick={handleFilter}>
                Apply Filters
              </SAPButton>
            </div>
          </div>
        </SAPFilterCard>

        {/* Table */}
        <SAPCard
          title="Assignments"
          subtitle={`${totalAssignments} total assignments`}
        >
          <SAPTable
            columns={columns}
            data={assignmentsData}
            loading={false}
          />
        </SAPCard>

        {/* Pagination */}
        <SAPPagination
          currentPage={currentPage}
          totalPages={lastPage}
          itemsPerPage={perPage}
          totalItems={totalAssignments}
          onPageChange={handlePageChange}
        />
      </div>
    </DashboardLayout>
  );
}