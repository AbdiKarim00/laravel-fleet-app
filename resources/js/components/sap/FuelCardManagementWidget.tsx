import React from 'react';
import { SAPCard } from '@/components/sap/SAPCard';
import { SAPTable } from '@/components/sap/SAPTable';
import { SAPButton } from '@/components/sap/SAPButton';
import { CreditCard, Fuel, Truck } from 'lucide-react';
import { FuelCard, FuelTransaction } from '@/types';

interface FuelCardManagementWidgetProps {
  fuelCards: FuelCard[];
  onViewDetails: (card: FuelCard) => void;
  onAssignCard: () => void;
  onSyncTransactions: (card: FuelCard) => void;
  onReportUsage: () => void;
  loading?: boolean;
}

export function FuelCardManagementWidget({
  fuelCards,
  onViewDetails,
  onAssignCard,
  onSyncTransactions,
  onReportUsage,
  loading = false,
}: FuelCardManagementWidgetProps) {
  const columns = [
    { key: 'card_number', label: 'Card Number' },
    { key: 'card_type', label: 'Type', render: (value: string) => value.toUpperCase() },
    { key: 'status', label: 'Status', render: (value: string) => (
      <span className={`px-2 py-1 rounded-full text-xs font-medium
        ${value === 'active' ? 'bg-green-100 text-green-800' :
          value === 'inactive' || value === 'expired' ? 'bg-red-100 text-red-800' :
          'bg-yellow-100 text-yellow-800'}
      `}>
        {value.replace(/_/g, ' ').toUpperCase()}
      </span>
    ) },
    { key: 'provider', label: 'Provider' },
    { key: 'monthly_limit', label: 'Monthly Limit', render: (value: number) => `$${value?.toFixed(2) || 'N/A'}` },
    { key: 'current_balance', label: 'Balance', render: (value: number) => `$${value?.toFixed(2) || 'N/A'}` },
    { key: 'expiry_date', label: 'Expiry Date', render: (value: string) => value ? new Date(value).toLocaleDateString() : 'N/A' },
    { key: 'assignedTo', label: 'Assigned To', render: (value: any) => value ? value.name : 'Unassigned' },
    { key: 'actions', label: 'Actions', render: (value: any, row: FuelCard) => (
      <div className="flex gap-2">
        <SAPButton size="sm" variant="ghost" onClick={() => onViewDetails(row)}>
          View
        </SAPButton>
        <SAPButton size="sm" variant="secondary" onClick={() => onSyncTransactions(row)}>
          Sync
        </SAPButton>
      </div>
    ) },
  ];

  return (
    <SAPCard
      title="Fuel Card Management"
      subtitle="Overview and management of fleet fuel cards"
      icon={<CreditCard className="h-5 w-5" />}
      actions={
        <div className="flex flex-wrap gap-2">
          <SAPButton onClick={onAssignCard} icon={<Truck className="h-4 w-4 mr-2" />}>
            Assign Fuel Card
          </SAPButton>
          <SAPButton variant="secondary" onClick={onReportUsage}>
            Usage Report
          </SAPButton>
        </div>
      }
    >
      <SAPTable
        columns={columns}
        data={fuelCards}
        loading={loading}
        emptyMessage="No fuel cards found."
        onRowClick={onViewDetails}
      />
    </SAPCard>
  );
}
