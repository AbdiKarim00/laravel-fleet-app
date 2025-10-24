import React, { useState } from 'react';
import { ArrowRight, Car, BarChart3, CheckCircle, AlertTriangle, RefreshCw } from 'lucide-react';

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

interface ReallocationPlan {
  fromPoolId: number;
  toPoolId: number;
  vehicleIds: number[];
  expectedImpact: {
    fromPoolUtilization: number;
    toPoolUtilization: number;
    overallEfficiency: number;
  };
}

interface VehicleReallocationProps {
  pools: Pool[];
  onReallocate: (plan: ReallocationPlan) => Promise<void>;
  onAnalyzeImpact: (plan: Partial<ReallocationPlan>) => Promise<any>;
  isLoading?: boolean;
}

const VehicleReallocation: React.FC<VehicleReallocationProps> = ({
  pools,
  onReallocate,
  onAnalyzeImpact,
  isLoading = false
}) => {
  const [selectedFromPool, setSelectedFromPool] = useState<number | null>(null);
  const [selectedToPool, setSelectedToPool] = useState<number | null>(null);
  const [selectedVehicles, setSelectedVehicles] = useState<number[]>([]);
  const [impactAnalysis, setImpactAnalysis] = useState<any>(null);
  const [analyzingImpact, setAnalyzingImpact] = useState(false);
  const [executingReallocation, setExecutingReallocation] = useState(false);

  const getUtilizationColor = (utilization: number) => {
    if (utilization >= 80) return 'var(--sap-status-success)';
    if (utilization >= 60) return 'var(--sap-status-warning)';
    return 'var(--sap-status-error)';
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'available':
        return 'var(--sap-status-success)';
      case 'in_use':
        return 'var(--sap-status-information)';
      case 'maintenance':
        return 'var(--sap-status-warning)';
      case 'out_of_service':
        return 'var(--sap-status-error)';
      default:
        return 'var(--sap-status-neutral)';
    }
  };

  const getAvailableVehicles = (poolId: number) => {
    const pool = pools.find(p => p.id === poolId);
    return pool?.vehicles.filter(v => v.status === 'available') || [];
  };

  const handleVehicleToggle = (vehicleId: number) => {
    setSelectedVehicles(prev => 
      prev.includes(vehicleId) 
        ? prev.filter(id => id !== vehicleId)
        : [...prev, vehicleId]
    );
    // Clear impact analysis when selection changes
    setImpactAnalysis(null);
  };

  const handleAnalyzeImpact = async () => {
    if (!selectedFromPool || !selectedToPool || selectedVehicles.length === 0) return;

    setAnalyzingImpact(true);
    try {
      const analysis = await onAnalyzeImpact({
        fromPoolId: selectedFromPool,
        toPoolId: selectedToPool,
        vehicleIds: selectedVehicles
      });
      setImpactAnalysis(analysis);
    } catch (error) {
      console.error('Failed to analyze impact:', error);
    } finally {
      setAnalyzingImpact(false);
    }
  };

  const handleExecuteReallocation = async () => {
    if (!selectedFromPool || !selectedToPool || selectedVehicles.length === 0 || !impactAnalysis) return;

    setExecutingReallocation(true);
    try {
      await onReallocate({
        fromPoolId: selectedFromPool,
        toPoolId: selectedToPool,
        vehicleIds: selectedVehicles,
        expectedImpact: impactAnalysis
      });
      
      // Reset form after successful reallocation
      setSelectedFromPool(null);
      setSelectedToPool(null);
      setSelectedVehicles([]);
      setImpactAnalysis(null);
    } catch (error) {
      console.error('Failed to execute reallocation:', error);
    } finally {
      setExecutingReallocation(false);
    }
  };

  const canAnalyze = selectedFromPool && selectedToPool && selectedVehicles.length > 0 && !analyzingImpact;
  const canExecute = impactAnalysis && !executingReallocation;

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
          alignItems: 'center',
          gap: 'var(--sap-space-sm)'
        }}>
          <Car size={20} color="var(--sap-icon-color)" />
          <h3 style={{
            margin: 0,
            fontSize: 'var(--sap-font-size-large)',
            fontWeight: 'var(--sap-font-weight-semibold)',
            color: 'var(--sap-text-color)'
          }}>
            Vehicle Reallocation
          </h3>
        </div>
        <p style={{
          margin: '4px 0 0',
          fontSize: 'var(--sap-font-size-small)',
          color: 'var(--sap-text-color-secondary)'
        }}>
          Move vehicles between pools to optimize utilization
        </p>
      </div>

      <div style={{ padding: 'var(--sap-space-md)' }}>
        {/* Pool Selection */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: '1fr auto 1fr',
          gap: 'var(--sap-space-md)',
          alignItems: 'center',
          marginBottom: 'var(--sap-space-lg)'
        }}>
          {/* From Pool */}
          <div>
            <h4 style={{
              margin: '0 0 var(--sap-space-sm)',
              fontSize: 'var(--sap-font-size-medium)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              From Pool
            </h4>
            <div style={{
              display: 'flex',
              flexDirection: 'column',
              gap: 'var(--sap-space-xs)'
            }}>
              {pools.map(pool => (
                <div
                  key={pool.id}
                  onClick={() => {
                    setSelectedFromPool(pool.id);
                    setSelectedVehicles([]);
                    setImpactAnalysis(null);
                  }}
                  style={{
                    padding: 'var(--sap-space-sm)',
                    backgroundColor: selectedFromPool === pool.id 
                      ? 'var(--sap-status-information-background)' 
                      : 'var(--sap-background-color-secondary)',
                    border: `1px solid ${selectedFromPool === pool.id 
                      ? 'var(--sap-status-information)' 
                      : 'var(--sap-border-color)'}`,
                    borderRadius: 'var(--sap-border-radius)',
                    cursor: 'pointer',
                    transition: 'all 0.2s ease'
                  }}
                >
                  <div style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    <span style={{
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {pool.name}
                    </span>
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      color: getUtilizationColor(pool.current_utilization),
                      fontWeight: 'var(--sap-font-weight-medium)'
                    }}>
                      {Math.round(pool.current_utilization)}%
                    </span>
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    {pool.vehicles.length} vehicles, {getAvailableVehicles(pool.id).length} available
                  </div>
                </div>
              ))}
            </div>
          </div>

          {/* Arrow */}
          <div style={{
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: 'var(--sap-space-md)'
          }}>
            <ArrowRight size={24} color="var(--sap-icon-color)" />
          </div>

          {/* To Pool */}
          <div>
            <h4 style={{
              margin: '0 0 var(--sap-space-sm)',
              fontSize: 'var(--sap-font-size-medium)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              To Pool
            </h4>
            <div style={{
              display: 'flex',
              flexDirection: 'column',
              gap: 'var(--sap-space-xs)'
            }}>
              {pools.filter(p => p.id !== selectedFromPool).map(pool => (
                <div
                  key={pool.id}
                  onClick={() => {
                    setSelectedToPool(pool.id);
                    setImpactAnalysis(null);
                  }}
                  style={{
                    padding: 'var(--sap-space-sm)',
                    backgroundColor: selectedToPool === pool.id 
                      ? 'var(--sap-status-success-background)' 
                      : 'var(--sap-background-color-secondary)',
                    border: `1px solid ${selectedToPool === pool.id 
                      ? 'var(--sap-status-success)' 
                      : 'var(--sap-border-color)'}`,
                    borderRadius: 'var(--sap-border-radius)',
                    cursor: 'pointer',
                    transition: 'all 0.2s ease'
                  }}
                >
                  <div style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    <span style={{
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {pool.name}
                    </span>
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      color: getUtilizationColor(pool.current_utilization),
                      fontWeight: 'var(--sap-font-weight-medium)'
                    }}>
                      {Math.round(pool.current_utilization)}%
                    </span>
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    {pool.vehicles.length} vehicles
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* Vehicle Selection */}
        {selectedFromPool && (
          <div style={{
            marginBottom: 'var(--sap-space-lg)',
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-color-secondary)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-color)'
          }}>
            <h4 style={{
              margin: '0 0 var(--sap-space-sm)',
              fontSize: 'var(--sap-font-size-medium)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              Select Vehicles to Move
            </h4>
            
            <div style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fill, minmax(250px, 1fr))',
              gap: 'var(--sap-space-sm)'
            }}>
              {getAvailableVehicles(selectedFromPool).map(vehicle => (
                <div
                  key={vehicle.id}
                  onClick={() => handleVehicleToggle(vehicle.id)}
                  style={{
                    padding: 'var(--sap-space-sm)',
                    backgroundColor: selectedVehicles.includes(vehicle.id)
                      ? 'var(--sap-status-information-background)'
                      : 'var(--sap-background-color)',
                    border: `1px solid ${selectedVehicles.includes(vehicle.id)
                      ? 'var(--sap-status-information)'
                      : 'var(--sap-border-color)'}`,
                    borderRadius: 'var(--sap-border-radius)',
                    cursor: 'pointer',
                    transition: 'all 0.2s ease'
                  }}
                >
                  <div style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    <span style={{
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {vehicle.registration_number}
                    </span>
                    {selectedVehicles.includes(vehicle.id) && (
                      <CheckCircle size={16} color="var(--sap-status-information)" />
                    )}
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    {vehicle.make_model}
                  </div>
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)'
                  }}>
                    <div style={{
                      width: '8px',
                      height: '8px',
                      borderRadius: '50%',
                      backgroundColor: getStatusColor(vehicle.status)
                    }} />
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      color: 'var(--sap-text-color-secondary)',
                      textTransform: 'capitalize'
                    }}>
                      {vehicle.status.replace('_', ' ')}
                    </span>
                  </div>
                </div>
              ))}
            </div>

            {getAvailableVehicles(selectedFromPool).length === 0 && (
              <div style={{
                textAlign: 'center',
                padding: 'var(--sap-space-lg)',
                color: 'var(--sap-text-color-secondary)'
              }}>
                No available vehicles in this pool for reallocation.
              </div>
            )}
          </div>
        )}

        {/* Impact Analysis */}
        {impactAnalysis && (
          <div style={{
            marginBottom: 'var(--sap-space-lg)',
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-status-information-background)',
            border: '1px solid var(--sap-status-information)',
            borderRadius: 'var(--sap-border-radius)'
          }}>
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              marginBottom: 'var(--sap-space-sm)'
            }}>
              <BarChart3 size={16} color="var(--sap-status-information)" />
              <h4 style={{
                margin: 0,
                fontSize: 'var(--sap-font-size-medium)',
                fontWeight: 'var(--sap-font-weight-semibold)',
                color: 'var(--sap-text-color)'
              }}>
                Impact Analysis
              </h4>
            </div>

            <div style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(3, 1fr)',
              gap: 'var(--sap-space-md)'
            }}>
              <div style={{ textAlign: 'center' }}>
                <div style={{
                  fontSize: 'var(--sap-font-size-large)',
                  fontWeight: 'var(--sap-font-weight-bold)',
                  color: getUtilizationColor(impactAnalysis.fromPoolUtilization)
                }}>
                  {Math.round(impactAnalysis.fromPoolUtilization)}%
                </div>
                <div style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  From Pool New Utilization
                </div>
              </div>

              <div style={{ textAlign: 'center' }}>
                <div style={{
                  fontSize: 'var(--sap-font-size-large)',
                  fontWeight: 'var(--sap-font-weight-bold)',
                  color: getUtilizationColor(impactAnalysis.toPoolUtilization)
                }}>
                  {Math.round(impactAnalysis.toPoolUtilization)}%
                </div>
                <div style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  To Pool New Utilization
                </div>
              </div>

              <div style={{ textAlign: 'center' }}>
                <div style={{
                  fontSize: 'var(--sap-font-size-large)',
                  fontWeight: 'var(--sap-font-weight-bold)',
                  color: impactAnalysis.overallEfficiency > 0 
                    ? 'var(--sap-status-success)' 
                    : 'var(--sap-status-error)'
                }}>
                  {impactAnalysis.overallEfficiency > 0 ? '+' : ''}{Math.round(impactAnalysis.overallEfficiency)}%
                </div>
                <div style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  Overall Efficiency Change
                </div>
              </div>
            </div>

            {impactAnalysis.overallEfficiency < 0 && (
              <div style={{
                marginTop: 'var(--sap-space-sm)',
                padding: 'var(--sap-space-sm)',
                backgroundColor: 'var(--sap-status-warning-background)',
                border: '1px solid var(--sap-status-warning)',
                borderRadius: 'var(--sap-border-radius)',
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)'
              }}>
                <AlertTriangle size={16} color="var(--sap-status-warning)" />
                <span style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color)'
                }}>
                  This reallocation may reduce overall efficiency. Consider alternative arrangements.
                </span>
              </div>
            )}
          </div>
        )}

        {/* Actions */}
        <div style={{
          display: 'flex',
          gap: 'var(--sap-space-sm)',
          justifyContent: 'flex-end'
        }}>
          <button
            onClick={handleAnalyzeImpact}
            disabled={!canAnalyze}
            style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              padding: 'var(--sap-space-sm) var(--sap-space-md)',
              backgroundColor: 'transparent',
              color: canAnalyze ? 'var(--sap-text-color)' : 'var(--sap-text-color-secondary)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              fontSize: 'var(--sap-font-size-medium)',
              cursor: canAnalyze ? 'pointer' : 'not-allowed',
              opacity: canAnalyze ? 1 : 0.6
            }}
          >
            {analyzingImpact ? (
              <RefreshCw size={16} style={{ animation: 'spin 1s linear infinite' }} />
            ) : (
              <BarChart3 size={16} />
            )}
            Analyze Impact
          </button>

          <button
            onClick={handleExecuteReallocation}
            disabled={!canExecute}
            style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              padding: 'var(--sap-space-sm) var(--sap-space-md)',
              backgroundColor: canExecute ? 'var(--sap-button-primary-background)' : 'var(--sap-background-color-secondary)',
              color: canExecute ? 'var(--sap-button-primary-text)' : 'var(--sap-text-color-secondary)',
              border: 'none',
              borderRadius: 'var(--sap-border-radius)',
              fontSize: 'var(--sap-font-size-medium)',
              cursor: canExecute ? 'pointer' : 'not-allowed',
              opacity: canExecute ? 1 : 0.6
            }}
          >
            {executingReallocation ? (
              <RefreshCw size={16} style={{ animation: 'spin 1s linear infinite' }} />
            ) : (
              <CheckCircle size={16} />
            )}
            Execute Reallocation
          </button>
        </div>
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

export default VehicleReallocation;