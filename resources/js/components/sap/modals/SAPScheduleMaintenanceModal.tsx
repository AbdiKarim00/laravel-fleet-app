import React, { useState } from 'react';
import { Calendar, X, Wrench, AlertTriangle } from 'lucide-react';
import { SAPInputField, SAPSelectField, SAPTextareaField } from '@/components/sap';

interface SAPScheduleMaintenanceModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSchedule: (maintenanceData: any) => void;
  vehicleId: number;
  vehicleRegistration: string;
  vehicleCondition: string;
  isLoading?: boolean;
}

export function SAPScheduleMaintenanceModal({
  isOpen,
  onClose,
  onSchedule,
  vehicleId,
  vehicleRegistration,
  vehicleCondition,
  isLoading = false
}: SAPScheduleMaintenanceModalProps) {
  const [maintenanceData, setMaintenanceData] = useState({
    type: '',
    scheduled_date: '',
    priority: 'normal',
    description: '',
    estimated_cost: '',
    service_provider: '',
    notes: '',
    current_mileage: ''
  });

  if (!isOpen) return null;

  const isUrgentMaintenance = vehicleCondition === 'UNSERVICEABLE';

  const handleSchedule = () => {
    onSchedule({
      vehicle_id: vehicleId,
      ...maintenanceData
    });
  };

  return (
    <div className="sap-modal-overlay">
      <div className="sap-modal sap-modal-lg">
        <div className="sap-modal-header">
          <div className="sap-modal-header-content">
            <div className="sap-modal-header-title-row">
              <div className="sap-modal-header-icon">
                <Wrench size={20} />
              </div>
              <div>
                <h3 className="sap-modal-title">Schedule Maintenance</h3>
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
          {/* Vehicle Condition Warning */}
          {isUrgentMaintenance && (
            <div className="sap-assignment-warning">
              <AlertTriangle size={16} className="text-red-500" />
              <div>
                <strong>Urgent:</strong> This vehicle is currently unserviceable and requires immediate maintenance attention.
              </div>
            </div>
          )}

          {/* Maintenance Form */}
          <div className="sap-form-section">
            <h4 className="sap-section-title">Maintenance Details</h4>
            
            <div className="sap-form-row">
              <SAPSelectField
                label="Maintenance Type"
                value={maintenanceData.type}
                onChange={(e) => setMaintenanceData(prev => ({ ...prev, type: e.target.value }))}
                options={[
                  { value: '', label: 'Select maintenance type...' },
                  { value: 'routine_service', label: 'Routine Service' },
                  { value: 'oil_change', label: 'Oil Change' },
                  { value: 'tire_replacement', label: 'Tire Replacement' },
                  { value: 'brake_service', label: 'Brake Service' },
                  { value: 'engine_repair', label: 'Engine Repair' },
                  { value: 'transmission_service', label: 'Transmission Service' },
                  { value: 'electrical_repair', label: 'Electrical Repair' },
                  { value: 'body_work', label: 'Body Work' },
                  { value: 'inspection', label: 'Safety Inspection' },
                  { value: 'emergency_repair', label: 'Emergency Repair' },
                  { value: 'other', label: 'Other' }
                ]}
                required
              />
              <SAPInputField
                label="Scheduled Date"
                type="date"
                value={maintenanceData.scheduled_date}
                onChange={(e) => setMaintenanceData(prev => ({ ...prev, scheduled_date: e.target.value }))}
                required
              />
            </div>

            <div className="sap-form-row">
              <SAPSelectField
                label="Priority"
                value={maintenanceData.priority}
                onChange={(e) => setMaintenanceData(prev => ({ ...prev, priority: e.target.value }))}
                options={[
                  { value: 'low', label: 'Low' },
                  { value: 'normal', label: 'Normal' },
                  { value: 'high', label: 'High' },
                  { value: 'urgent', label: 'Urgent' },
                  { value: 'emergency', label: 'Emergency' }
                ]}
              />
              <SAPInputField
                label="Current Mileage"
                type="number"
                value={maintenanceData.current_mileage}
                onChange={(e) => setMaintenanceData(prev => ({ ...prev, current_mileage: e.target.value }))}
                placeholder="Current odometer reading"
              />
            </div>

            <SAPTextareaField
              label="Description"
              value={maintenanceData.description}
              onChange={(e) => setMaintenanceData(prev => ({ ...prev, description: e.target.value }))}
              placeholder="Describe the maintenance work needed..."
              rows={3}
              required
            />

            <div className="sap-form-row">
              <SAPInputField
                label="Estimated Cost (KES)"
                type="number"
                step="0.01"
                value={maintenanceData.estimated_cost}
                onChange={(e) => setMaintenanceData(prev => ({ ...prev, estimated_cost: e.target.value }))}
                placeholder="0.00"
              />
              <SAPInputField
                label="Service Provider"
                value={maintenanceData.service_provider}
                onChange={(e) => setMaintenanceData(prev => ({ ...prev, service_provider: e.target.value }))}
                placeholder="Garage/mechanic name"
              />
            </div>

            <SAPTextareaField
              label="Additional Notes"
              value={maintenanceData.notes}
              onChange={(e) => setMaintenanceData(prev => ({ ...prev, notes: e.target.value }))}
              placeholder="Any additional notes or special instructions..."
              rows={3}
            />
          </div>

          {/* Maintenance Guidelines */}
          <div className="sap-maintenance-guidelines">
            <h4 className="sap-section-title">Maintenance Guidelines</h4>
            <div className="sap-guidelines-grid">
              <div className="sap-guideline-item">
                <strong>Routine Service:</strong> Every 5,000-10,000 km or 3-6 months
              </div>
              <div className="sap-guideline-item">
                <strong>Oil Change:</strong> Every 5,000 km or 3 months
              </div>
              <div className="sap-guideline-item">
                <strong>Tire Inspection:</strong> Monthly visual check, rotation every 10,000 km
              </div>
              <div className="sap-guideline-item">
                <strong>Safety Inspection:</strong> Annual or as required by regulations
              </div>
            </div>
          </div>
        </div>

        <div className="sap-modal-actions">
          <button
            onClick={onClose}
            className="sap-btn sap-btn-secondary"
            disabled={isLoading}
          >
            Cancel
          </button>
          <button
            onClick={handleSchedule}
            className={`sap-btn ${isUrgentMaintenance ? 'sap-btn-error' : 'sap-btn-primary'}`}
            disabled={isLoading || !maintenanceData.type || !maintenanceData.scheduled_date || !maintenanceData.description}
          >
            {isLoading ? (
              <>
                <div className="sap-spinner" />
                Scheduling...
              </>
            ) : (
              <>
                <Calendar size={16} />
                {isUrgentMaintenance ? 'Schedule Urgent Maintenance' : 'Schedule Maintenance'}
              </>
            )}
          </button>
        </div>
      </div>
    </div>
  );
}

export default SAPScheduleMaintenanceModal;