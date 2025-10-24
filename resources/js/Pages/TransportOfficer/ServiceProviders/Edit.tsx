import React, { useEffect } from 'react';
import { Head, useForm, router, usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPInput,
  SAPTextarea,
  SAPCheckbox,
  SAPSelect,
  SAPBadge
} from '@/components/sap';
import {
  ArrowLeft,
  Save,
  Users,
  FileText,
  Upload
} from 'lucide-react';

interface ServiceProvider {
  id: number;
  name: string;
  contact_person: string;
  phone: string;
  email?: string;
  address: string;
  location: string;
  services_offered: string[];
  status: 'active' | 'inactive';
  notes?: string;
}

interface ServiceProviderEditProps extends PageProps {
  provider: ServiceProvider;
  availableServices: Record<string, string>;
}

export default function ServiceProviderEdit({ provider, availableServices }: ServiceProviderEditProps) {
  const [customService, setCustomService] = React.useState('');
  const { props } = usePage();
  
  const { data, setData, patch, processing, errors } = useForm({
    name: provider.name || '',
    contact_person: provider.contact_person || '',
    phone: provider.phone || '',
    email: provider.email || '',
    address: provider.address || '',
    location: provider.location || '',
    services_offered: provider.services_offered || [],
    status: provider.status || 'active',
    notes: provider.notes || '',
  });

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

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    patch(`/transport/service-providers/${provider.id}`, {
      onError: (errors) => {
        toast.error('Validation Error', {
          description: 'Please check the form for errors and try again.'
        });
      }
    });
  };

  const handleServiceToggle = (serviceKey: string) => {
    const currentServices = [...data.services_offered];
    const index = currentServices.indexOf(serviceKey);
    
    if (index > -1) {
      currentServices.splice(index, 1);
    } else {
      currentServices.push(serviceKey);
    }
    
    setData('services_offered', currentServices);
  };

  const handleAddCustomService = () => {
    if (customService.trim() && !data.services_offered.includes(customService.trim())) {
      const currentServices = [...data.services_offered];
      currentServices.push(customService.trim());
      setData('services_offered', currentServices);
      setCustomService('');
    }
  };

  const handleRemoveCustomService = (serviceToRemove: string) => {
    const currentServices = data.services_offered.filter(service => service !== serviceToRemove);
    setData('services_offered', currentServices);
  };

  return (
    <DashboardLayout
      title="Edit Service Provider"
      subtitle={`Update details for ${provider.name}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Service Providers', href: '/transport/service-providers' },
        { label: provider.name, href: `/transport/service-providers/${provider.id}` },
        { label: 'Edit' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title={`Edit ${provider.name} - Service Providers`} />

      <form onSubmit={handleSubmit}>
        <div style={{ display: 'grid', gap: 'var(--sap-space-lg)' }}>
          
          {/* Basic Information */}
          <SAPCard
            title="Basic Information"
            subtitle="Provider contact and business details"
          >
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 'var(--sap-space-md)' }}>
              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                  Business Name *
                </label>
                <SAPInput
                  value={data.name}
                  onChange={(e) => setData('name', e.target.value)}
                  placeholder="e.g., City Auto Garage"
                  error={errors.name}
                />
              </div>

              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                  Contact Person *
                </label>
                <SAPInput
                  value={data.contact_person}
                  onChange={(e) => setData('contact_person', e.target.value)}
                  placeholder="e.g., John Kamau"
                  error={errors.contact_person}
                />
              </div>

              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                  Phone Number *
                </label>
                <SAPInput
                  value={data.phone}
                  onChange={(e) => setData('phone', e.target.value)}
                  placeholder="e.g., +254 700 123 456"
                  error={errors.phone}
                />
              </div>

              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                  Email Address
                </label>
                <SAPInput
                  type="email"
                  value={data.email}
                  onChange={(e) => setData('email', e.target.value)}
                  placeholder="e.g., info@cityauto.co.ke"
                  error={errors.email}
                />
              </div>

              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                  Location/Area *
                </label>
                <SAPInput
                  value={data.location}
                  onChange={(e) => setData('location', e.target.value)}
                  placeholder="e.g., Industrial Area, Nairobi"
                  error={errors.location}
                />
              </div>

              <div>
                <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                  Status *
                </label>
                <SAPSelect
                  value={data.status}
                  onChange={(value) => setData('status', value as 'active' | 'inactive')}
                  error={errors.status}
                  options={[
                    { value: 'active', label: 'Active' },
                    { value: 'inactive', label: 'Inactive' }
                  ]}
                />
              </div>
            </div>

            <div style={{ marginTop: 'var(--sap-space-md)' }}>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                Physical Address *
              </label>
              <SAPTextarea
                value={data.address}
                onChange={(e) => setData('address', e.target.value)}
                placeholder="Full physical address including building, street, and area"
                rows={3}
                error={errors.address}
              />
            </div>
          </SAPCard>

          {/* Services Offered */}
          <SAPCard
            title="Services Offered"
            subtitle="Select the types of maintenance services this provider can handle"
          >
            {errors.services_offered && (
              <div style={{ 
                color: 'var(--sap-error)', 
                fontSize: 'var(--sap-font-caption)', 
                marginBottom: 'var(--sap-space-md)',
                padding: 'var(--sap-space-sm)',
                backgroundColor: 'var(--sap-error-background)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-error)'
              }}>
                {errors.services_offered}
              </div>
            )}
            
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)' }}>
              {Object.entries(availableServices).map(([key, label]) => (
                <div key={key} style={{ 
                  padding: 'var(--sap-space-sm)', 
                  border: '1px solid var(--sap-border-color)', 
                  borderRadius: 'var(--sap-border-radius)',
                  backgroundColor: 'var(--sap-background-1)'
                }}>
                  <SAPCheckbox
                    id={`service_${key}`}
                    label={label}
                    checked={data.services_offered.includes(key)}
                    onChange={() => handleServiceToggle(key)}
                  />
                </div>
              ))}
            </div>

            {/* Custom Services Section */}
            <div style={{ marginTop: 'var(--sap-space-lg)', paddingTop: 'var(--sap-space-lg)', borderTop: '1px solid var(--sap-border-color)' }}>
              <h5 style={{ marginBottom: 'var(--sap-space-md)', color: 'var(--auth-gray-900)' }}>Add Custom Service</h5>
              <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                <SAPInput
                  placeholder="Enter custom service name..."
                  value={customService}
                  onChange={(e) => setCustomService(e.target.value)}
                  onKeyPress={(e) => e.key === 'Enter' && handleAddCustomService()}
                  style={{ flex: 1 }}
                />
                <SAPButton
                  type="button"
                  variant="secondary"
                  onClick={handleAddCustomService}
                  disabled={!customService.trim()}
                >
                  Add Service
                </SAPButton>
              </div>

              {/* Display Custom Services */}
              {data.services_offered.filter(service => !Object.keys(availableServices).includes(service)).length > 0 && (
                <div>
                  <h6 style={{ marginBottom: 'var(--sap-space-sm)', color: 'var(--auth-gray-700)' }}>Custom Services:</h6>
                  <div style={{ display: 'flex', flexWrap: 'wrap', gap: 'var(--sap-space-xs)' }}>
                    {data.services_offered
                      .filter(service => !Object.keys(availableServices).includes(service))
                      .map((service, index) => (
                        <SAPBadge 
                          key={index} 
                          variant="primary"
                          style={{ 
                            cursor: 'pointer',
                            display: 'flex',
                            alignItems: 'center',
                            gap: 'var(--sap-space-xs)'
                          }}
                          onClick={() => handleRemoveCustomService(service)}
                          title="Click to remove"
                        >
                          {service}
                          <span style={{ marginLeft: 'var(--sap-space-xs)' }}>×</span>
                        </SAPBadge>
                      ))}
                  </div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: 'var(--sap-space-xs)' }}>
                    Click on a custom service to remove it
                  </div>
                </div>
              )}
            </div>
          </SAPCard>

          {/* Additional Notes */}
          <SAPCard
            title="Additional Information"
            subtitle="Any special notes or additional information about this provider"
          >
            <div>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                Notes
              </label>
              <SAPTextarea
                value={data.notes}
                onChange={(e) => setData('notes', e.target.value)}
                placeholder="e.g., Specializes in German vehicles, 24/7 emergency service available, etc."
                rows={4}
                error={errors.notes}
              />
            </div>
          </SAPCard>

          {/* Document Management */}
          <SAPCard
            title="Document Management"
            subtitle="Manage provider documents and certifications"
          >
            <div style={{
              padding: 'var(--sap-space-lg)',
              backgroundColor: 'var(--auth-gray-50)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--sap-border-color)',
              textAlign: 'center'
            }}>
              <FileText size={48} style={{ color: 'var(--auth-gray-400)', marginBottom: 'var(--sap-space-md)' }} />
              <div style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-sm)' }}>
                Manage Documents After Saving Changes
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-md)' }}>
                Save your changes first, then visit the provider details page to upload and manage documents.
              </div>
              <SAPButton
                type="button"
                variant="ghost"
                onClick={() => router.visit(`/transport/service-providers/${provider.id}`)}
              >
                <Upload size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
                Go to Document Management
              </SAPButton>
            </div>
          </SAPCard>

          {/* Action Buttons */}
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <SAPButton
              variant="ghost"
              onClick={() => window.history.back()}
              type="button"
            >
              <ArrowLeft size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
              Back
            </SAPButton>

            <SAPButton
              type="submit"
              disabled={processing}
            >
              <Save size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
              {processing ? 'Updating...' : 'Update Provider'}
            </SAPButton>
          </div>
        </div>
      </form>
    </DashboardLayout>
  );
}