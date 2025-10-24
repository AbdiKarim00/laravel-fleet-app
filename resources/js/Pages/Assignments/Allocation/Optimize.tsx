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
  SAPInput
} from '@/components/sap';
import {
  ArrowLeft,
  Zap,
  CheckCircle,
  AlertTriangle,
  Users,
  Car,
  Target,
  Shuffle,
  Play,
  Save,
  Download
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';

interface AssignmentForOptimization {
  id: number;
  assignment_number: string;
  purpose: string;
  priority: string;
  required_start_date: string;
  status: string;
  driver?: {
    name: string;
    personal_number: string;
  };
  vehicle?: {
    registration_number: string;
    make_model: string;
  };
  optimization_score?: number;
}

interface OptimizationResult {
  assignment_id: number;
  driver_id: number;
  vehicle_id: number;
  score: number;
  reason: string;
}

interface ResourceAllocation {
  vehicles: Array<{
    id: number;
    registration_number: string;
    make_model: string;
    available: boolean;
  }>;
  drivers: Array<{
    id: number;
    name: string;
    personal_number: string;
    available: boolean;
  }>;
}

interface AssignmentsAllocationOptimizeProps extends PageProps {
  assignments: AssignmentForOptimization[];
  resources: ResourceAllocation;
  optimizationResults: OptimizationResult[];
  filters: {
    priority?: string;
    date_range?: string;
    optimization_criteria?: string;
  };
}

export default function AssignmentsAllocationOptimize({ 
  assignments, 
  resources, 
  optimizationResults,
  filters
}: AssignmentsAllocationOptimizeProps) {
  const { data, setData, post, processing, errors } = useForm({
    assignment_ids: assignments?.map(a => a.id) || [],
    optimization_criteria: filters.optimization_criteria || 'hybrid',
    limit_results: 10,
  });

  const [selectedAssignments, setSelectedAssignments] = useState<number[]>(data.assignment_ids);
  const [optimizationCriteria, setOptimizationCriteria] = useState(data.optimization_criteria);

  const handleBack = () => {
    router.visit('/transport/assignments/allocation');
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/transport/assignments/allocation/optimize', {
      onSuccess: () => {
        // Refresh the page to show results
        router.reload();
      },
      onError: (errors) => {
        console.error('Optimization failed:', errors);
      }
    });
  };

  const handleSelectAll = () => {
    if (selectedAssignments.length === assignments.length) {
      setSelectedAssignments([]);
      setData('assignment_ids', []);
    } else {
      const allIds = assignments.map(a => a.id);
      setSelectedAssignments(allIds);
      setData('assignment_ids', allIds);
    }
  };

  const handleSelectAssignment = (assignmentId: number) => {
    const newSelection = selectedAssignments.includes(assignmentId)
      ? selectedAssignments.filter(id => id !== assignmentId)
      : [...selectedAssignments, assignmentId];
    
    setSelectedAssignments(newSelection);
    setData('assignment_ids', newSelection);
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
      key: 'select',
      label: (
        <input
          type="checkbox"
          checked={selectedAssignments.length === assignments.length && assignments.length > 0}
          onChange={handleSelectAll}
        />
      ),
      render: (_: any, assignment: AssignmentForOptimization) => (
        <input
          type="checkbox"
          checked={selectedAssignments.includes(assignment.id)}
          onChange={() => handleSelectAssignment(assignment.id)}
        />
      )
    },
    {
      key: 'assignment',
      label: 'Assignment',
      render: (_: any, assignment: AssignmentForOptimization) => (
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
      key: 'current',
      label: 'Current Allocation',
      render: (_: any, assignment: AssignmentForOptimization) => (
        <div>
          {assignment.driver ? (
            <div>
              <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
                {assignment.driver.name}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {assignment.vehicle?.registration_number || 'No vehicle'}
              </div>
            </div>
          ) : (
            <SAPBadge variant="warning">Unassigned</SAPBadge>
          )}
        </div>
      )
    },
    {
      key: 'priority',
      label: 'Priority',
      render: (_: any, assignment: AssignmentForOptimization) => (
        <SAPBadge variant={getPriorityBadgeVariant(assignment.priority)}>
          {assignment.priority}
        </SAPBadge>
      )
    },
    {
      key: 'date',
      label: 'Required Date',
      render: (_: any, assignment: AssignmentForOptimization) => (
        <div>
          {format(parseISO(assignment.required_start_date), 'MMM dd, yyyy')}
        </div>
      )
    }
  ];

  const resultColumns = [
    {
      key: 'assignment',
      label: 'Assignment',
      render: (_: any, result: OptimizationResult) => {
        const assignment = assignments.find(a => a.id === result.assignment_id);
        return (
          <div>
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
              {assignment?.assignment_number || 'Unknown'}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              {assignment?.purpose || ''}
            </div>
          </div>
        );
      }
    },
    {
      key: 'suggested',
      label: 'Suggested Allocation',
      render: (_: any, result: OptimizationResult) => {
        const driver = resources.drivers.find(d => d.id === result.driver_id);
        const vehicle = resources.vehicles.find(v => v.id === result.vehicle_id);
        return (
          <div>
            <div style={{ fontWeight: 'var(--auth-font-medium)', marginBottom: 'var(--sap-space-xs)' }}>
              {driver?.name || 'Unknown Driver'}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              {vehicle?.registration_number || 'Unknown Vehicle'}
            </div>
          </div>
        );
      }
    },
    {
      key: 'score',
      label: 'Optimization Score',
      render: (_: any, result: OptimizationResult) => (
        <div className="flex items-center gap-2">
          <div className="font-medium">{result.score.toFixed(2)}</div>
          {result.score > 8 && <CheckCircle className="h-4 w-4 text-green-500" />}
          {result.score < 5 && <AlertTriangle className="h-4 w-4 text-yellow-500" />}
        </div>
      )
    },
    {
      key: 'reason',
      label: 'Reason',
      render: (_: any, result: OptimizationResult) => (
        <div className="text-sm">{result.reason}</div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Optimize Resource Allocation"
      subtitle="AI-powered assignment optimization"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Resource Allocation', href: '/transport/assignments/allocation' },
        { label: 'Optimize' }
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
      <Head title="Optimize Resource Allocation - Transport" />

      <div className="max-w-6xl mx-auto">
        <form onSubmit={handleSubmit} className="space-y-6">
          <SAPCard
            title="Optimization Parameters"
            subtitle="Configure optimization criteria and constraints"
          >
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
              <div>
                <SAPSelect
                  label="Optimization Criteria"
                  value={optimizationCriteria}
                  onChange={(value) => {
                    setOptimizationCriteria(value);
                    setData('optimization_criteria', value);
                  }}
                  options={[
                    { value: 'cost', label: 'Minimize Cost' },
                    { value: 'efficiency', label: 'Maximize Efficiency' },
                    { value: 'distance', label: 'Minimize Distance' },
                    { value: 'hybrid', label: 'Hybrid Optimization' }
                  ]}
                  placeholder="Select optimization criteria"
                />
              </div>
              
              <div>
                <SAPInput
                  label="Limit Results"
                  type="number"
                  value={data.limit_results}
                  onChange={(e) => setData('limit_results', parseInt(e.target.value) || 10)}
                  min="1"
                  max="100"
                />
              </div>
              
              <div className="flex items-end">
                <SAPButton
                  type="submit"
                  variant="primary"
                  disabled={processing || selectedAssignments.length === 0}
                  icon={processing ? undefined : <Zap size={16} />}
                >
                  {processing ? 'Optimizing...' : 'Run Optimization'}
                </SAPButton>
              </div>
            </div>
            
            {selectedAssignments.length === 0 && (
              <SAPAlert
                variant="warning"
                title="No Assignments Selected"
              >
                Please select at least one assignment to optimize.
              </SAPAlert>
            )}
          </SAPCard>

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <SAPCard
              title={`Assignments for Optimization (${selectedAssignments.length})`}
              subtitle="Select assignments to optimize"
            >
              <SAPTable
                columns={assignmentColumns}
                data={assignments}
                emptyMessage="No assignments found"
                emptyIcon={<Target size={48} style={{ opacity: 0.5 }} />}
              />
            </SAPCard>

            <SAPCard
              title="Available Resources"
              subtitle="Current resource availability"
            >
              <div className="space-y-4">
                <div>
                  <h4 className="font-medium text-gray-900 mb-2">Available Vehicles ({resources.vehicles.filter(v => v.available).length})</h4>
                  <div className="max-h-40 overflow-y-auto">
                    {resources.vehicles.filter(v => v.available).map(vehicle => (
                      <div key={vehicle.id} className="flex items-center justify-between py-2 border-b border-gray-100">
                        <div>
                          <div className="font-medium">{vehicle.registration_number}</div>
                          <div className="text-sm text-gray-600">{vehicle.make_model}</div>
                        </div>
                        <SAPBadge variant="success">Available</SAPBadge>
                      </div>
                    ))}
                  </div>
                </div>
                
                <div>
                  <h4 className="font-medium text-gray-900 mb-2">Available Drivers ({resources.drivers.filter(d => d.available).length})</h4>
                  <div className="max-h-40 overflow-y-auto">
                    {resources.drivers.filter(d => d.available).map(driver => (
                      <div key={driver.id} className="flex items-center justify-between py-2 border-b border-gray-100">
                        <div>
                          <div className="font-medium">{driver.name}</div>
                          <div className="text-sm text-gray-600">#{driver.personal_number}</div>
                        </div>
                        <SAPBadge variant="success">Available</SAPBadge>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </SAPCard>
          </div>
        </form>

        {optimizationResults && optimizationResults.length > 0 && (
          <SAPCard
            title="Optimization Results"
            subtitle="AI-generated allocation suggestions"
            actions={
              <div className="flex gap-2">
                <SAPButton
                  variant="secondary"
                  icon={<Save size={16} />}
                >
                  Save Results
                </SAPButton>
                <SAPButton
                  variant="primary"
                  icon={<Play size={16} />}
                >
                  Apply Optimizations
                </SAPButton>
              </div>
            }
          >
            <SAPTable
              columns={resultColumns}
              data={optimizationResults}
              emptyMessage="No optimization results available"
              emptyIcon={<Zap size={48} style={{ opacity: 0.5 }} />}
            />
            
            <div className="mt-6 flex justify-end gap-3">
              <SAPButton
                variant="secondary"
                icon={<Download size={16} />}
              >
                Export Results
              </SAPButton>
              <SAPButton
                variant="primary"
                icon={<Shuffle size={16} />}
              >
                Re-optimize
              </SAPButton>
            </div>
          </SAPCard>
        )}
      </div>
    </DashboardLayout>
  );
}