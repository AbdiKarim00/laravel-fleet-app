import React, { useState, useEffect } from 'react';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { TransportDashboardData } from '@/types/transport';
import { SAPCard, SAPButton, SAPBadge } from '@/components/sap';
import {
  TransportMetricCard,
  TransportStatusCard,
  TransportQuickActionCard,
  TransportRequestCard,
} from '@/components/transport';
import {
  TransportDonutChart,
  TransportLineChart,
  TransportBarChart,
} from '@/components/transport/TransportCharts';
import { TransportDataAdapter } from '@/utils/transportDataAdapter';
import {
  Car,
  Users,
  Wrench,
  AlertTriangle,
  CheckCircle,
  Clock,
  BarChart3,
  FileText,
  RefreshCw,
  Eye,
  TrendingUp,
} from 'lucide-react';

interface TransportDashboardAdaptedProps extends PageProps {
  dashboardData: TransportDashboardData;
  preferences?: any;
  helpContent?: any;
}

/**
 * Example of transport dashboard using adapted admin dashboard components
 * This demonstrates how to reuse admin dashboard patterns for transport data
 */
export default function TransportDashboardAdapted({
  auth,
  dashboardData,
  preferences,
  helpContent,
}: TransportDashboardAdaptedProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [autoRefresh, setAutoRefresh] = useState(false);

  // Auto-refresh functionality (same as admin dashboard)
  useEffect(() => {
    let interval: NodeJS.Timeout;
    if (autoRefresh) {
      interval = setInterval(() => {
        router.reload({
          only: ['dashboardData'],
        });
      }, 120000); // 2 minutes
    }
    return () => {
      if (interval) clearInterval(interval);
    };
  }, [autoRefresh]);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      },
    });
  };

  // Adapt transport data using the adapter utility
  const fleetMetrics = TransportDataAdapter.getFleetMetrics(dashboardData);
  const vehicleStatusItems = TransportDataAdapter.getVehicleStatusItems(dashboardData);
  const driverStatusItems = TransportDataAdapter.getDriverStatusItems(dashboardData);
  const quickActions = TransportDataAdapter.getQuickActions(dashboardData);
  const trendCharts = TransportDataAdapter.getTrendCharts(dashboardData);

  return (
    <>
      <Head title="Transport Operations - Fleet Management" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        
        {/* Header Actions (same pattern as admin dashboard) */}
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <div>
            <h1 style={{ fontSize: 'var(--sap-font-header-1)', margin: 0, marginBottom: '4px' }}>
              Transport Operations
            </h1>
            <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-600)', margin: 0 }}>
              Fleet management and transportation oversight
            </p>
          </div>
          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', alignItems: 'center' }}>
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => setAutoRefresh(!autoRefresh)}
              style={{
                backgroundColor: autoRefresh ? 'var(--sap-success-background)' : 'transparent',
                color: autoRefresh ? 'var(--sap-success)' : 'var(--auth-gray-600)',
              }}
            >
              <RefreshCw size={16} />
              Auto Refresh {autoRefresh ? 'On' : 'Off'}
            </SAPButton>
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={handleRefresh}
              disabled={isRefreshing}
            >
              {isRefreshing ? <RefreshCw size={16} className="animate-spin" /> : <RefreshCw size={16} />}
              Refresh
            </SAPButton>
          </div>
        </div>

        {/* Fleet Overview Metrics (using admin dashboard donut chart pattern) */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(4, 1fr)',
            gap: 'var(--sap-space-lg)',
          }}
        >
          {fleetMetrics.map((metric, index) => (
            <SAPCard
              key={index}
              style={{
                backgroundColor: metric.backgroundColor,
                border: `2px solid ${metric.color}`,
                cursor: 'pointer',
                transition: 'all 0.2s ease',
              }}
              onClick={() => {
                // Navigate based on metric type
                if (metric.label.includes('Total')) router.visit('/transport/vehicles');
                else if (metric.label.includes('Available')) router.visit('/transport/vehicles?status=available');
                else if (metric.label.includes('Pending')) router.visit('/transport/approvals');
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.transform = 'translateY(-2px)';
                e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.transform = 'translateY(0)';
                e.currentTarget.style.boxShadow = 'none';
              }}
            >
              <TransportDonutChart
                value={metric.value}
                max={metric.max}
                color={metric.color}
                backgroundColor={metric.backgroundColor}
                label={metric.label}
                centerText={metric.value.toString()}
                hasData={metric.value > 0}
              />
            </SAPCard>
          ))}
        </div>

        {/* Status Overview Cards (using admin dashboard card pattern) */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: '1fr 1fr',
            gap: 'var(--sap-space-lg)',
          }}
        >
          <TransportStatusCard
            title="Vehicle Status"
            subtitle="Current fleet condition overview"
            items={vehicleStatusItems}
            showPercentages={true}
            onClick={() => router.visit('/transport/vehicles')}
          />

          <TransportStatusCard
            title="Driver Status"
            subtitle="Current driver availability overview"
            items={driverStatusItems}
            showPercentages={true}
            onClick={() => router.visit('/transport/drivers')}
          />
        </div>

        {/* Trend Charts (using admin dashboard chart pattern) */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: '1fr 1fr 1fr',
            gap: 'var(--sap-space-lg)',
          }}
        >
          <SAPCard
            style={{
              backgroundColor: 'var(--sap-primary-background)',
              border: '2px solid var(--auth-primary)',
            }}
          >
            <TransportLineChart
              data={trendCharts.vehicleUsage.values}
              color="var(--auth-primary)"
              label="Vehicle Usage (7 Days)"
            />
          </SAPCard>

          <SAPCard
            style={{
              backgroundColor: 'var(--sap-warning-background)',
              border: '2px solid var(--sap-warning)',
            }}
          >
            <TransportBarChart
              data={trendCharts.maintenanceCosts.values}
              colors={['var(--sap-warning)']}
              label="Maintenance Costs (4 Weeks)"
            />
          </SAPCard>

          <SAPCard
            style={{
              backgroundColor: 'var(--sap-error-background)',
              border: '2px solid var(--sap-error)',
            }}
          >
            <TransportLineChart
              data={trendCharts.fuelConsumption.values}
              color="var(--sap-error)"
              label="Fuel Consumption (7 Days)"
            />
          </SAPCard>
        </div>

        {/* Recent Requests (using admin dashboard list pattern) */}
        <TransportRequestCard
          title="Recent Requests"
          subtitle="Latest vehicle requests requiring attention"
          requests={dashboardData.recent_requests || []}
          onViewAll={() => router.visit('/transport/approvals')}
          onViewRequest={(request) => router.visit(`/transport/approvals/${request.id}`)}
          maxItems={5}
        />

        {/* Quick Actions Grid (using admin dashboard action pattern) */}
        <SAPCard
          title="Quick Actions"
          subtitle="Common transport operations and management tasks"
          style={{ border: '2px solid var(--auth-primary)' }}
        >
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
              gap: 'var(--sap-space-md)',
            }}
          >
            {quickActions.map((action, index) => (
              <TransportQuickActionCard
                key={index}
                title={action.title}
                icon={action.icon}
                color={action.color}
                onClick={() => router.visit(action.route)}
                subtitle={action.subtitle}
                badge={action.badge}
                disabled={action.disabled}
              />
            ))}
          </div>
        </SAPCard>

        {/* System Alerts (using admin dashboard alert pattern) */}
        {dashboardData.alerts && (
          <SAPCard
            title="System Alerts"
            subtitle="Important notifications and warnings"
            style={{ 
              border: '2px solid var(--sap-warning)',
              backgroundColor: 'var(--sap-warning-background)',
            }}
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              {dashboardData.alerts.maintenance_due > 0 && (
                <div style={{ 
                  display: 'flex', 
                  justifyContent: 'space-between', 
                  alignItems: 'center',
                  padding: 'var(--sap-space-md)',
                  backgroundColor: 'var(--sap-warning-background)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-warning)',
                }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Wrench size={16} style={{ color: 'var(--sap-warning)' }} />
                    <span>Vehicles due for maintenance</span>
                  </div>
                  <SAPBadge variant="warning">{dashboardData.alerts.maintenance_due}</SAPBadge>
                </div>
              )}
              
              {dashboardData.alerts.license_expiring > 0 && (
                <div style={{ 
                  display: 'flex', 
                  justifyContent: 'space-between', 
                  alignItems: 'center',
                  padding: 'var(--sap-space-md)',
                  backgroundColor: 'var(--sap-error-background)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-error)',
                }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <AlertTriangle size={16} style={{ color: 'var(--sap-error)' }} />
                    <span>Driver licenses expiring soon</span>
                  </div>
                  <SAPBadge variant="error">{dashboardData.alerts.license_expiring}</SAPBadge>
                </div>
              )}
              
              {dashboardData.alerts.high_priority_requests > 0 && (
                <div style={{ 
                  display: 'flex', 
                  justifyContent: 'space-between', 
                  alignItems: 'center',
                  padding: 'var(--sap-space-md)',
                  backgroundColor: 'var(--sap-error-background)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-error)',
                }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Clock size={16} style={{ color: 'var(--sap-error)' }} />
                    <span>High priority requests pending</span>
                  </div>
                  <SAPBadge variant="error">{dashboardData.alerts.high_priority_requests}</SAPBadge>
                </div>
              )}
            </div>
          </SAPCard>
        )}
      </div>
    </>
  );
}