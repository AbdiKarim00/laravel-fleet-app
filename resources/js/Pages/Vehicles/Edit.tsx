import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, useForm, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { transportNavigationConfig } from '@/config/transportNavigation';
import SAPCard from '@/components/sap/SAPCard';
import SAPInput from '@/components/sap/SAPInput';
import { SAPButton } from '@/components/sap/SAPButton';
import SAPSelect from '@/components/sap/SAPSelect';
import { ArrowLeft, Save } from 'lucide-react';
import { toast } from 'sonner';



interface VehicleFormData {
  registration_number: string;
  make_model: string;
  year_of_purchase: string;
  asset_condition: string;
  engine_number: string;
  chassis_number: string;
  tag_number: string;
  pv_number: string;
  pool_id: string;
  driver_id: string;
  project_id: string;
  original_location: string;
  current_location: string;
  responsible_officer: string;
  amount: string;
  financed_by: string;
  depreciation_rate: string;
  annual_depreciation: string;
  notes: string;
}

interface Driver {
  id: string;
  name: string;
  personal_number?: string;
}

interface EditVehicleProps extends PageProps {
  vehicle: VehicleFormData & { id: string; original_location: string };
  pools: { id: string; name: string }[];
  drivers: Driver[];
}

export default function Edit({ vehicle, pools, drivers }: EditVehicleProps) {
  const { data, setData, put, processing, errors } = useForm<Partial<VehicleFormData>>({
    registration_number: vehicle.registration_number || '',
    make_model: vehicle.make_model || '',
    year_of_purchase: vehicle.year_of_purchase || '',
    asset_condition: vehicle.asset_condition || '',
    engine_number: vehicle.engine_number || '',
    chassis_number: vehicle.chassis_number || '',
    tag_number: vehicle.tag_number || '',
    pv_number: vehicle.pv_number || '',
    pool_id: vehicle.pool_id || '',
    driver_id: vehicle.driver_id || '',
    project_id: vehicle.project_id || '',
    original_location: vehicle.original_location || '',
    current_location: vehicle.current_location || '',
    responsible_officer: vehicle.responsible_officer || '',
    amount: vehicle.amount || '',
    financed_by: vehicle.financed_by || '',
    depreciation_rate: vehicle.depreciation_rate || '',
    annual_depreciation: vehicle.annual_depreciation || '',
    notes: vehicle.notes || '',
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    put(`/transport/vehicles/${vehicle.id}`, {
      onSuccess: () => {
        toast.success('Vehicle updated successfully!');
        router.visit('/transport/vehicles');
      },
      onError: (err) => {
        toast.error('Failed to update vehicle.');
        console.error(err);
      },
    });
  };

  return (
    <DashboardLayout
      title="Edit Vehicle"
      subtitle={`Update details for ${vehicle.registration_number}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Fleet Management', href: '/transport/vehicles' },
        { label: vehicle.registration_number, href: `/transport/vehicles/${vehicle.id}` },
        { label: 'Edit' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={() => router.visit('/transport/vehicles')}
          icon={<ArrowLeft size={16} />}
        >
          Back to Vehicles
        </SAPButton>
      }
    >
      <Head title={`Edit ${vehicle.registration_number} - Transport`} />
      
      <SAPCard title="Edit Vehicle" subtitle="Update the details of the vehicle.">
        <form onSubmit={handleSubmit} className="space-y-4" noValidate>
            <div>
              <SAPInput
                id="registration_number"
                label="Registration Number"
                value={data.registration_number}
                onChange={(e) => setData('registration_number', e.target.value)}
                error={errors.registration_number}
              />
            </div>
            <div>
              <SAPInput
                id="make_model"
                label="Make & Model"
                value={data.make_model}
                onChange={(e) => setData('make_model', e.target.value)}
                error={errors.make_model}
              />
            </div>
            <div>
              <SAPInput
                id="year_of_purchase"
                label="Year of Purchase"
                type="number"
                min="1900"
                max={new Date().getFullYear() + 1}
                value={data.year_of_purchase}
                onChange={(e) => setData('year_of_purchase', e.target.value)}
                error={errors.year_of_purchase}
                helperText="Enter the year when the vehicle was purchased (e.g., 2020)"
              />
            </div>
            <div>
              <SAPSelect
                label="Asset Condition"
                value={data.asset_condition}
                onChange={(value) => setData('asset_condition', value)}
                options={[
                  { value: 'SERVICEABLE', label: 'Serviceable' },
                  { value: 'UNSERVICEABLE', label: 'Unserviceable' },
                  { value: 'MARKED FOR DISPOSAL', label: 'Marked for Disposal' },
                  { value: 'UNKNOWN', label: 'Unknown' },
                ]}
                placeholder="Select Condition"
                error={errors.asset_condition}
              />
            </div>
            <div>
              <SAPInput
                id="engine_number"
                label="Engine Number"
                value={data.engine_number}
                onChange={(e) => setData('engine_number', e.target.value)}
                error={errors.engine_number}
              />
            </div>
            <div>
              <SAPInput
                id="chassis_number"
                label="Chassis Number"
                value={data.chassis_number}
                onChange={(e) => setData('chassis_number', e.target.value)}
                error={errors.chassis_number}
              />
            </div>
            <div>
              <SAPInput
                id="tag_number"
                label="Tag Number"
                value={data.tag_number}
                onChange={(e) => setData('tag_number', e.target.value)}
                error={errors.tag_number}
              />
            </div>
            <div>
              <SAPInput
                id="pv_number"
                label="PV Number"
                value={data.pv_number}
                onChange={(e) => setData('pv_number', e.target.value)}
                error={errors.pv_number}
              />
            </div>
            {!data.driver_id && !data.project_id && (
              <div>
                <SAPSelect
                  label="Vehicle Pool (Holding Area)"
                  value={data.pool_id}
                  onChange={(value) => setData('pool_id', value)}
                  options={[
                    { value: '', label: 'No Pool Assignment' },
                    ...pools.map(pool => ({ value: pool.id, label: pool.name }))
                  ]}
                  placeholder="Select Pool"
                  error={errors.pool_id}
                  helperText="Pools are holding areas for vehicles not assigned to specific drivers or projects"
                />
              </div>
            )}
            {(data.driver_id || data.project_id) && (
              <div className="p-3 bg-blue-50 rounded-lg">
                <p className="text-sm text-blue-800">
                  <strong>Note:</strong> This vehicle is assigned to a {data.driver_id ? 'driver' : 'project'}, 
                  so it doesn't need a pool assignment. Pools are only for unassigned vehicles.
                </p>
              </div>
            )}
            <div>
              <SAPInput
                id="driver_search"
                label="Assigned Driver"
                type="search"
                value={data.driver_id ? drivers.find(d => d.id === data.driver_id)?.name || '' : ''}
                onChange={(e) => {
                  // This would need to be replaced with a proper autocomplete component
                  // For now, we'll use a simple search that filters the dropdown
                  const searchTerm = e.target.value.toLowerCase();
                  const matchedDriver = drivers.find(d => 
                    d.name.toLowerCase().includes(searchTerm) || 
                    d.personal_number?.toLowerCase().includes(searchTerm)
                  );
                  if (matchedDriver) {
                    setData('driver_id', matchedDriver.id);
                  } else {
                    setData('driver_id', '');
                  }
                }}
                placeholder="Search driver by name or ID... (Leave empty for no assignment)"
                error={errors.driver_id}
                helperText="Start typing to search for a driver. Leave empty if vehicle is not assigned to a specific driver."
              />
              {data.driver_id && (
                <div className="mt-2 p-2 bg-gray-50 rounded text-sm">
                  <strong>Selected:</strong> {drivers.find(d => d.id === data.driver_id)?.name} 
                  ({drivers.find(d => d.id === data.driver_id)?.personal_number})
                  <button 
                    type="button" 
                    onClick={() => setData('driver_id', '')}
                    className="ml-2 text-red-600 hover:text-red-800"
                  >
                    Clear
                  </button>
                </div>
              )}
            </div>
            <div>
              <SAPInput
                id="original_location"
                label="Original Location"
                value={data.original_location}
                onChange={(e) => setData('original_location', e.target.value)}
                error={errors.original_location}
                required
                helperText="The location where the vehicle was initially stationed"
              />
            </div>
            <div>
              <SAPInput
                id="current_location"
                label="Current Location"
                value={data.current_location}
                onChange={(e) => setData('current_location', e.target.value)}
                error={errors.current_location}
                required
                helperText="The current location of the vehicle"
              />
            </div>
            <div>
              <SAPInput
                id="responsible_officer"
                label="Responsible Officer"
                value={data.responsible_officer}
                onChange={(e) => setData('responsible_officer', e.target.value)}
                error={errors.responsible_officer}
                required
              />
            </div>
            <div>
              <SAPInput
                id="amount"
                label="Amount"
                type="number"
                value={data.amount}
                onChange={(e) => setData('amount', e.target.value)}
                error={errors.amount}
              />
            </div>
            <div>
              <SAPInput
                id="financed_by"
                label="Financed By"
                value={data.financed_by}
                onChange={(e) => setData('financed_by', e.target.value)}
                error={errors.financed_by}
              />
            </div>
            <div>
              <SAPInput
                id="depreciation_rate"
                label="Depreciation Rate (%)"
                type="number"
                step="0.01"
                value={data.depreciation_rate}
                onChange={(e) => setData('depreciation_rate', e.target.value)}
                error={errors.depreciation_rate}
              />
            </div>
            <div>
              <SAPInput
                id="annual_depreciation"
                label="Annual Depreciation Amount"
                type="number"
                step="0.01"
                value={data.annual_depreciation}
                onChange={(e) => setData('annual_depreciation', e.target.value)}
                error={errors.annual_depreciation}
              />
            </div>
            <div>
              <SAPInput
                id="notes"
                label="Notes"
                value={data.notes}
                onChange={(e) => setData('notes', e.target.value)}
                error={errors.notes}
              />
            </div>
            <div className="flex gap-4 pt-2">
              <SAPButton
                type="button"
                variant="secondary"
                onClick={() => router.visit('/transport/vehicles')}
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
                {processing ? 'Updating...' : 'Update Vehicle'}
              </SAPButton>
            </div>
          </form>
        </SAPCard>
    </DashboardLayout>
  );
}