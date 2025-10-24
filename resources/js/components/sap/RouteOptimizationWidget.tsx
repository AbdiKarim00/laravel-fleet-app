import React from 'react';
import SAPCard from '@/components/sap/SAPCard';
import { SAPButton } from '@/components/sap/SAPButton';
import LineChart from '@/components/charts/LineChart';
import BarChart from '@/components/charts/BarChart';
import { Gauge, Fuel, Clock, Route } from 'lucide-react';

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

interface RouteOptimizationWidgetProps {
  metrics: RouteOptimizationMetrics | null;
  routeSuggestions: RouteSuggestion[];
  onOptimizeRoutes: () => void;
  onViewRouteDetails: (id: string) => void;
}

export function RouteOptimizationWidget({
  metrics,
  routeSuggestions,
  onOptimizeRoutes,
  onViewRouteDetails,
}: RouteOptimizationWidgetProps) {
  const efficiencyData = metrics ? [
    { name: 'Distance Optimized (km)', value: metrics.total_distance_optimized_km },
    { name: 'Time Optimized (hours)', value: metrics.total_time_optimized_hours },
  ] : [];

  const fuelSavingsData = metrics ? [
    { name: 'Average Fuel Savings (%)', value: metrics.average_fuel_savings_percent },
  ] : [];

  return (
    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <SAPCard
        title="Route Optimization"
        subtitle="Analyze and optimize fleet routes for efficiency"
        icon={<Route className="h-5 w-5" />}
        className="lg:col-span-2"
        actions={
          <SAPButton onClick={onOptimizeRoutes} icon={<Gauge className="h-4 w-4 mr-2" />}>
            Run Optimization
          </SAPButton>
        }
      >
        <div className="space-y-6">
          {metrics ? (
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div className="flex items-center space-x-3">
                <Gauge className="h-6 w-6 text-primary" />
                <div>
                  <p className="text-sm text-gray-500">Total Distance Optimized</p>
                  <p className="text-lg font-semibold">{metrics.total_distance_optimized_km} km</p>
                </div>
              </div>
              <div className="flex items-center space-x-3">
                <Clock className="h-6 w-6 text-primary" />
                <div>
                  <p className="text-sm text-gray-500">Total Time Optimized</p>
                  <p className="text-lg font-semibold">{metrics.total_time_optimized_hours} hours</p>
                </div>
              </div>
              <div className="flex items-center space-x-3">
                <Fuel className="h-6 w-6 text-primary" />
                <div>
                  <p className="text-sm text-gray-500">Average Fuel Savings</p>
                  <p className="text-lg font-semibold">{metrics.average_fuel_savings_percent}%</p>
                </div>
              </div>
              <div className="flex items-center space-x-3">
                <Route className="h-6 w-6 text-primary" />
                <div>
                  <p className="text-sm text-gray-500">Assignments Combined</p>
                  <p className="text-lg font-semibold">{metrics.assignments_combined_count}</p>
                </div>
              </div>
            </div>
          ) : (
            <p className="text-center text-gray-500">Run optimization to see metrics.</p>
          )}

          <h3 className="text-lg font-semibold">Efficiency Trends</h3>
          {metrics ? (
            <LineChart
              data={[
                { name: 'Optimized Distance', data: [{ x: 'Jan', y: 100 }, { x: 'Feb', y: 120 }, { x: 'Mar', y: 150 }] },
                { name: 'Optimized Time', data: [{ x: 'Jan', y: 5 }, { x: 'Feb', y: 6 }, { x: 'Mar', y: 8 }] },
              ]}
              title="Monthly Efficiency"
              description="Trend of optimized distance and time over months"
            />
          ) : (
            <p className="text-center text-gray-500">No trend data available.</p>
          )}
        </div>
      </SAPCard>

      <SAPCard
        title="Route Suggestions"
        subtitle="Opportunities for shared transportation"
        icon={<Route className="h-5 w-5" />}
      >
        <div className="space-y-4">
          {routeSuggestions.length === 0 ? (
            <p className="text-center text-gray-500">No route suggestions available.</p>
          ) : (
            routeSuggestions.map((suggestion, index) => (
              <div key={index} className="border p-3 rounded-md shadow-sm">
                <p className="font-semibold">Assignment ID: {suggestion.assignment_id}</p>
                <p className="text-sm">Vehicle: {suggestion.vehicle_id}, Driver: {suggestion.driver_id}</p>
                <p className="text-sm">From: {suggestion.start_location} To: {suggestion.end_location}</p>
                <p className="text-sm">Est. Time: {suggestion.estimated_time}, Est. Distance: {suggestion.estimated_distance}</p>
                <SAPButton size="sm" variant="secondary" className="mt-2" onClick={() => onViewRouteDetails(suggestion.assignment_id)}>
                  View Route
                </SAPButton>
              </div>
            ))
          )}
        </div>
      </SAPCard>
    </div>
  );
}
