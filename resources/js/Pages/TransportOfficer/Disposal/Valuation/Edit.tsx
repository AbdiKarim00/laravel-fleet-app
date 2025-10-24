import React, { useState, useEffect } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPTextarea } from '@/components/sap';
import { PageProps } from '@/types';
import { ArrowLeft, Save, Calculator, RefreshCw, AlertTriangle } from 'lucide-react';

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
  };
  valuation_date: string;
  valuation_type: string;
  market_value: number;
  trade_in_value: number;
  auction_value: number;
  insurance_value: number;
  condition_adjustment: number;
  depreciation_rate: number;
  confidence_level: number;
  valid_until: string;
  notes?: string;
  status: string;
}

interface MarketData {
  similar_vehicles: Array<{
    make_model: string;
    year: number;
    mileage: number;
    price: number;
    source: string;
    date: string;
  }>;
  market_trends: {
    depreciation_rate: number;
    demand_level: string;
    price_trend: string;
  };
  suggested_values: {
    market_value: number;
    trade_in_value: number;
    auction_value: number;
    insurance_value: number;
  };
}

interface EditValuationProps extends PageProps {
  valuation: AssetValuation;
  valuationTypes: Record<string, string>;
  marketData?: MarketData;
  canEdit: boolean;
}

export default function EditValuation({
  auth,
  valuation,
  valuationTypes,
  marketData,
  canEdit,
}: EditValuationProps) {
  const [isLoadingMarketData, setIsLoadingMarketData] = useState(false);
  const [currentMarketData, setCurrentMarketData] = useState<MarketData | undefined>(marketData);
  
  const { data, setData, put, processing, errors } = useForm({
    valuation_type: valuation.valuation_type,
    valuation_date: valuation.valuation_date,
    market_value: valuation.market_value.toString(),
    trade_in_value: valuation.trade_in_value.toString(),
    auction_value: valuation.auction_value.toString(),
    insurance_value: valuation.insurance_value.toString(),
    condition_adjustment: valuation.condition_adjustment.toString(),
    depreciation_rate: valuation.depreciation_rate.toString(),
    confidence_level: valuation.confidence_level.toString(),
    valid_until: valuation.valid_until,
    notes: valuation.notes || '',
  });

  const fetchMarketData = async () => {
    setIsLoadingMarketData(true);
    try {
      const response = await fetch(route('transport.disposal.valuation.market-data', valuation.vehicle.id));
      const marketData = await response.json();
      setCurrentMarketData(marketData);
    } catch (error) {
      console.error('Failed to fetch market data:', error);
    } finally {
      setIsLoadingMarketData(false);
    }
  };

  const applyMarketData = (marketData: MarketData) => {
    if (!marketData) return;
    
    setData({
      ...data,
      market_value: marketData.suggested_values.market_value.toString(),
      trade_in_value: marketData.suggested_values.trade_in_value.toString(),
      auction_value: marketData.suggested_values.auction_value.toString(),
      insurance_value: marketData.suggested_values.insurance_value.toString(),
      depreciation_rate: marketData.market_trends.depreciation_rate.toString(),
    });
  };

  const calculateFinalValuation = () => {
    const marketValue = parseFloat(data.market_value) || 0;
    const conditionAdjustment = parseFloat(data.condition_adjustment) || 0;
    return marketValue + (marketValue * conditionAdjustment / 100);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    if (!canEdit) {
      alert('You do not have permission to edit this valuation.');
      return;
    }

    put(route('transport.disposal.valuation.update', valuation.id));
  };

  const handleUseMarketData = () => {
    if (currentMarketData) {
      applyMarketData(currentMarketData);
    }
  };

  const getConfidenceColor = (level: number) => {
    if (level >= 90) return '#10b981';
    if (level >= 75) return '#f59e0b';
    return '#ef4444';
  };

  const getDemandColor = (level: string) => {
    switch (level) {
      case 'high': return '#10b981';
      case 'medium': return '#f59e0b';
      case 'low': return '#ef4444';
      default: return '#6b7280';
    }
  };

  if (!canEdit) {
    return (
      <DashboardLayout
        title="Edit Asset Valuation"
        subtitle="Modify valuation details and assessment"
        navigationConfig={transportNavigationConfig}
        dashboardType="transport"
        basePath="/transport"
      >
        <Head title="Edit Asset Valuation" />
        
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          <SAPCard>
            <div style={{ 
              display: 'flex', 
              alignItems: 'center', 
              gap: 'var(--sap-space-md)',
              padding: 'var(--sap-space-lg)',
              textAlign: 'center'
            }}>
              <AlertTriangle size={48} color="#ef4444" />
              <div>
                <h2 style={{ fontSize: '1.5rem', fontWeight: '700', color: '#111827', margin: 0 }}>
                  Access Denied
                </h2>
                <p style={{ color: '#6b7280', margin: '8px 0 0 0' }}>
                  You do not have permission to edit this valuation.
                </p>
                <div style={{ marginTop: 'var(--sap-space-md)' }}>
                  <SAPButton
                    variant="secondary"
                    onClick={() => router.get(route('transport.disposal.valuation.show', valuation.id))}
                  >
                    View Valuation
                  </SAPButton>
                </div>
              </div>
            </div>
          </SAPCard>
        </div>
      </DashboardLayout>
    );
  }

  return (
    <DashboardLayout
      title="Edit Asset Valuation"
      subtitle="Modify valuation details and assessment"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Edit Asset Valuation" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="ghost"
            size="sm"
            icon={<ArrowLeft size={16} />}
            onClick={() => router.get(route('transport.disposal.valuation.show', valuation.id))}
          >
            Back to Valuation
          </SAPButton>
          
          <div>
            <h1 style={{ fontSize: '1.5rem', fontWeight: '700', margin: 0 }}>
              Edit Valuation #{valuation.id}
            </h1>
            <div style={{ fontSize: '0.875rem', color: '#6b7280', marginTop: '4px' }}>
              {valuation.vehicle.registration_number} - {valuation.vehicle.make_model}
            </div>
          </div>
        </div>

        <form onSubmit={handleSubmit}>
          <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
            {/* Main Form */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Basic Information */}
              <SAPCard title="Basic Information">
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPSelect
                    label="Valuation Type"
                    value={data.valuation_type}
                    onChange={(e) => setData('valuation_type', e.target.value)}
                    error={errors.valuation_type}
                    required
                    options={[
                      { value: '', label: 'Select Type' },
                      ...Object.entries(valuationTypes).map(([key, label]) => ({ value: key, label }))
                    ]}
                  />

                  <SAPInput
                    type="date"
                    label="Valuation Date"
                    value={data.valuation_date}
                    onChange={(e) => setData('valuation_date', e.target.value)}
                    error={errors.valuation_date}
                    required
                  />

                  <SAPInput
                    type="date"
                    label="Valid Until"
                    value={data.valid_until}
                    onChange={(e) => setData('valid_until', e.target.value)}
                    error={errors.valid_until}
                    required
                  />
                </div>
              </SAPCard>

              {/* Market Data Integration */}
              <SAPCard 
                title="Market Data Integration"
                actions={
                  <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
                    <SAPButton
                      type="button"
                      variant="secondary"
                      size="sm"
                      icon={<RefreshCw size={16} />}
                      loading={isLoadingMarketData}
                      onClick={fetchMarketData}
                    >
                      Refresh Data
                    </SAPButton>
                    {currentMarketData && (
                      <SAPButton
                        type="button"
                        variant="secondary"
                        size="sm"
                        icon={<Calculator size={16} />}
                        onClick={handleUseMarketData}
                      >
                        Apply Market Data
                      </SAPButton>
                    )}
                  </div>
                }
              >
                {isLoadingMarketData ? (
                  <div style={{ textAlign: 'center', padding: 'var(--sap-space-lg)' }}>
                    <RefreshCw size={32} color="#6b7280" className="animate-spin" />
                    <div style={{ marginTop: 'var(--sap-space-sm)', color: '#6b7280' }}>
                      Loading market data...
                    </div>
                  </div>
                ) : currentMarketData ? (
                  <div>
                    {/* Market Trends */}
                    <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
                      <div style={{ fontSize: '0.875rem', fontWeight: '600', marginBottom: 'var(--sap-space-md)' }}>
                        Market Trends
                      </div>
                      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
                        <div style={{ 
                          padding: 'var(--sap-space-md)', 
                          backgroundColor: '#f9fafb', 
                          borderRadius: 'var(--sap-border-radius)' 
                        }}>
                          <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Depreciation Rate</div>
                          <div style={{ fontSize: '1.25rem', fontWeight: '700', color: '#ef4444' }}>
                            {currentMarketData.market_trends.depreciation_rate}%
                          </div>
                        </div>
                        <div style={{ 
                          padding: 'var(--sap-space-md)', 
                          backgroundColor: '#f9fafb', 
                          borderRadius: 'var(--sap-border-radius)' 
                        }}>
                          <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Demand Level</div>
                          <div style={{ 
                            fontSize: '1.25rem', 
                            fontWeight: '700', 
                            color: getDemandColor(currentMarketData.market_trends.demand_level)
                          }}>
                            {currentMarketData.market_trends.demand_level.toUpperCase()}
                          </div>
                        </div>
                        <div style={{ 
                          padding: 'var(--sap-space-md)', 
                          backgroundColor: '#f9fafb', 
                          borderRadius: 'var(--sap-border-radius)' 
                        }}>
                          <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Price Trend</div>
                          <div style={{ fontSize: '1.25rem', fontWeight: '700', color: '#111827' }}>
                            {currentMarketData.market_trends.price_trend}
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Similar Vehicles */}
                    <div>
                      <div style={{ fontSize: '0.875rem', fontWeight: '600', marginBottom: 'var(--sap-space-md)' }}>
                        Similar Vehicles ({currentMarketData.similar_vehicles.length} found)
                      </div>
                      <div style={{ maxHeight: '200px', overflowY: 'auto' }}>
                        <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '0.875rem' }}>
                          <thead>
                            <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                              <th style={{ padding: '8px', textAlign: 'left' }}>Vehicle</th>
                              <th style={{ padding: '8px', textAlign: 'center' }}>Year</th>
                              <th style={{ padding: '8px', textAlign: 'center' }}>Mileage</th>
                              <th style={{ padding: '8px', textAlign: 'right' }}>Price</th>
                              <th style={{ padding: '8px', textAlign: 'left' }}>Source</th>
                            </tr>
                          </thead>
                          <tbody>
                            {currentMarketData.similar_vehicles.map((vehicle, index) => (
                              <tr key={index} style={{ borderBottom: '1px solid #f3f4f6' }}>
                                <td style={{ padding: '8px' }}>{vehicle.make_model}</td>
                                <td style={{ padding: '8px', textAlign: 'center' }}>{vehicle.year}</td>
                                <td style={{ padding: '8px', textAlign: 'center' }}>
                                  {vehicle.mileage.toLocaleString()} km
                                </td>
                                <td style={{ padding: '8px', textAlign: 'right', fontWeight: '600' }}>
                                  ${vehicle.price.toLocaleString()}
                                </td>
                                <td style={{ padding: '8px' }}>{vehicle.source}</td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                ) : (
                  <div style={{ textAlign: 'center', padding: 'var(--sap-space-lg)', color: '#6b7280' }}>
                    Click "Refresh Data" to load current market information
                  </div>
                )}
              </SAPCard>

              {/* Valuation Details */}
              <SAPCard title="Valuation Details">
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPInput
                    type="number"
                    label="Market Value"
                    value={data.market_value}
                    onChange={(e) => setData('market_value', e.target.value)}
                    error={errors.market_value}
                    placeholder="0.00"
                    step="0.01"
                    required
                  />

                  <SAPInput
                    type="number"
                    label="Trade-in Value"
                    value={data.trade_in_value}
                    onChange={(e) => setData('trade_in_value', e.target.value)}
                    error={errors.trade_in_value}
                    placeholder="0.00"
                    step="0.01"
                  />

                  <SAPInput
                    type="number"
                    label="Auction Value"
                    value={data.auction_value}
                    onChange={(e) => setData('auction_value', e.target.value)}
                    error={errors.auction_value}
                    placeholder="0.00"
                    step="0.01"
                  />

                  <SAPInput
                    type="number"
                    label="Insurance Value"
                    value={data.insurance_value}
                    onChange={(e) => setData('insurance_value', e.target.value)}
                    error={errors.insurance_value}
                    placeholder="0.00"
                    step="0.01"
                  />

                  <SAPInput
                    type="number"
                    label="Condition Adjustment (%)"
                    value={data.condition_adjustment}
                    onChange={(e) => setData('condition_adjustment', e.target.value)}
                    error={errors.condition_adjustment}
                    placeholder="0"
                    step="0.1"
                    min="-50"
                    max="50"
                  />

                  <SAPInput
                    type="number"
                    label="Depreciation Rate (%)"
                    value={data.depreciation_rate}
                    onChange={(e) => setData('depreciation_rate', e.target.value)}
                    error={errors.depreciation_rate}
                    placeholder="0.0"
                    step="0.1"
                    min="0"
                    max="100"
                  />
                </div>

                {/* Final Valuation Preview */}
                {data.market_value && (
                  <div style={{ 
                    marginTop: 'var(--sap-space-lg)',
                    padding: 'var(--sap-space-md)',
                    backgroundColor: '#f0f9ff',
                    borderRadius: 'var(--sap-border-radius)',
                    border: '1px solid #0284c7'
                  }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                      <Calculator size={20} color="#0284c7" />
                      <div>
                        <div style={{ fontSize: '0.875rem', color: '#0284c7', fontWeight: '600' }}>
                          Calculated Final Valuation
                        </div>
                        <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#0284c7' }}>
                          ${calculateFinalValuation().toLocaleString()}
                        </div>
                      </div>
                    </div>
                  </div>
                )}

                <SAPTextarea
                  label="Valuation Notes"
                  value={data.notes}
                  onChange={(e) => setData('notes', e.target.value)}
                  error={errors.notes}
                  placeholder="Additional notes, assumptions, or methodology details..."
                  rows={3}
                />
              </SAPCard>

              {/* Confidence Assessment */}
              <SAPCard title="Confidence Assessment">
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{ 
                    display: 'block', 
                    fontSize: '0.875rem', 
                    fontWeight: '600', 
                    marginBottom: 'var(--sap-space-sm)' 
                  }}>
                    Confidence Level: {data.confidence_level}%
                  </label>
                  <input
                    type="range"
                    min="0"
                    max="100"
                    value={data.confidence_level}
                    onChange={(e) => setData('confidence_level', e.target.value)}
                    style={{
                      width: '100%',
                      height: '8px',
                      borderRadius: '4px',
                      background: `linear-gradient(to right, #ef4444 0%, #f59e0b 50%, #10b981 100%)`,
                      outline: 'none',
                      cursor: 'pointer'
                    }}
                  />
                  <div style={{ 
                    display: 'flex', 
                    justifyContent: 'space-between', 
                    fontSize: '0.75rem', 
                    color: '#6b7280',
                    marginTop: '4px'
                  }}>
                    <span>Low Confidence</span>
                    <span>Medium Confidence</span>
                    <span>High Confidence</span>
                  </div>
                </div>

                <div style={{ 
                  padding: 'var(--sap-space-md)', 
                  backgroundColor: '#f9fafb', 
                  borderRadius: 'var(--sap-border-radius)',
                  borderLeft: `4px solid ${getConfidenceColor(parseInt(data.confidence_level))}`
                }}>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                    {parseInt(data.confidence_level) >= 90 && 
                      "High confidence: Valuation based on comprehensive market data and analysis."}
                    {parseInt(data.confidence_level) >= 75 && parseInt(data.confidence_level) < 90 && 
                      "Medium confidence: Valuation based on available data with some assumptions."}
                    {parseInt(data.confidence_level) < 75 && 
                      "Low confidence: Limited data available, valuation may require review."}
                  </div>
                </div>
              </SAPCard>
            </div>

            {/* Sidebar */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Vehicle Details */}
              <SAPCard title="Vehicle Details">
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Registration</div>
                    <div style={{ fontWeight: '600' }}>{valuation.vehicle.registration_number}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Make & Model</div>
                    <div>{valuation.vehicle.make_model}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Year</div>
                    <div>{valuation.vehicle.year}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Mileage</div>
                    <div>{valuation.vehicle.current_mileage?.toLocaleString()} km</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Condition</div>
                    <div>{valuation.vehicle.asset_condition}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Purchase Price</div>
                    <div style={{ fontWeight: '600', color: '#059669' }}>
                      ${valuation.vehicle.purchase_price?.toLocaleString()}
                    </div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Book Value</div>
                    <div style={{ fontWeight: '600', color: '#7c3aed' }}>
                      ${valuation.vehicle.book_value?.toLocaleString()}
                    </div>
                  </div>
                </div>
              </SAPCard>

              {/* Suggested Values */}
              {currentMarketData && (
                <SAPCard title="Market Suggested Values">
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                      <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Market Value</span>
                      <span style={{ fontWeight: '600' }}>
                        ${currentMarketData.suggested_values.market_value.toLocaleString()}
                      </span>
                    </div>
                    <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                      <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Trade-in Value</span>
                      <span style={{ fontWeight: '600' }}>
                        ${currentMarketData.suggested_values.trade_in_value.toLocaleString()}
                      </span>
                    </div>
                    <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                      <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Auction Value</span>
                      <span style={{ fontWeight: '600' }}>
                        ${currentMarketData.suggested_values.auction_value.toLocaleString()}
                      </span>
                    </div>
                    <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                      <span style={{ fontSize: '0.875rem', color: '#6b7280' }}>Insurance Value</span>
                      <span style={{ fontWeight: '600' }}>
                        ${currentMarketData.suggested_values.insurance_value.toLocaleString()}
                      </span>
                    </div>
                  </div>
                </SAPCard>
              )}

              {/* Actions */}
              <SAPCard title="Actions">
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                  <SAPButton
                    type="submit"
                    loading={processing}
                    icon={<Save size={16} />}
                  >
                    Update Valuation
                  </SAPButton>
                  
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={() => router.get(route('transport.disposal.valuation.show', valuation.id))}
                  >
                    Cancel Changes
                  </SAPButton>
                </div>
              </SAPCard>

              {/* Valuation Guidelines */}
              <SAPCard title="Valuation Guidelines">
                <div style={{ fontSize: '0.875rem', color: '#6b7280', lineHeight: '1.5' }}>
                  <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>Market Value:</strong> Current fair market price
                  </div>
                  <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>Trade-in Value:</strong> Dealer trade-in estimate
                  </div>
                  <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>Auction Value:</strong> Expected auction price
                  </div>
                  <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>Insurance Value:</strong> Replacement cost value
                  </div>
                  <div style={{ marginTop: 'var(--sap-space-md)' }}>
                    <strong>Condition Adjustment:</strong> Positive for above-average condition, negative for below-average.
                  </div>
                </div>
              </SAPCard>
            </div>
          </div>
        </form>
      </div>
    </DashboardLayout>
  );
}