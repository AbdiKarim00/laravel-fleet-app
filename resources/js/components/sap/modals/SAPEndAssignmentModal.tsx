import React, { useState } from 'react';
import { UserX, X, AlertTriangle } from 'lucide-react';
import { SAPInputField, SAPSelectField, SAPTextareaField, SAPButton, SAPLoading } from '@/components/sap';

interface Assignment {
  id: number;
  driver: { id: number; name: string; personal_number: string };
  start_date: string;
  purpose?: string;
}

interface SAPEndAssignmentModalProps {
  isOpen: boolean;
  onClose: () => void;
  onEndAssignment: (endData: any) => void;
  assignment: Assignment;
  vehicleRegistration: string;
  isLoading?: boolean;
}

export function SAPEndAssignmentModal({
  isOpen,
  onClose,
  onEndAssignment,
  assignment,
  vehicleRegistration,
  isLoading = false
}: SAPEndAssignmentModalProps) {
  const [endData, setEndData] = useState({
    end_date: new Date().toISOString().split('T')[0],
    end_reason: '',
    end_notes: '',
    final_mileage: '',
    fuel_level_end: '',
    condition_notes: ''
  });

  if (!isOpen) return null;

  const handleEndAssignment = () => {
    onEndAssignment({
      assignment_id: assignment.id,
      ...endData
    });
  };

  return (
    <div className="sap-modal-overlay">
      <div className="sap-modal sap-modal-md">
        <div className="sap-modal-header">
          <div className="sap-modal-header-content">
            <div className="sap-modal-header-title-row">
              <div className="sap-modal-header-icon">
                <UserX size={20} />
              </div>
              <div>
                <h3 className="sap-modal-title">End Assignment</h3>
                <p className="sap-modal-subtitle">Vehicle: {vehicleRegistration}</p>
              </div>
            </div>
          </div>
          <button
            onClick={onClose}
            className="sap-modal-close"
            disabled={isLoading}
          >
            <X size={16} />
          </button>
        </div>

        <div className="sap-modal-content sap-modal-content-scrollable">
          {/* Loading Overlay */}
          {isLoading && (
            <div className="sap-modal-loading-overlay">
              <SAPLoading 
                size="md" 
                variant="spinner" 
                text="Ending assignment..." 
              />
            </div>
          )}

          {/* Assignment Info */}
          <div className="sap-assignment-info">
            <h4 className="sap-section-title">Current Assignment</h4>
            <div className="sap-info-grid">
              <div>
                <span className="sap-info-label">Driver:</span>
                <span>{assignment.driver.name}</span>
              </div>
              <div>
                <span className="sap-info-label">Personal Number:</span>
                <span>{assignment.driver.personal_number}</span>
              </div>
              <div>
                <span className="sap-info-label">Start Date:</span>
                <span>{new Date(assignment.start_date).toLocaleDateString()}</span>
              </div>
              {assignment.purpose && (
                <div>
                  <span className="sap-info-label">Purpose:</span>
                  <span>{assignment.purpose}</span>
                </div>
              )}
            </div>
          </div>

          {/* Warning */}
          <div className="sap-assignment-warning">
            <AlertTriangle size={16} className="text-amber-500" />
            <div>
              <strong>Warning:</strong> This will end the current assignment and make the vehicle available for reassignment.
            </div>
          </div>

          {/* End Assignment Form */}
          <div className="sap-form-section">
            <h4 className="sap-section-title">Assignment End Details</h4>
            
            <div className="sap-form-row">
              <SAPInputField
                label="End Date"
                type="date"
                value={endData.end_date}
                onChange={(e) => setEndData(prev => ({ ...prev, end_date: e.target.value }))}
                required
              />
              <SAPSelectField
                label="End Reason"
                value={endData.end_reason}
                onChange={(e) => setEndData(prev => ({ ...prev, end_reason: e.target.value }))}
                options={[
                  { value: '', label: 'Select reason...' },
                  { value: 'assignment_completed', label: 'Assignment Completed' },
                  { value: 'driver_reassigned', label: 'Driver Reassigned' },
                  { value: 'vehicle_maintenance', label: 'Vehicle Maintenance Required' },
                  { value: 'policy_violation', label: 'Policy Violation' },
                  { value: 'emergency', label: 'Emergency' },
                  { value: 'other', label: 'Other' }
                ]}
                required
              />
            </div>

            <div className="sap-form-row">
              <SAPInputField
                label="Final Mileage"
                type="number"
                value={endData.final_mileage}
                onChange={(e) => setEndData(prev => ({ ...prev, final_mileage: e.target.value }))}
                placeholder="Current odometer reading"
              />
              <SAPSelectField
                label="Fuel Level"
                value={endData.fuel_level_end}
                onChange={(e) => setEndData(prev => ({ ...prev, fuel_level_end: e.target.value }))}
                options={[
                  { value: '', label: 'Select fuel level...' },
                  { value: 'full', label: 'Full' },
                  { value: '3/4', label: '3/4 Tank' },
                  { value: '1/2', label: '1/2 Tank' },
                  { value: '1/4', label: '1/4 Tank' },
                  { value: 'empty', label: 'Empty' }
                ]}
              />
            </div>

            <SAPTextareaField
              label="Vehicle Condition Notes"
              value={endData.condition_notes}
              onChange={(e) => setEndData(prev => ({ ...prev, condition_notes: e.target.value }))}
              placeholder="Note any damage, issues, or observations about the vehicle condition..."
              rows={3}
            />

            <SAPTextareaField
              label="Additional Notes"
              value={endData.end_notes}
              onChange={(e) => setEndData(prev => ({ ...prev, end_notes: e.target.value }))}
              placeholder="Any additional notes about ending this assignment..."
              rows={3}
            />
          </div>
        </div>

        <div className="sap-modal-actions">
          <SAPButton
            variant="secondary"
            onClick={onClose}
            disabled={isLoading}
          >
            Cancel
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={handleEndAssignment}
            disabled={isLoading || !endData.end_reason}
            icon={isLoading ? <SAPLoading size="sm" variant="spinner" /> : <UserX size={16} />}
          >
            {isLoading ? 'Ending Assignment...' : 'End Assignment'}
          </SAPButton>
        </div>
      </div>
    </div>
  );
}

export default SAPEndAssignmentModal;