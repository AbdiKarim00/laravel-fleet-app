import React from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPTable,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPMetricTile
} from '@/components/sap';
import {
  Users,
  Phone,
  MapPin,
  Star,
  TrendingUp,
  CheckCircle,
  DollarSign
} from 'lucide-react';

interface ServiceProvider {
  name: string;
  contact_person?: string;
  contact_phone?: string;
  location?: string;
  total_jobs: number;
  completed_jobs: number;
  avg_rating?: number;
  avg_cost?: number;
  completion_rate: number;
}

interface ServiceProvidersProps extends PageProps {
  providers: ServiceProvider[];
  error?: string;
}

export default function ServiceProviders({ providers, error }: ServiceProvidersProps) {
  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const getRatingBadgeVariant = (rating: number) => {
    if (rating >= 4.5) return 'success';
    if (rating >= 4.0) return 'primary';
    if (rating >= 3.5) return 'warning';
    return 'error';
  };

  const getCompletionRateBadgeVariant = (rate: number) => {
    if (rate >= 95) return 'success';
    if (rate >= 85) return 'primary';
    if (rate >= 75) return 'warning';
    return 'error';
  };

  // Calculate summary statistics
  const totalProviders = providers.length;
  const avgRating = providers.length > 0 
    ? providers.filter(p => p.avg_rating).reduce((sum, p) => sum + (p.avg_rating || 0), 0) / providers.filter(p => p.avg_rating).length
    : 0;
  const totalJobs = providers.reduce((sum, p) => sum + p.total_jobs, 0);
  const avgCompletionRate = providers.length > 0 
    ? providers.reduce((sum, p) => sum + p.completion_rate, 0) / providers.length
    : 0;

  const columns = [
    {
      key: 'provider_info',
      label: 'Service Provider',
      render: (provider: ServiceProvider) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {provider.name}
          </div>
          {provider.contact_person && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
              <Users size={12} style={{ display: 'inline', marginRight: '4px' }} />
              {provider.contact_person}
            </div>
          )}
          {provider.contact_phone && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: '2px' }}>
              <Phone size={12} style={{ display: 'inline', marginRight: '4px' }} />
              {provider.contact_phone}
            </div>
          )}
          {provider.location && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              <MapPin size={12} style={{ display: 'inline', marginRight: '4px' }} />
              {provider.location}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'jobs',
      label: 'Jobs',
      render: (provider: ServiceProvider) => (
        <div style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-header-4)', fontWeight: 'var(--auth-font-bold)' }}>
            {provider.total_jobs}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Total Jobs
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--sap-success)', marginTop: '2px' }}>
            {provider.completed_jobs} completed
          </div>
        </div>
      )
    },
    {
      key: 'rating',
      label: 'Rating',
      render: (provider: ServiceProvider) => (
        <div style={{ textAlign: 'center' }}>
          {provider.avg_rating ? (
            <>
              <SAPBadge variant={getRatingBadgeVariant(provider.avg_rating)}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                  <Star size={12} />
                  {provider.avg_rating.toFixed(1)}
                </div>
              </SAPBadge>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: '2px' }}>
                Average Rating
              </div>
            </>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)', fontSize: 'var(--sap-font-caption)' }}>
              Not rated
            </span>
          )}
        </div>
      )
    },
    {
      key: 'completion_rate',
      label: 'Completion Rate',
      render: (provider: ServiceProvider) => (
        <div style={{ textAlign: 'center' }}>
          <SAPBadge variant={getCompletionRateBadgeVariant(provider.completion_rate)}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
              <CheckCircle size={12} />
              {provider.completion_rate.toFixed(1)}%
            </div>
          </SAPBadge>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: '2px' }}>
            Success Rate
          </div>
        </div>
      )
    },
    {
      key: 'avg_cost',
      label: 'Avg Cost',
      render: (provider: ServiceProvider) => (
        <div style={{ textAlign: 'center' }}>
          {provider.avg_cost ? (
            <>
              <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                {formatCurrency(provider.avg_cost)}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                Per Job
              </div>
            </>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)', fontSize: 'var(--sap-font-caption)' }}>
              No data
            </span>
          )}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Service Providers"
      subtitle="Manage and monitor maintenance service providers"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Maintenance', href: '/transport/maintenance' },
        { label: 'Service Providers' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Service Providers - Transport" />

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

      {/* Summary Metrics */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Total Providers"
          value={totalProviders}
          icon={<Users size={16} />}
          variant="primary"
        />

        <SAPMetricTile
          title="Average Rating"
          value={avgRating > 0 ? `${avgRating.toFixed(1)}/5` : 'N/A'}
          icon={<Star size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Total Jobs"
          value={totalJobs}
          icon={<TrendingUp size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Avg Completion"
          value={`${avgCompletionRate.toFixed(1)}%`}
          icon={<CheckCircle size={16} />}
          variant="success"
        />
      </div>

      {/* Service Providers Table */}
      <SAPCard
        title={`Service Providers (${totalProviders})`}
        subtitle="Performance overview of maintenance service providers"
        actions={
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <Users size={16} style={{ color: 'var(--auth-primary)' }} />
            <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Provider Analytics
            </span>
          </div>
        }
      >
        <SAPTable
          columns={columns}
          data={providers}
          emptyMessage="No service providers found"
          emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
        />

        {providers.length === 0 && (
          <div style={{ 
            textAlign: 'center', 
            padding: 'var(--sap-space-xl)',
            color: 'var(--auth-gray-600)'
          }}>
            <Users size={48} style={{ opacity: 0.5, marginBottom: 'var(--sap-space-md)' }} />
            <div style={{ fontSize: 'var(--sap-font-body)', marginBottom: 'var(--sap-space-sm)' }}>
              No Service Providers Yet
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)' }}>
              Service providers will appear here once maintenance records with provider information are created.
            </div>
          </div>
        )}
      </SAPCard>

      {/* Performance Insights */}
      {providers.length > 0 && (
        <SAPCard
          title="Performance Insights"
          subtitle="Key insights about your service providers"
        >
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 'var(--sap-space-lg)' }}>
            
            {/* Top Rated Provider */}
            {providers.filter(p => p.avg_rating).length > 0 && (
              <div style={{ 
                padding: 'var(--sap-space-lg)', 
                backgroundColor: 'var(--sap-success-background)', 
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-success)'
              }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                  <Star size={20} style={{ color: 'var(--sap-success)' }} />
                  <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Top Rated Provider</span>
                </div>
                {(() => {
                  const topRated = providers.filter(p => p.avg_rating).sort((a, b) => (b.avg_rating || 0) - (a.avg_rating || 0))[0];
                  return (
                    <div>
                      <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
                        {topRated.name}
                      </div>
                      <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                        {topRated.avg_rating?.toFixed(1)}/5 rating • {topRated.total_jobs} jobs completed
                      </div>
                    </div>
                  );
                })()}
              </div>
            )}

            {/* Most Active Provider */}
            <div style={{ 
              padding: 'var(--sap-space-lg)', 
              backgroundColor: 'var(--sap-primary-background)', 
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--auth-primary)'
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                <TrendingUp size={20} style={{ color: 'var(--auth-primary)' }} />
                <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Most Active Provider</span>
              </div>
              {(() => {
                const mostActive = providers.sort((a, b) => b.total_jobs - a.total_jobs)[0];
                return (
                  <div>
                    <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
                      {mostActive.name}
                    </div>
                    <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                      {mostActive.total_jobs} total jobs • {mostActive.completion_rate.toFixed(1)}% completion rate
                    </div>
                  </div>
                );
              })()}
            </div>

            {/* Cost Efficiency */}
            {providers.filter(p => p.avg_cost).length > 0 && (
              <div style={{ 
                padding: 'var(--sap-space-lg)', 
                backgroundColor: 'var(--sap-warning-background)', 
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-warning)'
              }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                  <DollarSign size={20} style={{ color: 'var(--sap-warning)' }} />
                  <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>Most Cost Effective</span>
                </div>
                {(() => {
                  const mostCostEffective = providers.filter(p => p.avg_cost).sort((a, b) => (a.avg_cost || 0) - (b.avg_cost || 0))[0];
                  return (
                    <div>
                      <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
                        {mostCostEffective.name}
                      </div>
                      <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                        {formatCurrency(mostCostEffective.avg_cost || 0)} average cost per job
                      </div>
                    </div>
                  );
                })()}
              </div>
            )}
          </div>
        </SAPCard>
      )}
    </DashboardLayout>
  );
}