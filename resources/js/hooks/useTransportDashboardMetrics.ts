import { useState, useEffect, useCallback, useRef } from 'react';
import axios from 'axios';
import { TransportDashboardMetrics } from '@/types/VehicleMetrics';

interface UseTransportDashboardMetricsOptions {
  autoRefresh?: boolean;
  refreshInterval?: number;
}

export function useTransportDashboardMetrics(options: UseTransportDashboardMetricsOptions = {}) {
  const { autoRefresh = false, refreshInterval = 120000 } = options;
  
  const [metrics, setMetrics] = useState<TransportDashboardMetrics | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [lastUpdated, setLastUpdated] = useState<string | null>(null);
  
  // Use ref to prevent infinite loops
  const fetchingRef = useRef(false);

  const fetchMetrics = useCallback(async () => {
    if (fetchingRef.current) return; // Prevent concurrent requests
    
    try {
      fetchingRef.current = true;
      setLoading(true);
      setError(null);

      const response = await axios.get('/transport/metrics/realtime', {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (response.data.success) {
        setMetrics(response.data.data);
        setLastUpdated(response.data.lastUpdated);
      } else {
        throw new Error(response.data.error || 'Failed to fetch dashboard metrics');
      }
    } catch (err: any) {
      console.error('Failed to fetch transport dashboard metrics:', err);
      setError(err.response?.data?.message || err.message || 'Failed to fetch dashboard metrics');
    } finally {
      setLoading(false);
      fetchingRef.current = false;
    }
  }, []);

  // Initial fetch - only once
  useEffect(() => {
    fetchMetrics();
  }, []); // Empty dependency array for initial fetch only

  // Auto-refresh
  useEffect(() => {
    if (!autoRefresh) return;

    const interval = setInterval(() => {
      if (!fetchingRef.current) {
        fetchMetrics();
      }
    }, refreshInterval);
    
    return () => clearInterval(interval);
  }, [autoRefresh, refreshInterval]); // Remove fetchMetrics from dependencies

  const refresh = useCallback(() => {
    if (!fetchingRef.current) {
      fetchMetrics();
    }
  }, []);

  return {
    metrics,
    loading,
    error,
    lastUpdated,
    refresh,
  };
}