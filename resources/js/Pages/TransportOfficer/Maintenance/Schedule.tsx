import React, { useState, useEffect } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPSelect,
  SAPInput,
  SAPTextarea
} from '@/components/sap';
import PartsManagementModal from '@/components/maintenance/PartsManagementModal';
import { requiresParts, getSuggestedParts } from '@/utils/maintenanceUtils';
import {
  AlertTriangle,
  CheckCircle
} from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  current_mileage: number;
  asset_condition: string;
  urgent_maintenance_count: number;
  next_maintenance?: {
    maintenance_type: string;
    next_due_date: string;
    next_due_mileage: number;
  };
}

interface User {
  id: number;
  name: string;
  email: string;
}

interface ServiceProvider {
  name: string;
  contact_person?: string;
  contact_phone?: string;
  location?: string;
}

interface ScheduleMaintenanceProps extends PageProps {
  vehicles: Vehicle[];
  selectedVehicle?: Vehicle;
  users: User[];
  serviceProviders: ServiceProvider[];
  maintenanceTypes: Record<string, string>;
  priorities: Record<string, string>;
}

export default function ScheduleMaintenance({
  vehicles,
  selectedVehicle,
  users,
  serviceProviders,
  maintenanceTypes,
  priorities
}: ScheduleMaintenanceProps) {
  const [filteredVehicles, setFilteredVehicles] = useState<Vehicle[]>(vehicles);
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedProvider, setSelectedProvider] = useState<ServiceProvider | null>(null);
  const [showProviderDropdown, setShowProviderDropdown] = useState(false);
  const [showPartsModal, setShowPartsModal] = useState(false);
  const [createdMaintenanceId, setCreatedMaintenanceId] = useState<number | null>(null);

  const { data, setData, post, processing, errors, reset } = useForm({
    vehicle_id: selectedVehicle?.id || '',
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

  // Filter vehicles based on search
  useEffect(() => {
    if (searchTerm) {
      const filtered = vehicles.filter(vehicle =>
        vehicle.registration_number.toLowerCase().includes(searchTerm.toLowerCase()) ||
        vehicle.make_model.toLowerCase().includes(searchTerm.toLowerCase())
      );
      setFilteredVehicles(filtered);
    } else {
      setFilteredVehicles(vehicles);
    }
  }, [searchTerm, vehicles]);

  // Auto-populate title when maintenance type changes
  useEffect(() => {
    if (data.maintenance_type && data.vehicle_id) {
      const vehicle = vehicles.find(v => v.id.toString() === data.vehicle_id.toString());
      if (vehicle) {
        const typeLabel = maintenanceTypes[data.maintenance_type];
        setData('title', `${typeLabel} - ${vehicle.registration_number}`);
      }
    }
  }, [data.maintenance_type, data.vehicle_id]);

  // Handle service provider selection
  const handleProviderSelect = (provider: ServiceProvider) => {
    setSelectedProvider(provider);
    setData(prev => ({
      ...prev,
      service_provider: provider.name,
      contact_person: provider.contact_person || '',
      contact_phone: provider.contact_phone || '',
      location: provider.location || '',
    }));
    
    // Hide dropdown after selection
    setShowProviderDropdown(false);
  };

  const handleVehicleSelect = (vehicle: Vehicle) => {
    setData('vehicle_id', vehicle.id.toString());
    
    // Auto-suggest maintenance type based on vehicle's next maintenance
    if (vehicle.next_maintenance) {
      setData('maintenance_type', vehicle.next_maintenance.maintenance_type);
    }
    
    // Clear search term to hide results
    setSearchTerm('');
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/transport/maintenance', {
      onSuccess: (page) => {
        // Extract maintenance ID from the response or redirect URL
        let maintenanceId: number | null = null;
        
        // Try to get ID from page props first (if returned by controller)
        if (page.props && page.props.maintenance && page.props.maintenance.id) {
          maintenanceId = page.props.maintenance.id;
        } else {
          // Fallback: extract from URL
          const url = page.url || window.location.href;
          const matches = url.match(/\/maintenance\/(\d+)/);
          maintenanceId = matches ? parseInt(matches[1]) : null;
        }
        
        // Check if this maintenance type requires parts
        if (maintenanceId && requiresParts(data.maintenance_type)) {
          setCreatedMaintenanceId(maintenanceId);
          setShowPartsModal(true);
        } else {
          // If no parts needed, redirect immediately with success message
          reset();
          router.visit('/transport/maintenance', {
            onSuccess: () => {
              // Could add a success toast here
              console.log('Maintenance scheduled successfully');
            }
          });
        }
      },
      onError: (errors) => {
        // Handle validation errors
        console.error('Validation errors:', errors);
      }
    });
  };

  const handlePartsModalClose = () => {
    setShowPartsModal(false);
    setCreatedMaintenanceId(null);
    reset();
    router.visit('/transport/maintenance');
  };

  const handlePartsAdded = async (parts: any[]) => {
    if (!createdMaintenanceId || parts.length === 0) {
      handlePartsModalClose();
      return;
    }

    try {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
      if (!csrfToken) {
        throw new Error('CSRF token not found');
      }

      const response = await fetch(`/transport/maintenance/${createdMaintenanceId}/parts`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json',
        },
        body: JSON.stringify({ parts }),
      });

      const data = await response.json();

      if (response.ok) {
        // Parts saved successfully, close modal and redirect
        console.log(`Successfully saved ${data.parts_count} parts`);
        handlePartsModalClose();
      } else {
        throw new Error(data.message || 'Failed to save parts');
      }
    } catch (error) {
      console.error('Error saving parts:', error);
      // Re-throw error so modal can handle it
      throw error;
    }
  };

  const getVehicleUrgencyBadge = (vehicle: Vehicle) => {
    if (vehicle.urgent_maintenance_count > 0) {
      return (
        <SAPBadge variant="error" size="sm">
          <AlertTriangle size={12} />
          {vehicle.urgent_maintenance_count} urgent
        </SAPBadge>
      );
    }
    return (
      <SAPBadge variant="success" size="sm">
        <CheckCircle size={12} />
        Up to date
      </SAPBadge>
    );
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-KE', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  };

  return (
    <DashboardLayout
      title="Schedule Maintenance"
      subtitle="Create new maintenance schedule for vehicles"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Maintenance', href: '/transport/maintenance' },
        { label: 'Schedule Maintenance' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={() => router.visit('/transport/maintenance')}
        >
          Back to Maintenance
        </SAPButton>
      }
    >
      <Head title="Schedule Maintenance - Transport" />

      <form onSubmit={handleSubmit}>
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)', position: 'relative' }}>
          
          {/* Left Column - Vehicle Selection & Basic Info */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            
            {/* Vehicle Selection */}
            <SAPCard
              title="Select Vehicle"
              subtitle="Choose the vehicle that requires maintenance"
            >
              <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                <SAPInput
                  label="Search Vehicles"
                  placeholder="Type registration number or model to search..."
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                />
              </div>

              {searchTerm && (
                <div style={{ 
                  maxHeight: '300px', 
                  overflowY: 'auto',
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  marginBottom: 'var(--sap-space-md)'
                }}>
                  {filteredVehicles.length > 0 ? (
                    filteredVehicles.map((vehicle) => (
                      <div
                        key={`vehicle-${vehicle.id}`}
                        onClick={() => handleVehicleSelect(vehicle)}
                        style={{
                          padding: 'var(--sap-space-md)',
                          borderBottom: '1px solid var(--sap-border-color)',
                          cursor: 'pointer',
                          backgroundColor: data.vehicle_id.toString() === vehicle.id.toString() 
                            ? 'var(--sap-background-2)' 
                            : 'transparent',
                          transition: 'background-color 0.2s ease',
                        }}
                        onMouseEnter={(e) => {
                          if (data.vehicle_id.toString() !== vehicle.id.toString()) {
                            e.currentTarget.style.backgroundColor = 'var(--sap-background-1)';
                          }
                        }}
                        onMouseLeave={(e) => {
                          if (data.vehicle_id.toString() !== vehicle.id.toString()) {
                            e.currentTarget.style.backgroundColor = 'transparent';
                          }
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 'var(--sap-space-xs)' }}>
                          <div>
                            <div style={{ fontWeight: 'var(--auth-font-semibold)', fontSize: 'var(--sap-font-body)' }}>
                              {vehicle.registration_number}
                            </div>
                            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                              {vehicle.make_model}
                            </div>
                          </div>
                          {getVehicleUrgencyBadge(vehicle)}
                        </div>
                        
                        <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                          <span>Mileage: {vehicle.current_mileage?.toLocaleString() || 'Unknown'} km</span>
                          <span>Condition: {vehicle.asset_condition}</span>
                        </div>

                        {vehicle.next_maintenance && (
                          <div style={{ 
                            marginTop: 'var(--sap-space-xs)', 
                            padding: 'var(--sap-space-xs)',
                            backgroundColor: 'var(--sap-background-1)',
                            borderRadius: 'var(--sap-border-radius)',
                            fontSize: 'var(--sap-font-caption)'
                          }}>
                            <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                              Next: {maintenanceTypes[vehicle.next_maintenance.maintenance_type]}
                            </div>
                            <div style={{ color: 'var(--auth-gray-600)' }}>
                              Due: {formatDate(vehicle.next_maintenance.next_due_date)} or {vehicle.next_maintenance.next_due_mileage?.toLocaleString()} km
                            </div>
                          </div>
                        )}
                      </div>
                    ))
                  ) : (
                    <div style={{ padding: 'var(--sap-space-md)', textAlign: 'center', color: 'var(--auth-gray-500)' }}>
                      No vehicles found matching "{searchTerm}"
                    </div>
                  )}
                </div>
              )}

              {data.vehicle_id && (
                <div style={{ 
                  padding: 'var(--sap-space-md)',
                  backgroundColor: 'var(--sap-background-1)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-border-color)'
                }}>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
                    Selected Vehicle
                  </div>
                  {(() => {
                    const selectedVehicle = vehicles.find(v => v.id.toString() === data.vehicle_id.toString());
                    return selectedVehicle ? (
                      <div>
                        <div style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)' }}>
                          {selectedVehicle.registration_number} - {selectedVehicle.make_model}
                        </div>
                        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                          Current Mileage: {selectedVehicle.current_mileage?.toLocaleString() || 'Unknown'} km
                        </div>
                      </div>
                    ) : null;
                  })()}
                </div>
              )}

              {errors.vehicle_id && (
                <SAPAlert variant="error" className="mt-2">
                  {errors.vehicle_id}
                </SAPAlert>
              )}
            </SAPCard>

            {/* Maintenance Details */}
            <SAPCard
              title="Maintenance Details"
              subtitle="Specify the type and details of maintenance required"
            >
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <div style={{ position: 'relative', zIndex: 60 }}>
                  <SAPSelect
                    label="Maintenance Type"
                    value={data.maintenance_type}
                    onChange={(value) => setData('maintenance_type', value)}
                    options={[
                      { value: '', label: 'Select maintenance type' },
                      ...Object.entries(maintenanceTypes).map(([key, label]) => ({ value: key, label }))
                    ]}
                    error={errors.maintenance_type}
                    dropDirection="up"
                    required
                  />
                </div>

                <SAPInput
                  label="Title"
                  value={data.title}
                  onChange={(e) => setData('title', e.target.value)}
                  placeholder="Brief description of the maintenance"
                  error={errors.title}
                  required
                />

                <SAPTextarea
                  label="Description"
                  value={data.description}
                  onChange={(e) => setData('description', e.target.value)}
                  placeholder="Detailed description of work to be performed..."
                  rows={4}
                  error={errors.description}
                />

                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPInput
                    label="Scheduled Date"
                    type="date"
                    value={data.scheduled_date}
                    onChange={(e) => setData('scheduled_date', e.target.value)}
                    error={errors.scheduled_date}
                    required
                  />

                  <div style={{ position: 'relative', zIndex: 80 }}>
                    <SAPSelect
                      label="Priority"
                      value={data.priority}
                      onChange={(value) => setData('priority', value)}
                      options={Object.entries(priorities).map(([key, label]) => ({ value: key, label }))}
                      error={errors.priority}
                      dropDirection="up"
                      required
                    />
                  </div>
                </div>
              </div>
            </SAPCard>
          </div>

          {/* Right Column - Service Provider & Cost */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            
            {/* Service Provider */}
            <SAPCard
              title="Service Provider"
              subtitle="Select or add service provider information"
            >
              <div style={{ marginBottom: 'var(--sap-space-md)', position: 'relative' }}>
                <SAPInput
                  label="Search Service Providers"
                  placeholder="Type provider name to search existing providers..."
                  value={data.service_provider}
                  onChange={(e) => {
                    setData('service_provider', e.target.value);
                    // Clear other fields when typing new provider
                    if (e.target.value !== selectedProvider?.name) {
                      setSelectedProvider(null);
                    }
                    // Show dropdown when typing
                    setShowProviderDropdown(true);
                  }}
                />
                
                {data.service_provider && serviceProviders.length > 0 && showProviderDropdown && (
                  <div style={{ 
                    position: 'absolute',
                    top: '100%',
                    left: 0,
                    right: 0,
                    marginTop: 'var(--sap-space-xs)',
                    maxHeight: '150px',
                    overflowY: 'auto',
                    border: '1px solid var(--sap-border-color)',
                    borderRadius: 'var(--sap-border-radius)',
                    backgroundColor: 'white',
                    zIndex: 70,
                    boxShadow: '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)'
                  }}>
                    {serviceProviders
                      .filter(provider => 
                        provider.name.toLowerCase().includes(data.service_provider.toLowerCase())
                      )
                      .map((provider, index) => (
                        <button
                          key={`provider-${index}`}
                          type="button"
                          onClick={() => handleProviderSelect(provider)}
                          style={{
                            width: '100%',
                            padding: 'var(--sap-space-sm)',
                            border: 'none',
                            borderBottom: '1px solid var(--sap-border-color)',
                            backgroundColor: selectedProvider?.name === provider.name 
                              ? 'var(--sap-background-2)' 
                              : 'transparent',
                            cursor: 'pointer',
                            textAlign: 'left',
                            transition: 'background-color 0.2s ease',
                          }}
                          onMouseEnter={(e) => {
                            if (selectedProvider?.name !== provider.name) {
                              e.currentTarget.style.backgroundColor = 'var(--sap-background-1)';
                            }
                          }}
                          onMouseLeave={(e) => {
                            if (selectedProvider?.name !== provider.name) {
                              e.currentTarget.style.backgroundColor = 'transparent';
                            }
                          }}
                        >
                          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                            {provider.name}
                          </div>
                          {provider.contact_person && (
                            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                              {provider.contact_person} • {provider.contact_phone}
                            </div>
                          )}
                        </button>
                      ))}
                  </div>
                )}
              </div>

              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <SAPInput
                  label="Service Provider Name"
                  value={data.service_provider}
                  onChange={(e) => setData('service_provider', e.target.value)}
                  placeholder="Enter service provider name"
                  error={errors.service_provider}
                />

                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPInput
                    label="Contact Person"
                    value={data.contact_person}
                    onChange={(e) => setData('contact_person', e.target.value)}
                    placeholder="Contact person name"
                    error={errors.contact_person}
                  />

                  <SAPInput
                    label="Contact Phone"
                    value={data.contact_phone}
                    onChange={(e) => setData('contact_phone', e.target.value)}
                    placeholder="Phone number"
                    error={errors.contact_phone}
                  />
                </div>

                <SAPInput
                  label="Location"
                  value={data.location}
                  onChange={(e) => setData('location', e.target.value)}
                  placeholder="Service location or address"
                  error={errors.location}
                />
              </div>
            </SAPCard>

            {/* Cost & Assignment */}
            <SAPCard
              title="Cost & Assignment"
              subtitle="Estimated costs and task assignment"
            >
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPInput
                    label="Estimated Cost (KES)"
                    type="number"
                    min="0"
                    step="0.01"
                    value={data.estimated_cost}
                    onChange={(e) => setData('estimated_cost', e.target.value)}
                    placeholder="0.00"
                    error={errors.estimated_cost}
                  />

                  <SAPInput
                    label="Estimated Duration (hours)"
                    type="number"
                    min="0"
                    step="0.5"
                    value={data.estimated_duration}
                    onChange={(e) => setData('estimated_duration', e.target.value)}
                    placeholder="0.0"
                    error={errors.estimated_duration}
                  />
                </div>

                <div style={{ position: 'relative', zIndex: 40 }}>
                  <SAPSelect
                    label="Assign To"
                    value={data.assigned_to}
                    onChange={(value) => setData('assigned_to', value)}
                    options={[
                      { value: '', label: 'Assign later' },
                      ...users.map(user => ({ value: user.id.toString(), label: user.name }))
                    ]}
                    error={errors.assigned_to}
                    dropDirection="up"
                  />
                </div>
              </div>
            </SAPCard>

            {/* Action Buttons */}
            <div style={{ display: 'flex', gap: 'var(--sap-space-md)' }}>
              <SAPButton
                type="submit"
                variant="primary"
                loading={processing}
                disabled={!data.vehicle_id || !data.maintenance_type || !data.title || !data.scheduled_date}
                style={{ flex: 1 }}
              >
                Schedule Maintenance
              </SAPButton>

              <SAPButton
                type="button"
                variant="secondary"
                onClick={() => router.visit('/transport/maintenance')}
                disabled={processing}
              >
                Cancel
              </SAPButton>
            </div>
          </div>
        </div>
      </form>

      {/* Parts Management Modal */}
      {createdMaintenanceId && (
        <PartsManagementModal
          isOpen={showPartsModal}
          onClose={handlePartsModalClose}
          onSave={handlePartsAdded}
          maintenanceType={data.maintenance_type}
          maintenanceTitle={data.title}
          suggestedParts={getSuggestedParts(data.maintenance_type)}
        />
      )}
    </DashboardLayout>
  );
}