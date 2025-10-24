import React from 'react';
import { Assignment, ASSIGNMENT_STATUSES, ASSIGNMENT_PRIORITIES } from '@/types/assignment';
import SAPBadge from '@/components/sap/SAPBadge';
import SAPCard from '@/components/sap/SAPCard';
import { User, Car, Calendar, Clock, AlertTriangle, CheckCircle } from 'lucide-react';

interface AssignmentCardProps {
  assignment: Assignment;
  onViewDetails?: (assignment: Assignment) => void;
  onEndAssignment?: (assignment: Assignment) => void;
  onTransferAssignment?: (assignment: Assignment) => void;
  showActions?: boolean;
  compact?: boolean;
}

export function AssignmentCard({
  assignment,
  onViewDetails,
  onEndAssignment,
  onTransferAssignment,
  showActions = true,
  compact = false
}: AssignmentCardProps) {
  if (!assignment) {
    return (
      <SAPCard className="assignment-card">
        <div className="p-4 text-center text-gray-500">
          No assignment data available
        </div>
      </SAPCard>
    );
  }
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

  const isOverdue = assignment.is_overdue || (
    assignment.expected_end_date && 
    assignment.status === 'assigned' &&
    new Date(assignment.expected_end_date) < new Date()
  );

  return (
    <SAPCard className={`assignment-card ${compact ? 'compact' : ''} ${isOverdue ? 'border-red-200' : ''}`}>
      <div className="assignment-card-header">
        <div className="assignment-card-title">
          <div className="flex items-center gap-2">
            <Car size={16} className="text-blue-600" />
            <span className="font-medium">
              {assignment.vehicle?.registration_number || `Vehicle #${assignment.vehicle_id}`}
            </span>
          </div>
          <div className="assignment-card-badges">
            <SAPBadge variant={getStatusVariant(assignment.status)}>
              {ASSIGNMENT_STATUSES[assignment.status]?.name || assignment.status}
            </SAPBadge>
            <SAPBadge variant={getPriorityVariant(assignment.priority)}>
              {ASSIGNMENT_PRIORITIES[assignment.priority]?.name || assignment.priority}
            </SAPBadge>
            {isOverdue && (
              <SAPBadge variant="error">
                <AlertTriangle size={12} />
                Overdue
              </SAPBadge>
            )}
          </div>
        </div>
        
        {assignment.vehicle && (
          <div className="assignment-card-subtitle">
            {assignment.vehicle.make_model} 
            {assignment.vehicle.year_of_purchase && ` (${assignment.vehicle.year_of_purchase})`}
          </div>
        )}
      </div>

      <div className="assignment-card-content">
        <div className="assignment-card-driver">
          <div className="flex items-center gap-2">
            <User size={14} className="text-gray-500" />
            <span className="font-medium">{assignment.driver?.name || `Driver #${assignment.driver_id}`}</span>
          </div>
          {assignment.driver?.personal_number && (
            <span className="text-sm text-gray-600">
              {assignment.driver.personal_number}
            </span>
          )}
        </div>

        <div className="assignment-card-dates">
          <div className="assignment-date-item">
            <Calendar size={14} className="text-gray-500" />
            <div>
              <span className="text-sm font-medium">Started:</span>
              <span className="text-sm text-gray-600 ml-1">
                {formatDate(assignment.start_date)}
              </span>
            </div>
          </div>

          {assignment.expected_end_date && (
            <div className="assignment-date-item">
              <Clock size={14} className={isOverdue ? 'text-red-500' : 'text-gray-500'} />
              <div>
                <span className="text-sm font-medium">Expected:</span>
                <span className={`text-sm ml-1 ${isOverdue ? 'text-red-600' : 'text-gray-600'}`}>
                  {formatDate(assignment.expected_end_date)}
                </span>
              </div>
            </div>
          )}

          {assignment.end_date && (
            <div className="assignment-date-item">
              <CheckCircle size={14} className="text-green-500" />
              <div>
                <span className="text-sm font-medium">Ended:</span>
                <span className="text-sm text-gray-600 ml-1">
                  {formatDate(assignment.end_date)}
                </span>
              </div>
            </div>
          )}
        </div>

        {assignment.duration_days !== undefined && (
          <div className="assignment-duration">
            <span className="text-sm text-gray-600">
              Duration: {assignment.duration_days} day{assignment.duration_days !== 1 ? 's' : ''}
            </span>
          </div>
        )}

        {assignment.purpose && !compact && (
          <div className="assignment-purpose">
            <span className="text-sm font-medium">Purpose:</span>
            <span className="text-sm text-gray-600 ml-1">{assignment.purpose}</span>
          </div>
        )}

        {assignment.workload_score !== undefined && !compact && (
          <div className="assignment-workload">
            <span className="text-sm font-medium">Workload Score:</span>
            <span className="text-sm text-gray-600 ml-1">{assignment.workload_score}</span>
          </div>
        )}
      </div>

      {showActions && (
        <div className="assignment-card-actions">
          {onViewDetails && (
            <button
              onClick={() => onViewDetails(assignment)}
              className="sap-btn sap-btn-secondary sap-btn-sm"
            >
              View Details
            </button>
          )}
          
          {assignment.status === 'assigned' && onTransferAssignment && (
            <button
              onClick={() => onTransferAssignment(assignment)}
              className="sap-btn sap-btn-secondary sap-btn-sm"
            >
              Transfer
            </button>
          )}
          
          {assignment.status === 'assigned' && onEndAssignment && (
            <button
              onClick={() => onEndAssignment(assignment)}
              className="sap-btn sap-btn-primary sap-btn-sm"
            >
              End Assignment
            </button>
          )}
        </div>
      )}
    </SAPCard>
  );
}

export default AssignmentCard;