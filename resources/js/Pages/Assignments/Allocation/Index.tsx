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
  Plus,
  Download,
  AlertTriangle,
  CheckCircle,
  Users,
  RefreshCw,
  Loader2,
  Eye,
  Edit,
  Trash2,
  Car,
  Clock,
  Calendar,
  X
} from 'lucide-react';
import { useState } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

// Extended Assignment interface with additional properties used in the component
interface Assignment {
  id: number;
  status: string;
  priority: string;
  purpose: string;
  scheduled_start_time: string;
  scheduled_end_time: string;
  vehicle_id?: number;
  driver_id?: number;
  request?: {
    requestedBy?: { name: string; email: string };
    department?: { name: string };
  };
}

interface AllocationIndexProps extends PageProps {
  pendingAllocations: {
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
  filters: {
    search?: string;
    status?: string;
    priority?: string;
    date_range?: string;
  };
  statistics: {
    total_vehicles: number;
    total_drivers: number;
    active_assignments: number;
    pending_allocations: number;
    active_conflicts: number;
  };
  statuses?: Record<string, string>;
  priorities?: Record<string, string>;
}

export default function AllocationIndex({ 
  pendingAllocations, 
  filters, 
  statistics, 
  statuses, 
  priorities 
}: AllocationIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || 'all');
  const [selectedPriority, setSelectedPriority] = useState(filters.priority || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [selectedAssignments, setSelectedAssignments] = useState<number[]>([]);
  const [showBulkAllocation, setShowBulkAllocation] = useState(false);

  // Ensure assignments is properly structured
  const allocationsData = pendingAllocations?.data || [];
  const totalAllocations = pendingAllocations?.total || pendingAllocations?.meta?.total || allocationsData.length;
  const currentPage = pendingAllocations?.current_page || pendingAllocations?.meta?.current_page || 1;
  const lastPage = pendingAllocations?.last_page || pendingAllocations?.meta?.last_page || 1;

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      },
    });
  };

  const handleFilter = () => {
    const params: any = {};
    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    if (selectedPriority !== 'all') params.priority = selectedPriority;

    router.get('/transport/assignments/allocation', params, {
      preserveState: true,
      replace: true,
    });
  };

  const clearFilters = () => {
    setSearchTerm('');
    setSelectedStatus('all');
    setSelectedPriority('all');

    router.get('/transport/assignments/allocation', {}, {
      preserveState: true,
      replace: true,
    });
  };

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case 'emergency': return 'error';
      case 'urgent': return 'warning';
      case 'high': return 'info';
      case 'normal': return 'success';
      case 'low': return 'neutral';
      default: return 'neutral';
    }
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'approved': return 'warning';
      case 'allocated': return 'info';
      case 'active': return 'success';
      case 'completed': return 'success';
      case 'cancelled': return 'error';
      default: return 'neutral';
    }
  };

  const handleSelectAssignment = (assignmentId: number, checked: boolean) => {
    if (checked) {
      setSelectedAssignments(prev => [...prev, assignmentId]);
    } else {
      setSelectedAssignments(prev => prev.filter(id => id !== assignmentId));
    }
  };

  const handleSelectAll = (checked: boolean) => {
    if (checked) {
      setSelectedAssignments(allocationsData.map(a => a.id));
    } else {
      setSelectedAssignments([]);
    }
  };

  const tableColumns = [
    {
      key: 'select',
      label: (
        <input
          type="checkbox"
          checked={selectedAssignments.length === allocationsData.length && allocationsData.length > 0}
          onChange={(e) => handleSelectAll(e.target.checked)}
          className="rounded border-gray-300"
        />
      ),
      render: (allocation: Assignment) => (
        <input
          type="checkbox"
          checked={selectedAssignments.includes(allocation.id)}
          onChange={(e) => handleSelectAssignment(allocation.id, e.target.checked)}
          className="rounded border-gray-300"
        />
      ),
    },
    {
      key: 'id',
      label: 'ID',
      sortable: true,
      render: (allocation: Assignment) => (
        <span className="font-mono text-sm">#{allocation.id}</span>
      ),
    },
    {
      key: 'purpose',
      label: 'Purpose',
      sortable: true,
      render: (allocation: Assignment) => (
        <div>
          <div className="font-medium">{allocation.purpose}</div>
          <div className="text-sm text-gray-500">
            {allocation.request?.requestedBy?.name} • {allocation.request?.department?.name}
          </div>
        </div>
      ),
    },
    {
      key: 'priority',
      label: 'Priority',
      sortable: true,
      render: (allocation: Assignment) => (
        <SAPBadge variant={getPriorityColor(allocation.priority)}>
          {priorities?.[allocation.priority] || allocation.priority}
        </SAPBadge>
      ),
    },
    {
      key: 'status',
      label: 'Status',
      sortable: true,
      render: (allocation: Assignment) => (
        <SAPBadge variant={getStatusColor(allocation.status)}>
          {statuses?.[allocation.status] || allocation.status}
        </SAPBadge>
      ),
    },
    {
      key: 'resources',
      label: 'Resources Needed',
      render: (allocation: Assignment) => (
        <div className="flex gap-2">
          {!allocation.vehicle_id && (
            <SAPBadge variant="warning" size="sm">
              <Car size={12} className="mr-1" />
              Vehicle
            </SAPBadge>
          )}
          {!allocation.driver_id && (
            <SAPBadge variant="warning" size="sm">
              <Users size={12} className="mr-1" />
              Driver
            </SAPBadge>
          )}
        </div>
      ),
    },
    {
      key: 'scheduled_time',
      label: 'Scheduled Time',
      sortable: true,
      render: (allocation: Assignment) => (
        <div className="text-sm">
          <div className="flex items-center gap-1">
            <Calendar size={12} />
            {format(parseISO(allocation.scheduled_start_time), 'MMM dd, yyyy')}
          </div>
          <div className="flex items-center gap-1 text-gray-500">
            <Clock size={12} />
            {format(parseISO(allocation.scheduled_start_time), 'HH:mm')} - 
            {format(parseISO(allocation.scheduled_end_time), 'HH:mm')}
          </div>
        </div>
      ),
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (allocation: Assignment) => (
        <div className="flex gap-2">
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={() => router.visit(`/transport/assignments/${allocation.id}`)}
            icon={<Eye size={16} />}
            title="View Details"
          />
          <SAPButton
            variant="primary"
            size="sm"
            onClick={() => router.visit(`/transport/assignments/allocation/${allocation.id}/allocate`)}
            title="Allocate Resources"
          >
            Allocate
          </SAPButton>
        </div>
      ),
    },
  ];

  return (
    <DashboardLayout
      title="Resource Allocation"
      subtitle="Allocate vehicles and drivers to approved assignments"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Resource Allocation' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          {selectedAssignments.length > 0 && (
            <SAPButton
              variant="primary"
              onClick={() => setShowBulkAllocation(true)}
              icon={<Users size={16} />}
            >
              Bulk Allocate ({selectedAssignments.length})
            </SAPButton>
          )}
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
          <ExportButton
            reportType="Resource Allocation"
            exportEndpoint="/transport/assignments/allocation/export"
            availableSections={[
              { id: 'pending', label: 'Pending Allocations', checked: true },
              { id: 'statistics', label: 'Statistics', checked: true },
            ]}
          />
        </>
      }
    >
      <Head title="Resource Allocation - Transport Management" />

      <div className="space-y-6">
        {/* Statistics Cards */}
        <div className="grid grid-cols-1 md:grid-cols-5 gap-4">
          <SAPMetricTile
            title="Total Vehicles"
            value={statistics.total_vehicles}
            icon={<Car />}
            trend={{ value: 0, isPositive: true }}
          />
          <SAPMetricTile
            title="Total Drivers"
            value={statistics.total_drivers}
            icon={<Users />}
            trend={{ value: 0, isPositive: true }}
          />
          <SAPMetricTile
            title="Active Assignments"
            value={statistics.active_assignments}
            icon={<CheckCircle />}
            trend={{ value: 0, isPositive: true }}
          />
          <SAPMetricTile
            title="Pending Allocations"
            value={statistics.pending_allocations}
            icon={<AlertTriangle />}
            trend={{ value: 0, isPositive: false }}
          />
          <SAPMetricTile
            title="Active Conflicts"
            value={statistics.active_conflicts}
            icon={<AlertTriangle />}
            trend={{ value: 0, isPositive: false }}
          />
        </div>

        {/* Filters */}
        <SAPFilterCard
          searchValue={searchTerm}
          onSearchChange={setSearchTerm}
          searchPlaceholder="Search assignments..."
          fields={[
            {
              name: 'status',
              type: 'select',
              label: 'Status',
              value: selectedStatus,
              onChange: setSelectedStatus,
              options: [
                { value: 'all', label: 'All Statuses' },
                ...(statuses ? Object.entries(statuses).map(([value, label]) => ({ value, label })) : [])
              ]
            },
            {
              name: 'priority',
              type: 'select',
              label: 'Priority',
              value: selectedPriority,
              onChange: setSelectedPriority,
              options: [
                { value: 'all', label: 'All Priorities' },
                ...(priorities ? Object.entries(priorities).map(([value, label]) => ({ value, label })) : [])
              ]
            }
          ]}
          onApply={handleFilter}
          onClear={clearFilters}
        />

        {/* Assignments Table */}
        <SAPCard title="Pending Resource Allocations" subtitle={`${totalAllocations} assignments awaiting resource allocation`}>
          <SAPTable
            columns={tableColumns}
            data={allocationsData}
            loading={isRefreshing}
            emptyMessage="No assignments pending allocation"
          />

          {/* Pagination */}
          {lastPage > 1 && (
            <div className="mt-4">
              <SAPPagination
                currentPage={currentPage}
                totalPages={lastPage}
                total={totalAllocations}
                onPageChange={(page: number) => {
                  router.get('/transport/assignments/allocation', { page }, { preserveState: true });
                }}
              />
            </div>
          )}
        </SAPCard>

        {/* Bulk Allocation Modal */}
        {showBulkAllocation && (
          <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div className="bg-white rounded-lg p-6 w-full max-w-2xl mx-4">
              <div className="flex items-center justify-between mb-4">
                <h3 className="text-lg font-semibold">Bulk Resource Allocation</h3>
                <button
                  onClick={() => setShowBulkAllocation(false)}
                  className="text-gray-400 hover:text-gray-600"
                >
                  <X size={20} />
                </button>
              </div>
              
              <div className="mb-4">
                <p className="text-gray-600">
                  Allocating resources for {selectedAssignments.length} assignments. 
                  Use the search functionality to find and assign vehicles and drivers efficiently.
                </p>
              </div>

              <div className="space-y-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Quick Actions
                  </label>
                  <div className="flex gap-2">
                    <SAPButton
                      variant="secondary"
                      size="sm"
                      onClick={() => {
                        // Open individual allocation for first selected assignment
                        if (selectedAssignments.length > 0) {
                          router.visit(`/transport/assignments/allocation/${selectedAssignments[0]}/allocate`);
                        }
                      }}
                    >
                      Start with First Assignment
                    </SAPButton>
                    <SAPButton
                      variant="secondary"
                      size="sm"
                      onClick={() => {
                        // Future: Auto-optimize allocation
                        alert('Auto-optimization coming in Phase 2!');
                      }}
                    >
                      Auto-Optimize (Coming Soon)
                    </SAPButton>
                  </div>
                </div>

                <div className="border-t pt-4">
                  <h4 className="font-medium mb-2">Selected Assignments:</h4>
                  <div className="max-h-40 overflow-y-auto space-y-2">
                    {selectedAssignments.map(id => {
                      const assignment = allocationsData.find(a => a.id === id);
                      return assignment ? (
                        <div key={id} className="flex items-center justify-between p-2 bg-gray-50 rounded">
                          <div>
                            <span className="font-medium">#{assignment.id}</span>
                            <span className="ml-2 text-gray-600">{assignment.purpose}</span>
                          </div>
                          <SAPButton
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                              router.visit(`/transport/assignments/allocation/${assignment.id}/allocate`);
                            }}
                          >
                            Allocate
                          </SAPButton>
                        </div>
                      ) : null;
                    })}
                  </div>
                </div>
              </div>

              <div className="flex justify-end gap-2 mt-6">
                <SAPButton
                  variant="secondary"
                  onClick={() => setShowBulkAllocation(false)}
                >
                  Close
                </SAPButton>
              </div>
            </div>
          </div>
        )}
      </div>
    </DashboardLayout>
  );
}