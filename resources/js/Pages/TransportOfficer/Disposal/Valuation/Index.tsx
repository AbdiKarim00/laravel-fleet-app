import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  Search,
  Plus,
  TrendingUp,
  DollarSign,
  Calendar,
  User,
  Eye,
  Edit,
  Download,
  BarChart3,
  AlertTriangle,
  CheckCircle,
  Clock,
  RefreshCw
} from 'lucide-react';

interface AssetValuation {
  id: number;
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
    year: number;
    current_mileage: number;
    book_value: number;
  };
  valuator: {
    id: number;
    name: string;
    type: string; // internal, external, automated
  };
  valuation_date: string;
  valuation_type: string;
  valuation_type_label: string;
  market_value: number;
  trade_in_value: number;
  auction_value: number;
  insurance_value: number;
  depreciation_rate: number;
  condition_adjustment: number;
  final_valuation: number;
  confidence_level: number;
  status: string;
  status_label: string;
  valid_until: string;
  notes?: string;
  market_data_sources: string[];
  created_at: string;
  updated_at: string;
}

interface ValuationStats {
  total_valuations: number;
  pending_valuations: number;
  completed_today: number;
  avg_market_value: number;
  total_portfolio_value: number;
  depreciation_trend: number;
}

interface ValuationIndexProps extends PageProps {
  valuations: {
    data: AssetValuation[];
    links: any[];
    meta: any;
  };
  filters: {
    search?: string;
    status?: string;
    type?: string;
    valuator?: string;
    date_from?: string;
    date_to?: string;
    sort?: string;
    direction?: string;
  };
  valuationTypes: Record<string, string>;
  statuses: Record<string, string>;
  valuators: Array<{ id: number; name: string; type: string }>;
  stats: ValuationStats;
}

export default function ValuationIndex({
  auth,
  valuations,
  filters,
  valuationTypes,
  statuses,
  valuators,
  stats,
}: ValuationIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || '');
  const [selectedType, setSelectedType] = useState(filters.type || '');
  const [selectedValuator, setSelectedValuator] = useState(filters.valuator || '');

  const handleSearch = () => {
    router.get(route('transport.disposal.valuation.index'), {
      ...filters,
      search: searchTerm,
      status: selectedStatus,
      type: selectedType,
      valuator: selectedValuator,
    });
  };

  const handleSort = (field: string) => {
    const direction = filters.sort === field && filters.direction === 'asc' ? 'desc' : 'asc';
    router.get(route('transport.disposal.valuation.index'), {
      ...filters,
      sort: field,
      direction,
    });
  };

  const getStatusBadge = (status: string) => {
    const variants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      pending: { variant: 'warning', icon: <Clock size={14} /> },
      completed: { variant: 'success', icon: <CheckCircle size={14} /> },
      expired: { variant: 'error', icon: <AlertTriangle size={14} /> },
      draft: { variant: 'info', icon: <Edit size={14} /> },
    };
    
    const config = variants[status] || { variant: 'info', icon: <Clock size={14} /> };
    
    return (
      <SAPBadge variant={config.variant}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
          {config.icon}
          {statuses[status] || status}
        </div>
      </SAPBadge>
    );
  };

  const getValuatorTypeBadge = (type: string) => {
    const variants: Record<string, 'success' | 'warning' | 'error' | 'info'> = {
      internal: 'info',
      external: 'success',
      automated: 'warning',
    };
    
    return (
      <SAPBadge variant={variants[type] || 'info'}>
        {type.charAt(0).toUpperCase() + type.slice(1)}
      </SAPBadge>
    );
  };

  const getConfidenceColor = (level: number) => {
    if (level >= 90) return '#10b981';
    if (level >= 75) return '#f59e0b';
    return '#ef4444';
  };

  const isExpiringSoon = (validUntil: string) => {
    const expiryDate = new Date(validUntil);
    const today = new Date();
    const daysUntilExpiry = Math.ceil((expiryDate.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
    return daysUntilExpiry <= 30 && daysUntilExpiry > 0;
  };

  const isExpired = (validUntil: string) => {
    return new Date(validUntil) < new Date();
  };

  return (
    <DashboardLayout
      title="Asset Valuation"
      subtitle="Market value assessments and portfolio analytics"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Asset Valuation" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Stats Overview */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#111827' }}>
                  {stats.total_valuations}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Total Valuations</div>
              </div>
              <BarChart3 size={32} color="#6b7280" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#f59e0b' }}>
                  {stats.pending_valuations}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Pending</div>
              </div>
              <Clock size={32} color="#f59e0b" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#10b981' }}>
                  {stats.completed_today}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Completed Today</div>
              </div>
              <CheckCircle size={32} color="#10b981" />
            </div>
          </SAPCard>
        </div>

        {/* Financial Overview */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#059669' }}>
                  ${stats.total_portfolio_value.toLocaleString()}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Total Portfolio Value</div>
              </div>
              <DollarSign size={32} color="#059669" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#7c3aed' }}>
                  ${stats.avg_market_value.toLocaleString()}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Avg Market Value</div>
              </div>
              <TrendingUp size={32} color="#7c3aed" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ 
                  fontSize: '1.5rem', 
                  fontWeight: '700', 
                  color: stats.depreciation_trend > 0 ? '#ef4444' : '#10b981' 
                }}>
                  {stats.depreciation_trend > 0 ? '-' : '+'}{Math.abs(stats.depreciation_trend)}%
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Depreciation Trend</div>
              </div>
              <TrendingUp 
                size={32} 
                color={stats.depreciation_trend > 0 ? '#ef4444' : '#10b981'}
                style={{ 
                  transform: stats.depreciation_trend > 0 ? 'rotate(180deg)' : 'none' 
                }}
              />
            </div>
          </SAPCard>
        </div>

        {/* Main Content */}
        <SAPCard
          title="Asset Valuations"
          subtitle="Manage vehicle valuations and market assessments"
          actions={
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<RefreshCw size={16} />}
                onClick={() => router.reload()}
              >
                Refresh
              </SAPButton>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Download size={16} />}
                onClick={() => router.get(route('transport.disposal.valuation.export'))}
              >
                Export
              </SAPButton>
              <Link href={route('transport.disposal.valuation.analytics')}>
                <SAPButton
                  variant="secondary"
                  size="sm"
                  icon={<BarChart3 size={16} />}
                >
                  Analytics
                </SAPButton>
              </Link>
              <Link href={route('transport.disposal.valuation.create')}>
                <SAPButton size="sm" icon={<Plus size={16} />}>
                  New Valuation
                </SAPButton>
              </Link>
            </div>
          }
        >
          {/* Filters */}
          <div style={{ 
            display: 'grid', 
            gridTemplateColumns: 'repeat(5, 1fr)', 
            gap: 'var(--sap-space-md)',
            marginBottom: 'var(--sap-space-lg)'
          }}>
            <SAPInput
              placeholder="Search vehicles..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              onKeyPress={(e) => e.key === 'Enter' && handleSearch()}
              icon={<Search size={16} />}
            />
            
            <SAPSelect
              value={selectedStatus}
              onChange={(e) => setSelectedStatus(e.target.value)}
              options={[
                { value: '', label: 'All Statuses' },
                ...Object.entries(statuses).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            
            <SAPSelect
              value={selectedType}
              onChange={(e) => setSelectedType(e.target.value)}
              options={[
                { value: '', label: 'All Types' },
                ...Object.entries(valuationTypes).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            
            <SAPSelect
              value={selectedValuator}
              onChange={(e) => setSelectedValuator(e.target.value)}
              options={[
                { value: '', label: 'All Valuators' },
                ...valuators.map(valuator => ({ 
                  value: valuator.id.toString(), 
                  label: `${valuator.name} (${valuator.type})` 
                }))
              ]}
            />
            
            <SAPButton onClick={handleSearch} icon={<Search size={16} />}>
              Search
            </SAPButton>
          </div>

          {/* Table */}
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('vehicle.registration_number')}>
                    Vehicle
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('valuation_date')}>
                    Valuation Date
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Valuator
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Type
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'right', cursor: 'pointer' }}
                      onClick={() => handleSort('final_valuation')}>
                    Final Value
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                    Confidence
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Status
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('valid_until')}>
                    Valid Until
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody>
                {valuations.data.map((valuation) => (
                  <tr 
                    key={valuation.id} 
                    style={{ 
                      borderBottom: '1px solid #f3f4f6',
                      backgroundColor: isExpired(valuation.valid_until) ? '#fef2f2' : 
                                     isExpiringSoon(valuation.valid_until) ? '#fefbf2' : 'transparent'
                    }}
                  >
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div style={{ fontWeight: '600' }}>{valuation.vehicle.registration_number}</div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {valuation.vehicle.make_model} ({valuation.vehicle.year})
                        </div>
                        <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                          {valuation.vehicle.current_mileage?.toLocaleString()} km
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {new Date(valuation.valuation_date).toLocaleDateString()}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div style={{ fontWeight: '600' }}>{valuation.valuator.name}</div>
                        {getValuatorTypeBadge(valuation.valuator.type)}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {valuation.valuation_type_label}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)', textAlign: 'right' }}>
                      <div>
                        <div style={{ fontSize: '1.125rem', fontWeight: '700', color: '#059669' }}>
                          ${valuation.final_valuation.toLocaleString()}
                        </div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          Book: ${valuation.vehicle.book_value.toLocaleString()}
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 'var(--sap-space-xs)' }}>
                        <span style={{ 
                          fontWeight: '600',
                          color: getConfidenceColor(valuation.confidence_level)
                        }}>
                          {valuation.confidence_level}%
                        </span>
                        <div style={{
                          width: '40px',
                          height: '4px',
                          backgroundColor: '#e5e7eb',
                          borderRadius: '2px',
                          overflow: 'hidden'
                        }}>
                          <div style={{
                            width: `${valuation.confidence_level}%`,
                            height: '100%',
                            backgroundColor: getConfidenceColor(valuation.confidence_level)
                          }} />
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {getStatusBadge(valuation.status)}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ 
                        color: isExpired(valuation.valid_until) ? '#ef4444' : 
                               isExpiringSoon(valuation.valid_until) ? '#f59e0b' : '#111827'
                      }}>
                        {new Date(valuation.valid_until).toLocaleDateString()}
                        {isExpired(valuation.valid_until) && (
                          <div style={{ fontSize: '0.75rem', color: '#ef4444', fontWeight: '600' }}>
                            EXPIRED
                          </div>
                        )}
                        {isExpiringSoon(valuation.valid_until) && !isExpired(valuation.valid_until) && (
                          <div style={{ fontSize: '0.75rem', color: '#f59e0b', fontWeight: '600' }}>
                            EXPIRING SOON
                          </div>
                        )}
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                      <div style={{ display: 'flex', gap: 'var(--sap-space-xs)', justifyContent: 'center' }}>
                        <Link href={route('transport.disposal.valuation.show', valuation.id)}>
                          <SAPButton variant="ghost" size="sm" icon={<Eye size={14} />} />
                        </Link>
                        <Link href={route('transport.disposal.valuation.edit', valuation.id)}>
                          <SAPButton variant="ghost" size="sm" icon={<Edit size={14} />} />
                        </Link>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          {valuations.links && (
            <div style={{
              display: 'flex',
              justifyContent: 'center',
              gap: '8px',
              marginTop: 'var(--sap-space-lg)',
            }}>
              {valuations.links.map((link, index) => (
                <button
                  key={index}
                  onClick={() => link.url && router.get(link.url)}
                  disabled={!link.url}
                  style={{
                    padding: '8px 12px',
                    border: '1px solid #d1d5db',
                    borderRadius: '6px',
                    backgroundColor: link.active ? '#0284c7' : 'white',
                    color: link.active ? 'white' : '#374151',
                    cursor: link.url ? 'pointer' : 'not-allowed',
                    opacity: link.url ? 1 : 0.5,
                  }}
                  dangerouslySetInnerHTML={{ __html: link.label }}
                />
              ))}
            </div>
          )}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}