import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPTextarea, SAPDatePicker } from '@/components/sap';
import { ArrowLeft, Save } from 'lucide-react';

interface Assignment {
  id: number;
  vehicle_id: number | null;
  driver_id: number | null;
  status: string;
  priority: string;
  start_date: string | null;
  end_date: string | null;
  scheduled_start_time: string | null;
  scheduled_end_time: string | null;
  expected_end_date: string | null;
  purpose: string | null;
  pickup_location: string | null;
  destination: string | null;
  notes: string | null;
  allocation_notes: string | null;
  completion_notes: string | null;
  // Relationships
  vehicle?: {
    id: number;
    registration_number: string;
    make_model: string;
  };
  driver?: {
    id: number;
    name: string;
    personal_number: string;
  };
}

interface Props extends PageProps {
  assignment: Assignment;
  vehicles: Array<{ id: number; registration_number: string; make_model: string }>;
  drivers: Array<{ id: number; name: string; personal_number: string }>;
}

export default function AssignmentEdit({
  assignment,
  vehicles = [],
  drivers = [],
}: Props) {
  const { data, setData, put, processing, errors } = useForm({
    vehicle_id: assignment.vehicle_id || '',
    driver_id: assignment.driver_id || '',
    priority: assignment.priority || 'normal',
    purpose: assignment.purpose || '',
    pickup_location: assignment.pickup_location || '',
    destination: assignment.destination || '',
    start_date: assignment.start_date || '',
    end_date: assignment.end_date || '',
    expected_end_date: assignment.expected_end_date || '',
    notes: assignment.notes || '',
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    put(`/transport/assignments/${assignment.id}`, {
      onSuccess: () => {
        window.dispatchEvent(new CustomEvent('toast', {
          detail: { type: 'success', message: 'Assignment updated successfully!' }
        }));
        router.visit(`/transport/assignments/${assignment.id}`);
      },
      onError: (err) => {
        window.dispatchEvent(new CustomEvent('toast', {
          detail: { type: 'error', message: 'Failed to update assignment. Please check the form and try again.' }
        }));
        console.error('Update error:', err);
      },
    });
  };

  const priorityOptions = [
    { value: 'low', label: 'Low' },
    { value: 'normal', label: 'Normal' },
    { value: 'high', label: 'High' },
    { value: 'urgent', label: 'Urgent' },
    { value: 'emergency', label: 'Emergency' },
  ];

  return (
    <DashboardLayout
      title="Edit Assignment"
      subtitle={`Update details for Assignment #${assignment.id}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignments', href: '/transport/assignments' },
        { label: `Assignment #${assignment.id}`, href: `/transport/assignments/${assignment.id}` },
        { label: 'Edit' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={() => router.visit('/transport/assignments')}
          icon={<ArrowLeft size={16} />}
        >
          Back to Assignments
        </SAPButton>
      }
    >
      <Head title={`Edit Assignment #${assignment.id} - Transport`} />

      <form onSubmit={handleSubmit} className='space-y-6'>
        <div className='grid grid-cols-1 lg:grid-cols-2 gap-6'>
          {/* Assignment Details */}
          <SAPCard
            title="Assignment Information"
            subtitle="Core assignment details"
          >
            <div className="space-y-4">
              <SAPTextarea
                id='purpose'
                label="Purpose"
                value={data.purpose}
                onChange={e => setData('purpose', e.target.value)}
                placeholder='Enter the purpose of this assignment'
                rows={3}
                error={errors.purpose}
              />

              <SAPSelect
                id='priority'
                label="Priority"
                value={data.priority}
                onChange={e => setData('priority', e.target.value)}
                options={priorityOptions}
                error={errors.priority}
              />

              <SAPTextarea
                id='notes'
                label="Notes"
                value={data.notes}
                onChange={e => setData('notes', e.target.value)}
                placeholder='Additional notes about this assignment'
                rows={3}
                error={errors.notes}
              />
            </div>
          </SAPCard>

          {/* Resource Assignment */}
          <SAPCard
            title="Resource Assignment"
            subtitle="Vehicle and driver assignment"
          >
            <div className="space-y-4">
              <SAPSelect
                id='vehicle_id'
                label="Vehicle"
                value={data.vehicle_id}
                onChange={e => setData('vehicle_id', e.target.value)}
                options={[
                  { value: '', label: 'Select a vehicle' },
                  ...vehicles.map(vehicle => ({
                    value: vehicle.id.toString(),
                    label: `${vehicle.registration_number} - ${vehicle.make_model}`
                  }))
                ]}
                error={errors.vehicle_id}
              />

              <SAPSelect
                id='driver_id'
                label="Driver"
                value={data.driver_id}
                onChange={e => setData('driver_id', e.target.value)}
                options={[
                  { value: '', label: 'Select a driver' },
                  ...drivers.map(driver => ({
                    value: driver.id.toString(),
                    label: `${driver.name} (${driver.personal_number})`
                  }))
                ]}
                error={errors.driver_id}
              />
            </div>
          </SAPCard>

          {/* Location Information */}
          <SAPCard
            title="Location Details"
            subtitle="Pickup and destination information"
          >
            <div className="space-y-4">
              <SAPInput
                id='pickup_location'
                label="Pickup Location"
                value={data.pickup_location}
                onChange={e => setData('pickup_location', e.target.value)}
                placeholder='Enter pickup location'
                error={errors.pickup_location}
              />

              <SAPInput
                id='destination'
                label="Destination"
                value={data.destination}
                onChange={e => setData('destination', e.target.value)}
                placeholder='Enter destination'
                error={errors.destination}
              />
            </div>
          </SAPCard>

          {/* Schedule Information */}
          <SAPCard
            title="Schedule Information"
            subtitle="Assignment scheduling details"
          >
            <div className="space-y-4">
              <SAPDatePicker
                id='start_date'
                label="Start Date"
                value={data.start_date}
                onChange={date => setData('start_date', date)}
                error={errors.start_date}
              />

              <SAPDatePicker
                id='end_date'
                label="End Date"
                value={data.end_date}
                onChange={date => setData('end_date', date)}
                error={errors.end_date}
              />

              <SAPDatePicker
                id='expected_end_date'
                label="Expected End Date"
                value={data.expected_end_date}
                onChange={date => setData('expected_end_date', date)}
                error={errors.expected_end_date}
              />
            </div>
          </SAPCard>
        </div>

        {/* Form Actions */}
        <div className="flex justify-end gap-2">
          <SAPButton
            variant="secondary"
            onClick={() => router.visit(`/transport/assignments/${assignment.id}`)}
          >
            Cancel
          </SAPButton>
          <SAPButton
            type="submit"
            variant="primary"
            loading={processing}
            icon={<Save size={16} />}
          >
            Save Changes
          </SAPButton>
        </div>
      </form>
    </DashboardLayout>
  );
}