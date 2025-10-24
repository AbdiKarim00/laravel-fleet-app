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
  Plus,
  Users,
  Car,
  Calendar,
  AlertTriangle
} from 'lucide-react';
import { useState, useEffect } from 'react';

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

interface AssignmentsCreateProps extends PageProps {
  available_vehicles: Vehicle[];
  available_drivers: Driver[];
  assignment_priorities: Record<string, string>;
  statuses: Record<string, string>;
  priorities: Record<string, string>;
}

export default function AssignmentsCreate({
  available_vehicles,
  available_drivers,
  assignment_priorities,
  statuses,
  priorities
}: AssignmentsCreateProps) {
  const { data, setData, post, processing, errors } = useForm({
    vehicle_id: '',
    driver_id: '',
    scheduled_start_date: '',
    scheduled_end_date: '',
    priority: 'normal',
    purpose: '',
    notes: '',
  });

  const [vehicleConflicts, setVehicleConflicts] = useState<string[]>([]);
  const [driverConflicts, setDriverConflicts] = useState<string[]>([]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/transport/assignments', {
      onSuccess: () => {
        router.visit('/transport/assignments');
      },
      onError: (errors) => {
        console.error('Assignment creation failed:', errors);
      }
    });
  };

  const handleBack = () => {
    router.visit('/transport/assignments');
  };

  return (
    <DashboardLayout
      title="Create Assignment"
      subtitle="Assign a vehicle to a driver"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Create Assignment' }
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
          Back to Assignments
        </SAPButton>
      }
    >
      <Head title="Create Assignment - Transport" />

      <div className="max-w-4xl mx-auto">
        <form onSubmit={handleSubmit} className="space-y-6">
          <SAPCard title="Create New Assignment" subtitle="Fill in the assignment details">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              {/* Vehicle Selection */}
              <div>
                <SAPSelect
                  label="Select Vehicle"
                  value={data.vehicle_id}
                  onChange={(value) => setData('vehicle_id', value)}
                  options={available_vehicles.map(vehicle => ({
                    value: vehicle.id.toString(),
                    label: `${vehicle.registration_number} - ${vehicle.make_model}`
                  }))}
                  error={errors.vehicle_id}
                  placeholder="Choose a vehicle"
                  required
                />
                {vehicleConflicts.length > 0 && (
                  <SAPAlert
                    variant="warning"
                    title="Vehicle Conflicts"
                  >
                    {vehicleConflicts.join(', ')}
                  </SAPAlert>
                )}
              </div>

              {/* Driver Selection */}
              <div>
                <SAPSelect
                  label="Select Driver"
                  value={data.driver_id}
                  onChange={(value) => setData('driver_id', value)}
                  options={available_drivers
                    .filter(driver => driver.is_available)
                    .map(driver => ({
                      value: driver.id.toString(),
                      label: `${driver.name} (${driver.personal_number})`
                    }))}
                  error={errors.driver_id}
                  placeholder="Choose a driver"
                  required
                />
                {driverConflicts.length > 0 && (
                  <SAPAlert
                    variant="warning"
                    title="Driver Conflicts"
                  >
                    {driverConflicts.join(', ')}
                  </SAPAlert>
                )}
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
                icon={<Plus size={16} />}
              >
                {processing ? 'Creating...' : 'Create Assignment'}
              </SAPButton>
            </div>
          </SAPCard>
        </form>
      </div>
    </DashboardLayout>
  );
}