import { useState, useEffect, useCallback } from 'react';
import { router } from '@inertiajs/react';
import { TransportDashboardData } from '@/types/transport-dashboard';

interface UseDashboardDataOptions {
  autoRefresh?: boolean;
  refreshInterval?: number;
}

export const useDashboardData = (
  initialData: TransportDashboardData,
  options: UseDashboardDataOptions = {}
) => {
  const { autoRefresh = false, refreshInterval = 120000 } = options;
  
  const [data, setData] = useState<TransportDashboardData>(initialData);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [lastUpdated, setLastUpdated] = useState<Date>(new Date());

  const refreshData = useCallback(() => {
    setIsLoading(true);
    setError(null);
    
    router.reload({
      only: ['dashboardData'],
      onSuccess: (page) => {
        const newData = (page.props as any).dashboardData;
        if (newData) {
          setData(newData);
          setLastUpdated(new Date());
        }
        setIsLoading(false);
      },
      onError: (errors) => {
        setError('Failed to refresh dashboard data');
        setIsLoading(false);
      }
    });
  }, []);

  // Auto-refresh functionality
  useEffect(() => {
    if (!autoRefresh) return;

    const interval = setInterval(refreshData, refreshInterval);
    return () => clearInterval(interval);
  }, [autoRefresh, refreshInterval, refreshData]);

  // Update data when initialData changes (from Inertia)
  useEffect(() => {
    setData(initialData);
    setLastUpdated(new Date());
  }, [initialData]);

  return {
    data,
    isLoading,
    error,
    lastUpdated,
    refreshData
  };
};