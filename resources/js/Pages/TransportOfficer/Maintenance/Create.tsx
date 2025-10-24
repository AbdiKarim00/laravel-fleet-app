import React, { useState, useMemo } from 'react';
import { Head, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPAlert
} from '@/components/sap';
import {
  Calendar,
  Save,
  X
} from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  current_mileage: number;
}

interface User {
  id: number;
  name: string;
}

interface CreateMaintenanceProps extends PageProps {
  vehicles: Vehicle[];
  users: User[];
  maintenanceTypes: Record<string, string>;
  priorities: Record<string, string>;
}

export default function CreateMaintenance({
  vehicles,
  users,
  maintenanceTypes,
  priorities
}: CreateMaintenanceProps) {
  const { data, setData, post, processing, errors, reset } = useForm({
    vehicle_id: '',
    maintenance_type: '',
    title: '',
    description: '',
    scheduled_date: '',
    priority: 'medium',
    estimated_cost: '',
    estimated_duration: '',
    service_provider: '',
    location: '',
    contact_person: '',
    contact_phone: '',
    assigned_to: '',
  });

  const [selectedVehicle, setSelectedVehicle] = useState<Vehicle | null>(null);
  const [vehicleSearchTerm, setVehicleSearchTerm] = useState('');
  const [showVehicleDropdown, setShowVehicleDropdown] = useState(false);

  // Filter vehicles based on search term
  const filteredVehicles = useMemo(() => {
    if (!vehicleSearchTerm) return vehicles.slice(0, 10); // Show first 10 if no search
    
    return vehicles.filter(vehicle => 
      vehicle.registration_number.toLowerCase().includes(vehicleSearchTerm.toLowerCase()) ||
      vehicle.make_model.toLowerCase().includes(vehicleSearchTerm.toLowerCase())
    ).slice(0, 10); // Limit to 10 results
  }, [vehicles, vehicleSearchTerm]);

  const handleVehicleSelect = (vehicle: Vehicle) => {
    setSelectedVehicle(vehicle);
    setData('vehicle_id', vehicle.id.toString());
    setVehicleSearchTerm(`${vehicle.registration_number} - ${vehicle.make_model}`);
    setShowVehicleDropdown(false);
  };

  const handleVehicleSearchChange = (value: string) => {
    setVehicleSearchTerm(value);
    setShowVehicleDropdown(true);
    
    // Clear selection if search is cleared
    if (!value) {
      setSelectedVehicle(null);
      setData('vehicle_id', '');
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post(route('transport.maintenance.store'));
  };

  const handleCancel = () => {
    reset();
    window.history.back();
  };

  return (
    <DashboardLayout
      title="Schedule Maintenance"
      subtitle="Create a new maintenance record for a vehicle"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Maintenance', href: '/transport/maintenance' },
        { label: 'Schedule Maintenance' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Schedule Maintenance - Transport" />

      <SAPCard
        title="Maintenance Details"
        subtitle="Fill in the maintenance information below"
      >
        <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          
          {/* Vehicle Selection */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div style={{ position: 'relative' }}>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Vehicle * <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  (Search by registration or make/model)
                </span>
              </label>
              <input
                type="text"
                value={vehicleSearchTerm}
                onChange={(e) => handleVehicleSearchChange(e.target.value)}
                onFocus={() => setShowVehicleDropdown(true)}
                placeholder="Type to search vehicles..."
                required={!selectedVehicle}
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.vehicle_id ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              
              {/* Vehicle Dropdown */}
              {showVehicleDropdown && vehicleSearchTerm && (
                <div style={{
                  position: 'absolute',
                  top: '100%',
                  left: 0,
                  right: 0,
                  backgroundColor: 'white',
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  boxShadow: '0 4px 12px rgba(0,0,0,0.1)',
                  zIndex: 1000,
                  maxHeight: '200px',
                  overflowY: 'auto'
                }}>
                  {filteredVehicles.length > 0 ? (
                    filteredVehicles.map((vehicle) => (
                      <div
                        key={vehicle.id}
                        onClick={() => handleVehicleSelect(vehicle)}
                        style={{
                          padding: 'var(--sap-space-sm)',
                          cursor: 'pointer',
                          borderBottom: '1px solid var(--sap-border-color)',
                          transition: 'background-color 0.2s ease'
                        }}
                        onMouseEnter={(e) => {
                          e.currentTarget.style.backgroundColor = 'var(--sap-background-2)';
                        }}
                        onMouseLeave={(e) => {
                          e.currentTarget.style.backgroundColor = 'white';
                        }}
                      >
                        <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                          {vehicle.registration_number}
                        </div>
                        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                          {vehicle.make_model} • {vehicle.current_mileage?.toLocaleString() || 'No mileage'} km
                        </div>
                      </div>
                    ))
                  ) : (
                    <div style={{ 
                      padding: 'var(--sap-space-sm)', 
                      color: 'var(--auth-gray-600)',
                      fontStyle: 'italic'
                    }}>
                      No vehicles found matching "{vehicleSearchTerm}"
                    </div>
                  )}
                </div>
              )}
              
              {errors.vehicle_id && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.vehicle_id}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Maintenance Type *
              </label>
              <select
                value={data.maintenance_type}
                onChange={(e) => setData('maintenance_type', e.target.value)}
                required
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.maintenance_type ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              >
                <option value="">Select maintenance type</option>
                {Object.entries(maintenanceTypes).map(([key, label]) => (
                  <option key={key} value={key}>
                    {label}
                  </option>
                ))}
              </select>
              {errors.maintenance_type && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.maintenance_type}
                </div>
              )}
            </div>
          </div>

          {/* Title and Description */}
          <div>
            <label style={{ 
              display: 'block', 
              marginBottom: 'var(--sap-space-sm)',
              fontSize: 'var(--sap-font-body)',
              fontWeight: 'var(--auth-font-semibold)',
              color: 'var(--auth-gray-900)'
            }}>
              Title *
            </label>
            <input
              type="text"
              value={data.title}
              onChange={(e) => setData('title', e.target.value)}
              required
              placeholder="Brief description of the maintenance work"
              style={{
                width: '100%',
                padding: 'var(--sap-space-sm)',
                border: `1px solid ${errors.title ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-body)',
              }}
            />
            {errors.title && (
              <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                {errors.title}
              </div>
            )}
          </div>

          <div>
            <label style={{ 
              display: 'block', 
              marginBottom: 'var(--sap-space-sm)',
              fontSize: 'var(--sap-font-body)',
              fontWeight: 'var(--auth-font-semibold)',
              color: 'var(--auth-gray-900)'
            }}>
              Description
            </label>
            <textarea
              value={data.description}
              onChange={(e) => setData('description', e.target.value)}
              rows={3}
              placeholder="Detailed description of the maintenance work required"
              style={{
                width: '100%',
                padding: 'var(--sap-space-sm)',
                border: `1px solid ${errors.description ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-body)',
                resize: 'vertical',
              }}
            />
            {errors.description && (
              <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                {errors.description}
              </div>
            )}
          </div>

          {/* Scheduling Details */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Scheduled Date *
              </label>
              <input
                type="date"
                value={data.scheduled_date}
                onChange={(e) => setData('scheduled_date', e.target.value)}
                required
                min={new Date().toISOString().split('T')[0]}
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.scheduled_date ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.scheduled_date && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.scheduled_date}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Priority *
              </label>
              <select
                value={data.priority}
                onChange={(e) => setData('priority', e.target.value)}
                required
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.priority ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              >
                {Object.entries(priorities).map(([key, label]) => (
                  <option key={key} value={key}>
                    {label}
                  </option>
                ))}
              </select>
              {errors.priority && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.priority}
                </div>
              )}
            </div>
          </div>

          {/* Cost and Duration */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Estimated Cost (KES)
              </label>
              <input
                type="number"
                value={data.estimated_cost}
                onChange={(e) => setData('estimated_cost', e.target.value)}
                min="0"
                step="0.01"
                placeholder="0.00"
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.estimated_cost ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.estimated_cost && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.estimated_cost}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Estimated Duration (hours)
              </label>
              <input
                type="number"
                value={data.estimated_duration}
                onChange={(e) => setData('estimated_duration', e.target.value)}
                min="0"
                step="0.5"
                placeholder="0.0"
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.estimated_duration ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.estimated_duration && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.estimated_duration}
                </div>
              )}
            </div>
          </div>

          {/* Service Provider Details */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Service Provider
              </label>
              <input
                type="text"
                value={data.service_provider}
                onChange={(e) => setData('service_provider', e.target.value)}
                placeholder="Name of service provider or garage"
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.service_provider ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.service_provider && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.service_provider}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Location
              </label>
              <input
                type="text"
                value={data.location}
                onChange={(e) => setData('location', e.target.value)}
                placeholder="Service location or bay"
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.location ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.location && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.location}
                </div>
              )}
            </div>
          </div>

          {/* Contact Details */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Contact Person
              </label>
              <input
                type="text"
                value={data.contact_person}
                onChange={(e) => setData('contact_person', e.target.value)}
                placeholder="Contact person name"
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.contact_person ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.contact_person && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.contact_person}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Contact Phone
              </label>
              <input
                type="tel"
                value={data.contact_phone}
                onChange={(e) => setData('contact_phone', e.target.value)}
                placeholder="+254 700 000 000"
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.contact_phone ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.contact_phone && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.contact_phone}
                </div>
              )}
            </div>
          </div>

          {/* Assignment */}
          <div>
            <label style={{ 
              display: 'block', 
              marginBottom: 'var(--sap-space-sm)',
              fontSize: 'var(--sap-font-body)',
              fontWeight: 'var(--auth-font-semibold)',
              color: 'var(--auth-gray-900)'
            }}>
              Assign To
            </label>
            <select
              value={data.assigned_to}
              onChange={(e) => setData('assigned_to', e.target.value)}
              style={{
                width: '100%',
                padding: 'var(--sap-space-sm)',
                border: `1px solid ${errors.assigned_to ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-body)',
              }}
            >
              <option value="">Assign later</option>
              {users.map((user) => (
                <option key={user.id} value={user.id}>
                  {user.name}
                </option>
              ))}
            </select>
            {errors.assigned_to && (
              <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                {errors.assigned_to}
              </div>
            )}
          </div>

          {/* Vehicle Information Display */}
          {selectedVehicle && (
            <SAPAlert
              variant="info"
              title="Vehicle Information"
            >
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
                <div>
                  <strong>Registration:</strong> {selectedVehicle.registration_number}
                </div>
                <div>
                  <strong>Make/Model:</strong> {selectedVehicle.make_model}
                </div>
                <div>
                  <strong>Current Mileage:</strong> {selectedVehicle.current_mileage?.toLocaleString() || 'Not recorded'} km
                </div>
              </div>
            </SAPAlert>
          )}

          {/* Form Actions */}
          <div style={{ 
            display: 'flex', 
            gap: 'var(--sap-space-md)', 
            justifyContent: 'flex-end',
            paddingTop: 'var(--sap-space-lg)',
            borderTop: '1px solid var(--sap-border-color)'
          }}>
            <SAPButton
              type="button"
              variant="secondary"
              onClick={handleCancel}
              disabled={processing}
              icon={<X size={16} />}
            >
              Cancel
            </SAPButton>
            <SAPButton
              type="submit"
              variant="primary"
              disabled={processing}
              icon={<Save size={16} />}
            >
              {processing ? 'Scheduling...' : 'Schedule Maintenance'}
            </SAPButton>
          </div>
        </form>
      </SAPCard>
    </DashboardLayout>
  );
}