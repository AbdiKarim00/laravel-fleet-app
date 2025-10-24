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
  CreditCard,
  Fuel,
  DollarSign,
  AlertTriangle,
  TrendingUp,
  Plus,
  Eye,
  FileText
} from 'lucide-react';

interface FuelMetrics {
  total_cards: number;
  monthly_consumption: number;
  monthly_cost: number;
  suspicious_transactions: number;
  average_fuel_price: number;
  top_consuming_vehicle?: {
    vehicle: {
      registration_number: string;
      make_model: string;
    };
    consumption: number;
  };
}

interface RecentTransaction {
  id: number;
  transaction_date: string;
  fuel_amount: number;
  fuel_price_per_liter: number;
  total_amount: number;
  station_name: string;
  vehicle?: {
    registration_number: string;
    make_model: string;
  };
  driver?: {
    name: string;
    employee_number: string;
  };
  is_suspicious: boolean;
  mileage_at_transaction?: number;
}

interface ConsumptionTrend {
  month: string;
  consumption: number;
  cost: number;
  transactions: number;
}

interface FuelIndexProps extends PageProps {
  fuelMetrics: FuelMetrics;
  recentTransactions: RecentTransaction[];
  consumptionTrends: ConsumptionTrend[];
  fuelEfficiency: any[];
}

export default function FuelIndex({
  fuelMetrics,
  recentTransactions,
  consumptionTrends,
  fuelEfficiency
}: FuelIndexProps) {
  const formatCurrency = (amount: number) => {
    return amount.toLocaleString('en-KE', {
      style: 'currency',
      currency: 'KES',
      minimumFractionDigits: 0
    });
  };

  const formatLiters = (amount: number) => {
    return `${amount.toFixed(1)}L`;
  };

  const transactionColumns = [
    {
      key: 'transaction_info',
      label: 'Transaction Details',
      render: (transaction: RecentTransaction) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: '2px' }}>
            {transaction.station_name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {new Date(transaction.transaction_date).toLocaleDateString()} • {formatLiters(transaction.fuel_amount)}
          </div>
        </div>
      )
    },
    {
      key: 'vehicle',
      label: 'Vehicle',
      render: (transaction: RecentTransaction) => (
        <div>
          {transaction.vehicle ? (
            <>
              <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                {transaction.vehicle.registration_number}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {transaction.vehicle.make_model}
              </div>
            </>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)' }}>No vehicle</span>
          )}
        </div>
      )
    },
    {
      key: 'cost',
      label: 'Cost',
      render: (transaction: RecentTransaction) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {formatCurrency(transaction.total_amount)}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {formatCurrency(transaction.fuel_price_per_liter)}/L
          </div>
        </div>
      )
    },
    {
      key: 'driver',
      label: 'Driver',
      render: (transaction: RecentTransaction) => (
        <div>
          {transaction.driver ? (
            <>
              <div>{transaction.driver.name}</div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {transaction.driver.employee_number}
              </div>
            </>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)' }}>Unknown</span>
          )}
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (transaction: RecentTransaction) => (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
          {transaction.is_suspicious && (
            <SAPBadge variant="warning" size="sm">
              <AlertTriangle size={12} />
              Suspicious
            </SAPBadge>
          )}
          {transaction.mileage_at_transaction && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              {transaction.mileage_at_transaction.toLocaleString()} km
            </div>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (transaction: RecentTransaction) => (
        <SAPButton
          variant="ghost"
          size="sm"
          icon={<Eye size={14} />}
          onClick={() => router.visit(`/transport/fuel/transactions/${transaction.id}`)}
        >
          View
        </SAPButton>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Fuel Management Dashboard"
      subtitle="Monitor fuel consumption, costs, and detect suspicious activities"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Fuel Management' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant="secondary"
            icon={<FileText size={16} />}
            onClick={() => router.visit('/transport/fuel/reports')}
          >
            Reports
          </SAPButton>
          <SAPButton
            variant="primary"
            icon={<Plus size={16} />}
            onClick={() => router.visit('/transport/fuel/cards/create')}
          >
            Add Fuel Card
          </SAPButton>
        </div>
      }
    >
      <Head title="Fuel Management - Transport" />

      {/* Fuel Metrics Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Active Fuel Cards"
          value={fuelMetrics.total_cards.toString()}
          icon={<CreditCard size={24} />}
          trend={{ value: 0, label: 'Total active cards' }}
        />
        
        <SAPMetricTile
          title="Monthly Consumption"
          value={formatLiters(fuelMetrics.monthly_consumption)}
          icon={<Fuel size={24} />}
          trend={{ value: 0, label: 'Current month' }}
        />
        
        <SAPMetricTile
          title="Monthly Cost"
          value={formatCurrency(fuelMetrics.monthly_cost)}
          icon={<DollarSign size={24} />}
          trend={{ value: 0, label: 'Current month' }}
        />
        
        <SAPMetricTile
          title="Suspicious Transactions"
          value={fuelMetrics.suspicious_transactions.toString()}
          icon={<AlertTriangle size={24} />}
          trend={{ value: 0, label: 'Last 30 days' }}
          variant={fuelMetrics.suspicious_transactions > 0 ? 'warning' : 'success'}
        />
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        
        {/* Recent Transactions */}
        <SAPCard
          title="Recent Fuel Transactions"
          subtitle="Latest fuel purchases and their details"
          actions={
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={() => router.visit('/transport/fuel/transactions')}
            >
              View All
            </SAPButton>
          }
        >
          <SAPTable
            columns={transactionColumns}
            data={recentTransactions}
            emptyMessage="No recent fuel transactions"
          />
        </SAPCard>

        {/* Key Insights */}
        <SAPCard
          title="Key Insights"
          subtitle="Important fuel management metrics"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            
            {/* Average Fuel Price */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-1)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--sap-border-color)'
            }}>
              <div style={{ 
                fontSize: 'var(--sap-font-caption)', 
                color: 'var(--auth-gray-600)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                Average Fuel Price
              </div>
              <div style={{ 
                fontSize: 'var(--sap-font-header-4)', 
                fontWeight: 'var(--auth-font-bold)',
                color: 'var(--auth-gray-900)'
              }}>
                {formatCurrency(fuelMetrics.average_fuel_price)}/L
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                Last 30 days
              </div>
            </div>

            {/* Top Consuming Vehicle */}
            {fuelMetrics.top_consuming_vehicle && (
              <div style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-background-1)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-border-color)'
              }}>
                <div style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  color: 'var(--auth-gray-600)',
                  marginBottom: 'var(--sap-space-xs)'
                }}>
                  Top Consumer This Month
                </div>
                <div style={{ 
                  fontSize: 'var(--sap-font-body)', 
                  fontWeight: 'var(--auth-font-semibold)',
                  color: 'var(--auth-gray-900)',
                  marginBottom: '2px'
                }}>
                  {fuelMetrics.top_consuming_vehicle.vehicle.registration_number}
                </div>
                <div style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  color: 'var(--auth-gray-600)',
                  marginBottom: 'var(--sap-space-xs)'
                }}>
                  {fuelMetrics.top_consuming_vehicle.vehicle.make_model}
                </div>
                <div style={{ 
                  fontSize: 'var(--sap-font-header-5)', 
                  fontWeight: 'var(--auth-font-bold)',
                  color: 'var(--brand-primary)'
                }}>
                  {formatLiters(fuelMetrics.top_consuming_vehicle.consumption)}
                </div>
              </div>
            )}

            {/* Fraud Alert */}
            {fuelMetrics.suspicious_transactions > 0 && (
              <div style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'rgba(251, 191, 36, 0.1)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid rgba(251, 191, 36, 0.3)'
              }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-xs)' }}>
                  <AlertTriangle size={16} style={{ color: 'var(--sap-color-warning)' }} />
                  <div style={{ 
                    fontSize: 'var(--sap-font-body)', 
                    fontWeight: 'var(--auth-font-semibold)',
                    color: 'var(--auth-gray-900)'
                  }}>
                    Fraud Alert
                  </div>
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {fuelMetrics.suspicious_transactions} suspicious transactions detected. Review immediately.
                </div>
                <SAPButton
                  variant="secondary"
                  size="sm"
                  style={{ marginTop: 'var(--sap-space-sm)' }}
                  onClick={() => router.visit('/transport/fuel/transactions?filter=suspicious')}
                >
                  Review Transactions
                </SAPButton>
              </div>
            )}
          </div>
        </SAPCard>
      </div>

      {/* Consumption Trends */}
      <SAPCard
        title="Fuel Consumption Trends"
        subtitle="Monthly fuel consumption and cost analysis"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: 'var(--sap-space-md)' }}>
          {consumptionTrends.map((trend, index) => (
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
                {formatLiters(trend.consumption)}
              </div>
              <div style={{ 
                fontSize: 'var(--sap-font-caption)', 
                color: 'var(--auth-gray-600)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {formatCurrency(trend.cost)}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {trend.transactions} transactions
              </div>
            </div>
          ))}
        </div>
      </SAPCard>

      {/* Quick Actions */}
      <SAPCard
        title="Quick Actions"
        subtitle="Common fuel management tasks"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/fuel/cards')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <CreditCard size={24} />
            <div>Manage Fuel Cards</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              View and manage cards
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/fuel/transactions')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <Fuel size={24} />
            <div>View Transactions</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              All fuel purchases
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/fuel/reports')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <TrendingUp size={24} />
            <div>Fuel Reports</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Analytics and reports
            </div>
          </SAPButton>

          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/fuel/cards/create')}
            style={{ padding: 'var(--sap-space-lg)', height: 'auto', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
          >
            <Plus size={24} />
            <div>Add Fuel Card</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Issue new card
            </div>
          </SAPButton>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}