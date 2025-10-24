import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPPagination
} from '@/components/sap';
import {
  Wrench,
  AlertTriangle,
  CheckCircle,
  Clock,
  Plus,
  Eye,
  Edit,
  Calendar,
  DollarSign,
  TrendingUp,
  Activity
} from 'lucide-react';

interface MaintenanceOverview {
  maintenance_due: number;
  overdue: number;
  up_to_date: number;
  vehicles_requiring_maintenance: Array<{
    id: number;
    registration_number: string;
    make_model: string;
    maintenance_type: string;
    due_date: string;
    due_mileage: number;
    current_mileage: number;
    priority: 'overdue' | 'due_soon';
  }>;
}

interface MaintenanceRecord {
  id: number;
  title: string;
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
  };
  maintenance_type: string;
  status: string;
  priority: string;
  scheduled_date: string;
  completed_date?: string;
  actual_cost?: number;
  service_provider?: string;
  assigned_to: string;
  created_at: string;
}

interface MaintenanceStats {
  total_cost_this_month: number;
  average_cost_per_maintenance: number;
  total_maintenance_hours: number;
  completion_rate: number;
}

interface MaintenanceIndexProps extends PageProps {
  maintenanceOverview: MaintenanceOverview;
  recentMaintenance: MaintenanceRecord[];
  upcomingMaintenance: MaintenanceRecord[];
  maintenanceStats: MaintenanceStats;
  error?: string;
}

export default function MaintenanceIndex({
  maintenanceOverview,
  recentMaintenance,
  upcomingMaintenance,
  maintenanceStats,
  error
}: MaintenanceIndexProps) {
  const [activeTab, setActiveTab] = useState<'overview' | 'recent' | 'upcoming'>('overview');
  
  // Pagination state
  const [currentPage, setCurrentPage] = useState(1);
  const itemsPerPage = 10;
  
  // Get paginated data for current tab
  const getPaginatedData = (data: any[]) => {
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    return data.slice(startIndex, endIndex);
  };
  
  const getTotalPages = (data: any[]) => {
    return Math.ceil(data.length / itemsPerPage);
  };
  
  const getCurrentTabData = () => {
    switch (activeTab) {
      case 'overview':
        return maintenanceOverview.vehicles_requiring_maintenance;
      case 'recent':
        return recentMaintenance;
      case 'upcoming':
        return upcomingMaintenance;
      default:
        return [];
    }
  };
  
  const handleTabChange = (tab: 'overview' | 'recent' | 'upcoming') => {
    setActiveTab(tab);
    setCurrentPage(1); // Reset to first page when changing tabs
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status.toLowerCase()) {
      case 'completed':
        return 'success';
      case 'in_progress':
        return 'warning';
      case 'pending':
        return 'neutral';
      case 'cancelled':
        return 'error';
      default:
        return 'neutral';
    }
  };

  const getPriorityBadgeVariant = (priority: string) => {
    switch (priority.toLowerCase()) {
      case 'critical':
      case 'urgent':
        return 'error';
      case 'high':
        return 'warning';
      case 'medium':
        return 'neutral';
      case 'low':
        return 'success';
      default:
        return 'neutral';
    }
  };

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-KE', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  };

  const vehicleMaintenanceColumns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (item: any) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {item.registration_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {item.make_model}
          </div>
        </div>
      )
    },
    {
      key: 'maintenance_type',
      label: 'Maintenance Type',
      render: (item: any) => (
        <span style={{ textTransform: 'capitalize' }}>
          {item.maintenance_type.replace('_', ' ')}
        </span>
      )
    },
    {
      key: 'due_info',
      label: 'Due Information',
      render: (item: any) => (
        <div>
          {item.due_date && (
            <div style={{ fontSize: 'var(--sap-font-caption)' }}>
              Date: {formatDate(item.due_date)}
            </div>
          )}
          {item.due_mileage && (
            <div style={{ fontSize: 'var(--sap-font-caption)' }}>
              Mileage: {item.due_mileage.toLocaleString()} km
            </div>
          )}
          {item.current_mileage && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
              Current: {item.current_mileage.toLocaleString()} km
            </div>
          )}
        </div>
      )
    },
    {
      key: 'priority',
      label: 'Priority',
      render: (item: any) => (
        <SAPBadge variant={item.priority === 'overdue' ? 'error' : 'warning'}>
          {item.priority === 'overdue' ? 'Overdue' : 'Due Soon'}
        </SAPBadge>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (item: any) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/vehicles/${item.id}`)}
            title="View Vehicle"
          >
            <Eye size={16} />
          </SAPButton>
          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/transport/maintenance/schedule?vehicle_id=${item.id}`)}
            title="Schedule Maintenance"
          >
            <Calendar size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  const maintenanceColumns = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (maintenance: MaintenanceRecord) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {maintenance.vehicle.registration_number}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {maintenance.vehicle.make_model}
          </div>
        </div>
      )
    },
    {
      key: 'maintenance_info',
      label: 'Maintenance',
      render: (maintenance: MaintenanceRecord) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {maintenance.title}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {maintenance.maintenance_type.replace('_', ' ')}
          </div>
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (maintenance: MaintenanceRecord) => (
        <div>
          <SAPBadge variant={getStatusBadgeVariant(maintenance.status)}>
            {maintenance.status.replace('_', ' ')}
          </SAPBadge>
          <div style={{ marginTop: 'var(--sap-space-xs)' }}>
            <SAPBadge variant={getPriorityBadgeVariant(maintenance.priority)} size="sm">
              {maintenance.priority}
            </SAPBadge>
          </div>
        </div>
      )
    },
    {
      key: 'dates',
      label: 'Dates',
      render: (maintenance: MaintenanceRecord) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)' }}>
            Scheduled: {formatDate(maintenance.scheduled_date)}
          </div>
          {maintenance.completed_date && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--sap-success)' }}>
              Completed: {formatDate(maintenance.completed_date)}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'cost',
      label: 'Cost',
      render: (maintenance: MaintenanceRecord) => (
        <div>
          {maintenance.actual_cost && (
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
              {formatCurrency(maintenance.actual_cost)}
            </div>
          )}
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {maintenance.service_provider || 'No provider'}
          </div>
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (maintenance: MaintenanceRecord) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/transport/maintenance/${maintenance.id}`)}
            title="View Details"
          >
            <Eye size={16} />
          </SAPButton>
          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/transport/maintenance/${maintenance.id}/edit`)}
            title="Edit Maintenance"
          >
            <Edit size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Maintenance Management"
      subtitle="Monitor and manage vehicle maintenance schedules and activities"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Maintenance Management' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="primary"
          onClick={() => router.visit('/transport/maintenance/schedule')}
          icon={<Plus size={16} />}
        >
          Schedule Maintenance
        </SAPButton>
      }
    >
      <Head title="Maintenance Management - Transport" />

      {/* Error Alert */}
      {error && (
        <SAPAlert
          variant="error"
          title="Data Loading Error"
          dismissible
          className="mb-4"
        >
          {error}
        </SAPAlert>
      )}

      {/* Maintenance Overview Metrics */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Maintenance Due"
          value={maintenanceOverview.maintenance_due}
          icon={<Clock size={16} />}
          variant="warning"
          onClick={() => setActiveTab('overview')}
        />

        <SAPMetricTile
          title="Overdue"
          value={maintenanceOverview.overdue}
          icon={<AlertTriangle size={16} />}
          variant="error"
          onClick={() => setActiveTab('overview')}
        />

        <SAPMetricTile
          title="Up to Date"
          value={maintenanceOverview.up_to_date}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Completion Rate"
          value={`${maintenanceStats.completion_rate.toFixed(1)}%`}
          icon={<TrendingUp size={16} />}
          variant="primary"
        />
      </div>

      {/* Maintenance Statistics */}
      <div className="sap-metrics-grid" style={{ gridTemplateColumns: 'repeat(3, 1fr)' }}>
        <SAPMetricTile
          title="Cost This Month"
          value={formatCurrency(maintenanceStats.total_cost_this_month)}
          icon={<DollarSign size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Average Cost"
          value={formatCurrency(maintenanceStats.average_cost_per_maintenance)}
          icon={<DollarSign size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Total Hours"
          value={`${maintenanceStats.total_maintenance_hours.toFixed(1)}h`}
          icon={<Activity size={16} />}
          variant="neutral"
        />
      </div>

      {/* Tab Navigation */}
      <SAPCard style={{ marginBottom: 0, borderBottomLeftRadius: 0, borderBottomRightRadius: 0 }}>
        <div 
          style={{
            display: 'flex',
            borderBottom: '2px solid var(--sap-border-color)',
            backgroundColor: 'var(--sap-background-1)',
            margin: 'calc(-1 * var(--sap-space-lg))',
            marginBottom: 'var(--sap-space-lg)',
            paddingLeft: 'var(--sap-space-lg)',
            paddingRight: 'var(--sap-space-lg)',
          }}
        >
          <button
            style={{
              padding: 'var(--sap-space-md) var(--sap-space-lg)',
              border: 'none',
              backgroundColor: activeTab === 'overview' ? '#e0f2fe' : 'transparent',
              color: activeTab === 'overview' ? '#0369a1' : 'var(--auth-gray-700)',
              fontSize: 'var(--sap-font-body)',
              fontWeight: activeTab === 'overview' ? 'var(--auth-font-semibold)' : 'var(--auth-font-medium)',
              cursor: 'pointer',
              borderBottom: activeTab === 'overview' ? '3px solid var(--auth-primary)' : '3px solid transparent',
              borderTopLeftRadius: 'var(--sap-border-radius)',
              borderTopRightRadius: 'var(--sap-border-radius)',
              transition: 'all 0.2s ease',
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
            }}
            onClick={() => handleTabChange('overview')}
            onMouseEnter={(e) => {
              if (activeTab !== 'overview') {
                e.currentTarget.style.backgroundColor = 'var(--sap-background-2)';
                e.currentTarget.style.color = 'var(--auth-primary)';
              }
            }}
            onMouseLeave={(e) => {
              if (activeTab !== 'overview') {
                e.currentTarget.style.backgroundColor = 'transparent';
                e.currentTarget.style.color = 'var(--auth-gray-700)';
              }
            }}
          >
            <AlertTriangle size={16} />
            Vehicles Requiring Maintenance
            <SAPBadge variant="warning" size="sm">
              {maintenanceOverview.vehicles_requiring_maintenance.length}
            </SAPBadge>
          </button>
          
          <button
            style={{
              padding: 'var(--sap-space-md) var(--sap-space-lg)',
              border: 'none',
              backgroundColor: activeTab === 'recent' ? '#e0f2fe' : 'transparent',
              color: activeTab === 'recent' ? '#0369a1' : 'var(--auth-gray-700)',
              fontSize: 'var(--sap-font-body)',
              fontWeight: activeTab === 'recent' ? 'var(--auth-font-semibold)' : 'var(--auth-font-medium)',
              cursor: 'pointer',
              borderBottom: activeTab === 'recent' ? '3px solid var(--auth-primary)' : '3px solid transparent',
              borderTopLeftRadius: 'var(--sap-border-radius)',
              borderTopRightRadius: 'var(--sap-border-radius)',
              transition: 'all 0.2s ease',
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
            }}
            onClick={() => handleTabChange('recent')}
            onMouseEnter={(e) => {
              if (activeTab !== 'recent') {
                e.currentTarget.style.backgroundColor = 'var(--sap-background-2)';
                e.currentTarget.style.color = 'var(--auth-primary)';
              }
            }}
            onMouseLeave={(e) => {
              if (activeTab !== 'recent') {
                e.currentTarget.style.backgroundColor = 'transparent';
                e.currentTarget.style.color = 'var(--auth-gray-700)';
              }
            }}
          >
            <Activity size={16} />
            Recent Maintenance
            <SAPBadge variant="neutral" size="sm">
              {recentMaintenance.length}
            </SAPBadge>
          </button>
          
          <button
            style={{
              padding: 'var(--sap-space-md) var(--sap-space-lg)',
              border: 'none',
              backgroundColor: activeTab === 'upcoming' ? '#e0f2fe' : 'transparent',
              color: activeTab === 'upcoming' ? '#0369a1' : 'var(--auth-gray-700)',
              fontSize: 'var(--sap-font-body)',
              fontWeight: activeTab === 'upcoming' ? 'var(--auth-font-semibold)' : 'var(--auth-font-medium)',
              cursor: 'pointer',
              borderBottom: activeTab === 'upcoming' ? '3px solid var(--auth-primary)' : '3px solid transparent',
              borderTopLeftRadius: 'var(--sap-border-radius)',
              borderTopRightRadius: 'var(--sap-border-radius)',
              transition: 'all 0.2s ease',
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
            }}
            onClick={() => handleTabChange('upcoming')}
            onMouseEnter={(e) => {
              if (activeTab !== 'upcoming') {
                e.currentTarget.style.backgroundColor = 'var(--sap-background-2)';
                e.currentTarget.style.color = 'var(--auth-primary)';
              }
            }}
            onMouseLeave={(e) => {
              if (activeTab !== 'upcoming') {
                e.currentTarget.style.backgroundColor = 'transparent';
                e.currentTarget.style.color = 'var(--auth-gray-700)';
              }
            }}
          >
            <Calendar size={16} />
            Upcoming Maintenance
            <SAPBadge variant="primary" size="sm">
              {upcomingMaintenance.length}
            </SAPBadge>
          </button>
        </div>
      </SAPCard>

      {/* Tab Content */}
      <SAPCard 
        style={{ 
          borderTopLeftRadius: 0, 
          borderTopRightRadius: 0,
          marginTop: '-1px',
          borderTop: 'none'
        }}
      >
        {activeTab === 'overview' && (
          <div>
            <div style={{ 
              marginBottom: 'var(--sap-space-lg)',
              paddingBottom: 'var(--sap-space-md)',
              borderBottom: '1px solid var(--sap-border-color)'
            }}>
              <h3 style={{ 
                margin: 0,
                fontSize: 'var(--sap-font-header-3)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)',
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-sm)'
              }}>
                <AlertTriangle size={20} style={{ color: 'var(--sap-warning)' }} />
                Vehicles Requiring Maintenance
              </h3>
              <p style={{ 
                margin: 'var(--sap-space-xs) 0 0 0',
                fontSize: 'var(--sap-font-body)',
                color: 'var(--auth-gray-600)'
              }}>
                Vehicles that need immediate or upcoming maintenance
              </p>
            </div>
            <SAPTable
              columns={vehicleMaintenanceColumns}
              data={maintenanceOverview.vehicles_requiring_maintenance}
              emptyMessage="All vehicles are up to date with maintenance"
              emptyIcon={<CheckCircle size={48} style={{ opacity: 0.5 }} />}
            />
          </div>
        )}

        {activeTab === 'recent' && (
          <div>
            <div style={{ 
              marginBottom: 'var(--sap-space-lg)',
              paddingBottom: 'var(--sap-space-md)',
              borderBottom: '1px solid var(--sap-border-color)'
            }}>
              <h3 style={{ 
                margin: 0,
                fontSize: 'var(--sap-font-header-3)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)',
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-sm)'
              }}>
                <Activity size={20} style={{ color: 'var(--sap-success)' }} />
                Recent Maintenance Activities
              </h3>
              <p style={{ 
                margin: 'var(--sap-space-xs) 0 0 0',
                fontSize: 'var(--sap-font-body)',
                color: 'var(--auth-gray-600)'
              }}>
                Recently completed and updated maintenance records
              </p>
            </div>
            <SAPTable
              columns={maintenanceColumns}
              data={recentMaintenance}
              emptyMessage="No recent maintenance activities"
              emptyIcon={<Wrench size={48} style={{ opacity: 0.5 }} />}
            />
          </div>
        )}

        {activeTab === 'upcoming' && (
          <div>
            <div style={{ 
              marginBottom: 'var(--sap-space-lg)',
              paddingBottom: 'var(--sap-space-md)',
              borderBottom: '1px solid var(--sap-border-color)'
            }}>
              <h3 style={{ 
                margin: 0,
                fontSize: 'var(--sap-font-header-3)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)',
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-sm)'
              }}>
                <Calendar size={20} style={{ color: 'var(--auth-primary)' }} />
                Upcoming Maintenance
              </h3>
              <p style={{ 
                margin: 'var(--sap-space-xs) 0 0 0',
                fontSize: 'var(--sap-font-body)',
                color: 'var(--auth-gray-600)'
              }}>
                Scheduled maintenance activities
              </p>
            </div>
            <SAPTable
              columns={maintenanceColumns}
              data={upcomingMaintenance}
              emptyMessage="No upcoming maintenance scheduled"
              emptyIcon={<Calendar size={48} style={{ opacity: 0.5 }} />}
            />
          </div>
        )}
      </SAPCard>
    </DashboardLayout>
  );
}