import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPInputField,
  SAPSelectField,
  SAPTextareaField,
  SAPAlert,
  SAPBadge
} from '@/components/sap';
import {
  ArrowLeft,
  Car,
  Users,
  Calendar,
  Clock,
  MapPin,
  Plus,
  Trash2,
  CheckCircle
} from 'lucide-react';
import { format, parseISO } from 'date-fns';
import { useState } from 'react';

interface Assignment {
  id: number;
  purpose: string;
  status: string;
  priority: string;
  scheduled_start_time: string;
  scheduled_end_time: string;
  vehicle: {
    id: number;
    make_model: string;
    registration_number: string;
    current_location: string;
  };
  driver: {
    id: number;
    name: string;
    phone: string;
    email: string;
  };
  request?: {
    requestedBy?: {
      id: number;
      name: string;
      email: string;
    };
    department?: {
      id: number;
      name: string;
    };
  };
}

interface TripCreateProps extends PageProps {
  assignment: Assignment;
}

export default function TripCreate({ assignment }: TripCreateProps) {
  const [destinations, setDestinations] = useState(['']);
  const [passengers, setPassengers] = useState([{ name: '', department: '', phone: '' }]);

  const { data, setData, post, processing, errors } = useForm({
    assignment_id: assignment.id,
    departure_location: assignment.vehicle.current_location || '',
    destinations: [''],
    scheduled_departure: '',
    scheduled_return: '',
    passenger_list: [{ name: '', department: '', phone: '' }],
    estimated_distance_km: '',
    trip_notes: '',
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    // Filter out empty destinations and passengers
    const filteredDestinations = destinations.filter(dest => dest.trim() !== '');
    const filteredPassengers = passengers.filter(p => p.name.trim() !== '');
    
    post('/transport/trips', {
      ...data,
      destinations: filteredDestinations,
      passenger_list: filteredPassengers,
    });
  };

  const addDestination = () => {
    setDestinations([...destinations, '']);
  };

  const removeDestination = (index: number) => {
    if (destinations.length > 1) {
      const newDestinations = destinations.filter((_, i) => i !== index);
      setDestinations(newDestinations);
      setData('destinations', newDestinations);
    }
  };

  const updateDestination = (index: number, value: string) => {
    const newDestinations = [...destinations];
    newDestinations[index] = value;
    setDestinations(newDestinations);
    setData('destinations', newDestinations);
  };

  const addPassenger = () => {
    setPassengers([...passengers, { name: '', department: '', phone: '' }]);
  };

  const removePassenger = (index: number) => {
    const newPassengers = passengers.filter((_, i) => i !== index);
    setPassengers(newPassengers);
    setData('passenger_list', newPassengers);
  };

  const updatePassenger = (index: number, field: string, value: string) => {
    const newPassengers = [...passengers];
    newPassengers[index] = { ...newPassengers[index], [field]: value };
    setPassengers(newPassengers);
    setData('passenger_list', newPassengers);
  };

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case 'emergency': return 'error';
      case 'urgent': return 'warning';
      case 'high': return 'info';
      case 'normal': return 'success';
      case 'low': return 'neutral';
      default: return 'neutral';
    }
  };

  return (
    <DashboardLayout
      title="Schedule Trip"
      subtitle={`Create trip dispatch for Assignment #${assignment.id}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Trip Management', href: '/transport/trips' },
        { label: 'Schedule Trip' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={() => router.visit('/transport/trips')}
          icon={<ArrowLeft size={16} />}
        >
          Back to Trips
        </SAPButton>
      }
    >
      <Head title={`Schedule Trip - Assignment #${assignment.id}`} />

      <div className="space-y-6">
        {/* Assignment Details */}
        <SAPCard title="Assignment Details">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <h3 className="text-lg font-semibold mb-4">Assignment Information</h3>
              <div className="space-y-3">
                <div>
                  <label className="text-sm font-medium text-gray-600">Purpose</label>
                  <p className="text-sm">{assignment.purpose}</p>
                </div>
                <div>
                  <label className="text-sm font-medium text-gray-600">Requested By</label>
                  <p className="text-sm">
                    {assignment.request?.requestedBy?.name} • {assignment.request?.department?.name}
                  </p>
                </div>
                <div className="flex gap-4">
                  <div>
                    <label className="text-sm font-medium text-gray-600">Priority</label>
                    <div className="mt-1">
                      <SAPBadge variant={getPriorityColor(assignment.priority)}>
                        {assignment.priority}
                      </SAPBadge>
                    </div>
                  </div>
                  <div>
                    <label className="text-sm font-medium text-gray-600">Status</label>
                    <div className="mt-1">
                      <SAPBadge variant="info">
                        {assignment.status}
                      </SAPBadge>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div>
              <h3 className="text-lg font-semibold mb-4">Allocated Resources</h3>
              <div className="space-y-3">
                <div className="flex items-center gap-2">
                  <Car size={16} className="text-blue-600" />
                  <div>
                    <div className="font-medium">{assignment.vehicle.make_model}</div>
                    <div className="text-sm text-gray-500">{assignment.vehicle.registration_number}</div>
                    <div className="text-xs text-gray-400">Location: {assignment.vehicle.current_location}</div>
                  </div>
                </div>
                <div className="flex items-center gap-2">
                  <Users size={16} className="text-green-600" />
                  <div>
                    <div className="font-medium">{assignment.driver.name}</div>
                    <div className="text-sm text-gray-500">{assignment.driver.phone}</div>
                    <div className="text-xs text-gray-400">{assignment.driver.email}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </SAPCard>

        {/* Trip Scheduling Form */}
        <SAPCard title="Trip Schedule" subtitle="Define trip details, route, and passengers">
          <form onSubmit={handleSubmit} className="space-y-6">
            {/* Basic Trip Information */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              <SAPInputField
                label="Departure Location"
                value={data.departure_location}
                onChange={(e) => setData('departure_location', e.target.value)}
                error={errors.departure_location}
                required
                placeholder="e.g., Ministry HQ, Nairobi"
              />
              
              <SAPInputField
                label="Estimated Distance (km)"
                type="number"
                value={data.estimated_distance_km}
                onChange={(e) => setData('estimated_distance_km', e.target.value)}
                error={errors.estimated_distance_km}
                placeholder="e.g., 250"
              />
            </div>

            {/* Schedule */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              <SAPInputField
                label="Scheduled Departure"
                type="datetime-local"
                value={data.scheduled_departure}
                onChange={(e) => setData('scheduled_departure', e.target.value)}
                error={errors.scheduled_departure}
                required
              />
              
              <SAPInputField
                label="Scheduled Return"
                type="datetime-local"
                value={data.scheduled_return}
                onChange={(e) => setData('scheduled_return', e.target.value)}
                error={errors.scheduled_return}
                required
              />
            </div>

            {/* Destinations */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                Destinations <span className="text-red-500">*</span>
              </label>
              <div className="space-y-2">
                {destinations.map((destination, index) => (
                  <div key={index} className="flex gap-2">
                    <div className="flex-1">
                      <SAPInputField
                        label=""
                        value={destination}
                        onChange={(e) => updateDestination(index, e.target.value)}
                        placeholder={`Destination ${index + 1}`}
                        error={errors[`destinations.${index}`]}
                      />
                    </div>
                    {destinations.length > 1 && (
                      <SAPButton
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => removeDestination(index)}
                        icon={<Trash2 size={16} />}
                        title="Remove destination"
                      />
                    )}
                  </div>
                ))}
                <SAPButton
                  type="button"
                  variant="secondary"
                  size="sm"
                  onClick={addDestination}
                  icon={<Plus size={16} />}
                >
                  Add Destination
                </SAPButton>
              </div>
            </div>

            {/* Passengers */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                Passengers (Optional)
              </label>
              <div className="space-y-4">
                {passengers.map((passenger, index) => (
                  <div key={index} className="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 border rounded-lg">
                    <SAPInputField
                      label="Name"
                      value={passenger.name}
                      onChange={(e) => updatePassenger(index, 'name', e.target.value)}
                      placeholder="Full name"
                    />
                    <SAPInputField
                      label="Department"
                      value={passenger.department}
                      onChange={(e) => updatePassenger(index, 'department', e.target.value)}
                      placeholder="Department"
                    />
                    <SAPInputField
                      label="Phone"
                      value={passenger.phone}
                      onChange={(e) => updatePassenger(index, 'phone', e.target.value)}
                      placeholder="+254..."
                    />
                    <div className="flex items-end">
                      <SAPButton
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => removePassenger(index)}
                        icon={<Trash2 size={16} />}
                        title="Remove passenger"
                      />
                    </div>
                  </div>
                ))}
                <SAPButton
                  type="button"
                  variant="secondary"
                  size="sm"
                  onClick={addPassenger}
                  icon={<Plus size={16} />}
                >
                  Add Passenger
                </SAPButton>
              </div>
            </div>

            {/* Trip Notes */}
            <SAPTextareaField
              label="Trip Notes"
              value={data.trip_notes}
              onChange={(e) => setData('trip_notes', e.target.value)}
              error={errors.trip_notes}
              placeholder="Special instructions, route notes, or other important information..."
              rows={3}
            />

            {/* Submit Button */}
            <div className="flex justify-end gap-4">
              <SAPButton
                type="button"
                variant="secondary"
                onClick={() => router.visit('/transport/trips')}
              >
                Cancel
              </SAPButton>
              <SAPButton
                type="submit"
                variant="primary"
                loading={processing}
                disabled={!data.departure_location || destinations.filter(d => d.trim()).length === 0 || !data.scheduled_departure || !data.scheduled_return}
                icon={<CheckCircle size={16} />}
              >
                {processing ? 'Scheduling...' : 'Schedule Trip'}
              </SAPButton>
            </div>
          </form>
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}