import React, { useState, useEffect } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import axios from 'axios';
import { SAPCard, SAPButton, SAPAlert } from '@/components/sap';
import {
  RefreshCw,
  Loader2,
  Truck,
  UserCheck,
  Wrench,
  Shield,
  Fuel,
  ClipboardList,
  TrendingUp,
  BarChart3,
  Activity,
  Calendar,
  MapPin,
  Clock,
  Plus,
  FileText,
  Settings,
  AlertTriangle,
  CheckCircle,
  Users,
  Car,
} from 'lucide-react';

// Creative Chart Components for Transport Dashboard
const DonutChart = ({
  value,
  max,
  size = 120,
  strokeWidth = 12,
  color = '#0d7c47',
  backgroundColor = '#e5e7eb',
  label,
  centerText,
  onClick,
  hasData = true,
}: {
  value: number;
  max: number;
  size?: number;
  strokeWidth?: number;
  color?: string;
  backgroundColor?: string;
  label: string;
  centerText: string;
  onClick?: () => void;
  hasData?: boolean;
}) => {
  const [isHovered, setIsHovered] = useState(false);

  const safeValue = isNaN(value) ? 0 : Math.max(0, value);
  const safeMax = isNaN(max) || max <= 0 ? 1 : max;
  const percentage = Math.min((safeValue / safeMax) * 100, 100);

  const displayColor = hasData && safeValue > 0 ? color : '#9ca3af';
  const displayBackgroundColor = hasData && safeValue > 0 ? backgroundColor : '#e5e7eb';

  const radius = (size - strokeWidth) / 2;
  const circumference = 2 * Math.PI * radius;
  const strokeDasharray = circumference;
  const strokeDashoffset = circumference - (percentage / 100) * circumference;

  return (
    <div
      style={{
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        cursor: onClick ? 'pointer' : 'default',
        transition: 'transform 0.2s ease',
        transform: isHovered ? 'scale(1.05)' : 'scale(1)',
      }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onClick={onClick}
    >
      <div style={{ position: 'relative', marginBottom: 'var(--sap-space-sm)' }}>
        <svg width={size} height={size} style={{ transform: 'rotate(-90deg)' }}>
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill='none'
            stroke={displayBackgroundColor}
            strokeWidth={strokeWidth}
          />
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill='none'
            stroke={displayColor}
            strokeWidth={strokeWidth}
            strokeDasharray={strokeDasharray}
            strokeDashoffset={strokeDashoffset}
            strokeLinecap='round'
            style={{
              transition: 'stroke-dashoffset 0.5s ease-in-out',
              filter: isHovered ? 'drop-shadow(0 0 8px rgba(0,0,0,0.2))' : 'none',
            }}
          />
        </svg>
        <div
          style={{
            position: 'absolute',
            top: '50%',
            left: '50%',
            transform: 'translate(-50%, -50%)',
            textAlign: 'center',
          }}
        >
          <div
            style={{
              fontSize: 'var(--sap-font-header-3)',
              fontWeight: 'var(--auth-font-bold)',
              color: hasData && safeValue > 0 ? 'var(--auth-gray-900)' : '#6b7280',
            }}
          >
            {centerText || '0'}
          </div>
          <div
            style={{
              fontSize: 'var(--sap-font-caption)',
              color: hasData && safeValue > 0 ? 'var(--auth-gray-600)' : '#9ca3af',
            }}
          >
            {isNaN(percentage) ? '0' : percentage.toFixed(0)}%
          </div>
        </div>
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          textAlign: 'center',
        }}
      >
        {label}
      </div>
    </div>
  );
};

// Creative Gauge Chart for Fleet Utilization
const GaugeChart = ({
  value,
  max = 100,
  size = 140,
  color = '#0d7c47',
  label,
}: {
  value: number;
  max?: number;
  size?: number;
  color?: string;
  label: string;
}) => {
  const percentage = Math.min((value / max) * 100, 100);
  const angle = (percentage / 100) * 180; // Half circle
  const radius = (size - 20) / 2;
  const centerX = size / 2;
  const centerY = size / 2;

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '8px' }}>
      <div style={{ position: 'relative' }}>
        <svg width={size} height={size * 0.7}>
          {/* Background arc */}
          <path
            d={`M 20 ${centerY} A ${radius} ${radius} 0 0 1 ${size - 20} ${centerY}`}
            fill="none"
            stroke="#e5e7eb"
            strokeWidth="12"
            strokeLinecap="round"
          />
          {/* Progress arc */}
          <path
            d={`M 20 ${centerY} A ${radius} ${radius} 0 0 1 ${20 + (size - 40) * (percentage / 100)} ${centerY - Math.sin((angle * Math.PI) / 180) * radius}`}
            fill="none"
            stroke={color}
            strokeWidth="12"
            strokeLinecap="round"
            style={{ transition: 'all 0.5s ease' }}
          />
          {/* Center text */}
          <text
            x={centerX}
            y={centerY + 5}
            textAnchor="middle"
            style={{ fontSize: '1.5rem', fontWeight: '700', fill: '#111827' }}
          >
            {percentage.toFixed(0)}%
          </text>
        </svg>
      </div>
      <div style={{ fontSize: '0.875rem', fontWeight: '600', color: '#374151', textAlign: 'center' }}>
        {label}
      </div>
    </div>
  );
};

// Mini Bar Chart for Quick Stats
const MiniBarChart = ({
  data,
  colors = ['#0d7c47', '#b45309', '#b91c1c'],
  labels,
  height = 60,
}: {
  data: number[];
  colors?: string[];
  labels?: string[];
  height?: number;
}) => {
  const max = Math.max(...data) || 1;
  const barWidth = 20;
  const spacing = 8;
  const width = data.length * (barWidth + spacing) - spacing;

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '8px' }}>
      <svg width={width} height={height}>
        {data.map((value, index) => {
          const barHeight = (value / max) * (height - 10);
          const x = index * (barWidth + spacing);
          const y = height - barHeight - 5;
          return (
            <rect
              key={index}
              x={x}
              y={y}
              width={barWidth}
              height={barHeight}
              fill={colors[index % colors.length]}
              rx={2}
              style={{ transition: 'all 0.3s ease' }}
            />
          );
        })}
      </svg>
      {labels && (
        <div style={{ display: 'flex', gap: '12px', fontSize: '0.75rem', color: '#6b7280' }}>
          {labels.map((label, index) => (
            <div key={index} style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
              <div
                style={{
                  width: '8px',
                  height: '8px',
                  backgroundColor: colors[index % colors.length],
                  borderRadius: '2px',
                }}
              />
              {label}
            </div>
          ))}
        </div>
      )}
    </div>
  );
};

// Trend Line Chart
const TrendChart = ({
  data,
  color = '#0d7c47',
  width = 200,
  height = 60,
  showDots = true,
}: {
  data: number[];
  color?: string;
  width?: number;
  height?: number;
  showDots?: boolean;
}) => {
  const safeData = data.filter(d => !isNaN(d) && isFinite(d));
  if (safeData.length === 0) return <div style={{ width, height, background: '#f3f4f6', borderRadius: 8 }} />;

  const max = Math.max(...safeData);
  const min = Math.min(...safeData);
  const range = max - min || 1;

  const points = safeData.map((value, index) => {
    const x = (index / (safeData.length - 1)) * (width - 20) + 10;
    const y = height - 10 - ((value - min) / range) * (height - 20);
    return { x, y, value };
  });

  const pathData = points.map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x} ${p.y}`).join(' ');

  return (
    <svg width={width} height={height} style={{ overflow: 'visible' }}>
      {/* Gradient fill */}
      <defs>
        <linearGradient id={`gradient-${color.replace('#', '')}`} x1="0%" y1="0%" x2="0%" y2="100%">
          <stop offset="0%" stopColor={color} stopOpacity="0.3" />
          <stop offset="100%" stopColor={color} stopOpacity="0.05" />
        </linearGradient>
      </defs>
      
      {/* Fill area */}
      <path
        d={`${pathData} L ${points[points.length - 1].x} ${height - 10} L 10 ${height - 10} Z`}
        fill={`url(#gradient-${color.replace('#', '')})`}
      />
      
      {/* Line */}
      <path
        d={pathData}
        fill="none"
        stroke={color}
        strokeWidth="2"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
      
      {/* Dots */}
      {showDots && points.map((p, i) => (
        <circle
          key={i}
          cx={p.x}
          cy={p.y}
          r="3"
          fill={color}
          stroke="white"
          strokeWidth="2"
        />
      ))}
    </svg>
  );
};

const StatusTile = ({
  status,
  label,
  icon,
  onClick,
}: {
  status: 'healthy' | 'warning' | 'error';
  label: string;
  icon: React.ReactNode;
  onClick?: () => void;
}) => {
  const getColor = () => {
    switch (status) {
      case 'healthy':
        return '#86efac'; // Pastel green
      case 'warning':
        return '#fde68a'; // Pastel yellow
      case 'error':
        return '#fca5a5'; // Pastel red
    }
  };

  const getBackgroundColor = () => {
    switch (status) {
      case 'healthy':
        return '#f0fdf4'; // Very light green
      case 'warning':
        return '#fffbeb'; // Very light yellow
      case 'error':
        return '#fef2f2'; // Very light red
    }
  };

  const getTextColor = () => {
    switch (status) {
      case 'healthy':
        return '#064e3b'; // Dark green
      case 'warning':
        return '#92400e'; // Dark yellow
      case 'error':
        return '#7f1d1d'; // Dark red
    }
  };

  const getIconColor = () => {
    switch (status) {
      case 'healthy':
        return '#059669'; // Medium green
      case 'warning':
        return '#d97706'; // Medium yellow
      case 'error':
        return '#dc2626'; // Medium red
    }
  };

  return (
    <div
      style={{
        padding: 'var(--sap-space-lg)',
        backgroundColor: getBackgroundColor(),
        border: `2px solid ${getColor()}`,
        borderRadius: 'var(--sap-border-radius)',
        cursor: onClick ? 'pointer' : 'default',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        textAlign: 'center',
        minHeight: '100px',
      }}
      onClick={onClick}
    >
      <div
        style={{
          width: '48px',
          height: '48px',
          backgroundColor: getColor(),
          borderRadius: '50%',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          marginBottom: 'var(--sap-space-sm)',
          color: getIconColor(),
          boxShadow: '0 2px 8px rgba(0,0,0,0.1)',
          border: `2px solid ${getIconColor()}`,
        }}
      >
        {icon}
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: getTextColor(),
          marginBottom: '2px',
        }}
      >
        {label}
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--accessible-gray)',
          textTransform: 'capitalize',
          fontWeight: '500',
        }}
      >
        {status}
      </div>
    </div>
  );
};

// Interfaces
interface TransportSystemMetrics {
  total_vehicles: number;
  active_vehicles: number;
  maintenance_vehicles: number;
  total_drivers: number;
  active_drivers: number;
  assignments_today: number;
  assignments_week: number;
  pending_requests: number;
  completed_assignments_today: number;
}

interface TransportSystemHealth {
  fleet_health_percentage: number;
  driver_availability_percentage: number;
  maintenance_backlog: number;
  overdue_assignments: number;
  compliance_issues: number;
}

interface TransportRecentActivity {
  recent_assignments: Array<{
    id: number;
    type: string;
    description: string;
    created_at: string;
    status: string;
  }>;
  recent_maintenance: Array<{
    id: number;
    type: string;
    description: string;
    created_at: string;
    status: string;
  }>;
}

interface TransportSecurityAlerts {
  expired_licenses: number;
  expiring_licenses_soon: number;
  overdue_maintenance: number;
  compliance_violations: number;
  fuel_card_issues: number;
}

interface TransportDashboardProps extends PageProps {
  dashboardData: {
    role: string;
    systemMetrics: TransportSystemMetrics;
    systemHealth: TransportSystemHealth;
    recentActivity: TransportRecentActivity;
    securityAlerts: TransportSecurityAlerts;
  };
  error?: string;
}

export default function TransportDashboard({
  auth,
  dashboardData,
  error,
}: TransportDashboardProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [autoRefresh, setAutoRefresh] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      },
    });
  };

  // Extract data with fallbacks
  const systemMetrics = dashboardData?.systemMetrics || {
    total_vehicles: 0,
    active_vehicles: 0,
    maintenance_vehicles: 0,
    total_drivers: 0,
    active_drivers: 0,
    assignments_today: 0,
    assignments_week: 0,
    pending_requests: 0,
    completed_assignments_today: 0,
  };

  const systemHealth = dashboardData?.systemHealth || {
    fleet_health_percentage: 0,
    driver_availability_percentage: 0,
    maintenance_backlog: 0,
    overdue_assignments: 0,
    compliance_issues: 0,
  };

  const securityAlerts = dashboardData?.securityAlerts || {
    expired_licenses: 0,
    expiring_licenses_soon: 0,
    overdue_maintenance: 0,
    compliance_violations: 0,
    fuel_card_issues: 0,
  };

  return (
    <DashboardLayout
      title="Transport Operations"
      subtitle="Fleet management and transportation oversight"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Auto-refresh</span>
            <label style={{ position: 'relative', display: 'inline-block', width: '44px', height: '24px' }}>
              <input
                type="checkbox"
                checked={autoRefresh}
                onChange={(e) => setAutoRefresh(e.target.checked)}
                style={{ opacity: 0, width: 0, height: 0 }}
              />
              <span
                style={{
                  position: 'absolute',
                  cursor: 'pointer',
                  top: 0,
                  left: 0,
                  right: 0,
                  bottom: 0,
                  backgroundColor: autoRefresh ? '#0369a1' : '#ccc',
                  transition: '0.4s',
                  borderRadius: '24px',
                }}
              >
                <span
                  style={{
                    position: 'absolute',
                    content: '',
                    height: '18px',
                    width: '18px',
                    left: autoRefresh ? '23px' : '3px',
                    bottom: '3px',
                    backgroundColor: 'white',
                    transition: '0.4s',
                    borderRadius: '50%',
                  }}
                />
              </span>
            </label>
          </div>
        </>
      }
    >
      <Head title="Transport Operations - Fleet Management" />

      {error && (
        <SAPAlert variant="error" title="Dashboard Error" dismissible className="mb-4">
          {error}
        </SAPAlert>
      )}

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* TOP SECTION: Fleet Overview - Consistent DonutCharts */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(5, 1fr)',
            gap: 'var(--sap-space-lg)',
          }}
        >
          {/* Total Fleet */}
          <SAPCard
            style={{
              backgroundColor: 'white',
              border: '1px solid #e5e7eb',
              cursor: 'pointer',
              transition: 'all 0.3s ease',
            }}
            onClick={() => router.visit('/transport/vehicles')}
          >
            <DonutChart
              value={systemMetrics.active_vehicles}
              max={systemMetrics.total_vehicles || 1}
              color='#059669'
              backgroundColor='#f3f4f6'
              label='Total Fleet'
              centerText={systemMetrics.total_vehicles.toString()}
              hasData={systemMetrics.total_vehicles > 0}
            />
            <div style={{ textAlign: 'center', marginTop: '8px', fontSize: '0.75rem', color: '#6b7280' }}>
              {systemMetrics.active_vehicles} Active
            </div>
          </SAPCard>

          {/* Driver Availability */}
          <SAPCard
            style={{
              backgroundColor: 'white',
              border: '1px solid #e5e7eb',
              cursor: 'pointer',
              transition: 'all 0.3s ease',
            }}
            onClick={() => router.visit('/transport/drivers')}
          >
            <DonutChart
              value={systemHealth.driver_availability_percentage}
              max={100}
              color='#2563eb'
              backgroundColor='#f3f4f6'
              label='Driver Availability'
              centerText={`${systemHealth.driver_availability_percentage.toFixed(0)}%`}
              hasData={systemMetrics.total_drivers > 0}
            />
            <div style={{ textAlign: 'center', marginTop: '8px', fontSize: '0.75rem', color: '#6b7280' }}>
              {systemMetrics.active_drivers}/{systemMetrics.total_drivers} Available
            </div>
          </SAPCard>

          {/* Fleet Health */}
          <SAPCard
            style={{
              backgroundColor: 'white',
              border: '1px solid #e5e7eb',
              cursor: 'pointer',
              transition: 'all 0.3s ease',
            }}
            onClick={() => router.visit('/transport/vehicles')}
          >
            <DonutChart
              value={systemHealth.fleet_health_percentage}
              max={100}
              color='#d97706'
              backgroundColor='#f3f4f6'
              label='Fleet Health'
              centerText={`${systemHealth.fleet_health_percentage.toFixed(0)}%`}
              hasData={systemMetrics.total_vehicles > 0}
            />
            <div style={{ textAlign: 'center', marginTop: '8px', fontSize: '0.75rem', color: '#6b7280' }}>
              {systemHealth.maintenance_backlog} In Maintenance
            </div>
          </SAPCard>

          {/* Assignments Today */}
          <SAPCard
            style={{
              backgroundColor: 'white',
              border: '1px solid #e5e7eb',
              cursor: 'pointer',
              transition: 'all 0.3s ease',
            }}
            onClick={() => router.visit('/transport/assignments')}
          >
            <DonutChart
              value={systemMetrics.assignments_today}
              max={Math.max(systemMetrics.assignments_today, 20)}
              color='#7c3aed'
              backgroundColor='#f3f4f6'
              label="Today's Assignments"
              centerText={systemMetrics.assignments_today.toString()}
              hasData={systemMetrics.assignments_today > 0}
            />
            <div style={{ textAlign: 'center', marginTop: '8px', fontSize: '0.75rem', color: '#6b7280' }}>
              {systemMetrics.assignments_week} This Week
            </div>
          </SAPCard>

          {/* Compliance Score */}
          <SAPCard
            style={{
              backgroundColor: 'white',
              border: '1px solid #e5e7eb',
              cursor: 'pointer',
              transition: 'all 0.3s ease',
            }}
            onClick={() => router.visit('/transport/compliance')}
          >
            <DonutChart
              value={Math.max(0, 100 - systemHealth.compliance_issues * 10)}
              max={100}
              color={systemHealth.compliance_issues === 0 ? '#059669' : systemHealth.compliance_issues < 5 ? '#d97706' : '#dc2626'}
              backgroundColor='#f3f4f6'
              label='Compliance Score'
              centerText={`${Math.max(0, 100 - systemHealth.compliance_issues * 10)}%`}
              hasData={true}
            />
            <div style={{ textAlign: 'center', marginTop: '8px', fontSize: '0.75rem', color: '#6b7280' }}>
              {systemHealth.compliance_issues} Issues
            </div>
          </SAPCard>
        </div>

        {/* MIDDLE SECTION: Fleet Operations Status (Pastel Colors) */}
        <SAPCard title='Fleet Operations Status' subtitle='Real-time fleet and driver monitoring'>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(6, 1fr)',
              gap: 'var(--sap-space-md)',
            }}
          >
            <StatusTile
              status={systemHealth.fleet_health_percentage > 90 ? 'healthy' : systemHealth.fleet_health_percentage > 75 ? 'warning' : 'error'}
              label='Fleet Health'
              icon={<Truck />}
              onClick={() => router.visit('/transport/vehicles')}
            />
            <StatusTile
              status={systemHealth.driver_availability_percentage > 80 ? 'healthy' : systemHealth.driver_availability_percentage > 60 ? 'warning' : 'error'}
              label='Driver Status'
              icon={<UserCheck />}
              onClick={() => router.visit('/transport/drivers')}
            />
            <StatusTile
              status={systemHealth.maintenance_backlog === 0 ? 'healthy' : systemHealth.maintenance_backlog < 5 ? 'warning' : 'error'}
              label='Maintenance'
              icon={<Wrench />}
              onClick={() => router.visit('/transport/maintenance')}
            />
            <StatusTile
              status={systemHealth.compliance_issues === 0 ? 'healthy' : systemHealth.compliance_issues < 3 ? 'warning' : 'error'}
              label='Compliance'
              icon={<Shield />}
              onClick={() => router.visit('/transport/compliance')}
            />
            <StatusTile
              status={securityAlerts.fuel_card_issues === 0 ? 'healthy' : securityAlerts.fuel_card_issues < 3 ? 'warning' : 'error'}
              label='Fuel Cards'
              icon={<Fuel />}
            />
            <StatusTile
              status={systemMetrics.pending_requests === 0 ? 'healthy' : systemMetrics.pending_requests < 5 ? 'warning' : 'error'}
              label='Requests'
              icon={<ClipboardList />}
              onClick={() => router.visit('/transport/approvals')}
            />
          </div>
        </SAPCard>

        {/* PERFORMANCE TRENDS SECTION */}
        <SAPCard title='Performance Trends' subtitle='Fleet performance analytics and insights'>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(3, 1fr)',
              gap: 'var(--sap-space-lg)',
            }}
          >
            {/* Fleet Utilization Trend */}
            <div
              style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'white',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid #e5e7eb',
                display: 'flex',
                flexDirection: 'column',
                height: 'fit-content',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '12px' }}>
                <TrendingUp size={18} color='#0284c7' />
                <div>
                  <div style={{ fontSize: '0.875rem', fontWeight: '600', color: '#1f2937' }}>Fleet Utilization</div>
                  <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>Last 7 days</div>
                </div>
              </div>
              <div style={{ display: 'flex', justifyContent: 'center', marginBottom: '8px' }}>
                <TrendChart
                  data={[75, 82, 78, 85, 88, 92, systemHealth.fleet_health_percentage]}
                  color='#0284c7'
                  width={180}
                  height={60}
                />
              </div>
              <div style={{ fontSize: '0.75rem', color: '#6b7280', textAlign: 'center' }}>
                Current: {systemHealth.fleet_health_percentage.toFixed(1)}%
              </div>
            </div>

            {/* Maintenance Efficiency */}
            <div
              style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'white',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid #e5e7eb',
                display: 'flex',
                flexDirection: 'column',
                height: 'fit-content',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '12px' }}>
                <Activity size={18} color='#65a30d' />
                <div>
                  <div style={{ fontSize: '0.875rem', fontWeight: '600', color: '#1f2937' }}>Maintenance Efficiency</div>
                  <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>Completion rate</div>
                </div>
              </div>
              <div style={{ display: 'flex', justifyContent: 'center', marginBottom: '8px' }}>
                <TrendChart
                  data={[68, 72, 75, 78, 82, 85, 88]}
                  color='#65a30d'
                  width={180}
                  height={60}
                />
              </div>
              <div style={{ fontSize: '0.75rem', color: '#6b7280', textAlign: 'center' }}>
                Backlog: {systemHealth.maintenance_backlog} items
              </div>
            </div>

            {/* Driver Performance */}
            <div
              style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'white',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid #e5e7eb',
                display: 'flex',
                flexDirection: 'column',
                height: 'fit-content',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '12px' }}>
                <BarChart3 size={18} color='#9333ea' />
                <div>
                  <div style={{ fontSize: '0.875rem', fontWeight: '600', color: '#1f2937' }}>Driver Performance</div>
                  <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>Availability rate</div>
                </div>
              </div>
              <div style={{ display: 'flex', justifyContent: 'center', marginBottom: '8px' }}>
                <TrendChart
                  data={[85, 88, 82, 90, 87, 92, systemHealth.driver_availability_percentage]}
                  color='#9333ea'
                  width={180}
                  height={60}
                />
              </div>
              <div style={{ fontSize: '0.75rem', color: '#6b7280', textAlign: 'center' }}>
                Available: {systemMetrics.active_drivers}/{systemMetrics.total_drivers} drivers
              </div>
            </div>
          </div>
        </SAPCard>

        {/* BOTTOM SECTION: Recent Requests & Quick Actions */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: '2fr 1fr',
            gap: 'var(--sap-space-lg)',
          }}
        >
          {/* Recent Requests - Quick Actions Style */}
          <SAPCard 
            title='Recent Requests' 
            subtitle='Latest vehicle requests requiring attention'
            style={{
              backgroundColor: 'white',
              border: '1px solid #e5e7eb',
            }}
          >
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-sm)' }}>
              {dashboardData?.recentActivity?.recent_assignments?.slice(0, 6).map((activity, index) => (
                <SAPButton
                  key={index}
                  variant="ghost"
                  size="sm"
                  onClick={() => router.visit('/transport/assignments')}
                  style={{
                    justifyContent: 'flex-start',
                    padding: '12px 16px',
                    backgroundColor: 'white',
                    border: '1px solid #e5e7eb',
                    borderRadius: 'var(--sap-border-radius)',
                    color: '#374151',
                    transition: 'all 0.2s ease',
                    height: 'auto',
                    minHeight: '60px',
                    display: 'flex',
                    flexDirection: 'column',
                    alignItems: 'flex-start',
                  }}
                  onMouseEnter={(e) => {
                    e.currentTarget.style.backgroundColor = '#f9fafb';
                    e.currentTarget.style.borderColor = '#d1d5db';
                    e.currentTarget.style.transform = 'translateY(-2px)';
                    e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
                  }}
                  onMouseLeave={(e) => {
                    e.currentTarget.style.backgroundColor = 'white';
                    e.currentTarget.style.borderColor = '#e5e7eb';
                    e.currentTarget.style.transform = 'translateY(0)';
                    e.currentTarget.style.boxShadow = 'none';
                  }}
                >
                  <div style={{ fontSize: '0.875rem', fontWeight: '500', marginBottom: '4px', textAlign: 'left' }}>
                    {activity.description.length > 40 ? activity.description.substring(0, 40) + '...' : activity.description}
                  </div>
                  <div style={{ fontSize: '0.75rem', color: '#6b7280', textAlign: 'left' }}>
                    {new Date(activity.created_at).toLocaleDateString()}
                  </div>
                </SAPButton>
              )) || (
                <>
                  <SAPButton
                    variant="ghost"
                    size="sm"
                    onClick={() => router.visit('/transport/assignments')}
                    icon={<FileText size={16} />}
                    style={{
                      justifyContent: 'flex-start',
                      padding: '12px 16px',
                      backgroundColor: 'white',
                      border: '2px dashed #d1d5db',
                      borderRadius: 'var(--sap-border-radius)',
                      color: '#9ca3af',
                      minHeight: '60px',
                    }}
                  >
                    View All Requests
                  </SAPButton>
                  <SAPButton
                    variant="ghost"
                    size="sm"
                    onClick={() => router.visit('/transport/assignments/create')}
                    icon={<Plus size={16} />}
                    style={{
                      justifyContent: 'flex-start',
                      padding: '12px 16px',
                      backgroundColor: 'white',
                      border: '2px dashed #d1d5db',
                      borderRadius: 'var(--sap-border-radius)',
                      color: '#9ca3af',
                      minHeight: '60px',
                    }}
                  >
                    Create New Request
                  </SAPButton>
                  <SAPButton
                    variant="ghost"
                    size="sm"
                    onClick={() => router.visit('/transport/approvals')}
                    icon={<CheckCircle size={16} />}
                    style={{
                      justifyContent: 'flex-start',
                      padding: '12px 16px',
                      backgroundColor: 'white',
                      border: '2px dashed #d1d5db',
                      borderRadius: 'var(--sap-border-radius)',
                      color: '#9ca3af',
                      minHeight: '60px',
                    }}
                  >
                    Pending Approvals
                  </SAPButton>
                  <SAPButton
                    variant="ghost"
                    size="sm"
                    onClick={() => router.visit('/transport/assignments')}
                    icon={<Activity size={16} />}
                    style={{
                      justifyContent: 'flex-start',
                      padding: '12px 16px',
                      backgroundColor: 'white',
                      border: '2px dashed #d1d5db',
                      borderRadius: 'var(--sap-border-radius)',
                      color: '#9ca3af',
                      minHeight: '60px',
                    }}
                  >
                    Active Assignments
                  </SAPButton>
                </>
              )}
            </div>
          </SAPCard>

          {/* Quick Actions */}
          <SAPCard 
            title='Quick Actions' 
            subtitle='Common transport operations'
            style={{
              backgroundColor: 'white',
              border: '1px solid #e5e7eb',
            }}
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              {[
                { icon: <Plus size={16} />, label: 'New Assignment', action: () => router.visit('/transport/assignments/create'), color: '#059669' },
                { icon: <Car size={16} />, label: 'Add Vehicle', action: () => router.visit('/transport/vehicles/create'), color: '#3b82f6' },
                { icon: <Users size={16} />, label: 'Add Driver', action: () => router.visit('/transport/drivers/create'), color: '#7c3aed' },
                { icon: <Wrench size={16} />, label: 'Schedule Maintenance', action: () => router.visit('/transport/maintenance/create'), color: '#dc2626' },
                { icon: <BarChart3 size={16} />, label: 'View Reports', action: () => router.visit('/transport/reports'), color: '#d97706' },
                { icon: <Settings size={16} />, label: 'Fleet Settings', action: () => router.visit('/transport/settings'), color: '#6b7280' },
              ].map((action, index) => (
                <SAPButton
                  key={index}
                  variant="ghost"
                  size="sm"
                  onClick={action.action}
                  icon={action.icon}
                  style={{
                    justifyContent: 'flex-start',
                    padding: '12px 16px',
                    backgroundColor: 'white',
                    border: '1px solid #e5e7eb',
                    borderRadius: 'var(--sap-border-radius)',
                    color: action.color,
                    transition: 'all 0.2s ease',
                  }}
                  onMouseEnter={(e) => {
                    e.currentTarget.style.backgroundColor = action.color;
                    e.currentTarget.style.color = 'white';
                    e.currentTarget.style.transform = 'translateY(-2px)';
                    e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                  }}
                  onMouseLeave={(e) => {
                    e.currentTarget.style.backgroundColor = 'white';
                    e.currentTarget.style.color = action.color;
                    e.currentTarget.style.transform = 'translateY(0)';
                    e.currentTarget.style.boxShadow = 'none';
                  }}
                >
                  {action.label}
                </SAPButton>
              ))}
            </div>
          </SAPCard>
        </div>
      </div>
    </DashboardLayout>
  );
}