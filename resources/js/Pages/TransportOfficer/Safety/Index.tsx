import React from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPTable,
  SAPMetricTile
} from '@/components/sap';
import {
  Shield,
  AlertTriangle,
  CheckCircle,
  Clock,
  TrendingUp,
  Plus,
  Eye,
  FileText
} from 'lucide-react';

interface SafetyMetrics {
  total_incidents: number;
  open_incidents: number;
  accidents_this_month: number;
  compliance_violations: number;
  safety_score: number;
}

interface RecentIncident {
  id: string;
  incident_type: string;
  severity: string;
  status: string;
  vehicle?: {
    id: number;
    registration_number: string;
  };
  reported_by: string;
  incident_date: string;
  created_at: string;
}

interface SafetyTrend {
  month: string;
  incidents: number;
  accidents: number;
}

interface SafetyIndexProps extends PageProps {
  safetyMetrics: SafetyMetrics;
  recentIncidents: RecentIncident[];
  complianceOverview: Record<string, Record<string, number>>;
  safetyTrends: SafetyTrend[];
  incidentTypes: Record<string, string>;
  severityLevels: Record<string, string>;
  statuses: Record<string, string>;
}

export default function SafetyIndex({
  safetyMetrics,
  recentIncidents,
  complianceOverview,
  safetyTrends,
  incidentTypes,
  severityLevels,
  statuses
}: SafetyIndexProps) {
  const getSeverityBadgeVariant = (severity: string) => {
    switch (severity) {
      case 'critical': return 'error';
      case 'high': return 'warning';
      case 'medium': return 'info';
      case 'low': return 'success';
      default: return 'neutral';
    }
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'reported': return 'warning';
      case 'investigating': return 'info';
      case 'pending_action': return 'warning';
      case 'resolved': return 'success';
      case 'closed': return 'neutral';
      default: return 'neutral';
    }
  };

  const getSafetyScoreVariant = (score: number) => {
    if (score >= 90) return 'success';
    if (score >= 70) return 'warning';
    return 'error';
  };

  const incidentColumns = [
    {
      key: 'incident_info',
      label: 'Incident Details',
      render: (incident: RecentIncident) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: '2px' }}>
            {incidentTypes[incident.incident_type]}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {new Date(incident.incident_date).toLocaleDateString()}
            {incident.vehicle && ` • ${incident.vehicle.registration_number}`}
          </div>
        </div>
      )
    },
    {
      key: 'severity',
      label: 'Severity',
      render: (incident: RecentIncident) => (
        <SAPBadge variant={getSeverityBadgeVariant(incident.severity)}>
          {severityLevels[incident.severity]}
        </SAPBadge>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (incident: RecentIncident) => (
        <SAPBadge variant={getStatusBadgeVariant(incident.status)}>
          {statuses[incident.status]}
        </SAPBadge>
      )
    },
    {
      key: 'reported_by',
      label: 'Reported By',
      render: (incident: RecentIncident) => (
        <div style={{ fontSize: 'var(--sap-font-caption)' }}>
          {incident.reported_by}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (incident: RecentIncident) => (
        <SAPButton
          variant="ghost"
          size="sm"
          icon={<Eye size={14} />}
          onClick={() => router.visit(`/transport/safety/incidents/${incident.id}`)}
        >
          View
        </SAPButton>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Safety & Compliance Dashboard"
      subtitle="Monitor safety incidents, compliance status, and risk management"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Safety & Compliance' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant="secondary"
            icon={<FileText size={16} />}
            onClick={() => router.visit('/transport/safety/compliance')}
          >
            Compliance
          </SAPButton>
          <SAPButton
            variant="primary"
            icon={<Plus size={16} />}
            onClick={() => router.visit('/transport/safety/incidents/create')}
          >
            Report Incident
          </SAPButton>
        </div>
      }
    >
      <Head title="Safety & Compliance - Transport" />

      {/* Safety Metrics Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Safety Score"
          value={`${safetyMetrics.safety_score}%`}
          icon={<Shield size={24} />}
          trend={{ value: 0, label: 'Current period' }}
          variant={getSafetyScoreVariant(safetyMetrics.safety_score)}
        />
        
        <SAPMetricTile
          title="Open Incidents"
          value={safetyMetrics.open_incidents.toString()}
          icon={<AlertTriangle size={24} />}
          trend={{ value: 0, label: 'Requiring attention' }}
          variant={safetyMetrics.open_incidents > 0 ? 'warning' : 'success'}
        />
        
        <SAPMetricTile
          title="Accidents This Month"
          value={safetyMetrics.accidents_this_month.toString()}
          icon={<AlertTriangle size={24} />}
          trend={{ value: 0, label: 'Current month' }}
          variant={safetyMetrics.accidents_this_month > 0 ? 'error' : 'success'}
        />
        
        <SAPMetricTile
          title="Compliance Violations"
          value={safetyMetrics.compliance_violations.toString()}
          icon={<CheckCircle size={24} />}
          trend={{ value: 0, label: 'Last 30 days' }}
          variant={safetyMetrics.compliance_violations > 0 ? 'warning' : 'success'}
        />
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        
        {/* Recent Incidents */}
        <SAPCard
          title="Recent Incidents"
          subtitle="Latest safety incidents and their current status"
          actions={
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit('/transport/safety/incidents')}
            >
              View All
            </SAPButton>
          }
        >
          <SAPTable
            columns={incidentColumns}
            data={recentIncidents}
            emptyMessage="No recent incidents reported"
          />
        </SAPCard>

        {/* Compliance Overview */}
        <SAPCard
          title="Compliance Overview"
          subtitle="Current compliance status by category"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            {Object.entries(complianceOverview).map(([type, statuses]) => (
              <div
                key={type}
                style={{
                  padding: 'var(--sap-space-md)',
                  backgroundColor: 'var(--sap-background-1)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-border-color)'
                }}
              >
                <div style={{ 
                  fontSize: 'var(--sap-font-body)', 
                  fontWeight: 'var(--auth-font-semibold)',
                  textTransform: 'capitalize',
                  marginBottom: 'var(--sap-space-xs)'
                }}>
                  {type.replace('_', ' ')}
                </div>
                <div style={{ display: 'flex', gap: 'var(--sap-space-xs)', flexWrap: 'wrap' }}>
                  {Object.entries(statuses).map(([status, count]) => (
                    <SAPBadge
                      key={status}
                      variant={status === 'compliant' ? 'success' : 'warning'}
                      size="sm"
                    >
                      {status}: {count}
                    </SAPBadge>
                  ))}
                </div>
              </div>
            ))}
          </div>
        </SAPCard>
      </div>

      {/* Safety Trends */}
      <SAPCard
        title="Safety Trends"
        subtitle="Incident and accident trends over the last 6 months"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: 'var(--sap-space-md)' }}>
          {safetyTrends.map((trend, index) => (
            <div
              key={index}
              style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-background-1)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-border-color)',
                textAlign: 'center'
              }}
            >
              <div style={{ 
                fontSize: 'var(--sap-font-caption)', 
                color: 'var(--auth-gray-600)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {trend.month}
              </div>
              <div style={{ 
                fontSize: 'var(--sap-font-header-4)', 
                fontWeight: 'var(--auth-font-bold)',
                color: 'var(--auth-gray-900)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {trend.incidents}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                Incidents
              </div>
              {trend.accidents > 0 && (
                <div style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  color: 'var(--sap-color-danger)',
                  marginTop: 'var(--sap-space-xs)'
                }}>
                  {trend.accidents} accidents
                </div>
              )}
            </div>
          ))}
        </div>
      </SAPCard>

      {/* Quick Actions */}
      <SAPCard
        title="Quick Actions"
        subtitle="Common safety and compliance tasks"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/safety/incidents/create')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <AlertTriangle size={24} />
            <div>Report New Incident</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Create incident report
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/safety/investigations')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <FileText size={24} />
            <div>View Investigations</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Active investigations
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/safety/compliance')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <CheckCircle size={24} />
            <div>Compliance Status</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Track compliance
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/safety/reports')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <TrendingUp size={24} />
            <div>Safety Reports</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Generate reports
            </div>
          </SAPButton>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}