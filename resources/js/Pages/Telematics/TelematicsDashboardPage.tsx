import React, { useState, useEffect } from 'react';
import SAPDashboardLayout from '@/layouts/SAPDashboardLayout';
import { Head } from '@inertiajs/react';
import { TelematicsDashboardWidget } from '@/components/sap/TelematicsDashboardWidget';
import { telematicsApiService } from '@/services/telematicsApiService';
import { TelematicsAnalysisResult, TelematicsData, Vehicle } from '@/types';
import { usePage } from '@inertiajs/react';

interface Props {
  vehicle: Vehicle;
}

export default function TelematicsDashboardPage() {
  const { vehicle } = usePage<Props>().props;
  const [analysisResult, setAnalysisResult] = useState<TelematicsAnalysisResult | null>(null);
  const [recentEvents, setRecentEvents] = useState<TelematicsData[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  const fetchTelematicsData = async () => {
    setLoading(true);
    setError(null);
    try {
      // First, fetch and process new data (simulated)
      await telematicsApiService.fetchData(vehicle.id);

      // Then, get the processed data and analysis
      const [processedData, analysis] = await Promise.all([
        telematicsApiService.getProcessedData(vehicle.id, { limit: 10 }),
        telematicsApiService.analyzeData(vehicle.id),
      ]);
      setRecentEvents(processedData.data);
      setAnalysisResult(analysis);
    } catch (err: any) {
      setError(err.message || 'Failed to fetch telematics data.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (vehicle?.id) {
      fetchTelematicsData();
    }
  }, [vehicle?.id]);

  const handleRefreshData = () => {
    fetchTelematicsData();
  };

  const handleViewFullHistory = () => {
    alert('Viewing full telematics history!');
    // In a real application, this would navigate to a detailed history page.
  };

  if (!vehicle) {
    return (
      <SAPDashboardLayout
        title="Telematics Dashboard"
        subtitle="Real-time vehicle tracking and analytics"
        breadcrumbs={[{ label: 'Telematics'}]}
      >
        <Head title="Telematics Dashboard" />
        <div className="p-6 text-center text-red-500">Vehicle not found.</div>
      </SAPDashboardLayout>
    );
  }

  if (loading) {
    return (
      <SAPDashboardLayout
        title="Telematics Dashboard"
        subtitle="Real-time vehicle tracking and analytics"
        breadcrumbs={[{ label: 'Telematics'}]}
      >
        <Head title="Telematics Dashboard" />
        <div className="p-6 text-center">Loading telematics data...</div>
      </SAPDashboardLayout>
    );
  }

  if (error) {
    return (
      <SAPDashboardLayout
        title="Telematics Dashboard"
        subtitle="Real-time vehicle tracking and analytics"
        breadcrumbs={[{ label: 'Telematics'}]}
      >
        <Head title="Telematics Dashboard" />
        <div className="p-6 text-red-500 text-center">Error: {error}</div>
      </SAPDashboardLayout>
    );
  }

  return (
    <SAPDashboardLayout
      title="Telematics Dashboard"
      subtitle="Real-time vehicle tracking and analytics"
      breadcrumbs={[{ label: 'Telematics'}]}
    >
      <Head title="Telematics Dashboard" />
      <div className="p-6">
        <TelematicsDashboardWidget
          vehicleId={vehicle.id}
          analysisResult={analysisResult}
          recentEvents={recentEvents}
          onRefreshData={handleRefreshData}
          onViewFullHistory={handleViewFullHistory}
          loading={loading}
        />
      </div>
    </SAPDashboardLayout>
  );
}
