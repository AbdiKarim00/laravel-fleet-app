import React, { useState } from 'react';
import { BarChart3, TrendingUp, AlertTriangle, CheckCircle, RefreshCw, Settings } from 'lucide-react';

interface Pool {
  id: number;
  name: string;
  capacity?: number;
  vehicles: Vehicle[];
}

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  status: string;
  current_assignment?: string;
}

interface PoolOptimization {
  poolId: number;
  currentUtilization: number;
  recommendedCapacity: number;
  underutilizedVehicles: Vehicle[];
  overdemandPeriods: string[];
  suggestions: string[];
}

interface PoolOptimizerProps {
  pools: Pool[];
  optimizations?: PoolOptimization[];
  onAnalyze?: (poolId: number) => void;
  onReallocate?: (fromPoolId: number, toPoolId: number, vehicleIds: number[]) => void;
  isLoading?: boolean;
}

const PoolOptimizer: React.FC<PoolOptimizerProps> = ({
  pools,
  optimizations = [],
  onAnalyze,
  onReallocate,
  isLoading = false
}) => {
  const [selectedPool, setSelectedPool] = useState<number | null>(null);
  const [showReallocation, setShowReallocation] = useState(false);

  const getUtilizationColor = (utilization: number) => {
    if (utilization >= 80) return 'var(--sap-status-success)';
    if (utilization >= 60) return 'var(--sap-status-warning)';
    return 'var(--sap-status-error)';
  };

  const getUtilizationStatus = (utilization: number) => {
    if (utilization >= 80) return 'Optimal';
    if (utilization >= 60) return 'Good';
    if (utilization >= 40) return 'Fair';
    return 'Poor';
  };

  const calculatePoolUtilization = (pool: Pool) => {
    const assignedVehicles = pool.vehicles.filter(v => v.current_assignment).length;
    return pool.vehicles.length > 0 ? (assignedVehicles / pool.vehicles.length) * 100 : 0;
  };

  const getPoolOptimization = (poolId: number) => {
    return optimizations.find(opt => opt.poolId === poolId);
  };

  return (
    <div style={{
      backgroundColor: 'var(--sap-background-color)',
      border: '1px solid var(--sap-border-color)',
      borderRadius: 'var(--sap-border-radius)',
      overflow: 'hidden'
    }}>
      {/* Header */}
      <div style={{
        padding: 'var(--sap-space-md)',
        borderBottom: '1px solid var(--sap-border-color)',
        backgroundColor: 'var(--sap-background-color-secondary)'
      }}>
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center'
        }}>
          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)'
          }}>
            <BarChart3 size={20} color="var(--sap-icon-color)" />
            <h3 style={{
              margin: 0,
              fontSize: 'var(--sap-font-size-large)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              Pool Optimization
            </h3>
          </div>

          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
            <button
              onClick={() => setShowReallocation(!showReallocation)}
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                backgroundColor: 'transparent',
                color: 'var(--sap-text-color)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-small)',
                cursor: 'pointer'
              }}
            >
              <Settings size={14} />
              Reallocate
            </button>
          </div>
        </div>
      </div>

      {/* Pool Grid */}
      <div style={{
        padding: 'var(--sap-space-md)',
        display: 'grid',
        gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))',
        gap: 'var(--sap-space-md)'
      }}>
        {pools.map(pool => {
          const utilization = calculatePoolUtilization(pool);
          const optimization = getPoolOptimization(pool.id);
          const utilizationColor = getUtilizationColor(utilization);
          const utilizationStatus = getUtilizationStatus(utilization);

          return (
            <div
              key={pool.id}
              style={{
                backgroundColor: 'var(--sap-background-color)',
                border: `1px solid ${selectedPool === pool.id ? 'var(--sap-status-information)' : 'var(--sap-border-color)'}`,
                borderRadius: 'var(--sap-border-radius)',
                padding: 'var(--sap-space-md)',
                cursor: 'pointer',
                transition: 'all 0.2s ease'
              }}
              onClick={() => setSelectedPool(selectedPool === pool.id ? null : pool.id)}
            >
              {/* Pool Header */}
              <div style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                marginBottom: 'var(--sap-space-sm)'
              }}>
                <h4 style={{
                  margin: 0,
                  fontSize: 'var(--sap-font-size-medium)',
                  fontWeight: 'var(--sap-font-weight-semibold)',
                  color: 'var(--sap-text-color)'
                }}>
                  {pool.name}
                </h4>
                
                <div style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-xs)',
                  fontSize: 'var(--sap-font-size-small)',
                  fontWeight: 'var(--sap-font-weight-medium)',
                  color: utilizationColor
                }}>
                  {utilization >= 60 ? <CheckCircle size={14} /> : <AlertTriangle size={14} />}
                  {utilizationStatus}
                </div>
              </div>

              {/* Utilization Bar */}
              <div style={{
                marginBottom: 'var(--sap-space-sm)'
              }}>
                <div style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  alignItems: 'center',
                  marginBottom: 'var(--sap-space-xs)',
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  <span>Utilization</span>
                  <span>{Math.round(utilization)}%</span>
                </div>
                
                <div style={{
                  height: '8px',
                  backgroundColor: 'var(--sap-background-color-secondary)',
                  borderRadius: '4px',
                  overflow: 'hidden'
                }}>
                  <div style={{
                    height: '100%',
                    width: `${utilization}%`,
                    backgroundColor: utilizationColor,
                    borderRadius: '4px',
                    transition: 'width 0.3s ease'
                  }} />
                </div>
              </div>

              {/* Pool Stats */}
              <div style={{
                display: 'grid',
                gridTemplateColumns: '1fr 1fr',
                gap: 'var(--sap-space-sm)',
                marginBottom: 'var(--sap-space-sm)'
              }}>
                <div style={{
                  textAlign: 'center',
                  padding: 'var(--sap-space-xs)',
                  backgroundColor: 'var(--sap-background-color-secondary)',
                  borderRadius: 'var(--sap-border-radius)'
                }}>
                  <div style={{
                    fontSize: 'var(--sap-font-size-large)',
                    fontWeight: 'var(--sap-font-weight-bold)',
                    color: 'var(--sap-text-color)'
                  }}>
                    {pool.vehicles.length}
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    Total Vehicles
                  </div>
                </div>

                <div style={{
                  textAlign: 'center',
                  padding: 'var(--sap-space-xs)',
                  backgroundColor: 'var(--sap-background-color-secondary)',
                  borderRadius: 'var(--sap-border-radius)'
                }}>
                  <div style={{
                    fontSize: 'var(--sap-font-size-large)',
                    fontWeight: 'var(--sap-font-weight-bold)',
                    color: utilizationColor
                  }}>
                    {pool.vehicles.filter(v => v.current_assignment).length}
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    In Use
                  </div>
                </div>
              </div>

              {/* Optimization Suggestions */}
              {optimization && (
                <div style={{
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: 'var(--sap-status-information-background)',
                  border: '1px solid var(--sap-status-information)',
                  borderRadius: 'var(--sap-border-radius)',
                  marginBottom: 'var(--sap-space-sm)'
                }}>
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-small)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-status-information)'
                  }}>
                    <TrendingUp size={12} />
                    Optimization Available
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color)',
                    lineHeight: 1.4
                  }}>
                    {optimization.suggestions.slice(0, 2).map((suggestion, index) => (
                      <div key={index}>• {suggestion}</div>
                    ))}
                  </div>
                </div>
              )}

              {/* Actions */}
              <div style={{
                display: 'flex',
                gap: 'var(--sap-space-xs)'
              }}>
                {onAnalyze && (
                  <button
                    onClick={(e) => {
                      e.stopPropagation();
                      onAnalyze(pool.id);
                    }}
                    disabled={isLoading}
                    style={{
                      flex: 1,
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      gap: 'var(--sap-space-xs)',
                      padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                      backgroundColor: 'var(--sap-button-primary-background)',
                      color: 'var(--sap-button-primary-text)',
                      border: 'none',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-small)',
                      cursor: isLoading ? 'not-allowed' : 'pointer',
                      opacity: isLoading ? 0.6 : 1
                    }}
                  >
                    {isLoading ? (
                      <RefreshCw size={12} style={{ animation: 'spin 1s linear infinite' }} />
                    ) : (
                      <BarChart3 size={12} />
                    )}
                    Analyze
                  </button>
                )}
              </div>

              {/* Expanded Details */}
              {selectedPool === pool.id && (
                <div style={{
                  marginTop: 'var(--sap-space-md)',
                  paddingTop: 'var(--sap-space-md)',
                  borderTop: '1px solid var(--sap-border-color)'
                }}>
                  <h5 style={{
                    margin: '0 0 var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-semibold)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Vehicle Details
                  </h5>
                  
                  <div style={{
                    maxHeight: '200px',
                    overflowY: 'auto'
                  }}>
                    {pool.vehicles.map(vehicle => (
                      <div
                        key={vehicle.id}
                        style={{
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          padding: 'var(--sap-space-xs)',
                          marginBottom: 'var(--sap-space-xs)',
                          backgroundColor: 'var(--sap-background-color-secondary)',
                          borderRadius: 'var(--sap-border-radius)',
                          fontSize: 'var(--sap-font-size-small)'
                        }}
                      >
                        <div>
                          <div style={{
                            fontWeight: 'var(--sap-font-weight-medium)',
                            color: 'var(--sap-text-color)'
                          }}>
                            {vehicle.registration_number}
                          </div>
                          <div style={{
                            color: 'var(--sap-text-color-secondary)'
                          }}>
                            {vehicle.make_model}
                          </div>
                        </div>
                        
                        <div style={{
                          padding: '2px 6px',
                          borderRadius: '10px',
                          fontSize: '10px',
                          fontWeight: 'var(--sap-font-weight-medium)',
                          backgroundColor: vehicle.current_assignment 
                            ? 'var(--sap-status-success-background)' 
                            : 'var(--sap-status-neutral-background)',
                          color: vehicle.current_assignment 
                            ? 'var(--sap-status-success)' 
                            : 'var(--sap-status-neutral)'
                        }}>
                          {vehicle.current_assignment || 'Available'}
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
          );
        })}
      </div>

      <style>{`
        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `}</style>
    </div>
  );
};

export default PoolOptimizer;