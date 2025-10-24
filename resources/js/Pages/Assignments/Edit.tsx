import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPInput,
  SAPSelect,
  SAPTextarea,
  SAPAlert
} from '@/components/sap';
import {
  ArrowLeft,
  Save,
  Calendar,
  AlertTriangle
} from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  status: string;
}

interface Driver {
  id: number;
  name: string;
  personal_number: string;
  license_number: string;
  is_available: boolean;
}

interface Assignment {
  id: number;
  vehicle_id: number;
  driver_id: number;
  scheduled_start_date: string;
  scheduled_end_date: string | null;
  status: string;
  priority: string;
  purpose: string;
  notes: string | null;
  created_at: string;
  updated_at: string;
}

interface AssignmentsEditProps extends PageProps {
  assignment: Assignment;
  vehicles: Vehicle[];
  drivers: Driver[];
  statuses: Record<string, string>;
  priorities: Record<string, string>;
}

export default function AssignmentsEdit({
  assignment,
  vehicles,
  drivers,
  statuses,
  priorities
}: AssignmentsEditProps) {
  const { data, setData, put, processing, errors } = useForm({
    vehicle_id: assignment.vehicle_id.toString(),
    driver_id: assignment.driver_id.toString(),
    scheduled_start_date: assignment.scheduled_start_date,
    scheduled_end_date: assignment.scheduled_end_date || '',
    priority: assignment.priority,
    purpose: assignment.purpose,
    notes: assignment.notes || '',
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    put(`/transport/assignments/${assignment.id}`, {
      onSuccess: () => {
        router.visit(`/transport/assignments/${assignment.id}`);
      },
      onError: (errors) => {
        console.error('Assignment update failed:', errors);
      }
    });
  };

  const handleBack = () => {
    router.visit(`/transport/assignments/${assignment.id}`);
  };

  return (
    <DashboardLayout
      title={`Edit Assignment #${assignment.id}`}
      subtitle="Update assignment details"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: `Assignment #${assignment.id}`, href: `/transport/assignments/${assignment.id}` },
        { label: 'Edit' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={handleBack}
          icon={<ArrowLeft size={16} />}
        >
          Back to Assignment
        </SAPButton>
      }
    >
      <Head title={`Edit Assignment #${assignment.id} - Transport`} />

      <div className="max-w-4xl mx-auto">
        <form onSubmit={handleSubmit} className="space-y-6">
          <SAPCard title="Edit Assignment" subtitle="Update the assignment details">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              {/* Vehicle Selection */}
              <div>
                <SAPSelect
                  label="Select Vehicle"
                  value={data.vehicle_id}
                  onChange={(value) => setData('vehicle_id', value)}
                  options={vehicles.map(vehicle => ({
                    value: vehicle.id.toString(),
                    label: `${vehicle.registration_number} - ${vehicle.make_model}`
                  }))}
                  error={errors.vehicle_id}
                  placeholder="Choose a vehicle"
                  required
                />
              </div>

              {/* Driver Selection */}
              <div>
                <SAPSelect
                  label="Select Driver"
                  value={data.driver_id}
                  onChange={(value) => setData('driver_id', value)}
                  options={drivers
                    .filter(driver => driver.is_available || driver.id === assignment.driver_id)
                    .map(driver => ({
                      value: driver.id.toString(),
                      label: `${driver.name} (${driver.personal_number})`
                    }))}
                  error={errors.driver_id}
                  placeholder="Choose a driver"
                  required
                />
              </div>

              {/* Schedule */}
              <div>
                <SAPInput
                  id="scheduled_start_date"
                  label="Start Date"
                  type="date"
                  value={data.scheduled_start_date}
                  onChange={(e) => setData('scheduled_start_date', e.target.value)}
                  error={errors.scheduled_start_date}
                  required
                />
              </div>

              <div>
                <SAPInput
                  id="scheduled_end_date"
                  label="End Date (Optional)"
                  type="date"
                  value={data.scheduled_end_date}
                  onChange={(e) => setData('scheduled_end_date', e.target.value)}
                  error={errors.scheduled_end_date}
                  min={data.scheduled_start_date}
                />
              </div>

              {/* Priority */}
              <div>
                <SAPSelect
                  label="Priority"
                  value={data.priority}
                  onChange={(value) => setData('priority', value)}
                  options={Object.entries(priorities).map(([key, value]) => ({
                    value: key,
                    label: value
                  }))}
                  error={errors.priority}
                  placeholder="Select priority"
                />
              </div>

              {/* Purpose */}
              <div className="lg:col-span-2">
                <SAPInput
                  id="purpose"
                  label="Purpose of Assignment"
                  value={data.purpose}
                  onChange={(e) => setData('purpose', e.target.value)}
                  error={errors.purpose}
                  placeholder="e.g., Official business trip to Nairobi"
                  required
                />
              </div>

              {/* Notes */}
              <div className="lg:col-span-2">
                <SAPTextarea
                  id="notes"
                  label="Additional Notes"
                  value={data.notes}
                  onChange={(e) => setData('notes', e.target.value)}
                  error={errors.notes}
                  placeholder="Any additional information about this assignment..."
                  rows={4}
                />
              </div>
            </div>

            {/* Form Actions */}
            <div className="flex gap-4 pt-6">
              <SAPButton
                type="button"
                variant="secondary"
                onClick={handleBack}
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
          </SAPCard>
        </form>
      </div>
    </DashboardLayout>
  );
}