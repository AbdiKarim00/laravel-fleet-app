import { useState, useEffect, useCallback, useMemo } from 'react';
import axios from 'axios';
import { VehicleMetricsResponse, VehicleFilters } from '@/types/VehicleMetrics';

interface UseVehicleMetricsOptions {
  filters?: VehicleFilters;
  autoRefresh?: boolean;
  refreshInterval?: number;
}

export function useVehicleMetrics(options: UseVehicleMetricsOptions = {}) {
  const { filters = {}, autoRefresh = false, refreshInterval = 60000 } = options;
  
  const [metrics, setMetrics] = useState<VehicleMetricsResponse['data'] | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [lastUpdated, setLastUpdated] = useState<string | null>(null);

  // Memoize filters to prevent unnecessary re-renders
  const stableFilters = useMemo(() => filters, [
    filters.search,
    filters.condition,
    filters.project_id,
    filters.assignment_status,
    filters.disposal_status
  ]);

  const fetchMetrics = useCallback(async () => {
    try {
      setLoading(true);
      setError(null);

      const response = await axios.get('/transport/vehicles/metrics/realtime', {
        params: stableFilters,
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (response.data.success) {
        setMetrics(response.data.data);
        setLastUpdated(response.data.meta.last_updated);
      } else {
        throw new Error(response.data.error || 'Failed to fetch metrics');
      }
    } catch (err: any) {
      console.error('Failed to fetch vehicle metrics:', err);
      setError(err.response?.data?.message || err.message || 'Failed to fetch metrics');
    } finally {
      setLoading(false);
    }
  }, [stableFilters]);

  // Initial fetch
  useEffect(() => {
    fetchMetrics();
  }, [fetchMetrics]);

  // Auto-refresh
  useEffect(() => {
    if (!autoRefresh) return;

    const interval = setInterval(fetchMetrics, refreshInterval);
    return () => clearInterval(interval);
  }, [autoRefresh, refreshInterval, fetchMetrics]);

  const refresh = useCallback(() => {
    fetchMetrics();
  }, [fetchMetrics]);

  return {
    metrics,
    loading,
    error,
    lastUpdated,
    refresh,
  };
}