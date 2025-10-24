import React, { useState } from 'react';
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
import { ArrowLeft, Save, Car, User, Calendar } from 'lucide-react';
import { toast } from 'sonner';

interface Vehicle {
  id: string;
  registration_number: string;
  make_model: string;
  year_of_purchase: number;
}

interface Driver {
  id: string;
  name: string;
  personal_number: string;
}

interface CreateAssignmentProps extends PageProps {
  available_vehicles: Vehicle[];
  available_drivers: Driver[];
  driver_suggestions: Driver[];
  preselected_vehicle?: string;
  preselected_driver?: string;
  assignment_priorities: Record<string, { name: string; weight: number }>;
}

export default function Create({
  available_vehicles,
  available_drivers,
  driver_suggestions,
  preselected_vehicle,
  preselected_driver,
  assignment_priorities
}: CreateAssignmentProps) {
  const { data, setData, post, processing, errors } = useForm({
    vehicle_id: preselected_vehicle || '',
    driver_id: preselected_driver || '',
    start_date: '',
    expected_end_date: '',
    priority: 'normal',
    purpose: '',
    pickup_location: '',
    destination: '',
    notes: '',
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/transport/assignments', {
      onSuccess: () => {
        toast.success('Assignment created successfully!');
        router.visit('/transport/assignments');
      },
      onError: (err) => {
        toast.error('Failed to create assignment.');
        console.error(err);
      },
    });
  };

  const priorityOptions = Object.entries(assignment_priorities).map(([key, priorityData]) => ({
    value: key,
    label: priorityData.name
  }));

  const vehicleOptions = available_vehicles.map(vehicle => ({
    value: vehicle.id,
    label: `${vehicle.registration_number} - ${vehicle.make_model} (${vehicle.year_of_purchase})`
  }));

  const driverOptions = available_drivers.map(driver => ({
    value: driver.id,
    label: `${driver.name} (${driver.personal_number})`
  }));

  return (
    <DashboardLayout
      title="Create Assignment"
      subtitle="Create a new vehicle assignment"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignments', href: '/transport/assignments' },
        { label: 'Create' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          type="button"
          variant="secondary"
          onClick={() => router.visit('/transport/assignments')}
          icon={<ArrowLeft size={16} />}
        >
          Back to Assignments
        </SAPButton>
      }
    >
      <Head title="Create Assignment - Transport" />
      
      <SAPCard title="Assignment Details" subtitle="Fill in the assignment information">
        <form onSubmit={handleSubmit} className="space-y-6">
          {/* Vehicle and Driver Selection */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <SAPSelect
                label="Vehicle"
                value={data.vehicle_id}
                onChange={(value) => setData('vehicle_id', value)}
                options={[
                  { value: '', label: 'Select a vehicle' },
                  ...vehicleOptions
                ]}
                placeholder="Select Vehicle"
                error={errors.vehicle_id}
                required
              />
            </div>
            <div>
              <SAPSelect
                label="Driver"
                value={data.driver_id}
                onChange={(value) => setData('driver_id', value)}
                options={[
                  { value: '', label: 'Select a driver' },
                  ...driverOptions
                ]}
                placeholder="Select Driver"
                error={errors.driver_id}
                required
              />
            </div>
          </div>

          {/* Driver Suggestions */}
          {driver_suggestions.length > 0 && (
            <SAPAlert
              variant="info"
              title="Recommended Drivers"
            >
              Based on the selected vehicle, we recommend these drivers: {driver_suggestions.map(d => d.name).join(', ')}
            </SAPAlert>
          )}

          {/* Assignment Details */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <SAPInput
                id="start_date"
                label="Start Date"
                type="datetime-local"
                value={data.start_date}
                onChange={(e) => setData('start_date', e.target.value)}
                error={errors.start_date}
                required
                icon={<Calendar size={16} />}
              />
            </div>
            <div>
              <SAPInput
                id="expected_end_date"
                label="Expected End Date"
                type="datetime-local"
                value={data.expected_end_date}
                onChange={(e) => setData('expected_end_date', e.target.value)}
                error={errors.expected_end_date}
                icon={<Calendar size={16} />}
              />
            </div>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <SAPSelect
                label="Priority"
                value={data.priority}
                onChange={(value) => setData('priority', value)}
                options={priorityOptions}
                placeholder="Select Priority"
                error={errors.priority}
                required
              />
            </div>
            <div>
              <SAPInput
                id="purpose"
                label="Purpose"
                value={data.purpose}
                onChange={(e) => setData('purpose', e.target.value)}
                error={errors.purpose}
                placeholder="e.g., Official duty, Transport service"
                required
              />
            </div>
          </div>

          {/* Location Details */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <SAPInput
                id="pickup_location"
                label="Pickup Location"
                value={data.pickup_location}
                onChange={(e) => setData('pickup_location', e.target.value)}
                error={errors.pickup_location}
                placeholder="Starting point"
              />
            </div>
            <div>
              <SAPInput
                id="destination"
                label="Destination"
                value={data.destination}
                onChange={(e) => setData('destination', e.target.value)}
                error={errors.destination}
                placeholder="End point"
              />
            </div>
          </div>

          {/* Notes */}
          <div>
            <SAPTextarea
              id="notes"
              label="Notes"
              value={data.notes}
              onChange={(e) => setData('notes', e.target.value)}
              error={errors.notes}
              placeholder="Additional information or special requirements"
              rows={4}
            />
          </div>

          {/* Form Actions */}
          <div className="flex gap-4 pt-4">
            <SAPButton
              type="button"
              variant="secondary"
              onClick={() => router.visit('/transport/assignments')}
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
              {processing ? 'Creating...' : 'Create Assignment'}
            </SAPButton>
          </div>
        </form>
      </SAPCard>
    </DashboardLayout>
  );
}