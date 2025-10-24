import { Head, router } from '@inertiajs/react';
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
  SAPAlert
} from '@/components/sap';
import {
  ArrowLeft,
  BarChart3,
  PieChart,
  TrendingUp,
  TrendingDown,
  Car,
  Users,
  Calendar,
  Download,
  RefreshCw,
  Loader2
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

interface UtilizationData {
  period: string;
  vehicle_utilization: number;
  driver_utilization: number;
  assignment_rate: number;
}

interface VehicleUtilization {
  vehicle_id: number;
  registration_number: string;
  make_model: string;
  utilization_rate: number;
  total_assignments: number;
  total_hours: number;
}

interface DriverUtilization {
  driver_id: number;
  name: string;
  personal_number: string;
  utilization_rate: number;
  total_assignments: number;
  total_hours: number;
}

interface UtilizationMetrics {
  overall_vehicle_utilization: number;
  overall_driver_utilization: number;
  peak_utilization_period: string;
  low_utilization_period: string;
}

interface AssignmentsReportsUtilizationProps extends PageProps {
  utilizationData: {
    data: UtilizationData[];
  };
  vehicleUtilization: {
    data: VehicleUtilization[];
  };
  driverUtilization: {
    data: DriverUtilization[];
  };
  metrics: UtilizationMetrics;
  dateRange: {
    start_date: string;
    end_date: string;
    period: string;
  };
  filters: {
    period?: string;
    vehicle_type?: string;
    department?: string;
  };
}

export default function AssignmentsReportsUtilization({ 
  utilizationData, 
  vehicleUtilization, 
  driverUtilization, 
  metrics,
  dateRange,
  filters
}: AssignmentsReportsUtilizationProps) {
  const [selectedPeriod, setSelectedPeriod] = useState(filters.period || '30_days');
  const [selectedVehicleType, setSelectedVehicleType] = useState(filters.vehicle_type || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleBack = () => {
    router.visit('/transport/assignments/reports');
  };

  const handlePeriodChange = (period: string) => {
    setSelectedPeriod(period);
    const params: any = { period };
    if (selectedVehicleType !== 'all') params.vehicle_type = selectedVehicleType;
    
    router.get('/transport/assignments/reports/utilization', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleVehicleTypeChange = (vehicleType: string) => {
    setSelectedVehicleType(vehicleType);
    const params: any = { vehicle_type: vehicleType };
    if (selectedPeriod !== '30_days') params.period = selectedPeriod;
    
    router.get('/transport/assignments/reports/utilization', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  // Prepare chart data for utilization trends
  const utilizationChartData = {
    labels: utilizationData?.data?.map(item => item.period) || [],
    datasets: [
      {
        label: 'Vehicle Utilization %',
        data: utilizationData?.data?.map(item => item.vehicle_utilization) || [],
        borderColor: '#3b82f6',
        backgroundColor: 'rgba(59, 130, 246, 0.1)',
        tension: 0.4
      },
      {
        label: 'Driver Utilization %',
        data: utilizationData?.data?.map(item => item.driver_utilization) || [],
        borderColor: '#10b981',
        backgroundColor: 'rgba(16, 185, 129, 0.1)',
        tension: 0.4
      },
      {
        label: 'Assignment Rate %',
        data: utilizationData?.data?.map(item => item.assignment_rate) || [],
        borderColor: '#8b5cf6',
        backgroundColor: 'rgba(139, 92, 246, 0.1)',
        tension: 0.4
      }
    ]
  };

  // Prepare pie chart data for vehicle utilization distribution
  const vehicleUtilizationPieData = {
    labels: vehicleUtilization?.data?.slice(0, 5).map(item => item.registration_number) || [],
    datasets: [
      {
        data: vehicleUtilization?.data?.slice(0, 5).map(item => item.utilization_rate) || [],
        backgroundColor: [
          '#3b82f6',
          '#10b981',
          '#8b5cf6',
          '#f59e0b',
          '#ef4444'
        ]
      }
    ]
  };

  const getUtilizationBadgeVariant = (rate: number) => {
    if (rate >= 80) return 'success';
    if (rate >= 60) return 'info';
    if (rate >= 40) return 'warning';
    return 'error';
  };

  const vehicleColumns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (_: any, vehicle: VehicleUtilization) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {vehicle.registration_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {vehicle.make_model}
          </div>
        </div>
      )
    },
    {
      key: 'utilization',
      label: 'Utilization Rate',
      render: (_: any, vehicle: VehicleUtilization) => (
        <div className="flex items-center gap-2">
          <div className="w-full bg-gray-200 rounded-full h-2">
            <div 
              className="bg-blue-600 h-2 rounded-full" 
              style={{ width: `${vehicle.utilization_rate}%` }}
            ></div>
          </div>
          <SAPBadge variant={getUtilizationBadgeVariant(vehicle.utilization_rate)}>
            {vehicle.utilization_rate}%
          </SAPBadge>
        </div>
      )
    },
    {
      key: 'assignments',
      label: 'Assignments',
      render: (_: any, vehicle: VehicleUtilization) => (
        <div className="text-center">
          {vehicle.total_assignments}
        </div>
      )
    },
    {
      key: 'hours',
      label: 'Total Hours',
      render: (_: any, vehicle: VehicleUtilization) => (
        <div className="text-center">
          {vehicle.total_hours}
        </div>
      )
    }
  ];

  const driverColumns = [
    {
      key: 'driver',
      label: 'Driver',
      render: (_: any, driver: DriverUtilization) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {driver.name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            #{driver.personal_number}
          </div>
        </div>
      )
    },
    {
      key: 'utilization',
      label: 'Utilization Rate',
      render: (_: any, driver: DriverUtilization) => (
        <div className="flex items-center gap-2">
          <div className="w-full bg-gray-200 rounded-full h-2">
            <div 
              className="bg-green-600 h-2 rounded-full" 
              style={{ width: `${driver.utilization_rate}%` }}
            ></div>
          </div>
          <SAPBadge variant={getUtilizationBadgeVariant(driver.utilization_rate)}>
            {driver.utilization_rate}%
          </SAPBadge>
        </div>
      )
    },
    {
      key: 'assignments',
      label: 'Assignments',
      render: (_: any, driver: DriverUtilization) => (
        <div className="text-center">
          {driver.total_assignments}
        </div>
      )
    },
    {
      key: 'hours',
      label: 'Total Hours',
      render: (_: any, driver: DriverUtilization) => (
        <div className="text-center">
          {driver.total_hours}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Utilization Reports"
      subtitle="Fleet and driver utilization analytics"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Reports & Analytics', href: '/transport/assignments/reports' },
        { label: 'Utilization' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div className="flex gap-2">
          <SAPButton
            variant="secondary"
            onClick={handleBack}
            icon={<ArrowLeft size={16} />}
          >
            Back to Reports
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
          
          <ExportButton
            reportType="UtilizationReport"
            exportEndpoint="/transport/assignments/reports/utilization/export"
            availableSections={[
              {
                key: 'utilization_trends',
                label: 'Utilization Trends',
                description: 'Historical utilization patterns'
              },
              {
                key: 'vehicle_utilization',
                label: 'Vehicle Utilization',
                description: 'Individual vehicle performance'
              },
              {
                key: 'driver_utilization',
                label: 'Driver Utilization',
                description: 'Individual driver performance'
              }
            ]}
            variant="secondary"
          >
            Export Report
          </ExportButton>
        </div>
      }
    >
      <Head title="Utilization Reports - Transport" />

      <div className="max-w-7xl mx-auto">
        {/* Metrics Overview */}
        <div className="sap-metrics-grid">
          <SAPMetricTile
            title="Overall Vehicle Utilization"
            value={`${metrics.overall_vehicle_utilization.toFixed(1)}%`}
            icon={<Car size={16} />}
            variant="info"
            change={{
              value: `${Math.abs(metrics.overall_vehicle_utilization - 70).toFixed(1)}%`,
              trend: metrics.overall_vehicle_utilization > 70 ? 'up' : metrics.overall_vehicle_utilization < 50 ? 'down' : 'neutral'
            }}
          />

          <SAPMetricTile
            title="Overall Driver Utilization"
            value={`${metrics.overall_driver_utilization.toFixed(1)}%`}
            icon={<Users size={16} />}
            variant="success"
            change={{
              value: `${Math.abs(metrics.overall_driver_utilization - 70).toFixed(1)}%`,
              trend: metrics.overall_driver_utilization > 70 ? 'up' : metrics.overall_driver_utilization < 50 ? 'down' : 'neutral'
            }}
          />

          <SAPMetricTile
            title="Peak Utilization Period"
            value={metrics.peak_utilization_period}
            icon={<TrendingUp size={16} />}
            variant="primary"
          />

          <SAPMetricTile
            title="Low Utilization Period"
            value={metrics.low_utilization_period}
            icon={<TrendingDown size={16} />}
            variant="warning"
          />
        </div>

        {/* Filters */}
        <SAPCard
          title="Report Filters"
          subtitle="Customize the utilization report data"
        >
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Time Period
              </label>
              <select
                value={selectedPeriod}
                onChange={(e) => handlePeriodChange(e.target.value)}
                className="sap-select"
              >
                <option value="7_days">Last 7 Days</option>
                <option value="30_days">Last 30 Days</option>
                <option value="90_days">Last 90 Days</option>
                <option value="6_months">Last 6 Months</option>
                <option value="1_year">Last Year</option>
              </select>
            </div>
            
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Vehicle Type
              </label>
              <select
                value={selectedVehicleType}
                onChange={(e) => handleVehicleTypeChange(e.target.value)}
                className="sap-select"
              >
                <option value="all">All Vehicle Types</option>
                <option value="sedan">Sedan</option>
                <option value="suv">SUV</option>
                <option value="truck">Truck</option>
                <option value="van">Van</option>
              </select>
            </div>
            
            <div className="flex items-end">
              <div className="text-sm text-gray-600">
                Reporting Period: {dateRange?.start_date ? format(parseISO(dateRange.start_date), 'MMM dd, yyyy') : 'N/A'} - {dateRange?.end_date ? format(parseISO(dateRange.end_date), 'MMM dd, yyyy') : 'N/A'}
              </div>
            </div>
          </div>
        </SAPCard>

        {/* Utilization Trends Chart */}
        <SAPCard
          title="Utilization Trends"
          subtitle="Historical utilization patterns over time"
        >
          <div className="text-center py-8 text-gray-500">
            Chart visualization would appear here
          </div>
        </SAPCard>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {/* Vehicle Utilization */}
          <SAPCard
            title="Top Vehicle Utilization"
            subtitle="Most utilized vehicles in the fleet"
          >
            <div className="text-center py-8 text-gray-500">
              Chart visualization would appear here
            </div>
            
            <div className="mt-6">
              <SAPTable
                columns={vehicleColumns}
                data={vehicleUtilization?.data?.slice(0, 5) || []}
                emptyMessage="No vehicle utilization data available"
                emptyIcon={<Car size={48} style={{ opacity: 0.5 }} />}
              />
            </div>
          </SAPCard>

          {/* Driver Utilization */}
          <SAPCard
            title="Top Driver Utilization"
            subtitle="Most active drivers in the fleet"
          >
            <SAPTable
              columns={driverColumns}
              data={driverUtilization?.data?.slice(0, 5) || []}
              emptyMessage="No driver utilization data available"
              emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
            />
          </SAPCard>
        </div>

        {/* Full Vehicle Utilization Table */}
        <SAPCard
          title="Complete Vehicle Utilization Report"
          subtitle="Detailed utilization data for all vehicles"
        >
          <SAPTable
            columns={vehicleColumns}
            data={vehicleUtilization?.data || []}
            emptyMessage="No vehicle utilization data available"
            emptyIcon={<Car size={48} style={{ opacity: 0.5 }} />}
          />
        </SAPCard>

        {/* Full Driver Utilization Table */}
        <SAPCard
          title="Complete Driver Utilization Report"
          subtitle="Detailed utilization data for all drivers"
        >
          <SAPTable
            columns={driverColumns}
            data={driverUtilization?.data || []}
            emptyMessage="No driver utilization data available"
            emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
          />
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}