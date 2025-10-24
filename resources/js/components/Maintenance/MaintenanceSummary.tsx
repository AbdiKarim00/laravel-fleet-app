import React from 'react';
import { router } from '@inertiajs/react';
import { SAPCard, SAPMetricTile, SAPButton } from '@/components/sap';
import { 
  Wrench, 
  AlertTriangle, 
  CheckCircle, 
  Clock, 
  DollarSign,
  TrendingUp,
  Calendar,
  Plus
} from 'lucide-react';

interface MaintenanceStats {
  total_cost_this_month: number;
  average_cost_per_maintenance: number;
  total_maintenance_hours: number;
  completion_rate: number;
}

interface MaintenanceOverview {
  maintenance_due: number;
  overdue: number;
  up_to_date: number;
}

interface MaintenanceSummaryProps {
  overview: MaintenanceOverview;
  stats: MaintenanceStats;
  className?: string;
}

export function MaintenanceSummary({ overview, stats, className = '' }: MaintenanceSummaryProps) {
  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  return (
    <div className={className}>
      <SAPCard
        title="Maintenance Overview"
        subtitle="Current maintenance status and performance metrics"
        actions={
          <SAPButton
            variant="primary"
            size="sm"
            onClick={() => router.visit('/transport/maintenance/schedule')}
            icon={<Plus size={16} />}
          >
            Schedule Maintenance
          </SAPButton>
        }
      >
        {/* Key Metrics */}
        <div style={{ 
          display: 'grid', 
          gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
          gap: 'var(--sap-space-md)',
          marginBottom: 'var(--sap-space-lg)'
        }}>
          <SAPMetricTile
            title="Due Soon"
            value={overview.maintenance_due}
            icon={<Clock size={16} />}
            variant="warning"
            onClick={() => router.visit('/transport/maintenance?filter=due')}
          />

          <SAPMetricTile
            title="Overdue"
            value={overview.overdue}
            icon={<AlertTriangle size={16} />}
            variant="error"
            onClick={() => router.visit('/transport/maintenance?filter=overdue')}
          />

          <SAPMetricTile
            title="Up to Date"
            value={overview.up_to_date}
            icon={<CheckCircle size={16} />}
            variant="success"
          />

          <SAPMetricTile
            title="Completion Rate"
            value={`${stats.completion_rate.toFixed(1)}%`}
            icon={<TrendingUp size={16} />}
            variant="primary"
          />
        </div>

        {/* Financial Metrics */}
        <div style={{ 
          display: 'grid', 
          gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', 
          gap: 'var(--sap-space-md)',
          paddingTop: 'var(--sap-space-md)',
          borderTop: '1px solid var(--sap-border-color)'
        }}>
          <div style={{ textAlign: 'center' }}>
            <div style={{ 
              fontSize: 'var(--sap-font-caption)', 
              color: 'var(--auth-gray-600)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              Cost This Month
            </div>
            <div style={{ 
              fontSize: 'var(--sap-font-header-3)', 
              fontWeight: 'var(--auth-font-bold)',
              color: 'var(--auth-primary)'
            }}>
              {formatCurrency(stats.total_cost_this_month)}
            </div>
          </div>

          <div style={{ textAlign: 'center' }}>
            <div style={{ 
              fontSize: 'var(--sap-font-caption)', 
              color: 'var(--auth-gray-600)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              Average Cost
            </div>
            <div style={{ 
              fontSize: 'var(--sap-font-header-3)', 
              fontWeight: 'var(--auth-font-bold)',
              color: 'var(--auth-gray-700)'
            }}>
              {formatCurrency(stats.average_cost_per_maintenance)}
            </div>
          </div>

          <div style={{ textAlign: 'center' }}>
            <div style={{ 
              fontSize: 'var(--sap-font-caption)', 
              color: 'var(--auth-gray-600)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              Total Hours
            </div>
            <div style={{ 
              fontSize: 'var(--sap-font-header-3)', 
              fontWeight: 'var(--auth-font-bold)',
              color: 'var(--auth-gray-700)'
            }}>
              {stats.total_maintenance_hours.toFixed(1)}h
            </div>
          </div>
        </div>

        {/* Quick Actions */}
        <div style={{ 
          display: 'flex', 
          gap: 'var(--sap-space-sm)',
          paddingTop: 'var(--sap-space-md)',
          borderTop: '1px solid var(--sap-border-color)',
          marginTop: 'var(--sap-space-md)'
        }}>
          <SAPButton
            variant="secondary"
            size="sm"
            onClick={() => router.visit('/transport/maintenance/active')}
            icon={<Wrench size={16} />}
          >
            Active Maintenance
          </SAPButton>

          <SAPButton
            variant="secondary"
            size="sm"
            onClick={() => router.visit('/transport/maintenance/history')}
            icon={<Calendar size={16} />}
          >
            View History
          </SAPButton>

          <SAPButton
            variant="secondary"
            size="sm"
            onClick={() => router.visit('/transport/maintenance/providers')}
            icon={<DollarSign size={16} />}
          >
            Service Providers
          </SAPButton>
        </div>
      </SAPCard>
    </div>
  );
}

export default MaintenanceSummary;