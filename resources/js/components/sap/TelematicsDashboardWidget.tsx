import React from 'react';
import SAPCard from '@/components/sap/SAPCard';
import LineChart from '@/components/charts/LineChart';
import BarChart from '@/components/charts/BarChart';
import SAPMetricTile from '@/components/sap/SAPMetricTile';
import { SAPButton } from '@/components/sap/SAPButton';
import { Gauge, Fuel, MapPin, AlertTriangle } from 'lucide-react';
import { TelematicsAnalysisResult, TelematicsData } from '@/types';

interface TelematicsDashboardWidgetProps {
  vehicleId: number;
  analysisResult: TelematicsAnalysisResult | null;
  recentEvents: TelematicsData[];
  onRefreshData: () => void;
  onViewFullHistory: () => void;
  loading?: boolean;
}

export function TelematicsDashboardWidget({
  vehicleId,
  analysisResult,
  recentEvents,
  onRefreshData,
  onViewFullHistory,
  loading = false,
}: TelematicsDashboardWidgetProps) {
  const speedChartData = analysisResult ? [
    { name: 'Average Speed', data: [{ x: 'Period', y: analysisResult.average_speed_kph }] },
  ] : [];

  const eventChartData = analysisResult ? [
    { name: 'Harsh Braking', data: [{ x: 'Events', y: analysisResult.harsh_braking_events }] },
    { name: 'Overspeed', data: [{ x: 'Events', y: analysisResult.overspeed_events }] },
    { name: 'Idle Time', data: [{ x: 'Minutes', y: analysisResult.idle_time_minutes }] },
  ] : [];

  return (
    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <SAPCard
        title="Telematics Overview"
        subtitle={`Real-time insights for Vehicle ID: ${vehicleId}`}
        icon={<MapPin className="h-5 w-5" />}
        className="lg:col-span-2"
        actions={
          <div className="flex flex-wrap gap-2">
            <SAPButton onClick={onRefreshData} loading={loading}>
              Refresh Data
            </SAPButton>
            <SAPButton variant="secondary" onClick={onViewFullHistory}>
              View Full History
            </SAPButton>
          </div>
        }
      >
        {loading ? (
          <div className="text-center py-4">Loading telematics data...</div>
        ) : analysisResult ? (
          <div className="space-y-6">
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <SAPMetricTile title="Total Distance" value={`${analysisResult.total_distance_km} km`} icon={<Gauge className="h-6 w-6" />} />
              <SAPMetricTile title="Avg. Speed" value={`${analysisResult.average_speed_kph} kph`} icon={<Gauge className="h-6 w-6" />} />
              <SAPMetricTile title="Est. Fuel Consumed" value={`${analysisResult.estimated_fuel_consumed_liters} L`} icon={<Fuel className="h-6 w-6" />} />
              <SAPMetricTile title="Fuel Efficiency" value={`${analysisResult.fuel_efficiency_km_l} km/L`} icon={<Fuel className="h-6 w-6" />} />
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <div>
                <h3 className="text-lg font-semibold mb-3">Driving Behavior</h3>
                <BarChart
                  data={eventChartData}
                  title="Driving Event Summary"
                  description="Harsh braking, overspeed, and idle time events"
                />
              </div>
              <div>
                <h3 className="text-lg font-semibold mb-3">Recent Telematics Events</h3>
                {recentEvents.length > 0 ? (
                  <ul className="space-y-2">
                    {recentEvents.map((event) => (
                      <li key={event.id} className="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <AlertTriangle className="h-4 w-4 text-orange-500" />
                        <span>{new Date(event.timestamp).toLocaleString()}: {event.event_description || 'Data Update'} @ {event.location || 'N/A'}</span>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p className="text-center text-gray-500">No recent telematics events.</p>
                )}
              </div>
            </div>
          </div>
        ) : (
          <p className="text-center text-gray-500">No telematics data available for analysis.</p>
        )}
      </SAPCard>

      {/* Placeholder for other telematics related info or actions */}
      <SAPCard
        title="Live Tracking"
        subtitle="View real-time vehicle location"
        icon={<MapPin className="h-5 w-5" />}
      >
        <p className="text-sm text-gray-500">Access live GPS tracking and historical routes for all vehicles in your fleet.</p>
        <SAPButton size="sm" className="mt-4">
          Open Live Map
        </SAPButton>
      </SAPCard>
    </div>
  );
}
