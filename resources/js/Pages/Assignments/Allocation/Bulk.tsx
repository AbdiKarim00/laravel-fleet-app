import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
  SAPPagination,
  SAPAlert,
  SAPSelect,
  SAPInput,
  SAPTextarea
} from '@/components/sap';
import {
  ArrowLeft,
  Upload,
  Download,
  CheckCircle,
  AlertTriangle,
  Users,
  Car,
  Target,
  Shuffle,
  Play,
  Save,
  FileSpreadsheet
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

interface AssignmentForBulk {
  id: number;
  assignment_number: string;
  purpose: string;
  priority: string;
  required_start_date: string;
  status: string;
  driver_id?: number;
  vehicle_id?: number;
}

interface BulkAssignment {
  assignment_id: number;
  driver_id: number;
  vehicle_id: number;
  notes?: string;
}

interface Resource {
  id: number;
  name: string;
  registration_number?: string;
  personal_number?: string;
  available: boolean;
}

interface AssignmentsAllocationBulkProps extends PageProps {
  assignments: AssignmentForBulk[];
  vehicles: Resource[];
  drivers: Resource[];
  filters: {
    priority?: string;
    date_range?: string;
  };
}

interface BulkAllocationForm {
  allocation_notes: string;
  // We'll handle bulk_assignments separately since useForm doesn't handle complex arrays well
}

export default function AssignmentsAllocationBulk({ 
  assignments, 
  vehicles, 
  drivers,
  filters
}: AssignmentsAllocationBulkProps) {
  const { data, setData, post, processing, errors } = useForm<Record<string, any>>({
    allocation_notes: '',
  });

  const [bulkAssignments, setBulkAssignments] = useState<BulkAssignment[]>([]);
  const [showTemplateDownload, setShowTemplateDownload] = useState(false);

  const handleBack = () => {
    router.visit('/transport/assignments/allocation');
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    // Prepare the form data manually
    const formData = new FormData();
    formData.append('allocation_notes', data.allocation_notes || '');
    
    // Add bulk assignments as JSON string
    formData.append('bulk_assignments', JSON.stringify(bulkAssignments));
    
    router.post('/transport/assignments/allocation/bulk', formData, {
      onSuccess: () => {
        router.visit('/transport/assignments/allocation');
      },
      onError: (errors) => {
        console.error('Bulk allocation failed:', errors);
      }
    });
  };

  const handleDriverChange = (assignmentId: number, driverId: number) => {
    const updatedAssignments = [...bulkAssignments];
    const existingIndex = updatedAssignments.findIndex(a => a.assignment_id === assignmentId);
    
    if (existingIndex >= 0) {
      updatedAssignments[existingIndex].driver_id = driverId;
    } else {
      updatedAssignments.push({ assignment_id: assignmentId, driver_id: driverId, vehicle_id: 0 });
    }
    
    setBulkAssignments(updatedAssignments);
  };

  const handleVehicleChange = (assignmentId: number, vehicleId: number) => {
    const updatedAssignments = [...bulkAssignments];
    const existingIndex = updatedAssignments.findIndex(a => a.assignment_id === assignmentId);
    
    if (existingIndex >= 0) {
      updatedAssignments[existingIndex].vehicle_id = vehicleId;
    } else {
      updatedAssignments.push({ assignment_id: assignmentId, driver_id: 0, vehicle_id: vehicleId });
    }
    
    setBulkAssignments(updatedAssignments);
  };

  const handleNotesChange = (assignmentId: number, notes: string) => {
    const updatedAssignments = [...bulkAssignments];
    const existingIndex = updatedAssignments.findIndex(a => a.assignment_id === assignmentId);
    
    if (existingIndex >= 0) {
      updatedAssignments[existingIndex].notes = notes;
    } else {
      updatedAssignments.push({ assignment_id: assignmentId, driver_id: 0, vehicle_id: 0, notes });
    }
    
    setBulkAssignments(updatedAssignments);
  };

  const getPriorityBadgeVariant = (priority: string) => {
    switch (priority.toLowerCase()) {
      case 'emergency':
        return 'error';
      case 'urgent':
        return 'warning';
      case 'high':
        return 'info';
      default:
        return 'neutral';
    }
  };

  const assignmentColumns = [
    {
      key: 'assignment',
      label: 'Assignment',
      render: (_: any, assignment: AssignmentForBulk) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {assignment.assignment_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {assignment.purpose}
          </div>
        </div>
      )
    },
    {
      key: 'priority',
      label: 'Priority',
      render: (_: any, assignment: AssignmentForBulk) => (
        <SAPBadge variant={getPriorityBadgeVariant(assignment.priority)}>
          {assignment.priority}
        </SAPBadge>
      )
    },
    {
      key: 'date',
      label: 'Required Date',
      render: (_: any, assignment: AssignmentForBulk) => (
        <div>
          {format(parseISO(assignment.required_start_date), 'MMM dd, yyyy')}
        </div>
      )
    },
    {
      key: 'driver',
      label: 'Assign Driver',
      render: (_: any, assignment: AssignmentForBulk) => (
        <SAPSelect
          value={bulkAssignments.find(a => a.assignment_id === assignment.id)?.driver_id?.toString() || ''}
          onChange={(value) => handleDriverChange(assignment.id, parseInt(value) || 0)}
          options={[
            { value: '', label: 'Select Driver' },
            ...drivers.filter(d => d.available).map(driver => ({
              value: driver.id.toString(),
              label: `${driver.name} (#${driver.personal_number})`
            }))
          ]}
          placeholder="Select driver"
        />
      )
    },
    {
      key: 'vehicle',
      label: 'Assign Vehicle',
      render: (_: any, assignment: AssignmentForBulk) => (
        <SAPSelect
          value={bulkAssignments.find(a => a.assignment_id === assignment.id)?.vehicle_id?.toString() || ''}
          onChange={(value) => handleVehicleChange(assignment.id, parseInt(value) || 0)}
          options={[
            { value: '', label: 'Select Vehicle' },
            ...vehicles.filter(v => v.available).map(vehicle => ({
              value: vehicle.id.toString(),
              label: `${vehicle.registration_number} - ${vehicle.name}`
            }))
          ]}
          placeholder="Select vehicle"
        />
      )
    },
    {
      key: 'notes',
      label: 'Notes',
      render: (_: any, assignment: AssignmentForBulk) => (
        <SAPTextarea
          value={bulkAssignments.find(a => a.assignment_id === assignment.id)?.notes || ''}
          onChange={(e) => handleNotesChange(assignment.id, e.target.value)}
          placeholder="Allocation notes..."
          rows={2}
        />
      )
    }
  ];

  const completedAssignments = bulkAssignments.filter(a => a.driver_id && a.vehicle_id).length;
  const totalAssignments = assignments.length;

  return (
    <DashboardLayout
      title="Bulk Assignment Allocation"
      subtitle="Allocate multiple assignments at once"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Resource Allocation', href: '/transport/assignments/allocation' },
        { label: 'Bulk Allocation' }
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
          Back to Allocation
        </SAPButton>
      }
    >
      <Head title="Bulk Assignment Allocation - Transport" />

      <div className="max-w-6xl mx-auto">
        <form onSubmit={handleSubmit} className="space-y-6">
          <SAPCard
            title="Bulk Allocation Overview"
            subtitle="Allocate resources to multiple assignments simultaneously"
          >
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
              <div className="text-center p-4 bg-blue-50 rounded-lg">
                <div className="text-2xl font-bold text-blue-700">{totalAssignments}</div>
                <div className="text-sm text-blue-600">Total Assignments</div>
              </div>
              <div className="text-center p-4 bg-green-50 rounded-lg">
                <div className="text-2xl font-bold text-green-700">{completedAssignments}</div>
                <div className="text-sm text-green-600">Fully Allocated</div>
              </div>
              <div className="text-center p-4 bg-yellow-50 rounded-lg">
                <div className="text-2xl font-bold text-yellow-700">{totalAssignments - completedAssignments}</div>
                <div className="text-sm text-yellow-600">Pending Allocation</div>
              </div>
            </div>
            
            <div className="mt-4 flex justify-between items-center">
              <div>
                <SAPButton
                  variant="secondary"
                  onClick={() => setShowTemplateDownload(!showTemplateDownload)}
                  icon={<FileSpreadsheet size={16} />}
                >
                  {showTemplateDownload ? 'Hide Template' : 'Download Template'}
                </SAPButton>
                
                {showTemplateDownload && (
                  <div className="mt-3 p-4 bg-gray-50 rounded-lg">
                    <h4 className="font-medium mb-2">Download CSV Template</h4>
                    <p className="text-sm text-gray-600 mb-3">
                      Upload a CSV file to bulk allocate assignments
                    </p>
                    <div className="flex gap-2">
                      <SAPButton
                        variant="secondary"
                        size="sm"
                        icon={<Download size={14} />}
                      >
                        Assignment Template
                      </SAPButton>
                      <SAPButton
                        variant="secondary"
                        size="sm"
                        icon={<Upload size={14} />}
                      >
                        Upload CSV
                      </SAPButton>
                    </div>
                  </div>
                )}
              </div>
              
              <SAPButton
                type="submit"
                variant="primary"
                disabled={processing || completedAssignments === 0}
                icon={processing ? undefined : <Play size={16} />}
              >
                {processing ? 'Allocating...' : `Allocate ${completedAssignments} Assignments`}
              </SAPButton>
            </div>
          </SAPCard>

          <SAPCard
            title="Assignments for Bulk Allocation"
            subtitle="Select resources for each assignment"
          >
            <SAPTable
              columns={assignmentColumns}
              data={assignments}
              emptyMessage="No assignments found"
              emptyIcon={<Target size={48} style={{ opacity: 0.5 }} />}
            />
          </SAPCard>

          <SAPCard
            title="Allocation Notes"
            subtitle="Add general notes for this bulk allocation"
          >
            <SAPTextarea
              value={data.allocation_notes}
              onChange={(e) => setData('allocation_notes', e.target.value)}
              placeholder="Add any general notes about this bulk allocation..."
              rows={4}
            />
          </SAPCard>
        </form>
      </div>
    </DashboardLayout>
  );
}