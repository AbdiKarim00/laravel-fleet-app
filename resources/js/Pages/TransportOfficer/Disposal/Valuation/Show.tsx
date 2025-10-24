import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  ArrowLeft,
  Edit,
  Download,
  TrendingUp,
  DollarSign,
  Calendar,
  User,
  BarChart3,
  AlertTriangle,
  CheckCircle,
  Clock,
  RefreshCw,
  Target,
  Trash2
} from 'lucide-react';

interface AssetValuation {
  id: number;
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
    year: number;
    current_mileage: number;
    asset_condition: string;
    purchase_date: string;
    purchase_price: number;
    book_value: number;
  };
  valuator: {
    id: number;
    name: string;
    type: string;
    email: string;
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
  approved_by?: {
    id: number;
    name: string;
  };
  approved_at?: string;
}

interface MarketComparison {
  similar_vehicles: Array<{
    make_model: string;
    year: number;
    mileage: number;
    price: number;
    source: string;
    date: string;
    variance_percentage: number;
  }>;
  market_position: {
    percentile: number;
    above_market: boolean;
    variance_amount: number;
  };
}

interface ValuationHistory {
  id: number;
  valuation_date: string;
  final_valuation: number;
  valuator_name: string;
  status: string;
}

interface ValuationShowProps extends PageProps {
  valuation: AssetValuation;
  marketComparison: MarketComparison;
  valuationHistory: ValuationHistory[];
  canEdit: boolean;
  canDelete: boolean;
}

export default function ValuationShow({
  auth,
  valuation,
  marketComparison,
  valuationHistory,
  canEdit,
  canDelete,
}: ValuationShowProps) {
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
          {valuation.status_label}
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

  const getVarianceColor = (variance: number) => {
    if (Math.abs(variance) <= 5) return '#10b981';
    if (Math.abs(variance) <= 15) return '#f59e0b';
    return '#ef4444';
  };

  const isExpiringSoon = () => {
    const expiryDate = new Date(valuation.valid_until);
    const today = new Date();
    const daysUntilExpiry = Math.ceil((expiryDate.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
    return daysUntilExpiry <= 30 && daysUntilExpiry > 0;
  };

  const isExpired = () => {
    return new Date(valuation.valid_until) < new Date();
  };

  const handleDelete = () => {
    if (confirm('Are you sure you want to delete this valuation? This action cannot be undone.')) {
      router.delete(route('transport.disposal.valuation.destroy', valuation.id));
    }
  };

  const calculateDepreciation = () => {
    const purchasePrice = valuation.vehicle.purchase_price;
    const currentValue = valuation.final_valuation;
    return ((purchasePrice - currentValue) / purchasePrice) * 100;
  };

  return (
    <DashboardLayout
      title="Asset Valuation Details"
      subtitle={`Valuation for ${valuation.vehicle.registration_number}`}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title={`Valuation - ${valuation.vehicle.registration_number}`} />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
            <SAPButton
              variant="ghost"
              size="sm"
              icon={<ArrowLeft size={16} />}
              onClick={() => router.get(route('transport.disposal.valuation.index'))}
            >
              Back to Valuations
            </SAPButton>
            
            <div>
              <h1 style={{ fontSize: '1.5rem', fontWeight: '700', margin: 0 }}>
                Valuation #{valuation.id}
              </h1>
              <div style={{ fontSize: '0.875rem', color: '#6b7280', marginTop: '4px' }}>
                Created {new Date(valuation.created_at).toLocaleDateString()}
                {isExpired() && (
                  <span style={{ color: '#ef4444', fontWeight: '600', marginLeft: '8px' }}>
                    • EXPIRED
                  </span>
                )}
                {isExpiringSoon() && !isExpired() && (
                  <span style={{ color: '#f59e0b', fontWeight: '600', marginLeft: '8px' }}>
                    • EXPIRING SOON
                  </span>
                )}
              </div>
            </div>
          </div>

          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
            <SAPButton
              variant="secondary"
              size="sm"
              icon={<Download size={16} />}
              onClick={() => router.get(route('transport.disposal.valuation.export', valuation.id))}
            >
              Export PDF
            </SAPButton>
            
            <SAPButton
              variant="secondary"
              size="sm"
              icon={<RefreshCw size={16} />}
              onClick={() => router.get(route('transport.disposal.valuation.refresh-market-data', valuation.id))}
            >
              Refresh Market Data
            </SAPButton>
            
            {canEdit && (
              <Link href={route('transport.disposal.valuation.edit', valuation.id)}>
                <SAPButton size="sm" icon={<Edit size={16} />}>
                  Edit Valuation
                </SAPButton>
              </Link>
            )}
            
            {canDelete && valuation.status === 'draft' && (
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Trash2 size={16} />}
                onClick={handleDelete}
                style={{ backgroundColor: '#ef4444', color: 'white' }}
              >
                Delete
              </SAPButton>
            )}
          </div>
        </div>

        <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
          {/* Main Content */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Valuation Overview */}
            <SAPCard title="Valuation Overview">
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-lg)' }}>
                <div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                    <Calendar size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Valuation Date</div>
                      <div style={{ fontWeight: '600' }}>
                        {new Date(valuation.valuation_date).toLocaleDateString()}
                      </div>
                    </div>
                  </div>

                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                    <User size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Valuator</div>
                      <div style={{ fontWeight: '600' }}>{valuation.valuator.name}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        {getValuatorTypeBadge(valuation.valuator.type)}
                      </div>
                    </div>
                  </div>

                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <BarChart3 size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Valuation Type</div>
                      <div style={{ fontWeight: '600' }}>{valuation.valuation_type_label}</div>
                    </div>
                  </div>
                </div>

                <div>
                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>Status</div>
                    {getStatusBadge(valuation.status)}
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Valid Until</div>
                    <div style={{ 
                      fontWeight: '600',
                      color: isExpired() ? '#ef4444' : isExpiringSoon() ? '#f59e0b' : '#111827'
                    }}>
                      {new Date(valuation.valid_until).toLocaleDateString()}
                    </div>
                  </div>

                  {valuation.approved_by && valuation.approved_at && (
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Approved By</div>
                      <div style={{ fontWeight: '600' }}>{valuation.approved_by.name}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        {new Date(valuation.approved_at).toLocaleDateString()}
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </SAPCard>

            {/* Valuation Breakdown */}
            <SAPCard title="Valuation Breakdown">
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-lg)' }}>
                <div>
                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '4px' }}>
                      <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Market Value</span>
                      <span style={{ fontSize: '1.125rem', fontWeight: '700', color: '#059669' }}>
                        ${valuation.market_value.toLocaleString()}
                      </span>
                    </div>
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '4px' }}>
                      <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Trade-in Value</span>
                      <span style={{ fontSize: '1.125rem', fontWeight: '700', color: '#7c3aed' }}>
                        ${valuation.trade_in_value.toLocaleString()}
                      </span>
                    </div>
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '4px' }}>
                      <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Auction Value</span>
                      <span style={{ fontSize: '1.125rem', fontWeight: '700', color: '#f59e0b' }}>
                        ${valuation.auction_value.toLocaleString()}
                      </span>
                    </div>
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '4px' }}>
                      <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Insurance Value</span>
                      <span style={{ fontSize: '1.125rem', fontWeight: '700', color: '#0284c7' }}>
                        ${valuation.insurance_value.toLocaleString()}
                      </span>
                    </div>
                  </div>
                </div>

                <div>
                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>
                      Condition Adjustment
                    </div>
                    <div style={{ 
                      fontSize: '1.125rem', 
                      fontWeight: '700',
                      color: valuation.condition_adjustment >= 0 ? '#10b981' : '#ef4444'
                    }}>
                      {valuation.condition_adjustment >= 0 ? '+' : ''}{valuation.condition_adjustment}%
                    </div>
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>
                      Depreciation Rate
                    </div>
                    <div style={{ fontSize: '1.125rem', fontWeight: '700', color: '#ef4444' }}>
                      {valuation.depreciation_rate}%
                    </div>
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>
                      Confidence Level
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                      <span style={{ 
                        fontSize: '1.125rem', 
                        fontWeight: '700',
                        color: getConfidenceColor(valuation.confidence_level)
                      }}>
                        {valuation.confidence_level}%
                      </span>
                      <div style={{
                        width: '60px',
                        height: '6px',
                        backgroundColor: '#e5e7eb',
                        borderRadius: '3px',
                        overflow: 'hidden'
                      }}>
                        <div style={{
                          width: `${valuation.confidence_level}%`,
                          height: '100%',
                          backgroundColor: getConfidenceColor(valuation.confidence_level)
                        }} />
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              {/* Final Valuation */}
              <div style={{ 
                marginTop: 'var(--sap-space-lg)',
                padding: 'var(--sap-space-lg)',
                backgroundColor: '#f0f9ff',
                borderRadius: 'var(--sap-border-radius)',
                border: '2px solid #0284c7'
              }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Target size={24} color="#0284c7" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#0284c7', fontWeight: '600' }}>
                        Final Valuation
                      </div>
                      <div style={{ fontSize: '2rem', fontWeight: '700', color: '#0284c7' }}>
                        ${valuation.final_valuation.toLocaleString()}
                      </div>
                    </div>
                  </div>
                  <div style={{ textAlign: 'right' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>vs Purchase Price</div>
                    <div style={{ 
                      fontSize: '1.125rem', 
                      fontWeight: '700',
                      color: calculateDepreciation() > 0 ? '#ef4444' : '#10b981'
                    }}>
                      {calculateDepreciation() > 0 ? '-' : '+'}{Math.abs(calculateDepreciation()).toFixed(1)}%
                    </div>
                  </div>
                </div>
              </div>

              {valuation.notes && (
                <div style={{ marginTop: 'var(--sap-space-lg)' }}>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: 'var(--sap-space-sm)' }}>
                    Valuation Notes
                  </div>
                  <div style={{ 
                    padding: 'var(--sap-space-md)', 
                    backgroundColor: '#f9fafb', 
                    borderRadius: 'var(--sap-border-radius)',
                    lineHeight: '1.6'
                  }}>
                    {valuation.notes}
                  </div>
                </div>
              )}
            </SAPCard>

            {/* Market Comparison */}
            <SAPCard title="Market Comparison">
              <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
                  <div style={{ 
                    padding: 'var(--sap-space-md)', 
                    backgroundColor: '#f9fafb', 
                    borderRadius: 'var(--sap-border-radius)',
                    textAlign: 'center'
                  }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Market Position</div>
                    <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#7c3aed' }}>
                      {marketComparison.market_position.percentile}th
                    </div>
                    <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>Percentile</div>
                  </div>
                  
                  <div style={{ 
                    padding: 'var(--sap-space-md)', 
                    backgroundColor: '#f9fafb', 
                    borderRadius: 'var(--sap-border-radius)',
                    textAlign: 'center'
                  }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>vs Market Average</div>
                    <div style={{ 
                      fontSize: '1.5rem', 
                      fontWeight: '700',
                      color: marketComparison.market_position.above_market ? '#10b981' : '#ef4444'
                    }}>
                      {marketComparison.market_position.above_market ? '+' : '-'}
                      ${Math.abs(marketComparison.market_position.variance_amount).toLocaleString()}
                    </div>
                    <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                      {marketComparison.market_position.above_market ? 'Above' : 'Below'} Average
                    </div>
                  </div>
                  
                  <div style={{ 
                    padding: 'var(--sap-space-md)', 
                    backgroundColor: '#f9fafb', 
                    borderRadius: 'var(--sap-border-radius)',
                    textAlign: 'center'
                  }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Similar Vehicles</div>
                    <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#0284c7' }}>
                      {marketComparison.similar_vehicles.length}
                    </div>
                    <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>Found</div>
                  </div>
                </div>
              </div>

              {/* Similar Vehicles Table */}
              <div>
                <div style={{ fontSize: '0.875rem', fontWeight: '600', marginBottom: 'var(--sap-space-md)' }}>
                  Similar Vehicles in Market
                </div>
                <div style={{ overflowX: 'auto' }}>
                  <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '0.875rem' }}>
                    <thead>
                      <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                        <th style={{ padding: '8px', textAlign: 'left' }}>Vehicle</th>
                        <th style={{ padding: '8px', textAlign: 'center' }}>Year</th>
                        <th style={{ padding: '8px', textAlign: 'center' }}>Mileage</th>
                        <th style={{ padding: '8px', textAlign: 'right' }}>Price</th>
                        <th style={{ padding: '8px', textAlign: 'center' }}>Variance</th>
                        <th style={{ padding: '8px', textAlign: 'left' }}>Source</th>
                      </tr>
                    </thead>
                    <tbody>
                      {marketComparison.similar_vehicles.map((vehicle, index) => (
                        <tr key={index} style={{ borderBottom: '1px solid #f3f4f6' }}>
                          <td style={{ padding: '8px' }}>{vehicle.make_model}</td>
                          <td style={{ padding: '8px', textAlign: 'center' }}>{vehicle.year}</td>
                          <td style={{ padding: '8px', textAlign: 'center' }}>
                            {vehicle.mileage.toLocaleString()} km
                          </td>
                          <td style={{ padding: '8px', textAlign: 'right', fontWeight: '600' }}>
                            ${vehicle.price.toLocaleString()}
                          </td>
                          <td style={{ padding: '8px', textAlign: 'center' }}>
                            <span style={{ 
                              fontWeight: '600',
                              color: getVarianceColor(vehicle.variance_percentage)
                            }}>
                              {vehicle.variance_percentage >= 0 ? '+' : ''}{vehicle.variance_percentage}%
                            </span>
                          </td>
                          <td style={{ padding: '8px' }}>{vehicle.source}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </SAPCard>
          </div>

          {/* Sidebar */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Vehicle Information */}
            <SAPCard title="Vehicle Information">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Registration Number</div>
                  <div style={{ fontSize: '1.125rem', fontWeight: '700' }}>
                    {valuation.vehicle.registration_number}
                  </div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Make & Model</div>
                  <div style={{ fontWeight: '600' }}>{valuation.vehicle.make_model}</div>
                </div>
                
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Year</div>
                    <div>{valuation.vehicle.year}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Mileage</div>
                    <div>{valuation.vehicle.current_mileage?.toLocaleString()} km</div>
                  </div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Condition</div>
                  <div>{valuation.vehicle.asset_condition}</div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Purchase Price</div>
                  <div style={{ fontSize: '1.125rem', fontWeight: '700', color: '#059669' }}>
                    ${valuation.vehicle.purchase_price?.toLocaleString()}
                  </div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Book Value</div>
                  <div style={{ fontSize: '1.125rem', fontWeight: '700', color: '#7c3aed' }}>
                    ${valuation.vehicle.book_value?.toLocaleString()}
                  </div>
                </div>
              </div>
            </SAPCard>

            {/* Market Data Sources */}
            <SAPCard title="Market Data Sources">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                {valuation.market_data_sources.map((source, index) => (
                  <div key={index} style={{ 
                    padding: 'var(--sap-space-sm)', 
                    backgroundColor: '#f9fafb', 
                    borderRadius: 'var(--sap-border-radius)',
                    fontSize: '0.875rem'
                  }}>
                    {source}
                  </div>
                ))}
              </div>
            </SAPCard>

            {/* Quick Actions */}
            <SAPCard title="Quick Actions">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <Link href={route('transport.vehicles.show', valuation.vehicle.id)}>
                  <SAPButton variant="secondary" size="sm" style={{ width: '100%' }}>
                    View Vehicle Details
                  </SAPButton>
                </Link>
                
                <Link href={route('transport.disposal.create', { vehicle_id: valuation.vehicle.id })}>
                  <SAPButton variant="secondary" size="sm" style={{ width: '100%' }}>
                    Create Disposal Request
                  </SAPButton>
                </Link>
                
                <SAPButton 
                  variant="secondary" 
                  size="sm" 
                  style={{ width: '100%' }}
                  onClick={() => router.get(route('transport.disposal.valuation.index', { 
                    vehicle_id: valuation.vehicle.id 
                  }))}
                >
                  View All Valuations
                </SAPButton>
                
                <Link href={route('transport.disposal.valuation.create', { vehicle_id: valuation.vehicle.id })}>
                  <SAPButton variant="secondary" size="sm" style={{ width: '100%' }}>
                    New Valuation
                  </SAPButton>
                </Link>
              </div>
            </SAPCard>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}