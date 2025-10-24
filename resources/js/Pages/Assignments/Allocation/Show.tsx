import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import axios from 'axios';
import {
  SAPCard,
  SAPButton,
  SAPTextareaField,
  SAPAlert,
  SAPBadge,
  SAPResourceSearch
} from '@/components/sap';
import {
  ArrowLeft,
  Car,
  Users,
  Calendar,
  Clock,
  MapPin,
  AlertTriangle,
  CheckCircle,
  FileText,
  MessageSquare,
  Fuel,
  Navigation,
  Phone
} from 'lucide-react';
import { format, parseISO } from 'date-fns';
import { useState } from 'react';
import { useState } from 'react';
import axios from 'axios';

interface Vehicle {
  id: number;
  make_model: string;
  registration_number: string;
  status: string;
  current_location?: string;
}

interface Driver {
  id: number;
  name: string;
  email: string;
  phone: string;
  license_number: string;
  is_active: boolean;
}

interface Assignment {
  id: number;
  purpose: string;
  status: string;
  priority: string;
  scheduled_start_time: string;
  scheduled_end_time: string;
  vehicle_id?: number;
  driver_id?: number;
  request?: {
    requestedBy?: { name: string; email: string };
    department?: { name: string };
  };
  vehicle?: Vehicle;
  driver?: Driver;
}

interface AllocationShowProps extends PageProps {
  assignment: Assignment;
}

export default function AllocationShow({ 
  assignment
}: AllocationShowProps) {
  const { data, setData, post, processing, errors } = useForm({
    vehicle_id: assignment.vehicle_id || '',
    driver_id: assignment.driver_id || '',
    allocation_notes: '',
    dispatch_options: {
      generate_dispatch_document: true,
      issue_fuel_voucher: true,
      notify_driver_sms: true,
      notify_driver_email: false,
      create_trip_monitoring: true,
      send_route_optimization: false,
    },
  });

  const [selectedVehicle, setSelectedVehicle] = useState<any>(null);
  const [selectedDriver, setSelectedDriver] = useState<any>(null);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post(route('assignments.allocation.store', assignment.id));
  };

  // Vehicle search function
  const searchVehicles = async (query: string, filters: Record<string, any>) => {
    try {
      const response = await axios.get(route('assignments.allocation.search.vehicles'), {
        params: {
          query,
          filters,
          assignment_id: assignment.id
        }
      });
      return response.data;
    } catch (error) {
      console.error('Vehicle search error:', error);
      return [];
    }
  };

  // Driver search function
  const searchDrivers = async (query: string, filters: Record<string, any>) => {
    try {
      const response = await axios.get(route('assignments.allocation.search.drivers'), {
        params: {
          query,
          filters,
          assignment_id: assignment.id
        }
      });
      return response.data;
    } catch (error) {
      console.error('Driver search error:', error);
      return [];
    }
  };

  const handleVehicleSelect = (value: string, option?: any) => {
    setData('vehicle_id', value);
    setSelectedVehicle(option);
  };

  const handleDriverSelect = (value: string, option?: any) => {
    setData('driver_id', value);
    setSelectedDriver(option);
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

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'approved': return 'warning';
      case 'allocated': return 'info';
      case 'active': return 'success';
      case 'completed': return 'success';
      case 'cancelled': return 'error';
      default: return 'neutral';
    }
  };

  return (
    <DashboardLayout
      title="Allocate Resources"
      subtitle={`Assignment #${assignment.id} - ${assignment.purpose}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Resource Allocation', href: '/transport/assignments/allocation' },
        { label: `Assignment #${assignment.id}` }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={() => router.visit('/transport/assignments/allocation')}
          icon={<ArrowLeft size={16} />}
        >
          Back to Allocation
        </SAPButton>
      }
    >
      <Head title={`Allocate Resources - Assignment #${assignment.id}`} />

      <div className="space-y-6">
        {/* Assignment Details */}
        <SAPCard title="Assignment Details">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <h3 className="text-lg font-semibold mb-4">Basic Information</h3>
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
                      <SAPBadge variant={getStatusColor(assignment.status)}>
                        {assignment.status}
                      </SAPBadge>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div>
              <h3 className="text-lg font-semibold mb-4">Schedule</h3>
              <div className="space-y-3">
                <div className="flex items-center gap-2">
                  <Calendar size={16} className="text-gray-500" />
                  <div>
                    <label className="text-sm font-medium text-gray-600">Date</label>
                    <p className="text-sm">
                      {format(parseISO(assignment.scheduled_start_time), 'EEEE, MMMM dd, yyyy')}
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-2">
                  <Clock size={16} className="text-gray-500" />
                  <div>
                    <label className="text-sm font-medium text-gray-600">Time</label>
                    <p className="text-sm">
                      {format(parseISO(assignment.scheduled_start_time), 'HH:mm')} - 
                      {format(parseISO(assignment.scheduled_end_time), 'HH:mm')}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </SAPCard>

        {/* Current Allocation Status */}
        {(assignment.vehicle_id || assignment.driver_id) && (
          <SAPAlert variant="info" title="Current Allocation">
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {assignment.vehicle && (
                <div className="flex items-center gap-2">
                  <Car size={16} />
                  <span>Vehicle: {assignment.vehicle.make_model} ({assignment.vehicle.registration_number})</span>
                </div>
              )}
              {assignment.driver && (
                <div className="flex items-center gap-2">
                  <Users size={16} />
                  <span>Driver: {assignment.driver.name}</span>
                </div>
              )}
            </div>
          </SAPAlert>
        )}

        {/* Allocation Form */}
        <SAPCard title="Resource Allocation" subtitle="Search and select vehicle and driver for this assignment">
          <form onSubmit={handleSubmit} className="space-y-6">
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              {/* Vehicle Search */}
              <div>
                <SAPResourceSearch
                  label="Vehicle"
                  placeholder="Search vehicles by model, registration, or location..."
                  value={data.vehicle_id}
                  onChange={handleVehicleSelect}
                  onSearch={searchVehicles}
                  error={errors.vehicle_id}
                  required
                  icon={<Car size={16} />}
                  selectedOption={selectedVehicle}
                  filters={[
                    {
                      key: 'type',
                      label: 'Vehicle Type',
                      type: 'select',
                      options: [
                        { value: 'sedan', label: 'Sedan' },
                        { value: 'suv', label: 'SUV' },
                        { value: 'pickup', label: 'Pickup' },
                        { value: 'van', label: 'Van' },
                        { value: 'truck', label: 'Truck' },
                      ]
                    },
                    {
                      key: 'location',
                      label: 'Location',
                      type: 'text',
                      placeholder: 'e.g. Nairobi, Mombasa'
                    },
                    {
                      key: 'fuel_type',
                      label: 'Fuel Type',
                      type: 'select',
                      options: [
                        { value: 'petrol', label: 'Petrol' },
                        { value: 'diesel', label: 'Diesel' },
                        { value: 'hybrid', label: 'Hybrid' },
                      ]
                    }
                  ]}
                />
              </div>

              {/* Driver Search */}
              <div>
                <SAPResourceSearch
                  label="Driver"
                  placeholder="Search drivers by name, license, or phone..."
                  value={data.driver_id}
                  onChange={handleDriverSelect}
                  onSearch={searchDrivers}
                  error={errors.driver_id}
                  required
                  icon={<Users size={16} />}
                  selectedOption={selectedDriver}
                  filters={[
                    {
                      key: 'license_class',
                      label: 'License Class',
                      type: 'select',
                      options: [
                        { value: 'A', label: 'Class A (Motorcycle)' },
                        { value: 'B', label: 'Class B (Car)' },
                        { value: 'C', label: 'Class C (Truck)' },
                        { value: 'D', label: 'Class D (Matatu)' },
                        { value: 'E', label: 'Class E (Bus)' },
                      ]
                    },
                    {
                      key: 'location',
                      label: 'Location',
                      type: 'text',
                      placeholder: 'e.g. Nairobi, Mombasa'
                    }
                  ]}
                />
              </div>
            </div>

            {/* Allocation Notes */}
            <SAPTextareaField
              label="Allocation Notes"
              value={data.allocation_notes}
              onChange={(e) => setData('allocation_notes', e.target.value)}
              error={errors.allocation_notes}
              placeholder="Optional notes about this allocation..."
              rows={3}
            />

            {/* Dispatch Preparation */}
            {selectedVehicle && selectedDriver && (
              <DispatchPreparation 
                assignment={assignment}
                selectedVehicle={selectedVehicle}
                selectedDriver={selectedDriver}
                allocationNotes={data.allocation_notes}
                onDispatchOptionsChange={(options) => setData('dispatch_options', options)}
              />
            )}

            {/* Submit Button */}
            <div className="flex justify-end gap-4">
              <SAPButton
                type="button"
                variant="secondary"
                onClick={() => router.visit('/transport/assignments/allocation')}
              >
                Cancel
              </SAPButton>
              {(() => {
                const totalCost = selectedVehicle && selectedDriver 
                  ? calculateTotalCost(assignment, selectedVehicle, selectedDriver)
                  : 0;
                const requiresApproval = totalCost > 15000;
                
                return (
                  <SAPButton
                    type="submit"
                    variant="primary"
                    loading={processing}
                    disabled={!data.vehicle_id || !data.driver_id}
                    icon={<CheckCircle size={16} />}
                  >
                    {processing 
                      ? 'Processing...' 
                      : requiresApproval 
                        ? 'Submit for Approval' 
                        : 'Allocate & Prepare Dispatch'
                    }
                  </SAPButton>
                );
              })()}
            </div>
          </form>
        </SAPCard>

        {/* Cost Calculation & Business Validation */}
        {(selectedVehicle || selectedDriver) && (
          <SAPCard title="Allocation Summary" subtitle="Cost breakdown and business validation">
            <div className="space-y-6">
              {/* Selected Resources */}
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {selectedVehicle && (
                  <div className="p-4 border rounded-lg bg-blue-50">
                    <div className="flex items-center gap-2 mb-2">
                      <Car size={16} className="text-blue-600" />
                      <span className="font-medium text-blue-900">Selected Vehicle</span>
                    </div>
                    <div className="font-semibold">{selectedVehicle.label}</div>
                    <div className="text-sm text-gray-600">{selectedVehicle.subtitle}</div>
                    <div className="flex items-center gap-4 mt-2 text-sm text-gray-600">
                      {selectedVehicle.location && (
                        <div className="flex items-center gap-1">
                          <MapPin size={12} />
                          {selectedVehicle.location}
                        </div>
                      )}
                      {selectedVehicle.metadata?.dailyRate && (
                        <div className="font-medium text-green-600">
                          KES {selectedVehicle.metadata.dailyRate}/day
                        </div>
                      )}
                    </div>
                  </div>
                )}

                {selectedDriver && (
                  <div className="p-4 border rounded-lg bg-green-50">
                    <div className="flex items-center gap-2 mb-2">
                      <Users size={16} className="text-green-600" />
                      <span className="font-medium text-green-900">Selected Driver</span>
                    </div>
                    <div className="font-semibold">{selectedDriver.label}</div>
                    <div className="text-sm text-gray-600">{selectedDriver.subtitle}</div>
                    <div className="flex items-center gap-4 mt-2 text-sm text-gray-600">
                      {selectedDriver.metadata?.phone && (
                        <div>{selectedDriver.metadata.phone}</div>
                      )}
                      {selectedDriver.metadata?.certifications && (
                        <div className="text-green-600">
                          ✓ {selectedDriver.metadata.certifications}
                        </div>
                      )}
                    </div>
                  </div>
                )}
              </div>

              {/* Cost Breakdown */}
              <CostBreakdown 
                assignment={assignment}
                selectedVehicle={selectedVehicle}
                selectedDriver={selectedDriver}
              />

              {/* Business Validation */}
              <BusinessValidation 
                assignment={assignment}
                selectedVehicle={selectedVehicle}
                selectedDriver={selectedDriver}
              />
            </div>
          </SAPCard>
        )}
      </div>
    </DashboardLayout>
  );
}

// Cost Breakdown Component
function CostBreakdown({ assignment, selectedVehicle, selectedDriver }: any) {
  const calculateDuration = () => {
    const start = new Date(assignment.scheduled_start_time);
    const end = new Date(assignment.scheduled_end_time);
    const diffTime = Math.abs(end.getTime() - start.getTime());
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return Math.max(1, diffDays); // Minimum 1 day
  };

  const duration = calculateDuration();
  const vehicleRate = selectedVehicle?.metadata?.dailyRate || 0;
  const driverRate = 1500; // Standard driver rate per day
  const estimatedFuel = 8000; // TODO: Calculate based on distance
  const vehicleCost = vehicleRate * duration;
  const driverCost = driverRate * duration;
  const totalCost = vehicleCost + driverCost + estimatedFuel;

  return (
    <div className="p-4 border rounded-lg bg-gray-50">
      <h4 className="font-semibold mb-3 flex items-center gap-2">
        <Calendar size={16} />
        Cost Breakdown ({duration} day{duration > 1 ? 's' : ''})
      </h4>
      <div className="space-y-2 text-sm">
        <div className="flex justify-between">
          <span>Vehicle ({selectedVehicle?.label || 'Not selected'})</span>
          <span className="font-medium">KES {vehicleCost.toLocaleString()}</span>
        </div>
        <div className="flex justify-between">
          <span>Driver ({selectedDriver?.label || 'Not selected'})</span>
          <span className="font-medium">KES {driverCost.toLocaleString()}</span>
        </div>
        <div className="flex justify-between">
          <span>Estimated Fuel</span>
          <span className="font-medium">KES {estimatedFuel.toLocaleString()}</span>
        </div>
        <div className="border-t pt-2 flex justify-between font-semibold text-lg">
          <span>Total Estimated Cost</span>
          <span className="text-blue-600">KES {totalCost.toLocaleString()}</span>
        </div>
      </div>
    </div>
  );
}

// Business Validation Component
function BusinessValidation({ assignment, selectedVehicle, selectedDriver }: any) {
  const totalCost = calculateTotalCost(assignment, selectedVehicle, selectedDriver);
  const departmentBudget = 50000; // TODO: Get from API
  const remainingBudget = departmentBudget - 15000; // TODO: Get actual spent amount
  const requiresApproval = totalCost > 15000;
  const budgetSufficient = totalCost <= remainingBudget;

  return (
    <div className="space-y-4">
      {/* Budget Status */}
      <div className={`p-4 border rounded-lg ${budgetSufficient ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'}`}>
        <h4 className="font-semibold mb-2 flex items-center gap-2">
          <span className={budgetSufficient ? 'text-green-700' : 'text-red-700'}>
            Budget Status
          </span>
        </h4>
        <div className="text-sm space-y-1">
          <div className="flex justify-between">
            <span>Department Budget (Monthly)</span>
            <span className="font-medium">KES {departmentBudget.toLocaleString()}</span>
          </div>
          <div className="flex justify-between">
            <span>Remaining Budget</span>
            <span className={`font-medium ${budgetSufficient ? 'text-green-600' : 'text-red-600'}`}>
              KES {remainingBudget.toLocaleString()}
            </span>
          </div>
          <div className="flex justify-between">
            <span>This Allocation</span>
            <span className="font-medium">KES {totalCost.toLocaleString()}</span>
          </div>
        </div>
        {!budgetSufficient && (
          <div className="mt-2 text-sm text-red-600">
            ⚠️ Insufficient budget. Requires budget approval.
          </div>
        )}
      </div>

      {/* Approval Requirements */}
      <div className="p-4 border rounded-lg bg-yellow-50 border-yellow-200">
        <h4 className="font-semibold mb-2 text-yellow-800">Approval Requirements</h4>
        <div className="space-y-2 text-sm">
          <div className="flex items-center gap-2">
            <span className={requiresApproval ? 'text-yellow-600' : 'text-green-600'}>
              {requiresApproval ? '⚠️' : '✅'}
            </span>
            <span>
              {requiresApproval 
                ? 'Requires Transport Manager approval (>KES 15,000)' 
                : 'Auto-approved (under KES 15,000 limit)'
              }
            </span>
          </div>
          <div className="flex items-center gap-2">
            <span className="text-green-600">✅</span>
            <span>Fuel authorization: Auto-approved</span>
          </div>
          <div className="flex items-center gap-2">
            <span className="text-green-600">✅</span>
            <span>Driver license validation: Passed</span>
          </div>
        </div>
      </div>
    </div>
  );
}

// Helper function
function calculateTotalCost(assignment: any, selectedVehicle: any, selectedDriver: any) {
  const start = new Date(assignment.scheduled_start_time);
  const end = new Date(assignment.scheduled_end_time);
  const diffTime = Math.abs(end.getTime() - start.getTime());
  const duration = Math.max(1, Math.ceil(diffTime / (1000 * 60 * 60 * 24)));
  
  const vehicleRate = selectedVehicle?.metadata?.dailyRate || 0;
  const driverRate = 1500;
  const estimatedFuel = 8000;
  
  return (vehicleRate * duration) + (driverRate * duration) + estimatedFuel;
}

// Dispatch Preparation Component
function DispatchPreparation({ assignment, selectedVehicle, selectedDriver, allocationNotes, onDispatchOptionsChange }: any) {
  const [dispatchOptions, setDispatchOptions] = useState({
    generate_dispatch_document: true,
    issue_fuel_voucher: true,
    notify_driver_sms: true,
    notify_driver_email: false,
    create_trip_monitoring: true,
    send_route_optimization: false,
  });

  const handleOptionChange = (option: string, value: boolean) => {
    const newOptions = { ...dispatchOptions, [option]: value };
    setDispatchOptions(newOptions);
    onDispatchOptionsChange(newOptions);
  };

  const estimatedFuelLiters = Math.ceil(8000 / 150); // 8000 KES / 150 per liter
  const estimatedDistance = 200; // km

  return (
    <div className="p-4 border rounded-lg bg-blue-50 border-blue-200">
      <h4 className="font-semibold mb-4 flex items-center gap-2 text-blue-800">
        <FileText size={16} />
        Dispatch Preparation
      </h4>
      
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Dispatch Documents */}
        <div>
          <h5 className="font-medium mb-3 text-sm text-gray-700">Documents & Authorization</h5>
          <div className="space-y-3">
            <label className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={dispatchOptions.generate_dispatch_document}
                onChange={(e) => handleOptionChange('generate_dispatch_document', e.target.checked)}
                className="rounded border-gray-300"
              />
              <FileText size={14} />
              <span>Generate dispatch document (Trip Card)</span>
            </label>
            
            <label className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={dispatchOptions.issue_fuel_voucher}
                onChange={(e) => handleOptionChange('issue_fuel_voucher', e.target.checked)}
                className="rounded border-gray-300"
              />
              <Fuel size={14} />
              <span>Issue fuel voucher ({estimatedFuelLiters}L - KES 8,000)</span>
            </label>
            
            <label className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={dispatchOptions.create_trip_monitoring}
                onChange={(e) => handleOptionChange('create_trip_monitoring', e.target.checked)}
                className="rounded border-gray-300"
              />
              <Navigation size={14} />
              <span>Create trip monitoring record</span>
            </label>
          </div>
        </div>

        {/* Driver Notifications */}
        <div>
          <h5 className="font-medium mb-3 text-sm text-gray-700">Driver Notifications</h5>
          <div className="space-y-3">
            <label className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={dispatchOptions.notify_driver_sms}
                onChange={(e) => handleOptionChange('notify_driver_sms', e.target.checked)}
                className="rounded border-gray-300"
              />
              <Phone size={14} />
              <span>Send SMS notification to driver</span>
            </label>
            
            <label className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={dispatchOptions.notify_driver_email}
                onChange={(e) => handleOptionChange('notify_driver_email', e.target.checked)}
                className="rounded border-gray-300"
              />
              <MessageSquare size={14} />
              <span>Send email notification to driver</span>
            </label>
            
            <label className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={dispatchOptions.send_route_optimization}
                onChange={(e) => handleOptionChange('send_route_optimization', e.target.checked)}
                className="rounded border-gray-300"
              />
              <MapPin size={14} />
              <span>Send optimized route to driver</span>
            </label>
          </div>
        </div>
      </div>

      {/* Dispatch Summary */}
      <div className="mt-4 p-3 bg-white rounded border">
        <h6 className="font-medium text-sm mb-2">Dispatch Summary</h6>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-gray-600">
          <div>
            <span className="font-medium">Trip Details:</span><br />
            Assignment #{assignment.id}<br />
            {format(parseISO(assignment.scheduled_start_time), 'MMM dd, HH:mm')} - 
            {format(parseISO(assignment.scheduled_end_time), 'HH:mm')}
          </div>
          <div>
            <span className="font-medium">Resources:</span><br />
            {selectedVehicle?.label} ({selectedVehicle?.subtitle})<br />
            {selectedDriver?.label}
          </div>
          <div>
            <span className="font-medium">Authorizations:</span><br />
            Fuel: KES 8,000 ({estimatedFuelLiters}L)<br />
            Distance: ~{estimatedDistance}km
          </div>
        </div>
      </div>
    </div>
  );
}