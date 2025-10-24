import React from 'react';
import { AssignmentFilters as IAssignmentFilters, ASSIGNMENT_STATUSES, ASSIGNMENT_PRIORITIES } from '@/types/assignment';
import { SAPSelectField } from '@/components/sap';
import SAPInput from '@/components/sap/SAPInput';
import SAPDatePicker from '@/components/sap/SAPDatePicker';
import SAPButton from '@/components/sap/SAPButton';
import SAPCard from '@/components/sap/SAPCard';
import { Search, Filter, X } from 'lucide-react';

interface AssignmentFiltersProps {
  filters: IAssignmentFilters;
  onFiltersChange: (filters: IAssignmentFilters) => void;
  onClearFilters: () => void;
  availableDrivers?: Array<{ id: number; name: string; personal_number: string }>;
  availableVehicles?: Array<{ id: number; registration_number: string; make_model: string }>;
  loading?: boolean;
}

export function AssignmentFilters({
  filters,
  onFiltersChange,
  onClearFilters,
  availableDrivers = [],
  availableVehicles = [],
  loading = false
}: AssignmentFiltersProps) {
  const updateFilter = (key: keyof IAssignmentFilters, value: any) => {
    onFiltersChange({
      ...filters,
      [key]: value || undefined
    });
  };

  const hasActiveFilters = Object.values(filters).some(value => 
    value !== undefined && value !== null && value !== ''
  );

  const statusOptions = [
    { value: '', label: 'All Statuses' },
    ...Object.entries(ASSIGNMENT_STATUSES).map(([key, config]) => ({
      value: key,
      label: config.name
    }))
  ];

  const priorityOptions = [
    { value: '', label: 'All Priorities' },
    ...Object.entries(ASSIGNMENT_PRIORITIES).map(([key, config]) => ({
      value: key,
      label: config.name
    }))
  ];

  const driverOptions = [
    { value: '', label: 'All Drivers' },
    ...availableDrivers.map(driver => ({
      value: String(driver.id),
      label: `${driver.name} (${driver.personal_number})`
    }))
  ];

  const vehicleOptions = [
    { value: '', label: 'All Vehicles' },
    ...availableVehicles.map(vehicle => ({
      value: String(vehicle.id),
      label: `${vehicle.registration_number} - ${vehicle.make_model}`
    }))
  ];

  return (
    <SAPCard className="assignment-filters">
      <div className="assignment-filters-header">
        <div className="flex items-center gap-2">
          <Filter size={16} />
          <h3 className="text-lg font-medium">Filters</h3>
        </div>
        {hasActiveFilters && (
          <SAPButton
            variant="secondary"
            size="sm"
            onClick={onClearFilters}
            icon={<X size={14} />}
            disabled={loading}
          >
            Clear All
          </SAPButton>
        )}
      </div>

      <div className="assignment-filters-content">
        {/* Search Filters */}
        <div className="assignment-filters-row">
          <SAPInput
            label="General Search"
            placeholder="Search assignments..."
            value={filters.search || ''}
            onChange={(e) => updateFilter('search', e.target.value)}
            icon={<Search size={16} />}
            disabled={loading}
          />
        </div>

        <div className="assignment-filters-row">
          <SAPInput
            label="Driver Search"
            placeholder="Search by driver name..."
            value={filters.driver_search || ''}
            onChange={(e) => updateFilter('driver_search', e.target.value)}
            icon={<Search size={16} />}
            disabled={loading}
          />
          
          <SAPInput
            label="Vehicle Search"
            placeholder="Search by vehicle..."
            value={filters.vehicle_search || ''}
            onChange={(e) => updateFilter('vehicle_search', e.target.value)}
            icon={<Search size={16} />}
            disabled={loading}
          />
        </div>

        {/* Status and Priority Filters */}
        <div className="assignment-filters-row">
          <SAPSelectField
            label="Status"
            value={filters.status || ''}
            onChange={(e) => updateFilter('status', e.target.value)}
            options={statusOptions}
            disabled={loading}
          />
          
          <SAPSelectField
            label="Priority"
            value={filters.priority || ''}
            onChange={(e) => updateFilter('priority', e.target.value)}
            options={priorityOptions}
            disabled={loading}
          />
        </div>

        {/* Driver and Vehicle Filters */}
        <div className="assignment-filters-row">
          <SAPSelectField
            label="Specific Driver"
            value={filters.driver_id ? String(filters.driver_id) : ''}
            onChange={(e) => updateFilter('driver_id', e.target.value ? Number(e.target.value) : undefined)}
            options={driverOptions}
            disabled={loading}
          />
          
          <SAPSelectField
            label="Specific Vehicle"
            value={filters.vehicle_id ? String(filters.vehicle_id) : ''}
            onChange={(e) => updateFilter('vehicle_id', e.target.value ? Number(e.target.value) : undefined)}
            options={vehicleOptions}
            disabled={loading}
          />
        </div>

        {/* Date Range Filters */}
        <div className="assignment-filters-row">
          <SAPDatePicker
            label="Start Date From"
            value={filters.date_from || ''}
            onChange={(value) => updateFilter('date_from', value)}
            disabled={loading}
          />
          
          <SAPDatePicker
            label="Start Date To"
            value={filters.date_to || ''}
            onChange={(value) => updateFilter('date_to', value)}
            disabled={loading}
          />
        </div>
      </div>

      {/* Active Filters Summary */}
      {hasActiveFilters && (
        <div className="assignment-filters-summary">
          <div className="text-sm text-gray-600">
            Active filters: {Object.entries(filters).filter(([_, value]) => 
              value !== undefined && value !== null && value !== ''
            ).length}
          </div>
        </div>
      )}
    </SAPCard>
  );
}

export default AssignmentFilters;