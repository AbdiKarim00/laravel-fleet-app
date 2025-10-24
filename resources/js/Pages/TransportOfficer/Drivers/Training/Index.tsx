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
  Users,
  BookOpen,
  Award,
  AlertTriangle,
  TrendingUp,
  Plus,
  Eye,
  Calendar
} from 'lucide-react';

interface TrainingMetrics {
  total_drivers: number;
  active_training_programs: number;
  completed_this_month: number;
  certifications_expiring: number;
  average_performance_score: number;
  drivers_needing_training: number;
}

interface RecentTraining {
  id: string;
  training_type: string;
  training_title: string;
  status: string;
  scheduled_date?: string;
  completion_date?: string;
  driver: {
    id: number;
    name: string;
    employee_number: string;
  };
  score?: number;
  certification_earned: boolean;
}

interface PerformanceOverview {
  average_safety_score: number;
  average_efficiency_score: number;
  average_customer_service_score: number;
  drivers_above_target: number;
  drivers_needing_improvement: number;
}

interface TrainingTrend {
  month: string;
  completed: number;
  scheduled: number;
}

interface TrainingIndexProps extends PageProps {
  trainingMetrics: TrainingMetrics;
  recentTraining: RecentTraining[];
  performanceOverview: PerformanceOverview;
  trainingTrends: TrainingTrend[];
  trainingTypes: Record<string, string>;
  trainingStatuses: Record<string, string>;
}

export default function TrainingIndex({
  trainingMetrics,
  recentTraining,
  performanceOverview,
  trainingTrends,
  trainingTypes,
  trainingStatuses
}: TrainingIndexProps) {  
const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'completed': return 'success';
      case 'in_progress': return 'info';
      case 'scheduled': return 'warning';
      case 'cancelled': return 'error';
      case 'no_show': return 'error';
      case 'failed': return 'error';
      default: return 'neutral';
    }
  };

  const trainingColumns = [
    {
      key: 'training_info',
      label: 'Training Details',
      render: (training: RecentTraining) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: '2px' }}>
            {training.training_title}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {trainingTypes[training.training_type]}
          </div>
        </div>
      )
    },
    {
      key: 'driver',
      label: 'Driver',
      render: (training: RecentTraining) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {training.driver.name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {training.driver.employee_number}
          </div>
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (training: RecentTraining) => (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
          <SAPBadge variant={getStatusBadgeVariant(training.status)}>
            {trainingStatuses[training.status]}
          </SAPBadge>
          {training.certification_earned && (
            <SAPBadge variant="success" size="sm">
              <Award size={12} />
              Certified
            </SAPBadge>
          )}
        </div>
      )
    },
    {
      key: 'date',
      label: 'Date',
      render: (training: RecentTraining) => (
        <div style={{ fontSize: 'var(--sap-font-caption)' }}>
          {training.completion_date 
            ? `Completed: ${new Date(training.completion_date).toLocaleDateString()}`
            : training.scheduled_date 
            ? `Scheduled: ${new Date(training.scheduled_date).toLocaleDateString()}`
            : 'No date set'
          }
        </div>
      )
    },
    {
      key: 'score',
      label: 'Score',
      render: (training: RecentTraining) => (
        <div>
          {training.score ? (
            <div style={{ 
              fontWeight: 'var(--auth-font-semibold)',
              color: training.score >= 80 ? 'var(--sap-color-success)' : 
                     training.score >= 60 ? 'var(--sap-color-warning)' : 'var(--sap-color-danger)'
            }}>
              {training.score}%
            </div>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)' }}>N/A</span>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (training: RecentTraining) => (
        <SAPButton
          variant="ghost"
          size="sm"
          icon={<Eye size={14} />}
          onClick={() => router.visit(`/transport/drivers/training/${training.id}`)}
        >
          View
        </SAPButton>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Driver Training & Performance"
      subtitle="Manage driver training programs, certifications, and performance tracking"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Driver Management', href: '/transport/drivers' },
        { label: 'Training & Performance' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant="secondary"
            icon={<Calendar size={16} />}
            onClick={() => router.visit('/transport/drivers/training/schedule')}
          >
            Schedule
          </SAPButton>
          <SAPButton
            variant="primary"
            icon={<Plus size={16} />}
            onClick={() => router.visit('/transport/drivers/training/create')}
          >
            Schedule Training
          </SAPButton>
        </div>
      }
    >
      <Head title="Driver Training - Transport" />

      {/* Training Metrics Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Total Drivers"
          value={trainingMetrics.total_drivers.toString()}
          icon={<Users size={24} />}
          trend={{ value: 0, label: 'Active drivers' }}
        />
        
        <SAPMetricTile
          title="Active Training"
          value={trainingMetrics.active_training_programs.toString()}
          icon={<BookOpen size={24} />}
          trend={{ value: 0, label: 'In progress' }}
        />
        
        <SAPMetricTile
          title="Completed This Month"
          value={trainingMetrics.completed_this_month.toString()}
          icon={<Award size={24} />}
          trend={{ value: 0, label: 'Current month' }}
          variant="success"
        />
        
        <SAPMetricTile
          title="Expiring Certifications"
          value={trainingMetrics.certifications_expiring.toString()}
          icon={<AlertTriangle size={24} />}
          trend={{ value: 0, label: 'Next 30 days' }}
          variant={trainingMetrics.certifications_expiring > 0 ? 'warning' : 'success'}
        />
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        
        {/* Recent Training Activities */}
        <SAPCard
          title="Recent Training Activities"
          subtitle="Latest training programs and their status"
          actions={
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit('/transport/drivers/training/schedule')}
            >
              View All
            </SAPButton>
          }
        >
          <SAPTable
            columns={trainingColumns}
            data={recentTraining}
            emptyMessage="No recent training activities"
          />
        </SAPCard>

        {/* Performance Overview */}
        <SAPCard
          title="Performance Overview"
          subtitle="Driver performance metrics and insights"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            
            {/* Average Scores */}
            <div>
              <div style={{ 
                fontSize: 'var(--sap-font-body)', 
                fontWeight: 'var(--auth-font-semibold)',
                marginBottom: 'var(--sap-space-md)'
              }}>
                Average Performance Scores
              </div>
              
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                  <span style={{ fontSize: 'var(--sap-font-caption)' }}>Safety</span>
                  <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {performanceOverview.average_safety_score.toFixed(1)}%
                  </span>
                </div>
                
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                  <span style={{ fontSize: 'var(--sap-font-caption)' }}>Efficiency</span>
                  <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {performanceOverview.average_efficiency_score.toFixed(1)}%
                  </span>
                </div>
                
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                  <span style={{ fontSize: 'var(--sap-font-caption)' }}>Customer Service</span>
                  <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {performanceOverview.average_customer_service_score.toFixed(1)}%
                  </span>
                </div>
              </div>
            </div>

            {/* Performance Distribution */}
            <div>
              <div style={{ 
                fontSize: 'var(--sap-font-body)', 
                fontWeight: 'var(--auth-font-semibold)',
                marginBottom: 'var(--sap-space-md)'
              }}>
                Performance Distribution
              </div>
              
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <div style={{
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: 'rgba(34, 197, 94, 0.1)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid rgba(34, 197, 94, 0.2)'
                }}>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Above Target (≥80%)
                  </div>
                  <div style={{ fontSize: 'var(--sap-font-header-4)', fontWeight: 'var(--auth-font-bold)', color: 'var(--sap-color-success)' }}>
                    {performanceOverview.drivers_above_target}
                  </div>
                </div>
                
                <div style={{
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: 'rgba(239, 68, 68, 0.1)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid rgba(239, 68, 68, 0.2)'
                }}>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Need Improvement (&lt;60%)
                  </div>
                  <div style={{ fontSize: 'var(--sap-font-header-4)', fontWeight: 'var(--auth-font-bold)', color: 'var(--sap-color-danger)' }}>
                    {performanceOverview.drivers_needing_improvement}
                  </div>
                </div>
              </div>
            </div>

            {/* Quick Actions */}
            <div>
              <SAPButton
                variant="secondary"
                onClick={() => router.visit('/transport/drivers/performance')}
                style={{ width: '100%' }}
              >
                View Performance Details
              </SAPButton>
            </div>
          </div>
        </SAPCard>
      </div>

      {/* Training Trends */}
      <SAPCard
        title="Training Completion Trends"
        subtitle="Training activity over the last 6 months"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: 'var(--sap-space-md)' }}>
          {trainingTrends.map((trend, index) => (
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
                color: 'var(--sap-color-success)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {trend.completed}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                Completed
              </div>
              {trend.scheduled > 0 && (
                <div style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  color: 'var(--sap-color-warning)',
                  marginTop: 'var(--sap-space-xs)'
                }}>
                  {trend.scheduled} scheduled
                </div>
              )}
            </div>
          ))}
        </div>
      </SAPCard>

      {/* Quick Actions */}
      <SAPCard
        title="Quick Actions"
        subtitle="Common training and performance management tasks"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/drivers/training/create')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <BookOpen size={24} />
            <div>Schedule Training</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Create new training program
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/drivers/performance')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <TrendingUp size={24} />
            <div>Performance Reviews</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              View driver performance
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/drivers/certifications')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <Award size={24} />
            <div>Certifications</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Manage certifications
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/drivers/training/schedule')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <Calendar size={24} />
            <div>Training Schedule</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              View training calendar
            </div>
          </SAPButton>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}