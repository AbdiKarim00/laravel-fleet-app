import React from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPTextarea, SAPCheckbox, useToast } from '@/components/sap';
import { ArrowLeft, Save, X } from 'lucide-react';
import { PageProps } from '@/types';

// Assignment Request Interface (matching the show page)
interface AssignmentRequest {
  id: number;
  requested_by: number;
  department_id: number | null;
  driver_id: number | null;
  vehicle_id: number | null;
  requested_start_date: string;
  requested_end_date: string | null;
  requested_end_time: string | null;
  purpose: string;
  priority?: 'low' | 'normal' | 'high' | 'urgent' | 'emergency';
  request_type?: 'regular' | 'emergency' | 'temporary' | 'recurring' | 'special';
  urgency_level?: 'routine' | 'urgent' | 'critical' | 'emergency';
  passenger_count: number;
  luggage_required: boolean;
  pickup_address: string | null;
  destination_address: string;
  route_stops: any[] | null;
  special_instructions: string | null;
  justification: string | null;
  business_justification: string | null;
  cost_center: string | null;
  status?: 'pending' | 'approved' | 'rejected' | 'cancelled';
  approval_status?: 'pending' | 'approved' | 'rejected' | 'needs_review';
  created_at: string;
  updated_at: string;
  // Relationships
  requested_by_user?: { id: number; name: string; email: string; department?: string };
  department?: { id: number; name: string };
  driver?: { id: number; name: string; personal_number: string };
  vehicle?: { id: number; registration_number: string; make_model: string };
}

interface Department {
  id: number;
  name: string;
}

interface Driver {
  id: number;
  name: string;
  personal_number: string;
}

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
}

interface RequestEditProps extends PageProps {
  request: AssignmentRequest;
  departments: Department[];
  drivers: Driver[];
  vehicles: Vehicle[];
  requestTypes: Record<string, string>;
  priorities: Record<string, string>;
  urgencyLevels: Record<string, string>;
  canEdit: boolean;
}

export default function RequestEdit({ 
  request, 
  departments = [],
  drivers = [],
  vehicles = [],
  requestTypes = {},
  priorities = {},
  urgencyLevels = {},
  canEdit = false
}: RequestEditProps) {
  const { toast } = useToast();

  // Form handling
  const { data, setData, put, processing, errors, reset } = useForm({
    purpose: request.purpose || '',
    priority: request.priority || 'normal',
    request_type: request.request_type || 'regular',
    urgency_level: request.urgency_level || 'routine',
    requested_start_date: request.requested_start_date ? new Date(request.requested_start_date).toISOString().slice(0, 16) : '',
    requested_end_date: request.requested_end_date ? new Date(request.requested_end_date).toISOString().slice(0, 16) : '',
    requested_end_time: request.requested_end_time || '',
    passenger_count: request.passenger_count || 1,
    luggage_required: request.luggage_required || false,
    pickup_address: request.pickup_address || '',
    destination_address: request.destination_address || '',
    route_stops: request.route_stops || [],
    special_instructions: request.special_instructions || '',
    business_justification: request.business_justification || '',
    cost_center: request.cost_center || '',
    department_id: request.department_id || '',
    driver_id: request.driver_id || '',
    vehicle_id: request.vehicle_id || '',
  });

  // Handle form submission
  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    if (!canEdit) {
      toast({
        title: 'Permission Denied',
        description: 'You do not have permission to edit this request.',
        variant: 'destructive'
      });
      return;
    }

    put(`/transport/assignments/inbox/${request.id}`, {
      onSuccess: () => {
        toast({
          title: 'Request Updated',
          description: 'Assignment request has been updated successfully.',
          variant: 'default'
        });
      },
      onError: (errors) => {
        toast({
          title: 'Update Failed',
          description: 'There was an error updating the request. Please check the form and try again.',
          variant: 'destructive'
        });
      }
    });
  };

  // Handle route stops
  const addRouteStop = () => {
    setData('route_stops', [...(data.route_stops || []), '']);
  };

  const removeRouteStop = (index: number) => {
    const newStops = [...(data.route_stops || [])];
    newStops.splice(index, 1);
    setData('route_stops', newStops);
  };

  const updateRouteStop = (index: number, value: string) => {
    const newStops = [...(data.route_stops || [])];
    newStops[index] = value;
    setData('route_stops', newStops);
  };

  if (!canEdit) {
    return (
      <DashboardLayout
        title="Edit Request"
        subtitle="You do not have permission to edit this request"
        breadcrumbs={[
          { label: 'Transport', href: '/transport' },
          { label: 'Assignment Management', href: '/transport/assignments' },
          { label: 'Request Inbox', href: '/transport/assignments' },
          { label: `Request #${request.id}`, href: `/transport/assignments/inbox/${request.id}` },
          { label: 'Edit' }
        ]}
        navigationConfig={transportNavigationConfig}
        dashboardType="transport"
        basePath="/transport"
      >
        <Head title={`Edit Request #${request.id} - Transport`} />
        
        <SAPCard>
          <div className="text-center py-8">
            <X size={48} className="mx-auto text-red-500 mb-4" />
            <h3 className="text-lg font-semibold mb-2">Permission Denied</h3>
            <p className="text-gray-600 mb-4">You do not have permission to edit this request.</p>
            <SAPButton
              variant="secondary"
              onClick={() => router.visit(`/transport/assignments/inbox/${request.id}`)}
            >
              Back to Request
            </SAPButton>
          </div>
        </SAPCard>
      </DashboardLayout>
    );
  }

  return (
    <DashboardLayout
      title="Edit Request"
      subtitle={`Edit assignment request #${request.id}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Request Inbox', href: '/transport/assignments' },
        { label: `Request #${request.id}`, href: `/transport/assignments/inbox/${request.id}` },
        { label: 'Edit' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div className="flex gap-2">
          <SAPButton
            variant="secondary"
            onClick={() => router.visit(`/transport/assignments/inbox/${request.id}`)}
            icon={<ArrowLeft size={16} />}
          >
            Cancel
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={handleSubmit}
            icon={<Save size={16} />}
            disabled={processing}
          >
            {processing ? 'Saving...' : 'Save Changes'}
          </SAPButton>
        </div>
      }
    >
      <Head title={`Edit Request #${request.id} - Transport`} />
      
      <form onSubmit={handleSubmit} className="space-y-6">
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {/* Basic Information */}
          <SAPCard
            title="Basic Information"
            subtitle="Core request details"
          >
            <div className="space-y-4">
              <SAPInput
                label="Purpose"
                value={data.purpose}
                onChange={(e) => setData('purpose', e.target.value)}
                error={errors.purpose}
                required
                placeholder="Describe the purpose of this request"
              />

              <div className="grid grid-cols-2 gap-4">
                <SAPSelect
                  label="Priority"
                  value={data.priority}
                  onChange={(e) => setData('priority', e.target.value)}
                  error={errors.priority}
                  required
                >
                  {Object.entries(priorities).map(([key, label]) => (
                    <option key={key} value={key}>{label}</option>
                  ))}
                </SAPSelect>

                <SAPSelect
                  label="Request Type"
                  value={data.request_type}
                  onChange={(e) => setData('request_type', e.target.value)}
                  error={errors.request_type}
                  required
                >
                  {Object.entries(requestTypes).map(([key, label]) => (
                    <option key={key} value={key}>{label}</option>
                  ))}
                </SAPSelect>
              </div>

              <SAPSelect
                label="Urgency Level"
                value={data.urgency_level}
                onChange={(e) => setData('urgency_level', e.target.value)}
                error={errors.urgency_level}
                required
              >
                {Object.entries(urgencyLevels).map(([key, label]) => (
                  <option key={key} value={key}>{label}</option>
                ))}
              </SAPSelect>

              <div className="grid grid-cols-2 gap-4">
                <SAPInput
                  label="Passenger Count"
                  type="number"
                  min="1"
                  max="15"
                  value={data.passenger_count}
                  onChange={(e) => setData('passenger_count', parseInt(e.target.value))}
                  error={errors.passenger_count}
                  required
                />

                <div className="flex items-center pt-6">
                  <SAPCheckbox
                    label="Luggage Required"
                    checked={data.luggage_required}
                    onChange={(checked) => setData('luggage_required', checked)}
                  />
                </div>
              </div>
            </div>
          </SAPCard>

          {/* Schedule Information */}
          <SAPCard
            title="Schedule Information"
            subtitle="Requested dates and times"
          >
            <div className="space-y-4">
              <SAPInput
                label="Start Date & Time"
                type="datetime-local"
                value={data.requested_start_date}
                onChange={(e) => setData('requested_start_date', e.target.value)}
                error={errors.requested_start_date}
                required
              />

              <SAPInput
                label="End Date & Time (Optional)"
                type="datetime-local"
                value={data.requested_end_date}
                onChange={(e) => setData('requested_end_date', e.target.value)}
                error={errors.requested_end_date}
              />

              <SAPInput
                label="End Time (Optional)"
                type="time"
                value={data.requested_end_time}
                onChange={(e) => setData('requested_end_time', e.target.value)}
                error={errors.requested_end_time}
              />
            </div>
          </SAPCard>
        </div>

        {/* Location Information */}
        <SAPCard
          title="Location Information"
          subtitle="Pickup, destination, and route details"
        >
          <div className="space-y-4">
            <SAPInput
              label="Pickup Address"
              value={data.pickup_address}
              onChange={(e) => setData('pickup_address', e.target.value)}
              error={errors.pickup_address}
              placeholder="Enter pickup location"
            />

            <SAPInput
              label="Destination Address"
              value={data.destination_address}
              onChange={(e) => setData('destination_address', e.target.value)}
              error={errors.destination_address}
              required
              placeholder="Enter destination address"
            />

            {/* Route Stops */}
            <div>
              <label className="block text-sm font-medium mb-2">Route Stops (Optional)</label>
              {data.route_stops && data.route_stops.map((stop, index) => (
                <div key={index} className="flex gap-2 mb-2">
                  <SAPInput
                    value={stop}
                    onChange={(e) => updateRouteStop(index, e.target.value)}
                    placeholder={`Stop ${index + 1}`}
                    className="flex-1"
                  />
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={() => removeRouteStop(index)}
                    icon={<X size={16} />}
                  />
                </div>
              ))}
              <SAPButton
                type="button"
                variant="secondary"
                onClick={addRouteStop}
                className="mt-2"
              >
                Add Route Stop
              </SAPButton>
            </div>
          </div>
        </SAPCard>

        {/* Additional Information */}
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <SAPCard
            title="Resource Preferences"
            subtitle="Specific vehicle or driver requests"
          >
            <div className="space-y-4">
              <SAPSelect
                label="Department"
                value={data.department_id}
                onChange={(e) => setData('department_id', e.target.value)}
                error={errors.department_id}
              >
                <option value="">Select Department</option>
                {departments.map((dept) => (
                  <option key={dept.id} value={dept.id}>{dept.name}</option>
                ))}
              </SAPSelect>

              <SAPSelect
                label="Preferred Driver"
                value={data.driver_id}
                onChange={(e) => setData('driver_id', e.target.value)}
                error={errors.driver_id}
              >
                <option value="">Any Available Driver</option>
                {drivers.map((driver) => (
                  <option key={driver.id} value={driver.id}>
                    {driver.name} ({driver.personal_number})
                  </option>
                ))}
              </SAPSelect>

              <SAPSelect
                label="Preferred Vehicle"
                value={data.vehicle_id}
                onChange={(e) => setData('vehicle_id', e.target.value)}
                error={errors.vehicle_id}
              >
                <option value="">Any Available Vehicle</option>
                {vehicles.map((vehicle) => (
                  <option key={vehicle.id} value={vehicle.id}>
                    {vehicle.registration_number} - {vehicle.make_model}
                  </option>
                ))}
              </SAPSelect>
            </div>
          </SAPCard>

          <SAPCard
            title="Additional Details"
            subtitle="Instructions and justification"
          >
            <div className="space-y-4">
              <SAPInput
                label="Cost Center"
                value={data.cost_center}
                onChange={(e) => setData('cost_center', e.target.value)}
                error={errors.cost_center}
                placeholder="Enter cost center code"
              />

              <SAPTextarea
                label="Special Instructions"
                value={data.special_instructions}
                onChange={(e) => setData('special_instructions', e.target.value)}
                error={errors.special_instructions}
                placeholder="Any special requirements or instructions"
                rows={3}
              />

              <SAPTextarea
                label="Business Justification"
                value={data.business_justification}
                onChange={(e) => setData('business_justification', e.target.value)}
                error={errors.business_justification}
                placeholder="Explain the business need for this request"
                rows={3}
              />
            </div>
          </SAPCard>
        </div>

        {/* Form Actions */}
        <div className="flex justify-end gap-4 pt-6 border-t">
          <SAPButton
            type="button"
            variant="secondary"
            onClick={() => router.visit(`/transport/assignments/inbox/${request.id}`)}
            disabled={processing}
          >
            Cancel
          </SAPButton>
          <SAPButton
            type="submit"
            variant="primary"
            disabled={processing}
            icon={<Save size={16} />}
          >
            {processing ? 'Saving...' : 'Save Changes'}
          </SAPButton>
        </div>
      </form>
    </DashboardLayout>
  );
}