import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPBadge, useToast } from '@/components/sap';
import { ArrowLeft, Edit, FileText, Calendar, DollarSign, MapPin, User, Settings, UserPlus, AlertTriangle } from 'lucide-react';
import { Vehicle, PageProps } from '@/types';
import { getConditionBadgeVariant, getConditionDisplayName } from '@/utils/vehicleConditions';
import SAPAssignDriverModalV2 from '@/components/sap/modals/SAPAssignDriverModalV2';
import SAPEndAssignmentModal from '@/components/sap/modals/SAPEndAssignmentModal';
import SAPAssignmentHistoryModal from '@/components/sap/modals/SAPAssignmentHistoryModal';
import SAPScheduleMaintenanceModal from '@/components/sap/modals/SAPScheduleMaintenanceModal';
import React, { useState } from 'react';

interface Assignment {
  id: number;
  driver: { id: number; name: string; personal_number: string };
  start_date: string;
  end_date?: string;
  status: string;
  purpose?: string;
}

interface Props extends PageProps {
  vehicle: Vehicle & {
    driver?: { id: number; name: string; personal_number: string };
    pool?: { id: number; name: string; location: string };
    project?: { id: number; name: string };
    // Insurance-related fields used by this page
    insurance_policy_number?: string;
    insurance_company?: string;
    insurance_expiry?: string | null;
    active_insurance_renewal?: {
      status: 'pending' | 'approved' | 'rejected';
    } | null;
    recentAssignments?: Array<{
      id: number;
      driver: { name: string };
      start_date: string;
      end_date: string;
      status: string;
    }>;
    maintenances?: Array<{
      id: number;
      type: string;
      scheduled_date: string;
      status: string;
    }>;
    fuelLogs?: Array<{
      id: number;
      date: string;
      amount: number;
      cost: number;
    }>;
  };
  currentAssignment?: Assignment;
  previousAssignment?: Assignment;
}

export default function VehiclesShow({ vehicle, currentAssignment, previousAssignment }: Props) {
  const [showAssignModal, setShowAssignModal] = useState(false);
  const [showEndAssignmentModal, setShowEndAssignmentModal] = useState(false);
  const [showAssignmentHistoryModal, setShowAssignmentHistoryModal] = useState(false);
  const [showMaintenanceModal, setShowMaintenanceModal] = useState(false);
  const [isAssigning, setIsAssigning] = useState(false);
  const [isEndingAssignment, setIsEndingAssignment] = useState(false);
  
  // Toast notifications
  const toast = useToast();

  // Check if vehicle is in unusable condition
  const isVehicleUnusable = ['UNSERVICEABLE', 'MAINTENANCE', 'MARKED FOR DISPOSAL'].includes(vehicle.asset_condition);

  const formatCurrency = (amount: number | null) => {
    if (!amount) return 'N/A';
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const formatDate = (date: string | null) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('en-KE');
  };

  const handleAssignDriver = async (driverId: number, assignmentData: any) => {
    if (isVehicleUnusable) {
      const confirmed = window.confirm(
        `Warning: This vehicle is in ${vehicle.asset_condition} condition. Are you sure you want to assign a driver?`
      );
      if (!confirmed) return;
    }

    setIsAssigning(true);
    try {
      await router.post(`/transport/vehicles/${vehicle.id}/assign-driver`, {
        driver_id: driverId,
        ...assignmentData
      }, {
        onSuccess: () => {
          setShowAssignModal(false);
          toast.showSuccess('Driver assigned successfully! Assignment is now active.');
          // Force page reload to get fresh data
          router.reload({ only: ['currentAssignment', 'previousAssignment', 'recentAssignments'] });
        },
        onError: (errors) => {
          console.error('Failed to assign driver:', errors);
          if (errors.driver_id) {
            toast.showError(`Driver assignment error: ${errors.driver_id[0]}`);
          } else if (errors.error) {
            toast.showError(errors.error);
          } else {
            toast.showError('Failed to assign driver. Please try again.');
          }
        }
      });
    } catch (error) {
      console.error('Failed to assign driver:', error);
      toast.showError('An unexpected error occurred while assigning driver.');
    } finally {
      setIsAssigning(false);
    }
  };

  const handleEndAssignment = async (endData: any) => {
    setIsEndingAssignment(true);
    try {
      await router.post(`/transport/vehicles/${vehicle.id}/end-assignment`, endData, {
        onSuccess: () => {
          setShowEndAssignmentModal(false);
          setIsEndingAssignment(false);
          toast.showSuccess('Assignment ended successfully! Vehicle is now available for reassignment.');
          // Force page reload to get fresh data
          router.reload({ only: ['currentAssignment', 'previousAssignment', 'recentAssignments'] });
        },
        onError: (errors) => {
          setIsEndingAssignment(false);
          console.error('Failed to end assignment:', errors);
          
          // Show user-friendly error message via toast
          if (errors.error) {
            toast.showError(errors.error);
          } else if (errors.assignment_id) {
            toast.showError(`Assignment validation error: ${errors.assignment_id[0]}`);
          } else if (errors.end_reason) {
            toast.showError(`Please select an end reason: ${errors.end_reason[0]}`);
          } else if (errors.end_date) {
            toast.showError(`Invalid end date: ${errors.end_date[0]}`);
          } else {
            toast.showError('Failed to end assignment. Please check the form and try again.');
          }
        }
      });
    } catch (error) {
      setIsEndingAssignment(false);
      console.error('Failed to end assignment:', error);
      toast.showError('An unexpected error occurred. Please try again.');
    }
  };

  const handleScheduleMaintenance = async (maintenanceData: any) => {
    try {
      await router.post(`/transport/vehicles/${vehicle.id}/schedule-maintenance`, maintenanceData);
      setShowMaintenanceModal(false);
    } catch (error) {
      console.error('Failed to schedule maintenance:', error);
    }
  };

  // Mock data - in real app this would come from props
  const mockDrivers = [
    { id: 1, name: 'John Doe', personal_number: 'EMP001', license_number: 'DL123456', status: 'active' },
    { id: 2, name: 'Jane Smith', personal_number: 'EMP002', license_number: 'DL789012', status: 'active' },
    { id: 3, name: 'Mike Johnson', personal_number: 'EMP003', license_number: 'DL345678', status: 'inactive' },
  ];

  const mockAssignmentHistory = [
    ...(currentAssignment ? [currentAssignment] : []),
    ...(previousAssignment ? [previousAssignment] : []),
    ...(vehicle.recentAssignments || [])
  ];

  return (
    <DashboardLayout
      title="Vehicle Details"
      subtitle={`${vehicle.registration_number} - ${vehicle.make_model || 'Unknown Make/Model'}`}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Fleet Management', href: '/transport/vehicles' },
        { label: vehicle.registration_number }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div className="flex gap-2">
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/vehicles')}
            icon={<ArrowLeft size={16} />}
          >
            Back to Vehicles
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={() => router.visit(`/transport/vehicles/${vehicle.id}/edit`)}
            icon={<Edit size={16} />}
          >
            Edit Vehicle
          </SAPButton>
        </div>
      }
    >
      <Head title={`${vehicle.registration_number} - Transport`} />
      
      <div className="space-y-6">
        {/* Vehicle Status Header */}
        <div className="flex items-center gap-4 p-4 bg-white rounded-lg border">
          <div className="flex-1">
            <h2 className="text-2xl font-bold">{vehicle.registration_number}</h2>
            <p className="text-gray-600">{vehicle.make_model || 'Unknown Make/Model'}</p>
          </div>
          <SAPBadge variant={getConditionBadgeVariant(vehicle.asset_condition)}>
            {getConditionDisplayName(vehicle.asset_condition)}
          </SAPBadge>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Main Information */}
          <div className="lg:col-span-2 space-y-6">
            {/* Basic Details */}
            <SAPCard
              title="Vehicle Details"
              subtitle="Basic vehicle information and specifications"
              icon={<Settings size={20} />}
            >
              <div className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Registration Number</p>
                    <p className="text-lg font-semibold">{vehicle.registration_number}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Make/Model</p>
                    <p>{vehicle.make_model || 'N/A'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Engine Number</p>
                    <p>{vehicle.engine_number || 'N/A'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Chassis Number</p>
                    <p>{vehicle.chassis_number || 'N/A'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Year of Purchase</p>
                    <p>{vehicle.year_of_purchase || 'N/A'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Condition</p>
                    <div>
                      <SAPBadge variant={getConditionBadgeVariant(vehicle.asset_condition)}>
                        {getConditionDisplayName(vehicle.asset_condition)}
                      </SAPBadge>
                    </div>
                  </div>
                </div>

                {vehicle.notes && (
                  <div className="pt-4 border-t">
                    <p className="text-sm font-medium text-muted-foreground mb-2">Notes</p>
                    <p className="text-sm">{vehicle.notes}</p>
                  </div>
                )}
              </div>
            </SAPCard>

            {/* Insurance Information */}
            <SAPCard
              title="Insurance Information"
              subtitle="Insurance policy details and renewal status"
              icon={<FileText size={20} />}
            >
              <div className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Policy Number</p>
                    <p className="font-semibold">{vehicle.insurance_policy_number || 'N/A'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Insurance Company</p>
                    <p>{vehicle.insurance_company || 'N/A'}</p>
                  </div>
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Expiry Date</p>
                    <p>{formatDate(vehicle.insurance_expiry || null)}</p>
                  </div>
                </div>
                <div className="space-y-2">
                  <div className="flex items-center gap-2">
                    {vehicle.active_insurance_renewal && (
                      <SAPBadge
                        variant={
                          vehicle.active_insurance_renewal.status === 'pending'
                            ? 'warning'
                            : vehicle.active_insurance_renewal.status === 'approved'
                            ? 'success'
                            : 'error'
                        }
                      >
                        {vehicle.active_insurance_renewal.status.charAt(0).toUpperCase() +
                          vehicle.active_insurance_renewal.status.slice(1)}
                      </SAPBadge>
                    )}
                  </div>
                  {/* Insurance renewal functionality would go here if component exists */}
                </div>
              </div>
            </SAPCard>

            {/* Financial Information */}
            <SAPCard
              title="Financial Information"
              subtitle="Purchase details and depreciation information"
              icon={<DollarSign size={20} />}
            >
              <div className="grid grid-cols-2 gap-4">
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Purchase Amount</p>
                  <p className="text-lg font-semibold">{formatCurrency(vehicle.amount)}</p>
                </div>
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Financed By</p>
                  <p>{vehicle.financed_by || 'N/A'}</p>
                </div>
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Depreciation Rate</p>
                  <p>{vehicle.depreciation_rate ? `${vehicle.depreciation_rate}%` : 'N/A'}</p>
                </div>
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Annual Depreciation</p>
                  <p>{formatCurrency(vehicle.annual_depreciation)}</p>
                </div>
              </div>
            </SAPCard>

            {/* Recent Assignments */}
            {vehicle.recentAssignments && vehicle.recentAssignments.length > 0 && (
              <SAPCard
                title="Recent Assignments"
                subtitle="Recent driver assignments for this vehicle"
                icon={<Calendar size={20} />}
              >
                <div className="space-y-3">
                  {vehicle.recentAssignments.slice(0, 5).map((assignment, index) => (
                    <div key={`assignment-${assignment.id}-${index}`} className="flex justify-between items-center p-3 border rounded-lg">
                      <div>
                        <p className="font-medium">{assignment.driver.name}</p>
                        <p className="text-sm text-muted-foreground">
                          {formatDate(assignment.start_date)} - {formatDate(assignment.end_date)}
                        </p>
                      </div>
                      <SAPBadge variant={assignment.status === 'active' ? 'success' : 'neutral'}>
                        {assignment.status}
                      </SAPBadge>
                    </div>
                  ))}
                </div>
              </SAPCard>
            )}
          </div>

          {/* Sidebar */}
          <div className="space-y-6">
            {/* Current Assignment */}
            <SAPCard
              title="Current Assignment"
              subtitle="Currently assigned driver"
              icon={<User size={20} />}
            >
              {currentAssignment ? (
                <div className="space-y-3">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="font-medium">{currentAssignment.driver.name}</p>
                      <p className="text-sm text-muted-foreground">{currentAssignment.driver.personal_number}</p>
                      <p className="text-xs text-gray-500">
                        Assigned: {formatDate(currentAssignment.start_date)}
                      </p>
                      {currentAssignment.purpose && (
                        <p className="text-xs text-gray-600 mt-1">
                          Purpose: {currentAssignment.purpose}
                        </p>
                      )}
                    </div>
                    <SAPBadge variant="success">Assigned</SAPBadge>
                  </div>
                  <div className="flex gap-2">
                    <SAPButton 
                      variant="secondary" 
                      size="sm" 
                      className="flex-1"
                      onClick={() => {
                        if (currentAssignment?.driver?.id) {
                          router.visit(`/transport/drivers/${currentAssignment.driver.id}`);
                        }
                      }}
                    >
                      View Profile
                    </SAPButton>
                    <SAPButton 
                      variant="secondary" 
                      size="sm" 
                      className="flex-1"
                      onClick={() => setShowEndAssignmentModal(true)}
                      disabled={isEndingAssignment}
                    >
                      End Assignment
                    </SAPButton>
                  </div>
                </div>
              ) : (
                <div className="text-center py-4">
                  {isVehicleUnusable && (
                    <div className="mb-3 p-2 bg-red-50 border border-red-200 rounded text-xs text-red-700 flex items-center gap-1">
                      <AlertTriangle size={12} />
                      Vehicle condition: {vehicle.asset_condition}
                    </div>
                  )}
                  <p className="text-muted-foreground mb-3">No driver assigned</p>
                  <SAPButton 
                    variant="primary"
                    onClick={() => setShowAssignModal(true)}
                    icon={<UserPlus size={16} />}
                  >
                    Assign Driver
                  </SAPButton>
                </div>
              )}
            </SAPCard>

            {/* Previous Assignment */}
            {previousAssignment && (
              <SAPCard
                title="Previous Assignment"
                subtitle="Last assigned driver"
                icon={<User size={20} />}
              >
                <div className="space-y-2">
                  <div>
                    <p className="font-medium">{previousAssignment.driver.name}</p>
                    <p className="text-sm text-muted-foreground">{previousAssignment.driver.personal_number}</p>
                    <p className="text-xs text-gray-500">
                      {formatDate(previousAssignment.start_date)} - {formatDate(previousAssignment.end_date)}
                    </p>
                    {previousAssignment.purpose && (
                      <p className="text-xs text-gray-600 mt-1">
                        Purpose: {previousAssignment.purpose}
                      </p>
                    )}
                  </div>
                  <SAPButton 
                    variant="secondary" 
                    size="sm" 
                    className="w-full"
                    onClick={() => setShowAssignmentHistoryModal(true)}
                  >
                    View Assignment History
                  </SAPButton>
                </div>
              </SAPCard>
            )}

            {/* Location & Pool */}
            <SAPCard
              title="Location & Pool"
              subtitle="Current location and pool assignment"
              icon={<MapPin size={20} />}
            >
              <div className="space-y-4">
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Current Location</p>
                  <p>{vehicle.current_location || 'Unknown'}</p>
                </div>
                {vehicle.pool && (
                  <div>
                    <p className="text-sm font-medium text-muted-foreground">Vehicle Pool</p>
                    <p>{vehicle.pool.name}</p>
                    <p className="text-sm text-muted-foreground">{vehicle.pool.location}</p>
                  </div>
                )}
                <div>
                  <p className="text-sm font-medium text-muted-foreground">Responsible Officer</p>
                  <p>{vehicle.responsible_officer || 'N/A'}</p>
                </div>
              </div>
            </SAPCard>

            {/* Quick Actions */}
            <SAPCard
              title="Quick Actions"
              subtitle="Common vehicle management tasks"
            >
              <div className="space-y-2">
                <SAPButton 
                  variant="secondary" 
                  className="w-full justify-start" 
                  icon={<Calendar size={16} />}
                  onClick={() => setShowMaintenanceModal(true)}
                >
                  Schedule Maintenance
                </SAPButton>
                <SAPButton 
                  variant="secondary" 
                  className="w-full justify-start" 
                  icon={<FileText size={16} />}
                  onClick={() => router.visit(`/transport/vehicles/${vehicle.id}/reports`)}
                >
                  View Reports
                </SAPButton>
                <SAPButton 
                  variant="secondary" 
                  className="w-full justify-start" 
                  icon={<User size={16} />}
                  onClick={() => setShowAssignmentHistoryModal(true)}
                >
                  Assignment History
                </SAPButton>
              </div>
            </SAPCard>
          </div>
        </div>
      </div>

      {/* Assign Driver Modal */}
      <SAPAssignDriverModalV2
        isOpen={showAssignModal}
        onClose={() => setShowAssignModal(false)}
        onAssign={handleAssignDriver}
        vehicleId={vehicle.id}
        vehicleRegistration={vehicle.registration_number}
        vehicleCondition={vehicle.asset_condition}
        isLoading={isAssigning}
      />

      {/* End Assignment Modal */}
      {currentAssignment && (
        <SAPEndAssignmentModal
          isOpen={showEndAssignmentModal}
          onClose={() => setShowEndAssignmentModal(false)}
          onEndAssignment={handleEndAssignment}
          assignment={currentAssignment}
          vehicleRegistration={vehicle.registration_number}
          isLoading={isEndingAssignment}
        />
      )}

      {/* Assignment History Modal */}
      <SAPAssignmentHistoryModal
        isOpen={showAssignmentHistoryModal}
        onClose={() => setShowAssignmentHistoryModal(false)}
        vehicleRegistration={vehicle.registration_number}
        assignments={mockAssignmentHistory}
      />

      {/* Schedule Maintenance Modal */}
      <SAPScheduleMaintenanceModal
        isOpen={showMaintenanceModal}
        onClose={() => setShowMaintenanceModal(false)}
        onSchedule={handleScheduleMaintenance}
        vehicleId={vehicle.id}
        vehicleRegistration={vehicle.registration_number}
        vehicleCondition={vehicle.asset_condition}
      />
    </DashboardLayout>
  );
}