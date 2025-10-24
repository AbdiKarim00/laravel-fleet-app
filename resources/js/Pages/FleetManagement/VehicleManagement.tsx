import React, { useState, useEffect } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PoolOptimizer from '@/Components/VehicleManagement/PoolOptimizer';
import ConflictResolver from '@/Components/VehicleManagement/ConflictResolver';
import VehicleReallocation from '@/Components/VehicleManagement/VehicleReallocation';
import DriverCompliance from '@/Components/Compliance/DriverCompliance';
import MaintenanceTracker from '@/Components/Maintenance/MaintenanceTracker';
import { PageProps } from '@/types';
import { Settings, AlertTriangle, BarChart3, RefreshCw, ArrowLeft, Users, Wrench } from 'lucide-react';

interface Pool {
  id: number;
  name: string;
  capacity?: number;
  current_utilization: number;
  vehicles: Vehicle[];
}

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  status: 'available' | 'in_use' | 'maintenance' | 'out_of_service';
  current_assignment?: string;
  pool_id: number;
}

interface BookingConflict {
  id: string;
  primaryBooking: any;
  conflictingBooking: any;
  conflictType: 'time_overlap' | 'vehicle_unavailable' | 'driver_unavailable';
  status: 'detected' | 'resolving' | 'resolved' | 'ignored';
  detectedAt: string;
}

interface VehicleManagementProps extends PageProps {
  pools: Pool[];
  conflicts: BookingConflict[];
  optimizations?: any[];
}

export default function VehicleManagement({
  auth,
  pools,
  conflicts,
  optimizations = []
}: VehicleManagementProps) {
  const [activeTab, setActiveTab] = useState<'optimization' | 'conflicts' | 'reallocation' | 'compliance' | 'maintenance'>('optimization');
  const [isLoading, setIsLoading] = useState(false);

  // Pool optimization handlers
  const handleAnalyzePool = async (poolId: number) => {
    setIsLoading(true);
    try {
      await router.post(`/fleet-management/pools/${poolId}/analyze`, {}, {
        preserveState: true,
        onSuccess: () => {
          // Refresh data
          router.reload({ only: ['optimizations'] });
        }
      });
    } catch (error) {
      console.error('Failed to analyze pool:', error);
    } finally {
      setIsLoading(false);
    }
  };

  // Conflict resolution handlers
  const handleResolveConflict = async (conflictId: string, resolution: any) => {
    try {
      await router.post(`/fleet-management/conflicts/${conflictId}/resolve`, resolution, {
        preserveState: true,
        onSuccess: () => {
          // Refresh conflicts
          router.reload({ only: ['conflicts'] });
        }
      });
    } catch (error) {
      console.error('Failed to resolve conflict:', error);
      throw error;
    }
  };

  const handleGetSuggestions = async (conflictId: string) => {
    try {
      const response = await fetch(`/fleet-management/conflicts/${conflictId}/suggestions`);
      const data = await response.json();
      return data.suggestions || [];
    } catch (error) {
      console.error('Failed to get suggestions:', error);
      return [];
    }
  };

  const handleIgnoreConflict = async (conflictId: string) => {
    try {
      await router.post(`/fleet-management/conflicts/${conflictId}/ignore`, {}, {
        preserveState: true,
        onSuccess: () => {
          // Refresh conflicts
          router.reload({ only: ['conflicts'] });
        }
      });
    } catch (error) {
      console.error('Failed to ignore conflict:', error);
      throw error;
    }
  };

  // Vehicle reallocation handlers
  const handleReallocateVehicles = async (plan: any) => {
    try {
      await router.post('/fleet-management/vehicles/reallocate', plan, {
        preserveState: true,
        onSuccess: () => {
          // Refresh pools data
          router.reload({ only: ['pools'] });
        }
      });
    } catch (error) {
      console.error('Failed to reallocate vehicles:', error);
      throw error;
    }
  };

  const handleAnalyzeReallocationImpact = async (plan: any) => {
    try {
      const response = await fetch('/fleet-management/vehicles/analyze-reallocation', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        },
        body: JSON.stringify(plan)
      });
      const data = await response.json();
      return data.impact;
    } catch (error) {
      console.error('Failed to analyze reallocation impact:', error);
      throw error;
    }
  };

  const handleRefresh = () => {
    router.reload();
  };

  const activeConflicts = conflicts.filter(c => c.status === 'detected');
  const totalVehicles = pools.reduce((sum, pool) => sum + pool.vehicles.length, 0);
  const averageUtilization = pools.length > 0 
    ? pools.reduce((sum, pool) => sum + pool.current_utilization, 0) / pools.length 
    : 0;

  return (
    <AuthenticatedLayout
      user={auth.user}
      header={
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center'
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <button
              onClick={() => router.visit('/fleet-management')}
              style={{
                background: 'none',
                border: 'none',
                cursor: 'pointer',
                padding: 'var(--sap-space-xs)',
                borderRadius: 'var(--sap-border-radius)',
                color: 'var(--sap-icon-color)'
              }}
            >
              <ArrowLeft size={20} />
            </button>
            <h2 style={{
              fontSize: 'var(--sap-font-size-xl)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)',
              margin: 0
            }}>
              Vehicle Management
            </h2>
          </div>
          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)',
            fontSize: 'var(--sap-font-size-small)',
            color: 'var(--sap-text-color-secondary)'
          }}>
            <span>Fleet Management</span>
            <span>›</span>
            <span>Vehicle Management</span>
          </div>
        </div>
      }
    >
      <Head title="Vehicle Management" />

      <div style={{
        padding: 'var(--sap-space-lg)',
        maxWidth: '1400px',
        margin: '0 auto'
      }}>
        {/* Summary Cards */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
          gap: 'var(--sap-space-md)',
          marginBottom: 'var(--sap-space-lg)'
        }}>
          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            textAlign: 'center',
            boxShadow: 'var(--sap-shadow-level-1)'
          }}>
            <div style={{
              fontSize: 'var(--sap-font-size-xxl)',
              fontWeight: 'var(--sap-font-weight-bold)',
              color: 'var(--sap-text-color)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              {pools.length}
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              Vehicle Pools
            </div>
          </div>

          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            textAlign: 'center',
            boxShadow: 'var(--sap-shadow-level-1)'
          }}>
            <div style={{
              fontSize: 'var(--sap-font-size-xxl)',
              fontWeight: 'var(--sap-font-weight-bold)',
              color: 'var(--sap-text-color)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              {totalVehicles}
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              Total Vehicles
            </div>
          </div>

          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            textAlign: 'center',
            boxShadow: 'var(--sap-shadow-level-1)'
          }}>
            <div style={{
              fontSize: 'var(--sap-font-size-xxl)',
              fontWeight: 'var(--sap-font-weight-bold)',
              color: averageUtilization >= 70 
                ? 'var(--sap-status-success)' 
                : averageUtilization >= 50 
                ? 'var(--sap-status-warning)' 
                : 'var(--sap-status-error)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              {Math.round(averageUtilization)}%
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              Avg Utilization
            </div>
          </div>

          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: activeConflicts.length > 0 
              ? 'var(--sap-status-warning-background)' 
              : 'var(--sap-background-color)',
            border: `1px solid ${activeConflicts.length > 0 
              ? 'var(--sap-status-warning)' 
              : 'var(--sap-border-color)'}`,
            borderRadius: 'var(--sap-border-radius)',
            textAlign: 'center',
            boxShadow: 'var(--sap-shadow-level-1)'
          }}>
            <div style={{
              fontSize: 'var(--sap-font-size-xxl)',
              fontWeight: 'var(--sap-font-weight-bold)',
              color: activeConflicts.length > 0 
                ? 'var(--sap-status-warning)' 
                : 'var(--sap-status-success)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              {activeConflicts.length}
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              Active Conflicts
            </div>
          </div>
        </div>

        {/* Action Bar */}
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          marginBottom: 'var(--sap-space-lg)',
          padding: 'var(--sap-space-md)',
          backgroundColor: 'var(--sap-background-color)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          boxShadow: 'var(--sap-shadow-level-1)'
        }}>
          {/* Tabs */}
          <div style={{
            display: 'flex',
            gap: 'var(--sap-space-xs)'
          }}>
            {[
              { key: 'optimization', label: 'Pool Optimization', icon: <BarChart3 size={16} /> },
              { key: 'conflicts', label: 'Conflict Resolution', icon: <AlertTriangle size={16} /> },
              { key: 'reallocation', label: 'Vehicle Reallocation', icon: <Settings size={16} /> },
              { key: 'compliance', label: 'Driver Compliance', icon: <Users size={16} /> },
              { key: 'maintenance', label: 'Maintenance', icon: <Wrench size={16} /> }
            ].map(tab => (
              <button
                key={tab.key}
                onClick={() => setActiveTab(tab.key as any)}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-xs)',
                  padding: 'var(--sap-space-sm) var(--sap-space-md)',
                  backgroundColor: activeTab === tab.key 
                    ? 'var(--sap-button-primary-background)' 
                    : 'transparent',
                  color: activeTab === tab.key 
                    ? 'var(--sap-button-primary-text)' 
                    : 'var(--sap-text-color)',
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-size-medium)',
                  cursor: 'pointer',
                  transition: 'all 0.2s ease'
                }}
              >
                {tab.icon}
                {tab.label}
                {tab.key === 'conflicts' && activeConflicts.length > 0 && (
                  <span style={{
                    backgroundColor: 'var(--sap-status-warning)',
                    color: 'white',
                    borderRadius: '10px',
                    padding: '2px 6px',
                    fontSize: '10px',
                    fontWeight: 'var(--sap-font-weight-bold)',
                    minWidth: '16px',
                    textAlign: 'center'
                  }}>
                    {activeConflicts.length}
                  </span>
                )}
              </button>
            ))}
          </div>

          {/* Refresh Button */}
          <button
            onClick={handleRefresh}
            disabled={isLoading}
            style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              padding: 'var(--sap-space-sm) var(--sap-space-md)',
              backgroundColor: 'transparent',
              color: 'var(--sap-text-color)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              fontSize: 'var(--sap-font-size-medium)',
              cursor: isLoading ? 'not-allowed' : 'pointer',
              opacity: isLoading ? 0.6 : 1
            }}
          >
            <RefreshCw 
              size={16} 
              style={{ animation: isLoading ? 'spin 1s linear infinite' : 'none' }} 
            />
            Refresh
          </button>
        </div>

        {/* Tab Content */}
        <div>
          {activeTab === 'optimization' && (
            <PoolOptimizer
              pools={pools}
              optimizations={optimizations}
              onAnalyze={handleAnalyzePool}
              isLoading={isLoading}
            />
          )}

          {activeTab === 'conflicts' && (
            <ConflictResolver
              conflicts={conflicts}
              onResolve={handleResolveConflict}
              onGetSuggestions={handleGetSuggestions}
              onIgnore={handleIgnoreConflict}
              isLoading={isLoading}
            />
          )}

          {activeTab === 'reallocation' && (
            <VehicleReallocation
              pools={pools}
              onReallocate={handleReallocateVehicles}
              onAnalyzeImpact={handleAnalyzeReallocationImpact}
              isLoading={isLoading}
            />
          )}

          {activeTab === 'compliance' && (
            <DriverCompliance />
          )}

          {activeTab === 'maintenance' && (
            <MaintenanceTracker />
          )}
        </div>
      </div>

      <style>{`
        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `}</style>
    </AuthenticatedLayout>
  );
}