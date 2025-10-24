import React, { useState, useEffect, useMemo } from 'react';
import { User, X, Search, AlertTriangle, ChevronDown } from 'lucide-react';
import { SAPInputField, SAPSelectField, SAPLoading } from '@/components/sap';

interface Driver {
  id: number;
  name: string;
  personal_number: string;
  license_number?: string;
  status: string;
  department?: string;
  phone?: string;
}

interface SAPAssignDriverModalV2Props {
  isOpen: boolean;
  onClose: () => void;
  onAssign: (driverId: number, assignmentData: any) => void;
  vehicleId: number;
  vehicleRegistration: string;
  vehicleCondition: string;
  isLoading?: boolean;
}

export function SAPAssignDriverModalV2({
  isOpen,
  onClose,
  onAssign,
  vehicleId,
  vehicleRegistration,
  vehicleCondition,
  isLoading = false
}: SAPAssignDriverModalV2Props) {
  const [selectedDriverId, setSelectedDriverId] = useState<number | null>(null);
  const [searchTerm, setSearchTerm] = useState('');
  const [drivers, setDrivers] = useState<Driver[]>([]);
  const [isLoadingDrivers, setIsLoadingDrivers] = useState(false);
  const [showDropdown, setShowDropdown] = useState(false);
  const [assignmentData, setAssignmentData] = useState({
    start_date: new Date().toISOString().split('T')[0],
    expected_end_date: '',
    purpose: '',
    priority: 'normal',
    notes: ''
  });

  // Check if vehicle is in unusable condition
  const isVehicleUnusable = ['UNSERVICEABLE', 'MAINTENANCE', 'MARKED FOR DISPOSAL'].includes(vehicleCondition);

  // Debounced search for drivers
  useEffect(() => {
    if (!isOpen) return;
    
    const timeoutId = setTimeout(() => {
      if (searchTerm.length >= 2) {
        searchDrivers(searchTerm);
      } else {
        setDrivers([]);
      }
    }, 300);

    return () => clearTimeout(timeoutId);
  }, [searchTerm, isOpen]);

  const searchDrivers = async (query: string) => {
    setIsLoadingDrivers(true);
    try {
      const response = await fetch(`/api/drivers/search?q=${encodeURIComponent(query)}&limit=20`);
      const data = await response.json();
      setDrivers(data.drivers || []);
      setShowDropdown(true);
    } catch (error) {
      console.error('Failed to search drivers:', error);
      setDrivers([]);
    } finally {
      setIsLoadingDrivers(false);
    }
  };

  const selectedDriver = drivers.find(d => d.id === selectedDriverId);

  const handleDriverSelect = (driver: Driver) => {
    setSelectedDriverId(driver.id);
    setSearchTerm(driver.name);
    setShowDropdown(false);
  };

  const handleAssign = () => {
    if (!selectedDriverId) return;
    
    onAssign(selectedDriverId, {
      ...assignmentData,
      vehicle_id: vehicleId
    });
  };

  const handleSearchFocus = () => {
    if (drivers.length > 0) {
      setShowDropdown(true);
    }
  };

  const handleSearchChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const value = e.target.value;
    setSearchTerm(value);
    if (value.length < 2) {
      setSelectedDriverId(null);
      setShowDropdown(false);
    }
  };

  if (!isOpen) return null;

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

          {/* Driver Search with Autocomplete */}
          <div className="sap-driver-search">
            <div className="sap-autocomplete-container">
              <SAPInputField
                label="Search & Select Driver"
                type="text"
                value={searchTerm}
                onChange={handleSearchChange}
                onFocus={handleSearchFocus}
                placeholder="Type at least 2 characters to search drivers..."
                icon={<Search size={16} />}
                required
              />
              
              {/* Loading indicator */}
              {isLoadingDrivers && (
                <div className="sap-autocomplete-loading">
                  <SAPLoading size="sm" variant="spinner" />
                </div>
              )}

              {/* Dropdown Results */}
              {showDropdown && drivers.length > 0 && (
                <div className="sap-autocomplete-dropdown">
                  <div className="sap-autocomplete-header">
                    <span className="text-sm text-gray-600">
                      {drivers.length} driver{drivers.length !== 1 ? 's' : ''} found
                    </span>
                  </div>
                  <div className="sap-autocomplete-list">
                    {drivers.map((driver) => (
                      <div
                        key={driver.id}
                        className={`sap-autocomplete-item ${selectedDriverId === driver.id ? 'selected' : ''}`}
                        onClick={() => handleDriverSelect(driver)}
                      >
                        <div className="sap-autocomplete-item-main">
                          <div className="sap-autocomplete-item-name">{driver.name}</div>
                          <div className="sap-autocomplete-item-details">
                            <span className="sap-autocomplete-item-number">{driver.personal_number}</span>
                            {driver.department && (
                              <span className="sap-autocomplete-item-dept">{driver.department}</span>
                            )}
                          </div>
                          {driver.license_number && (
                            <div className="sap-autocomplete-item-license">
                              License: {driver.license_number}
                            </div>
                          )}
                        </div>
                        <div className="sap-autocomplete-item-status">
                          <span className={`sap-status-badge ${driver.status === 'active' ? 'success' : 'warning'}`}>
                            {driver.status}
                          </span>
                        </div>
                      </div>
                    ))}
                  </div>
                  {drivers.length === 20 && (
                    <div className="sap-autocomplete-footer">
                      <span className="text-xs text-gray-500">
                        Showing first 20 results. Refine your search for more specific results.
                      </span>
                    </div>
                  )}
                </div>
              )}

              {/* No results message */}
              {showDropdown && drivers.length === 0 && searchTerm.length >= 2 && !isLoadingDrivers && (
                <div className="sap-autocomplete-dropdown">
                  <div className="sap-autocomplete-empty">
                    <span className="text-sm text-gray-500">
                      No drivers found matching "{searchTerm}"
                    </span>
                  </div>
                </div>
              )}
            </div>


          </div>

          {/* Selected Driver Summary */}
          {selectedDriver && (
            <div className="sap-selected-driver">
              <h4 className="sap-section-title">Selected Driver</h4>
              <div className="sap-driver-summary">
                <div className="sap-driver-summary-info">
                  <h5>{selectedDriver.name}</h5>
                  <p className="text-sm text-gray-600">{selectedDriver.personal_number}</p>
                  {selectedDriver.department && (
                    <p className="text-xs text-gray-500">Department: {selectedDriver.department}</p>
                  )}
                  {selectedDriver.license_number && (
                    <p className="text-xs text-gray-500">License: {selectedDriver.license_number}</p>
                  )}
                </div>
                <div className="sap-driver-summary-status">
                  <span className={`sap-status-badge ${selectedDriver.status === 'active' ? 'success' : 'warning'}`}>
                    {selectedDriver.status}
                  </span>
                </div>
              </div>
            </div>
          )}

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
                <SAPLoading size="sm" variant="spinner" />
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

export default SAPAssignDriverModalV2;