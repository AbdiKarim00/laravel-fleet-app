import React, { useState, useMemo, useEffect } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPInput,
  SAPTextarea,
  SAPAlert
} from '@/components/sap';
import {
  ArrowLeft,
  Save,
  X,
  Car
} from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  current_mileage?: number;
}

interface MaintenanceRecord {
  id: number;
  title: string;
  description?: string;
  estimated_cost?: number;
  vehicle: Vehicle;
}

interface ServiceProvider {
  id: number;
  name: string;
  contact_person: string;
  phone: string;
  location: string;
}

interface CreateWorkOrderProps extends PageProps {
  provider: ServiceProvider;
  vehicles: Vehicle[];
  maintenanceRecords: MaintenanceRecord[];
  prefilledData?: {
    vehicle_id?: number;
    maintenance_id?: number;
    work_description?: string;
    estimated_cost?: number;
  };
}

export default function CreateWorkOrder({
  provider,
  vehicles,
  maintenanceRecords,
  prefilledData
}: CreateWorkOrderProps) {
  const { props } = usePage();
  const { data, setData, post, processing, errors, reset } = useForm({
    vehicle_id: prefilledData?.vehicle_id?.toString() || '',
    maintenance_id: prefilledData?.maintenance_id?.toString() || '',
    work_description: prefilledData?.work_description || '',
    expected_completion_date: '',
    estimated_cost: prefilledData?.estimated_cost?.toString() || '',
  });

  const [selectedVehicle, setSelectedVehicle] = useState<Vehicle | null>(
    prefilledData?.vehicle_id ? vehicles.find(v => v.id === prefilledData.vehicle_id) || null : null
  );
  const [vehicleSearchTerm, setVehicleSearchTerm] = useState(
    selectedVehicle ? `${selectedVehicle.registration_number} - ${selectedVehicle.make_model}` : ''
  );
  const [showVehicleDropdown, setShowVehicleDropdown] = useState(false);

  // Filter vehicles based on search term
  const filteredVehicles = useMemo(() => {
    if (!vehicleSearchTerm) return vehicles.slice(0, 10);
    
    return vehicles.filter(vehicle => 
      vehicle.registration_number.toLowerCase().includes(vehicleSearchTerm.toLowerCase()) ||
      vehicle.make_model.toLowerCase().includes(vehicleSearchTerm.toLowerCase())
    ).slice(0, 10);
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
    
    if (!value) {
      setSelectedVehicle(null);
      setData('vehicle_id', '');
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post(`/transport/service-providers/${provider.id}/work-orders`);
  };

  const handleCancel = () => {
    reset();
    window.history.back();
  };

  // Set minimum date to tomorrow
  const minDate = new Date();
  minDate.setDate(minDate.getDate() + 1);
  const minDateString = minDate.toISOString().split('T')[0];

  // Handle toast notifications
  useEffect(() => {
    if (props.toast) {
      const { type, title, message } = props.toast as any;
      if (type === 'success') {
        toast.success(title, { description: message });
      } else if (type === 'error') {
        toast.error(title, { description: message });
      }
    }
  }, [props.toast]);

  const handleSubmitWithToast = (e: React.FormEvent) => {
    e.preventDefault();
    post(`/transport/service-providers/${provider.id}/work-orders`, {
      onError: (errors) => {
        toast.error('Validation Error', {
          description: 'Please check the form for errors and try again.'
        });
      }
    });
  };

  return (
    <DashboardLayout
      title="Assign Work Order"
      subtitle={`Create a new work order for ${provider.name}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Service Providers', href: '/transport/service-providers' },
        { label: provider.name, href: `/transport/service-providers/${provider.id}` },
        { label: 'Assign Work' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title={`Assign Work - ${provider.name}`} />

      <form onSubmit={handleSubmitWithToast}>
        <div style={{ display: 'grid', gap: 'var(--sap-space-lg)' }}>
          
          {/* Combined Card */}
          <SAPCard
            title="Assign Work Order"
            subtitle="Work order will be assigned to this provider"
          >
            {/* Service Provider Info */}
            <div style={{ marginBottom: 'var(--sap-space-lg)', paddingBottom: 'var(--sap-space-lg)', borderBottom: '1px solid var(--sap-border-color)' }}>
              <h4 style={{ marginBottom: 'var(--sap-space-md)', color: 'var(--auth-gray-900)' }}>Service Provider</h4>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-lg)' }}>
                <div>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
                    {provider.name}
                  </div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Contact: {provider.contact_person}
                  </div>
                </div>
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Phone: {provider.phone}
                  </div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Location: {provider.location}
                  </div>
                </div>
              </div>
            </div>

            {/* Vehicle Selection */}
            <div style={{ marginBottom: 'var(--sap-space-lg)', paddingBottom: 'var(--sap-space-lg)', borderBottom: '1px solid var(--sap-border-color)' }}>
              <h4 style={{ marginBottom: 'var(--sap-space-md)', color: 'var(--auth-gray-900)' }}>Vehicle Selection</h4>
              <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Select the vehicle that needs maintenance
                </span>
              </div>
              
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
                <SAPInput
                  value={vehicleSearchTerm}
                  onChange={(e) => handleVehicleSearchChange(e.target.value)}
                  onFocus={() => setShowVehicleDropdown(true)}
                  placeholder="Type to search vehicles..."
                  error={errors.vehicle_id}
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
              </div>

              {/* Selected Vehicle Info */}
              {selectedVehicle && (
                <SAPAlert
                  variant="info"
                  title="Selected Vehicle"
                  style={{ marginTop: 'var(--sap-space-md)' }}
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
            </div>

            {/* Work Order Details */}
            <div>
              <h4 style={{ marginBottom: 'var(--sap-space-md)', color: 'var(--auth-gray-900)' }}>Work Order Details</h4>
              <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Describe the maintenance work required
                </span>
              </div>
              <div style={{ display: 'grid', gap: 'var(--sap-space-md)' }}>
                <div>
                  <label style={{ 
                    display: 'block', 
                    marginBottom: 'var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-body)',
                    fontWeight: 'var(--auth-font-semibold)',
                    color: 'var(--auth-gray-900)'
                  }}>
                    Work Description *
                  </label>
                  <SAPTextarea
                    value={data.work_description}
                    onChange={(e) => setData('work_description', e.target.value)}
                    placeholder="Describe the maintenance work that needs to be performed..."
                    rows={4}
                    error={errors.work_description}
                  />
                </div>

                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <div>
                    <label style={{ 
                      display: 'block', 
                      marginBottom: 'var(--sap-space-sm)',
                      fontSize: 'var(--sap-font-body)',
                      fontWeight: 'var(--auth-font-semibold)',
                      color: 'var(--auth-gray-900)'
                    }}>
                      Expected Completion Date *
                    </label>
                    <SAPInput
                      type="date"
                      value={data.expected_completion_date}
                      onChange={(e) => setData('expected_completion_date', e.target.value)}
                      min={minDateString}
                      error={errors.expected_completion_date}
                    />
                  </div>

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
                    <SAPInput
                      type="number"
                      value={data.estimated_cost}
                      onChange={(e) => setData('estimated_cost', e.target.value)}
                      min="0"
                      step="0.01"
                      placeholder="0.00"
                      error={errors.estimated_cost}
                    />
                  </div>
                </div>
              </div>
            </div>
          </SAPCard>

          {/* Action Buttons */}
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
              disabled={processing || !selectedVehicle}
              icon={<Save size={16} />}
            >
              {processing ? 'Assigning...' : 'Assign Work Order'}
            </SAPButton>
          </div>
        </div>
      </form>
    </DashboardLayout>
  );
}