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
  SAPAlert,
  SAPTabsNew as SAPTabs,
  SAPTabsContent,
  SAPTabsList,
  SAPTabsTrigger,
  SAPModal,
  SAPSelect,
  SAPDatePicker
} from '@/components/sap';
import {
  BarChart3,
  TrendingUp,
  Download,
  Calendar,
  FileText,
  PieChart,
  Activity,
  Target,
  Award,
  DollarSign,
  Clock,
  Users,
  Car,
  RefreshCw,
  Plus,
  Loader2,
  Eye,
  Settings,
  Filter,
  Share,
  Star
} from 'lucide-react';
import { useState } from 'react';
import { format, parseISO } from 'date-fns';
import ExportButton from '@/components/common/ExportButton';

// Interfaces following driver page pattern
interface KPIMetrics {
  total_assignments: number;
  completion_rate: number;
  average_quality_rating: number;
  on_time_rate: number;
  cost_efficiency: number;
  customer_satisfaction: number;
  resource_utilization: number;
  performance_score: number;
}

interface TrendAnalysis {
  assignment_trend: Array<{ date: string; value: number }>;
  quality_trend: Array<{ date: string; value: number }>;
  efficiency_trend: Array<{ date: string; value: number }>;
  cost_trend: Array<{ date: string; value: number }>;
}

interface DepartmentalData {
  departments: Array<{
    id: number;
    name: string;
    total_assignments: number;
    avg_quality: number;
    completion_rate: number;
    cost_per_assignment: number;
  }>;
}

interface ExecutiveSummary {
  period: { start_date: string; end_date: string; days: number };
  key_metrics: KPIMetrics;
  performance_indicators: {
    quality_trend: string;
    efficiency_trend: string;
    cost_trend: string;
  };
  highlights: string[];
  recommendations: string[];
}

interface ReportTemplate {
  id: string;
  name: string;
  description: string;
  category: string;
  parameters: string[];
  formats: string[];
}

interface ReportsAnalyticsProps extends PageProps {
  analyticsData: any;
  kpiMetrics: KPIMetrics;
  trendAnalysis: TrendAnalysis;
  departmentalData: DepartmentalData;
  executiveSummary: ExecutiveSummary;
  reportTemplates: ReportTemplate[];
  dateRange: {
    start_date: string;
    end_date: string;
    period: string;
  };
  filters: {
    period?: string;
    department_id?: string;
    report_type?: string;
  };
}

export default function AssignmentReports({
  analyticsData,
  kpiMetrics,
  trendAnalysis,
  departmentalData,
  executiveSummary,
  reportTemplates,
  dateRange,
  filters
}: ReportsAnalyticsProps) {
  const [selectedView, setSelectedView] = useState('dashboard');
  const [selectedPeriod, setSelectedPeriod] = useState(dateRange.period || '30_days');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [showReportModal, setShowReportModal] = useState(false);
  const [selectedTemplate, setSelectedTemplate] = useState<ReportTemplate | null>(null);
  const [reportGenerating, setReportGenerating] = useState(false);

  // Ensure data consistency following driver page pattern
  const kpiData = kpiMetrics || {
    total_assignments: 0,
    completion_rate: 0,
    average_quality_rating: 0,
    on_time_rate: 0,
    cost_efficiency: 0,
    customer_satisfaction: 0,
    resource_utilization: 0,
    performance_score: 0,
  };

  const summaryData = executiveSummary || {
    period: { start_date: dateRange.start_date, end_date: dateRange.end_date, days: 30 },
    key_metrics: kpiData,
    performance_indicators: {
      quality_trend: 'stable',
      efficiency_trend: 'improving',
      cost_trend: 'stable'
    },
    highlights: [],
    recommendations: []
  };

  const templatesData = reportTemplates || [];

  const handlePeriodChange = (period: string) => {
    setSelectedPeriod(period);
    router.get('/transport/assignments/reports', {
      ...filters,
      period
    }, {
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

  const handleGenerateReport = async (template: ReportTemplate) => {
    setSelectedTemplate(template);
    setShowReportModal(true);
  };

  const handleConfirmReportGeneration = async () => {
    if (!selectedTemplate) return;

    setReportGenerating(true);
    try {
      await router.post('/transport/assignments/reports/generate', {
        template_id: selectedTemplate.id,
        start_date: dateRange.start_date,
        end_date: dateRange.end_date,
        format: 'pdf',
        parameters: {},
        include_charts: true,
        include_details: true
      }, {
        onSuccess: () => {
          setShowReportModal(false);
          setSelectedTemplate(null);
        },
        onFinish: () => setReportGenerating(false)
      });
    } catch (error) {
      setReportGenerating(false);
      console.error('Failed to generate report:', error);
    }
  };

  const getTrendIcon = (trend: string) => {
    switch (trend) {
      case 'improving':
        return <TrendingUp size={16} style={{ color: 'var(--auth-green-600)' }} />;
      case 'declining':
        return <TrendingUp size={16} style={{ color: 'var(--auth-red-600)', transform: 'rotate(180deg)' }} />;
      default:
        return <Activity size={16} style={{ color: 'var(--auth-gray-600)' }} />;
    }
  };

  const getTrendBadge = (trend: string) => {
    const variants = {
      improving: 'success',
      declining: 'error',
      stable: 'neutral'
    } as const;

    return (
      <SAPBadge variant={variants[trend as keyof typeof variants] || 'neutral'}>
        {trend.charAt(0).toUpperCase() + trend.slice(1)}
      </SAPBadge>
    );
  };

  const renderKPIDashboard = () => (
    <div>
      {/* Primary KPI Metrics */}
      <div className="sap-metrics-grid" style={{ marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Total Assignments"
          value={kpiData.total_assignments.toLocaleString()}
          icon={<FileText size={16} />}
          variant="primary"
          subtitle={`${summaryData.period.days} days period`}
        />

        <SAPMetricTile
          title="Completion Rate"
          value={`${kpiData.completion_rate.toFixed(1)}%`}
          icon={<Target size={16} />}
          variant="success"
          subtitle="Successfully completed"
        />

        <SAPMetricTile
          title="Quality Rating"
          value={`${kpiData.average_quality_rating.toFixed(1)}/10`}
          icon={<Star size={16} />}
          variant="info"
          subtitle="Average quality score"
        />

        <SAPMetricTile
          title="On-Time Rate"
          value={`${kpiData.on_time_rate.toFixed(1)}%`}
          icon={<Clock size={16} />}
          variant="success"
          subtitle="Delivered on schedule"
        />
      </div>

      {/* Secondary KPI Metrics */}
      <div className="sap-metrics-grid" style={{ marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Cost Efficiency"
          value={`${kpiData.cost_efficiency.toFixed(1)}%`}
          icon={<DollarSign size={16} />}
          variant="info"
          subtitle="Cost optimization score"
        />

        <SAPMetricTile
          title="Customer Satisfaction"
          value={`${kpiData.customer_satisfaction.toFixed(1)}/5`}
          icon={<Award size={16} />}
          variant="success"
          subtitle="Average satisfaction rating"
        />

        <SAPMetricTile
          title="Resource Utilization"
          value={`${kpiData.resource_utilization.toFixed(1)}%`}
          icon={<Users size={16} />}
          variant="info"
          subtitle="Fleet and driver usage"
        />

        <SAPMetricTile
          title="Performance Score"
          value={`${kpiData.performance_score.toFixed(1)}/100`}
          icon={<TrendingUp size={16} />}
          variant="success"
          subtitle="Overall performance index"
        />
      </div>

      {/* Performance Trends */}
      <SAPCard
        title="Performance Indicators"
        subtitle="Key performance trends and indicators"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <div style={{ 
            padding: 'var(--sap-space-md)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            backgroundColor: 'var(--sap-background-section)'
          }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--sap-space-sm)' }}>
              <div style={{ fontWeight: '500' }}>Quality Trend</div>
              {getTrendIcon(summaryData.performance_indicators.quality_trend)}
            </div>
            {getTrendBadge(summaryData.performance_indicators.quality_trend)}
          </div>

          <div style={{ 
            padding: 'var(--sap-space-md)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            backgroundColor: 'var(--sap-background-section)'
          }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--sap-space-sm)' }}>
              <div style={{ fontWeight: '500' }}>Efficiency Trend</div>
              {getTrendIcon(summaryData.performance_indicators.efficiency_trend)}
            </div>
            {getTrendBadge(summaryData.performance_indicators.efficiency_trend)}
          </div>

          <div style={{ 
            padding: 'var(--sap-space-md)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            backgroundColor: 'var(--sap-background-section)'
          }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--sap-space-sm)' }}>
              <div style={{ fontWeight: '500' }}>Cost Trend</div>
              {getTrendIcon(summaryData.performance_indicators.cost_trend)}
            </div>
            {getTrendBadge(summaryData.performance_indicators.cost_trend)}
          </div>
        </div>
      </SAPCard>
    </div>
  );

  const renderAnalytics = () => (
    <SAPCard
      title="Analytics Dashboard"
      subtitle="Comprehensive analytics and data visualization"
    >
      <div style={{ textAlign: 'center', padding: 'var(--sap-space-lg)' }}>
        <BarChart3 size={48} style={{ opacity: 0.5, marginBottom: 'var(--sap-space-md)' }} />
        <h3>Advanced Analytics</h3>
        <p style={{ color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-lg)' }}>
          Interactive charts and detailed analytics will be displayed here.
        </p>
        
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton variant="secondary" icon={<BarChart3 size={16} />}>
            Assignment Trends
          </SAPButton>
          <SAPButton variant="secondary" icon={<PieChart size={16} />}>
            Quality Distribution
          </SAPButton>
          <SAPButton variant="secondary" icon={<TrendingUp size={16} />}>
            Performance Trends
          </SAPButton>
          <SAPButton variant="secondary" icon={<DollarSign size={16} />}>
            Cost Analysis
          </SAPButton>
        </div>
      </div>
    </SAPCard>
  );

  const renderReportTemplates = () => (
    <SAPCard
      title="Report Templates"
      subtitle="Generate custom reports using predefined templates"
    >
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 'var(--sap-space-md)' }}>
        {templatesData.map((template) => (
          <div key={template.id} style={{
            padding: 'var(--sap-space-md)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            backgroundColor: 'var(--sap-background-section)'
          }}>
            <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
              <div style={{ fontWeight: '500', marginBottom: 'var(--sap-space-xs)' }}>
                {template.name}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                {template.description}
              </div>
              <SAPBadge variant="neutral">{template.category}</SAPBadge>
            </div>
            
            <div style={{ display: 'flex', gap: 'var(--sap-space-xs)', marginBottom: 'var(--sap-space-sm)' }}>
              {template.formats.map(format => (
                <span key={format} style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  backgroundColor: 'var(--sap-background-input)',
                  padding: '2px 6px',
                  borderRadius: '4px'
                }}>
                  {format.toUpperCase()}
                </span>
              ))}
            </div>

            <SAPButton
              variant="primary"
              onClick={() => handleGenerateReport(template)}
              icon={<Download size={16} />}
              style={{ width: '100%' }}
            >
              Generate Report
            </SAPButton>
          </div>
        ))}
      </div>
    </SAPCard>
  );

  const renderExecutiveSummary = () => (
    <div>
      <SAPCard
        title="Executive Summary"
        subtitle={`Performance overview for ${summaryData.period.days} days (${format(parseISO(summaryData.period.start_date), 'MMM dd')} - ${format(parseISO(summaryData.period.end_date), 'MMM dd, yyyy')})`}
      >
        {/* Key Highlights */}
        {summaryData.highlights.length > 0 && (
          <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
            <h4 style={{ marginBottom: 'var(--sap-space-md)' }}>Key Highlights</h4>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              {summaryData.highlights.map((highlight, index) => (
                <div key={index} style={{
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: 'var(--sap-background-section)',
                  borderRadius: 'var(--sap-border-radius-sm)',
                  borderLeft: '4px solid var(--sap-accent-color)'
                }}>
                  {highlight}
                </div>
              ))}
            </div>
          </div>
        )}

        {/* Management Recommendations */}
        {summaryData.recommendations.length > 0 && (
          <div>
            <h4 style={{ marginBottom: 'var(--sap-space-md)' }}>Management Recommendations</h4>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              {summaryData.recommendations.map((recommendation, index) => (
                <div key={index} style={{
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: 'var(--sap-background-section)',
                  borderRadius: 'var(--sap-border-radius-sm)',
                  borderLeft: '4px solid var(--auth-blue-500)'
                }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                    <Target size={14} style={{ color: 'var(--auth-blue-600)' }} />
                    {recommendation}
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}
      </SAPCard>
    </div>
  );

  return (
    <DashboardLayout
      title="Assignment Reports & Analytics"
      subtitle="Comprehensive reporting dashboard with advanced analytics and KPI tracking"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Reports & Analytics' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPSelect
            value={selectedPeriod}
            onChange={handlePeriodChange}
          >
            <option value="7_days">Last 7 Days</option>
            <option value="30_days">Last 30 Days</option>
            <option value="90_days">Last 90 Days</option>
            <option value="1_year">Last Year</option>
          </SAPSelect>

          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>

          <ExportButton
            reportType="Analytics Data"
            exportEndpoint="/transport/assignments/reports/export"
            availableSections={[
              {
                key: 'full_analytics',
                label: 'Full Analytics',
                description: 'Complete analytics dataset with all metrics'
              },
              {
                key: 'executive_summary',
                label: 'Executive Summary',
                description: 'High-level executive summary report'
              }
            ]}
            variant="secondary"
          >
            Export Data
          </ExportButton>

          <SAPButton
            variant="primary"
            onClick={() => router.visit('/transport/assignments/requests/create')}
            icon={<Plus size={16} />}
          >
            Create Assignment
          </SAPButton>
        </>
      }
    >
      <Head title="Assignment Reports & Analytics - Transport" />

      {/* Main Analytics View */}
      <SAPTabs value={selectedView} onValueChange={setSelectedView}>
        <SAPTabsList>
          <SAPTabsTrigger value="dashboard">KPI Dashboard</SAPTabsTrigger>
          <SAPTabsTrigger value="analytics">Analytics</SAPTabsTrigger>
          <SAPTabsTrigger value="reports">Report Templates</SAPTabsTrigger>
          <SAPTabsTrigger value="executive">Executive Summary</SAPTabsTrigger>
        </SAPTabsList>

        <SAPTabsContent value="dashboard">
          {renderKPIDashboard()}
        </SAPTabsContent>

        <SAPTabsContent value="analytics">
          {renderAnalytics()}
        </SAPTabsContent>

        <SAPTabsContent value="reports">
          {renderReportTemplates()}
        </SAPTabsContent>

        <SAPTabsContent value="executive">
          {renderExecutiveSummary()}
        </SAPTabsContent>
      </SAPTabs>

      {/* Report Generation Modal */}
      {showReportModal && selectedTemplate && (
        <SAPModal
          isOpen={showReportModal}
          onClose={() => setShowReportModal(false)}
          title="Generate Report"
          subtitle={`${selectedTemplate.name} - ${selectedTemplate.description}`}
        >
          <div style={{ padding: 'var(--sap-space-md)' }}>
            <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
              <p style={{ color: 'var(--auth-gray-600)' }}>
                Generate {selectedTemplate.name} for the period {format(parseISO(dateRange.start_date), 'MMM dd')} - {format(parseISO(dateRange.end_date), 'MMM dd, yyyy')}.
              </p>
            </div>

            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', justifyContent: 'flex-end' }}>
              <SAPButton variant="secondary" onClick={() => setShowReportModal(false)}>
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={handleConfirmReportGeneration}
                disabled={reportGenerating}
                icon={reportGenerating ? <Loader2 size={16} className="animate-spin" /> : <Download size={16} />}
              >
                {reportGenerating ? 'Generating...' : 'Generate Report'}
              </SAPButton>
            </div>
          </div>
        </SAPModal>
      )}
    </DashboardLayout>
  );
}