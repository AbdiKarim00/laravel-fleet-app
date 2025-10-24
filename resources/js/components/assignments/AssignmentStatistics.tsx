import React from 'react';
import { AssignmentStatistics as IAssignmentStatistics } from '@/types/assignment';
import SAPMetricTile from '@/components/sap/SAPMetricTile';
import SAPCard from '@/components/sap/SAPCard';
import { Car, Users, Clock, AlertTriangle, CheckCircle, TrendingUp } from 'lucide-react';

interface AssignmentStatisticsProps {
  statistics: IAssignmentStatistics;
  loading?: boolean;
}

export function AssignmentStatistics({ statistics, loading = false }: AssignmentStatisticsProps) {
  if (loading) {
    return (
      <div className="assignment-statistics loading">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          {[...Array(8)].map((_, i) => (
            <div key={i} className="animate-pulse">
              <div className="h-24 bg-gray-200 rounded-lg"></div>
            </div>
          ))}
        </div>
      </div>
    );
  }

  if (!statistics) {
    return (
      <div className="assignment-statistics">
        <div className="text-center py-8 text-gray-500">
          No statistics available
        </div>
      </div>
    );
  }

  const vehicleUtilizationColor = statistics.vehicles.assignment_rate >= 80 ? 'success' : 
                                 statistics.vehicles.assignment_rate >= 60 ? 'warning' : 'error';

  const driverUtilizationColor = statistics.drivers.utilization_rate >= 80 ? 'success' : 
                                statistics.drivers.utilization_rate >= 60 ? 'warning' : 'error';

  return (
    <div className="assignment-statistics">
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        {/* Vehicle Statistics */}
        <SAPMetricTile
          title="Total Vehicles"
          value={statistics.vehicles.total}
          icon={<Car size={20} />}
          color="info"
          subtitle={`${statistics.vehicles.assigned} assigned, ${statistics.vehicles.unassigned} available`}
        />

        <SAPMetricTile
          title="Assigned Vehicles"
          value={statistics.vehicles.assigned}
          icon={<Car size={20} />}
          color="info"
          subtitle={`${statistics.vehicles.assignment_rate}% utilization`}
        />

        {/* Driver Statistics */}
        <SAPMetricTile
          title="Available Drivers"
          value={statistics.drivers.without_assignments}
          icon={<Users size={20} />}
          color="success"
          subtitle={`${statistics.drivers.total} total drivers`}
        />

        <SAPMetricTile
          title="Assigned Drivers"
          value={statistics.drivers.with_assignments}
          icon={<Users size={20} />}
          color="info"
          subtitle={`${statistics.drivers.utilization_rate}% utilization`}
        />

        {/* Assignment Statistics */}
        <SAPMetricTile
          title="Active Assignments"
          value={statistics.assignments.total_active}
          icon={<Clock size={20} />}
          color="info"
          subtitle="Currently ongoing"
        />

        <SAPMetricTile
          title="Completed Assignments"
          value={statistics.assignments.total_completed}
          icon={<CheckCircle size={20} />}
          color="success"
          subtitle="Successfully finished"
        />

        <SAPMetricTile
          title="Average Duration"
          value={`${statistics.assignments.avg_duration_days} days`}
          icon={<Clock size={20} />}
          color="neutral"
          subtitle="Per assignment"
        />

        <SAPMetricTile
          title="Overdue Assignments"
          value={statistics.assignments.overdue_count || 0}
          icon={<AlertTriangle size={20} />}
          color={statistics.assignments.overdue_count > 0 ? 'error' : 'success'}
          subtitle={statistics.assignments.expiring_soon_count > 0 ? 
            `${statistics.assignments.expiring_soon_count} expiring soon` : 
            'All on track'
          }
        />
      </div>

      {/* Recent Assignments */}
      {statistics.recent_assignments && statistics.recent_assignments.length > 0 && (
        <SAPCard className="mt-6">
          <div className="assignment-recent-header">
            <h3 className="text-lg font-medium">Recent Assignments</h3>
            <span className="text-sm text-gray-600">Last 30 days</span>
          </div>
          
          <div className="assignment-recent-list">
            {statistics.recent_assignments.slice(0, 5).map((assignment) => (
              <div key={assignment.id} className="assignment-recent-item">
                <div className="assignment-recent-info">
                  <div className="font-medium">
                    {assignment.vehicle?.registration_number} → {assignment.driver?.name}
                  </div>
                  <div className="text-sm text-gray-600">
                    {assignment.purpose} • {new Date(assignment.start_date).toLocaleDateString()}
                  </div>
                </div>
                <div className="assignment-recent-status">
                  <span className={`assignment-status-badge assignment-status-${assignment.status}`}>
                    {assignment.status}
                  </span>
                </div>
              </div>
            ))}
          </div>
        </SAPCard>
      )}
    </div>
  );
}

export default AssignmentStatistics;