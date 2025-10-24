import React from 'react';
import { TrendingUp, TrendingDown, DollarSign, Package, AlertCircle } from 'lucide-react';
import { SAPCard } from '@/components/sap/SAPCard';
import { SAPBadge } from '@/components/sap/SAPBadge';

interface CostAnalyticsProps {
  totalCost: number;
  estimatedCost?: number;
  partsCount: number;
  averagePartCost: number;
  costBreakdown: {
    category: string;
    cost: number;
    percentage: number;
  }[];
  comparisonData?: {
    previousPeriod: number;
    trend: 'up' | 'down' | 'stable';
    percentage: number;
  };
}

export function CostAnalytics({
  totalCost,
  estimatedCost,
  partsCount,
  averagePartCost,
  costBreakdown,
  comparisonData
}: CostAnalyticsProps) {
  const formatCurrency = (amount: number) => {
    return amount.toLocaleString('en-KE', {
      style: 'currency',
      currency: 'KES',
      minimumFractionDigits: 2
    });
  };

  const getCostVariance = () => {
    if (!estimatedCost || estimatedCost === 0) return null;
    
    const variance = totalCost - estimatedCost;
    const percentage = (variance / estimatedCost) * 100;
    
    return {
      amount: variance,
      percentage,
      isOverBudget: variance > 0
    };
  };

  const variance = getCostVariance();

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
      
      {/* Cost Overview */}
      <SAPCard
        title="Cost Overview"
        subtitle="Parts cost analysis and breakdown"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          
          {/* Total Cost */}
          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-1)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-color)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-xs)' }}>
              <DollarSign size={16} style={{ color: 'var(--brand-primary)' }} />
              <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                Total Parts Cost
              </span>
            </div>
            <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)', color: 'var(--auth-gray-900)' }}>
              {formatCurrency(totalCost)}
            </div>
            {comparisonData && (
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)', marginTop: 'var(--sap-space-xs)' }}>
                {comparisonData.trend === 'up' ? (
                  <TrendingUp size={12} style={{ color: 'var(--sap-color-danger)' }} />
                ) : comparisonData.trend === 'down' ? (
                  <TrendingDown size={12} style={{ color: 'var(--sap-color-success)' }} />
                ) : null}
                <span style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  color: comparisonData.trend === 'up' ? 'var(--sap-color-danger)' : 'var(--sap-color-success)'
                }}>
                  {comparisonData.percentage.toFixed(1)}% vs last period
                </span>
              </div>
            )}
          </div>

          {/* Parts Count */}
          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-1)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-color)'
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-xs)' }}>
              <Package size={16} style={{ color: 'var(--brand-primary)' }} />
              <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                Parts Count
              </span>
            </div>
            <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)', color: 'var(--auth-gray-900)' }}>
              {partsCount}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: 'var(--sap-space-xs)' }}>
              Avg: {formatCurrency(averagePartCost)}
            </div>
          </div>

          {/* Budget Variance */}
          {variance && (
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: variance.isOverBudget ? 'rgba(239, 68, 68, 0.05)' : 'rgba(34, 197, 94, 0.05)',
              borderRadius: 'var(--sap-border-radius)',
              border: `1px solid ${variance.isOverBudget ? 'rgba(239, 68, 68, 0.2)' : 'rgba(34, 197, 94, 0.2)'}`
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-xs)' }}>
                <AlertCircle size={16} style={{ color: variance.isOverBudget ? 'var(--sap-color-danger)' : 'var(--sap-color-success)' }} />
                <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Budget Variance
                </span>
              </div>
              <div style={{ 
                fontSize: 'var(--sap-font-header-4)', 
                fontWeight: 'var(--auth-font-bold)', 
                color: variance.isOverBudget ? 'var(--sap-color-danger)' : 'var(--sap-color-success)'
              }}>
                {variance.isOverBudget ? '+' : ''}{formatCurrency(variance.amount)}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: 'var(--sap-space-xs)' }}>
                {variance.percentage > 0 ? '+' : ''}{variance.percentage.toFixed(1)}% vs estimate
              </div>
            </div>
          )}
        </div>
      </SAPCard>

      {/* Cost Breakdown */}
      {costBreakdown.length > 0 && (
        <SAPCard
          title="Cost Breakdown by Category"
          subtitle="Distribution of parts costs across categories"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
            {costBreakdown.map((item, index) => (
              <div key={index} style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                padding: 'var(--sap-space-sm)',
                backgroundColor: 'var(--sap-background-1)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-border-color)'
              }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)', flex: 1 }}>
                  <div style={{ minWidth: '120px' }}>
                    <div style={{ fontWeight: 'var(--auth-font-semibold)', textTransform: 'capitalize' }}>
                      {item.category.replace('_', ' ')}
                    </div>
                    <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                      {item.percentage.toFixed(1)}% of total
                    </div>
                  </div>
                  
                  {/* Progress bar */}
                  <div style={{ flex: 1, height: '8px', backgroundColor: 'var(--sap-border-color)', borderRadius: '4px', overflow: 'hidden' }}>
                    <div style={{
                      width: `${item.percentage}%`,
                      height: '100%',
                      backgroundColor: 'var(--brand-primary)',
                      transition: 'width 0.3s ease'
                    }} />
                  </div>
                </div>
                
                <div style={{ 
                  fontSize: 'var(--sap-font-body)', 
                  fontWeight: 'var(--auth-font-semibold)',
                  color: 'var(--auth-gray-900)',
                  minWidth: '100px',
                  textAlign: 'right'
                }}>
                  {formatCurrency(item.cost)}
                </div>
              </div>
            ))}
          </div>
        </SAPCard>
      )}

      {/* Cost Insights */}
      <SAPCard
        title="Cost Insights"
        subtitle="Recommendations and observations"
      >
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
          
          {/* High cost warning */}
          {averagePartCost > 5000 && (
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-sm)',
              padding: 'var(--sap-space-sm)',
              backgroundColor: 'rgba(251, 191, 36, 0.1)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid rgba(251, 191, 36, 0.3)'
            }}>
              <AlertCircle size={16} style={{ color: 'var(--sap-color-warning)' }} />
              <div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)' }}>
                  High Average Part Cost
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  Consider bulk purchasing or alternative suppliers to reduce costs
                </div>
              </div>
            </div>
          )}

          {/* Budget variance insight */}
          {variance && Math.abs(variance.percentage) > 20 && (
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-sm)',
              padding: 'var(--sap-space-sm)',
              backgroundColor: variance.isOverBudget ? 'rgba(239, 68, 68, 0.1)' : 'rgba(34, 197, 94, 0.1)',
              borderRadius: 'var(--sap-border-radius)',
              border: `1px solid ${variance.isOverBudget ? 'rgba(239, 68, 68, 0.3)' : 'rgba(34, 197, 94, 0.3)'}`
            }}>
              <AlertCircle size={16} style={{ color: variance.isOverBudget ? 'var(--sap-color-danger)' : 'var(--sap-color-success)' }} />
              <div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)' }}>
                  {variance.isOverBudget ? 'Significant Cost Overrun' : 'Significant Cost Savings'}
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {variance.isOverBudget 
                    ? 'Review pricing and consider cost optimization strategies'
                    : 'Great job on cost management! Consider reallocating savings.'
                  }
                </div>
              </div>
            </div>
          )}

          {/* Parts count insight */}
          {partsCount > 10 && (
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-sm)',
              padding: 'var(--sap-space-sm)',
              backgroundColor: 'rgba(59, 130, 246, 0.1)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid rgba(59, 130, 246, 0.3)'
            }}>
              <Package size={16} style={{ color: 'var(--brand-primary)' }} />
              <div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)' }}>
                  Complex Maintenance
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  High parts count indicates comprehensive maintenance work
                </div>
              </div>
            </div>
          )}
        </div>
      </SAPCard>
    </div>
  );
}

export default CostAnalytics;