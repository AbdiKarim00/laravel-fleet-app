import React, { useState, useEffect } from 'react';
import SAPDashboardLayout from '@/layouts/SAPDashboardLayout';
import { Head } from '@inertiajs/react';
import { FuelCardManagementWidget } from '@/components/sap/FuelCardManagementWidget';
import { fuelCardApiService } from '@/services/fuelCardApiService';
import { FuelCard } from '@/types';

export default function FuelCardManagementPage() {
  const [fuelCards, setFuelCards] = useState<FuelCard[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  const fetchFuelCards = async () => {
    setLoading(true);
    setError(null);
    try {
      const response = await fuelCardApiService.getAllFuelCards();
      setFuelCards(response.data);
    } catch (err: any) {
      setError(err.message || 'Failed to fetch fuel cards.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchFuelCards();
  }, []);

  const handleViewDetails = (card: FuelCard) => {
    alert(`Viewing details for Fuel Card: ${card.card_number}`);
    // In a real application, this would navigate to a detailed view page or open a modal.
  };

  const handleAssignCard = () => {
    alert('Opening form to assign new fuel card!');
    // In a real application, this would open a modal or navigate to a form.
  };

  const handleSyncTransactions = async (card: FuelCard) => {
    try {
      await fuelCardApiService.syncFuelCardTransactions(card.id);
      alert(`Transactions synced for Fuel Card: ${card.card_number}`);
      fetchFuelCards(); // Refresh data after sync
    } catch (err: any) {
      alert(`Failed to sync transactions: ${err.message}`);
      setError(err.message || 'Failed to sync transactions.');
    }
  };

  const handleReportUsage = () => {
    alert('Generating fuel usage report!');
    // In a real application, this would navigate to a reporting page with filters.
  };

  if (loading) {
    return (
      <SAPDashboardLayout
        title="Fuel Card Management"
        subtitle="Manage fleet fuel cards and transactions"
        breadcrumbs={[{ label: 'Fuel Card Management'}]}
      >
        <Head title="Fuel Card Management" />
        <div className="p-6 text-center">Loading fuel card data...</div>
      </SAPDashboardLayout>
    );
  }

  if (error) {
    return (
      <SAPDashboardLayout
        title="Fuel Card Management"
        subtitle="Manage fleet fuel cards and transactions"
        breadcrumbs={[{ label: 'Fuel Card Management'}]}
      >
        <Head title="Fuel Card Management" />
        <div className="p-6 text-red-500 text-center">Error: {error}</div>
      </SAPDashboardLayout>
    );
  }

  return (
    <SAPDashboardLayout
      title="Fuel Card Management"
      subtitle="Manage fleet fuel cards and transactions"
      breadcrumbs={[{ label: 'Fuel Card Management'}]}
    >
      <Head title="Fuel Card Management" />
      <div className="p-6">
        <FuelCardManagementWidget
          fuelCards={fuelCards}
          onViewDetails={handleViewDetails}
          onAssignCard={handleAssignCard}
          onSyncTransactions={handleSyncTransactions}
          onReportUsage={handleReportUsage}
          loading={loading}
        />
      </div>
    </SAPDashboardLayout>
  );
}
