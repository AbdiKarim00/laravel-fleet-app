import React from 'react';
import { History, X, User, Calendar, FileText } from 'lucide-react';
import SAPBadge from '../SAPBadge';

interface Assignment {
  id: number;
  driver: { id: number; name: string; personal_number: string };
  start_date: string;
  end_date?: string;
  status: string;
  purpose?: string;
  end_reason?: string;
  priority: string;
}

interface SAPAssignmentHistoryModalProps {
  isOpen: boolean;
  onClose: () => void;
  vehicleRegistration: string;
  assignments: Assignment[];
}

export function SAPAssignmentHistoryModal({
  isOpen,
  onClose,
  vehicleRegistration,
  assignments
}: SAPAssignmentHistoryModalProps) {
  if (!isOpen) return null;

  const getStatusVariant = (status: string) => {
    switch (status) {
      case 'assigned': return 'success';
      case 'completed': return 'neutral';
      case 'terminated': return 'error';
      case 'suspended': return 'warning';
      case 'pending': return 'info';
      default: return 'neutral';
    }
  };

  const getPriorityVariant = (priority: string) => {
    switch (priority) {
      case 'urgent': return 'error';
      case 'high': return 'warning';
      case 'normal': return 'info';
      case 'low': return 'neutral';
      default: return 'neutral';
    }
  };

  const formatDate = (date: string | null) => {
    if (!date) return 'Ongoing';
    return new Date(date).toLocaleDateString('en-KE', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  };

  const calculateDuration = (startDate: string, endDate?: string) => {
    const start = new Date(startDate);
    const end = endDate ? new Date(endDate) : new Date();
    const diffTime = Math.abs(end.getTime() - start.getTime());
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays < 30) {
      return `${diffDays} days`;
    } else if (diffDays < 365) {
      const months = Math.floor(diffDays / 30);
      return `${months} month${months > 1 ? 's' : ''}`;
    } else {
      const years = Math.floor(diffDays / 365);
      const remainingMonths = Math.floor((diffDays % 365) / 30);
      return `${years} year${years > 1 ? 's' : ''} ${remainingMonths > 0 ? `${remainingMonths} month${remainingMonths > 1 ? 's' : ''}` : ''}`;
    }
  };

  return (
    <div className="sap-modal-overlay">
      <div className="sap-modal sap-modal-lg">
        <div className="sap-modal-header">
          <div className="sap-modal-header-content">
            <div className="sap-modal-header-title-row">
              <div className="sap-modal-header-icon">
                <History size={20} />
              </div>
              <div>
                <h3 className="sap-modal-title">Assignment History</h3>
                <p className="sap-modal-subtitle">Vehicle: {vehicleRegistration}</p>
              </div>
            </div>
          </div>
          <button
            onClick={onClose}
            className="sap-modal-close"
          >
            <X size={16} />
          </button>
        </div>

        <div className="sap-modal-content sap-modal-content-scrollable">
          {assignments.length === 0 ? (
            <div className="sap-empty-state">
              <History size={48} className="text-gray-400" />
              <h4>No Assignment History</h4>
              <p>This vehicle has no assignment history yet.</p>
            </div>
          ) : (
            <div className="sap-assignment-timeline">
              {assignments.map((assignment, index) => (
                <div key={assignment.id} className="sap-timeline-item">
                  <div className="sap-timeline-marker">
                    <div className={`sap-timeline-dot ${assignment.status === 'assigned' ? 'active' : 'completed'}`}>
                      <User size={12} />
                    </div>
                    {index < assignments.length - 1 && <div className="sap-timeline-line" />}
                  </div>
                  
                  <div className="sap-timeline-content">
                    <div className="sap-assignment-card">
                      <div className="sap-assignment-header">
                        <div className="sap-assignment-driver">
                          <h5>{assignment.driver.name}</h5>
                          <p className="text-sm text-gray-600">{assignment.driver.personal_number}</p>
                        </div>
                        <div className="sap-assignment-badges">
                          <SAPBadge variant={getStatusVariant(assignment.status)}>
                            {assignment.status.charAt(0).toUpperCase() + assignment.status.slice(1)}
                          </SAPBadge>
                          <SAPBadge variant={getPriorityVariant(assignment.priority)}>
                            {assignment.priority.charAt(0).toUpperCase() + assignment.priority.slice(1)}
                          </SAPBadge>
                        </div>
                      </div>
                      
                      <div className="sap-assignment-details">
                        <div className="sap-assignment-dates">
                          <div className="flex items-center gap-1">
                            <Calendar size={14} />
                            <span className="text-sm">
                              {formatDate(assignment.start_date)} - {formatDate(assignment.end_date)}
                            </span>
                          </div>
                          <span className="text-xs text-gray-500">
                            Duration: {calculateDuration(assignment.start_date, assignment.end_date)}
                          </span>
                        </div>
                        
                        {assignment.purpose && (
                          <div className="sap-assignment-purpose">
                            <div className="flex items-center gap-1">
                              <FileText size={14} />
                              <span className="text-sm font-medium">Purpose:</span>
                            </div>
                            <p className="text-sm text-gray-700">{assignment.purpose}</p>
                          </div>
                        )}
                        
                        {assignment.end_reason && (
                          <div className="sap-assignment-end-reason">
                            <span className="text-xs text-gray-500">
                              End Reason: {assignment.end_reason.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}
                            </span>
                          </div>
                        )}
                      </div>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>

        <div className="sap-modal-actions">
          <button
            onClick={onClose}
            className="sap-btn sap-btn-primary"
          >
            Close
          </button>
        </div>
      </div>
    </div>
  );
}

export default SAPAssignmentHistoryModal;