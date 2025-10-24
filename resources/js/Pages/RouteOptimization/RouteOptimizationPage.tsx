import React, { useState, useEffect } from 'react';
import SAPDashboardLayout from '@/layouts/SAPDashboardLayout';
import { Head } from '@inertiajs/react';
import { RouteOptimizationWidget } from '@/components/sap/RouteOptimizationWidget';
import { routeOptimizationApiService } from '@/services/routeOptimizationApiService';

interface RouteOptimizationMetrics {
  total_distance_optimized_km: number;
  total_time_optimized_hours: number;
  average_fuel_savings_percent: number;
  assignments_combined_count: number;
}

interface RouteSuggestion {
  assignment_id: string;
  vehicle_id: number;
  driver_id: number;
  start_location: string;
  end_location: string;
  estimated_time: string;
  estimated_distance: string;
  fuel_consumption: string;
}

export default function RouteOptimizationPage() {
  const [metrics, setMetrics] = useState<RouteOptimizationMetrics | null>(null);
  const [routeSuggestions, setRouteSuggestions] = useState<RouteSuggestion[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  const fetchRouteData = async () => {
    setLoading(true);
    setError(null);
    try {
      // Placeholder assignment IDs for demonstration
      const mockAssignmentIds = ['assignment-uuid-1', 'assignment-uuid-2']; // Replace with actual assignment IDs
      const fetchedMetrics = await routeOptimizationApiService.getEfficiencyMetrics({
        /* mock optimized routes data for metrics calculation */
        routes: [
          { assignment_id: 'uuid-1', vehicle_id: 1, driver_id: 1, start_location: 'A', end_location: 'B', optimized_path: { lat: 1, lng: 1 }, estimated_time: '30 min', estimated_distance: '20 km', fuel_consumption: '5 L' },
          { assignment_id: 'uuid-2', vehicle_id: 2, driver_id: 2, start_location: 'C', end_location: 'D', optimized_path: { lat: 2, lng: 2 }, estimated_time: '45 min', estimated_distance: '30 km', fuel_consumption: '7 L' },
        ]
      });

      const fetchedSuggestions = await routeOptimizationApiService.detectOpportunities(mockAssignmentIds);

      setMetrics(fetchedMetrics);
      setRouteSuggestions(fetchedSuggestions.map(s => ({
        assignment_id: s.assignments[0] || '',
        vehicle_id: 0, // Placeholder
        driver_id: 0, // Placeholder
        start_location: 'N/A', // Placeholder
        end_location: 'N/A', // Placeholder
        estimated_time: 'N/A', // Placeholder
        estimated_distance: 'N/A', // Placeholder
        fuel_consumption: 'N/A', // Placeholder
        ...s
      })));
    } catch (err: any) {
      setError(err.message || 'Failed to fetch route optimization data.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchRouteData();
  }, []);

  const handleOptimizeRoutes = async () => {
    alert('Running route optimization!');
    // In a real application, this would trigger an API call to planRoutes
    const mockAssignmentIds = ['assignment-uuid-1', 'assignment-uuid-2']; // Replace with actual assignment IDs
    try {
      await routeOptimizationApiService.planRoutes(mockAssignmentIds);
      alert('Route optimization initiated successfully!');
      fetchRouteData(); // Refresh data after optimization
    } catch (err: any) {
      alert(`Failed to initiate route optimization: ${err.message}`);
    }
  };

  const handleViewRouteDetails = (id: string) => {
    alert(`Viewing route details for assignment ${id}`);
    // Navigate to a detailed view or open a modal
  };

  if (loading) {
    return (
      <SAPDashboardLayout
        title="Route Optimization"
        subtitle="Fleet route planning and efficiency"
        breadcrumbs={[{ label: 'Route Optimization'}]}
      >
        <Head title="Route Optimization" />
        <div className="p-6 text-center">Loading route optimization data...</div>
      </SAPDashboardLayout>
    );
  }

  if (error) {
    return (
      <SAPDashboardLayout
        title="Route Optimization"
        subtitle="Fleet route planning and efficiency"
        breadcrumbs={[{ label: 'Route Optimization'}]}
      >
        <Head title="Route Optimization" />
        <div className="p-6 text-red-500 text-center">Error: {error}</div>
      </SAPDashboardLayout>
    );
  }

  return (
    <SAPDashboardLayout
      title="Route Optimization"
      subtitle="Fleet route planning and efficiency"
      breadcrumbs={[{ label: 'Route Optimization'}]}
    >
      <Head title="Route Optimization" />
      <div className="p-6">
        <RouteOptimizationWidget
          metrics={metrics}
          routeSuggestions={routeSuggestions}
          onOptimizeRoutes={handleOptimizeRoutes}
          onViewRouteDetails={handleViewRouteDetails}
        />
      </div>
    </SAPDashboardLayout>
  );
}
