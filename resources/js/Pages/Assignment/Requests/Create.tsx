import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPTextarea, SAPCheckbox } from '@/components/sap';
import { ArrowLeft, Calendar, MapPin, Users, Briefcase, AlertTriangle, Clock, Package, FileText } from 'lucide-react';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect } from 'react';

interface CreateAssignmentRequestProps extends PageProps {
  requestTypes: Record<string, string>;
  priorities: Record<string, string>;
  urgencyLevels: Record<string, string>;
}

export default function CreateAssignmentRequest({ 
  requestTypes, 
  priorities, 
  urgencyLevels 
}: CreateAssignmentRequestProps) {
  const { data, setData, post, processing, errors, reset } = useForm({
    purpose: '',
    priority: 'normal',
    request_type: 'regular',
    urgency_level: 'routine',
    requested_start_date: '',
    requested_end_date: '',
    requested_end_time: '',
    passenger_count: 1,
    luggage_required: false,
    pickup_address: '',
    destination_address: '',
    special_instructions: '',
    justification: '',
    business_justification: '',
    cost_center: '',
  });

  // Pre-fill the date if it's passed as a parameter
  useEffect(() => {
    const urlParams = new URLSearchParams(window.location.search);
    const dateParam = urlParams.get('date');
    if (dateParam) {
      setData('requested_start_date', dateParam);
    }
  }, []);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/assignments/requests', {
      onSuccess: () => {
        reset();
        router.visit('/assignments');
      },
      onError: (errors) => {
        console.log('Form submission errors:', errors);
        // Scroll to first error
        const firstError = Object.keys(errors)[0];
        if (firstError) {
          const element = document.getElementById(firstError);
          if (element) {
            element.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }
      }
    });
  };

  return (
    <DashboardLayout
      title="Create Assignment Request"
      subtitle="Submit a new vehicle assignment request"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Request Inbox', href: '/transport/assignments' },
        { label: 'Create Request' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={() => router.visit('/assignments')}
          icon={<ArrowLeft size={16} />}
        >
          Back to Inbox
        </SAPButton>
      }
    >
      <Head title="Create Assignment Request - Transport" />

      <SAPCard className="sap-card-spacing">
        <div className="p-6">
          <div className="mb-6">
            <h2 className="text-xl font-semibold mb-2">Assignment Request Form</h2>
            <p className="text-gray-600 text-sm">Please fill in all required fields to submit your vehicle assignment request.</p>
          </div>
          
          <form onSubmit={handleSubmit} className="space-y-8">
            {/* Purpose and Basic Info Section */}
            <div className="border-b border-gray-200 pb-6">
              <div className="flex items-center mb-4">
                <Briefcase className="text-blue-600 mr-2" size={20} />
                <h3 className="text-lg font-medium">Basic Information</h3>
              </div>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div className="md:col-span-2">
                  <SAPInput
                    label="Purpose *"
                    id="purpose"
                    value={data.purpose}
                    onChange={(e) => setData('purpose', e.target.value)}
                    error={errors.purpose}
                    placeholder="Enter the purpose of this assignment"
                  />
                </div>
                
                <SAPSelect
                  label="Request Type *"
                  value={data.request_type}
                  onChange={(value) => setData('request_type', value)}
                  error={errors.request_type}
                  options={Object.entries(requestTypes).map(([key, label]) => ({
                    value: key,
                    label: label
                  }))}
                >
                  {Object.entries(requestTypes).map(([key, label]) => (
                    <option key={key} value={key}>{label}</option>
                  ))}
                </SAPSelect>
                
                <SAPSelect
                  label="Priority *"
                  value={data.priority}
                  onChange={(value) => setData('priority', value)}
                  error={errors.priority}
                  options={Object.entries(priorities).map(([key, label]) => ({
                    value: key,
                    label: label
                  }))}
                >
                  {Object.entries(priorities).map(([key, label]) => (
                    <option key={key} value={key}>{label}</option>
                  ))}
                </SAPSelect>
                
                <SAPSelect
                  label="Urgency Level *"
                  value={data.urgency_level}
                  onChange={(value) => setData('urgency_level', value)}
                  error={errors.urgency_level}
                  options={Object.entries(urgencyLevels).map(([key, label]) => ({
                    value: key,
                    label: label
                  }))}
                >
                  {Object.entries(urgencyLevels).map(([key, label]) => (
                    <option key={key} value={key}>{label}</option>
                  ))}
                </SAPSelect>
                
                <SAPInput
                  label="Passenger Count *"
                  id="passenger_count"
                  type="number"
                  min="1"
                  max="15"
                  value={data.passenger_count.toString()}
                  onChange={(e) => setData('passenger_count', parseInt(e.target.value) || 1)}
                  error={errors.passenger_count}
                />
              </div>
            </div>
            
            {/* Date and Time Section */}
            <div className="border-b border-gray-200 pb-6">
              <div className="flex items-center mb-4">
                <Calendar className="text-blue-600 mr-2" size={20} />
                <h3 className="text-lg font-medium">Date and Time</h3>
              </div>
              <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                <SAPInput
                  label="Start Date *"
                  id="requested_start_date"
                  type="date"
                  value={data.requested_start_date}
                  onChange={(e) => setData('requested_start_date', e.target.value)}
                  error={errors.requested_start_date}
                />
                
                <SAPInput
                  label="End Date"
                  id="requested_end_date"
                  type="date"
                  value={data.requested_end_date}
                  onChange={(e) => setData('requested_end_date', e.target.value)}
                  error={errors.requested_end_date}
                />
                
                <SAPInput
                  label="End Time"
                  id="requested_end_time"
                  type="time"
                  value={data.requested_end_time}
                  onChange={(e) => setData('requested_end_time', e.target.value)}
                  error={errors.requested_end_time}
                />
              </div>
            </div>
            
            {/* Locations Section */}
            <div className="border-b border-gray-200 pb-6">
              <div className="flex items-center mb-4">
                <MapPin className="text-blue-600 mr-2" size={20} />
                <h3 className="text-lg font-medium">Locations</h3>
              </div>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <SAPInput
                  label="Pickup Address"
                  id="pickup_address"
                  value={data.pickup_address}
                  onChange={(e) => setData('pickup_address', e.target.value)}
                  error={errors.pickup_address}
                  placeholder="Enter pickup location"
                />
                
                <SAPInput
                  label="Destination Address *"
                  id="destination_address"
                  value={data.destination_address}
                  onChange={(e) => setData('destination_address', e.target.value)}
                  error={errors.destination_address}
                  placeholder="Enter destination"
                />
              </div>
            </div>
            
            {/* Additional Information Section */}
            <div className="border-b border-gray-200 pb-6">
              <div className="flex items-center mb-4">
                <FileText className="text-blue-600 mr-2" size={20} />
                <h3 className="text-lg font-medium">Additional Information</h3>
              </div>
              <div className="space-y-6">
                <SAPCheckbox
                  id="luggage_required"
                  label="Luggage Required"
                  checked={data.luggage_required}
                  onChange={() => setData('luggage_required', !data.luggage_required as false & true)}
                />
                
                <SAPTextarea
                  label="Special Instructions"
                  id="special_instructions"
                  value={data.special_instructions}
                  onChange={(e) => setData('special_instructions', e.target.value)}
                  error={errors.special_instructions}
                  placeholder="Any special requirements for this assignment"
                  rows={3}
                />
                
                <SAPTextarea
                  label="Justification"
                  id="justification"
                  value={data.justification}
                  onChange={(e) => setData('justification', e.target.value)}
                  error={errors.justification}
                  placeholder="Reason for this request"
                  rows={3}
                />
                
                <SAPTextarea
                  label="Business Justification"
                  id="business_justification"
                  value={data.business_justification}
                  onChange={(e) => setData('business_justification', e.target.value)}
                  error={errors.business_justification}
                  placeholder="Business case for this request"
                  rows={3}
                />
                
                <SAPInput
                  label="Cost Center"
                  id="cost_center"
                  value={data.cost_center}
                  onChange={(e) => setData('cost_center', e.target.value)}
                  error={errors.cost_center}
                  placeholder="Enter cost center code"
                />
              </div>
            </div>
            
            {/* Form Actions */}
            <div className="flex justify-end space-x-4 pt-6">
              <SAPButton
                variant="secondary"
                onClick={() => router.visit('/assignments')}
                type="button"
              >
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                type="submit"
                disabled={processing}
              >
                {processing ? 'Submitting...' : 'Submit Request'}
              </SAPButton>
            </div>
          </form>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}