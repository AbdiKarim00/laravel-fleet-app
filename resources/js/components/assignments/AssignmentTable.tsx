import React from 'react';
import { Assignment, ASSIGNMENT_STATUSES, ASSIGNMENT_PRIORITIES } from '@/types/assignment';
import SAPTable from '@/components/sap/SAPTable';
import SAPBadge from '@/components/sap/SAPBadge';
import { Eye, Edit, UserX, ArrowRightLeft, AlertTriangle } from 'lucide-react';

interface AssignmentTableProps {
  assignments: Assignment[];
  loading?: boolean;
  onViewDetails?: (assignment: Assignment) => void;
  onEditAssignment?: (assignment: Assignment) => void;
  onEndAssignment?: (assignment: Assignment) => void;
  onTransferAssignment?: (assignment: Assignment) => void;
  selectedAssignments?: number[];
  onSelectionChange?: (selectedIds: number[]) => void;
  showBulkActions?: boolean;
}

export function AssignmentTable({
  assignments,
  loading = false,
  onViewDetails,
  onEditAssignment,
  onEndAssignment,
  onTransferAssignment,
  selectedAssignments = [],
  onSelectionChange,
  showBulkActions = false
}: AssignmentTableProps) {
  const getStatusVariant = (status: string) => {
    switch (status) {
      case 'assigned': return 'info';
      case 'completed': return 'success';
      case 'terminated': return 'error';
      case 'suspended': return 'warning';
      case 'pending': return 'neutral';
      default: return 'neutral';
    }
  };

  const getPriorityVariant = (priority: string) => {
    switch (priority) {
      case 'emergency': return 'error';
      case 'urgent': return 'error';
      case 'high': return 'warning';
      case 'normal': return 'info';
      case 'low': return 'neutral';
      default: return 'neutral';
    }
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-KE', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  };

  const isOverdue = (assignment: Assignment) => {
    return assignment.is_overdue || (
      assignment.expected_end_date && 
      assignment.status === 'assigned' &&
      new Date(assignment.expected_end_date) < new Date()
    );
  };

  const columns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      sortable: true,
      render: (assignment: Assignment) => assignment ? (
        <div className="assignment-vehicle-cell">
          <div className="font-medium">
            {assignment.vehicle?.registration_number || `#${assignment.vehicle_id}`}
          </div>
          {assignment.vehicle && (
            <div className="text-sm text-gray-600">
              {assignment.vehicle.make_model}
            </div>
          )}
        </div>
      ) : <div>-</div>
    },
    {
      key: 'driver',
      label: 'Driver',
      sortable: true,
      render: (assignment: Assignment) => assignment ? (
        <div className="assignment-driver-cell">
          <div className="font-medium">
            {assignment.driver?.name || `#${assignment.driver_id}`}
          </div>
          {assignment.driver?.personal_number && (
            <div className="text-sm text-gray-600">
              {assignment.driver.personal_number}
            </div>
          )}
        </div>
      ) : <div>-</div>
    },
    {
      key: 'status',
      label: 'Status',
      sortable: true,
      render: (assignment: Assignment) => assignment ? (
        <div className="flex items-center gap-2">
          <SAPBadge variant={getStatusVariant(assignment.status)}>
            {ASSIGNMENT_STATUSES[assignment.status]?.name || assignment.status}
          </SAPBadge>
          {isOverdue(assignment) && (
            <SAPBadge variant="error" size="sm">
              <AlertTriangle size={10} />
              Overdue
            </SAPBadge>
          )}
        </div>
      ) : <div>-</div>
    },
    {
      key: 'priority',
      label: 'Priority',
      sortable: true,
      render: (assignment: Assignment) => assignment ? (
        <SAPBadge variant={getPriorityVariant(assignment.priority)}>
          {ASSIGNMENT_PRIORITIES[assignment.priority]?.name || assignment.priority}
        </SAPBadge>
      ) : <div>-</div>
    },
    {
      key: 'start_date',
      label: 'Start Date',
      sortable: true,
      render: (assignment: Assignment) => assignment?.start_date ? formatDate(assignment.start_date) : '-'
    },
    {
      key: 'expected_end_date',
      label: 'Expected End',
      sortable: true,
      render: (assignment: Assignment) => (
        <span className={assignment && isOverdue(assignment) ? 'text-red-600' : ''}>
          {assignment?.expected_end_date ? formatDate(assignment.expected_end_date) : '-'}
        </span>
      )
    },
    {
      key: 'duration',
      label: 'Duration',
      render: (assignment: Assignment) => assignment ? (
        assignment.duration_days !== undefined 
          ? `${assignment.duration_days} day${assignment.duration_days !== 1 ? 's' : ''}`
          : '-'
      ) : <div>-</div>
    },
    {
      key: 'purpose',
      label: 'Purpose',
      render: (assignment: Assignment) => assignment ? (
        <div className="max-w-xs truncate" title={assignment.purpose}>
          {assignment.purpose || '-'}
        </div>
      ) : <div>-</div>
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (assignment: Assignment) => assignment ? (
        <div className="assignment-actions">
          {onViewDetails && (
            <button
              onClick={() => onViewDetails(assignment)}
              className="sap-btn-icon sap-btn-icon-sm"
              title="View Details"
            >
              <Eye size={14} />
            </button>
          )}
          
          {assignment.status === 'assigned' && onEditAssignment && (
            <button
              onClick={() => onEditAssignment(assignment)}
              className="sap-btn-icon sap-btn-icon-sm"
              title="Edit Assignment"
            >
              <Edit size={14} />
            </button>
          )}
          
          {assignment.status === 'assigned' && onTransferAssignment && (
            <button
              onClick={() => onTransferAssignment(assignment)}
              className="sap-btn-icon sap-btn-icon-sm"
              title="Transfer Assignment"
            >
              <ArrowRightLeft size={14} />
            </button>
          )}
          
          {assignment.status === 'assigned' && onEndAssignment && (
            <button
              onClick={() => onEndAssignment(assignment)}
              className="sap-btn-icon sap-btn-icon-sm sap-btn-icon-danger"
              title="End Assignment"
            >
              <UserX size={14} />
            </button>
          )}
        </div>
      ) : <div>-</div>
    }
  ];

  return (
    <SAPTable
      data={assignments}
      columns={columns}
      loading={loading}
      selectable={showBulkActions}
      selectedRows={selectedAssignments}
      onSelectionChange={onSelectionChange}
      emptyMessage="No assignments found"
      className="assignment-table"
    />
  );
}

export default AssignmentTable;