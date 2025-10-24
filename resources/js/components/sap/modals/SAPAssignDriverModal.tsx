import React, { useState } from 'react';
import { User, X, Search, AlertTriangle } from 'lucide-react';
import { SAPInputField, SAPSelectField } from '@/components/sap';

interface Driver {
  id: number;
  name: string;
  personal_number: string;
  license_number?: string;
  status: string;
}

interface SAPAssignDriverModalProps {
  isOpen: boolean;
  onClose: () => void;
  onAssign: (driverId: number, assignmentData: any) => void;
  vehicleId: number;
  vehicleRegistration: string;
  vehicleCondition: string;
  drivers: Driver[];
  isLoading?: boolean;
}

export function SAPAssignDriverModal({
  isOpen,
  onClose,
  onAssign,
  vehicleId,
  vehicleRegistration,
  vehicleCondition,
  drivers,
  isLoading = false
}: SAPAssignDriverModalProps) {
  const [selectedDriverId, setSelectedDriverId] = useState<number | null>(null);
  const [searchTerm, setSearchTerm] = useState('');
  const [assignmentData, setAssignmentData] = useState({
    start_date: new Date().toISOString().split('T')[0],
    expected_end_date: '',
    purpose: '',
    priority: 'normal',
    notes: ''
  });

  if (!isOpen) return null;

  // Check if vehicle is in unusable condition
  const isVehicleUnusable = ['UNSERVICEABLE', 'MAINTENANCE', 'MARKED FOR DISPOSAL'].includes(vehicleCondition);

  // Filter drivers based on search term
  const filteredDrivers = drivers.filter(driver =>
    driver.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
    driver.personal_number.toLowerCase().includes(searchTerm.toLowerCase())
  );

  const selectedDriver = drivers.find(d => d.id === selectedDriverId);

  const handleAssign = () => {
    if (!selectedDriverId) return;
    
    onAssign(selectedDriverId, {
      ...assignmentData,
      vehicle_id: vehicleId
    });
  };

  return (
    <div className="sap-modal-overlay">
      <div className="sap-modal sap-modal-lg">
        <div className="sap-modal-header">
          <div className="sap-modal-header-content">
            <div className="sap-modal-header-title-row">
              <div className="sap-modal-header-icon">
                <User size={20} />
              </div>
              <div>
                <h3 className="sap-modal-title">Assign Driver</h3>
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
          {isVehicleUnusable && (
            <div className="sap-assignment-warning">
              <AlertTriangle size={16} className="text-red-500" />
              <div>
                <strong>Warning:</strong> This vehicle is currently in {vehicleCondition} condition.
                <br />
                <span className="text-sm">Please ensure the vehicle is safe for operation before assigning a driver.</span>
              </div>
            </div>
          )}

          {/* Driver Search */}
          <div className="sap-driver-search">
            <SAPInputField
              label="Search Drivers"
              type="search"
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              placeholder="Search by name or personal number..."
              icon={<Search size={16} />}
            />
          </div>

          {/* Driver Selection */}
          <div className="sap-driver-list">
            <h4 className="sap-section-title">Available Drivers ({filteredDrivers.length})</h4>
            <div className="sap-driver-grid">
              {filteredDrivers.map((driver) => (
                <div
                  key={driver.id}
                  className={`sap-driver-card ${selectedDriverId === driver.id ? 'selected' : ''}`}
                  onClick={() => setSelectedDriverId(driver.id)}
                >
                  <div className="sap-driver-info">
                    <h5>{driver.name}</h5>
                    <p className="text-sm text-gray-600">{driver.personal_number}</p>
                    {driver.license_number && (
                      <p className="text-xs text-gray-500">License: {driver.license_number}</p>
                    )}
                  </div>
                  <div className="sap-driver-status">
                    <span className={`sap-status-badge ${driver.status === 'active' ? 'success' : 'warning'}`}>
                      {driver.status}
                    </span>
                  </div>
                </div>
              ))}
            </div>
          </div>

          {/* Assignment Details */}
          {selectedDriver && (
            <div className="sap-assignment-details">
              <h4 className="sap-section-title">Assignment Details</h4>
              <div className="sap-form-row">
                <SAPInputField
                  label="Start Date"
                  type="date"
                  value={assignmentData.start_date}
                  onChange={(e) => setAssignmentData(prev => ({ ...prev, start_date: e.target.value }))}
                  required
                />
                <SAPInputField
                  label="Expected End Date"
                  type="date"
                  value={assignmentData.expected_end_date}
                  onChange={(e) => setAssignmentData(prev => ({ ...prev, expected_end_date: e.target.value }))}
                />
              </div>
              
              <div className="sap-form-row">
                <SAPInputField
                  label="Purpose"
                  value={assignmentData.purpose}
                  onChange={(e) => setAssignmentData(prev => ({ ...prev, purpose: e.target.value }))}
                  placeholder="Assignment purpose..."
                />
                <SAPSelectField
                  label="Priority"
                  value={assignmentData.priority}
                  onChange={(e) => setAssignmentData(prev => ({ ...prev, priority: e.target.value }))}
                  options={[
                    { value: 'low', label: 'Low' },
                    { value: 'normal', label: 'Normal' },
                    { value: 'high', label: 'High' },
                    { value: 'urgent', label: 'Urgent' }
                  ]}
                />
              </div>

              <SAPInputField
                label="Notes"
                value={assignmentData.notes}
                onChange={(e) => setAssignmentData(prev => ({ ...prev, notes: e.target.value }))}
                placeholder="Additional notes..."
              />
            </div>
          )}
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
            onClick={handleAssign}
            className={`sap-btn ${isVehicleUnusable ? 'sap-btn-warning' : 'sap-btn-primary'}`}
            disabled={isLoading || !selectedDriverId}
          >
            {isLoading ? (
              <>
                <div className="sap-spinner" />
                Assigning...
              </>
            ) : (
              <>
                <User size={16} />
                {isVehicleUnusable ? 'Assign Anyway' : 'Assign Driver'}
              </>
            )}
          </button>
        </div>
      </div>
    </div>
  );
}

export default SAPAssignDriverModal;