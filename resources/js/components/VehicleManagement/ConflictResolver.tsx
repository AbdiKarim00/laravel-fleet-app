import React, { useState, useEffect } from 'react';
import { AlertTriangle, Clock, Car, User, CheckCircle, X, RefreshCw, Lightbulb } from 'lucide-react';
import { format } from 'date-fns';

interface BookingConflict {
  id: string;
  primaryBooking: {
    id: string;
    booking_number: string;
    user: { name: string; };
    vehicle: { registration_number: string; };
    start_datetime: string;
    end_datetime: string;
    priority_level: string;
  };
  conflictingBooking: {
    id: string;
    booking_number: string;
    user: { name: string; };
    vehicle: { registration_number: string; };
    start_datetime: string;
    end_datetime: string;
    priority_level: string;
  };
  conflictType: 'time_overlap' | 'vehicle_unavailable' | 'driver_unavailable';
  status: 'detected' | 'resolving' | 'resolved' | 'ignored';
  detectedAt: string;
}

interface ResolutionSuggestion {
  id: string;
  type: 'alternative_vehicle' | 'time_adjustment' | 'priority_override' | 'manual_intervention';
  title: string;
  description: string;
  impact: 'low' | 'medium' | 'high';
  feasibility: 'easy' | 'moderate' | 'difficult';
  data?: any;
}

interface ConflictResolverProps {
  conflicts: BookingConflict[];
  onResolve: (conflictId: string, resolution: any) => void;
  onGetSuggestions: (conflictId: string) => Promise<ResolutionSuggestion[]>;
  onIgnore: (conflictId: string) => void;
  isLoading?: boolean;
}

const ConflictResolver: React.FC<ConflictResolverProps> = ({
  conflicts,
  onResolve,
  onGetSuggestions,
  onIgnore,
  isLoading = false
}) => {
  const [selectedConflict, setSelectedConflict] = useState<string | null>(null);
  const [suggestions, setSuggestions] = useState<Record<string, ResolutionSuggestion[]>>({});
  const [loadingSuggestions, setLoadingSuggestions] = useState<Record<string, boolean>>({});
  const [resolvingConflicts, setResolvingConflicts] = useState<Record<string, boolean>>({});

  const getConflictTypeIcon = (type: string) => {
    switch (type) {
      case 'time_overlap':
        return <Clock size={16} color="var(--sap-status-warning)" />;
      case 'vehicle_unavailable':
        return <Car size={16} color="var(--sap-status-error)" />;
      case 'driver_unavailable':
        return <User size={16} color="var(--sap-status-information)" />;
      default:
        return <AlertTriangle size={16} color="var(--sap-status-warning)" />;
    }
  };

  const getConflictTypeLabel = (type: string) => {
    switch (type) {
      case 'time_overlap':
        return 'Time Overlap';
      case 'vehicle_unavailable':
        return 'Vehicle Unavailable';
      case 'driver_unavailable':
        return 'Driver Unavailable';
      default:
        return 'Unknown Conflict';
    }
  };

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case 'urgent':
        return 'var(--sap-status-error)';
      case 'high':
        return 'var(--sap-status-warning)';
      case 'medium':
        return 'var(--sap-status-information)';
      case 'low':
        return 'var(--sap-status-neutral)';
      default:
        return 'var(--sap-status-neutral)';
    }
  };

  const getImpactColor = (impact: string) => {
    switch (impact) {
      case 'high':
        return 'var(--sap-status-error)';
      case 'medium':
        return 'var(--sap-status-warning)';
      case 'low':
        return 'var(--sap-status-success)';
      default:
        return 'var(--sap-status-neutral)';
    }
  };

  const getFeasibilityColor = (feasibility: string) => {
    switch (feasibility) {
      case 'easy':
        return 'var(--sap-status-success)';
      case 'moderate':
        return 'var(--sap-status-warning)';
      case 'difficult':
        return 'var(--sap-status-error)';
      default:
        return 'var(--sap-status-neutral)';
    }
  };

  const handleGetSuggestions = async (conflictId: string) => {
    if (suggestions[conflictId]) return; // Already loaded

    setLoadingSuggestions(prev => ({ ...prev, [conflictId]: true }));
    try {
      const conflictSuggestions = await onGetSuggestions(conflictId);
      setSuggestions(prev => ({ ...prev, [conflictId]: conflictSuggestions }));
    } catch (error) {
      console.error('Failed to load suggestions:', error);
    } finally {
      setLoadingSuggestions(prev => ({ ...prev, [conflictId]: false }));
    }
  };

  const handleResolve = async (conflictId: string, suggestion: ResolutionSuggestion) => {
    setResolvingConflicts(prev => ({ ...prev, [conflictId]: true }));
    try {
      await onResolve(conflictId, {
        type: suggestion.type,
        data: suggestion.data
      });
      // Remove resolved conflict from local state
      setSelectedConflict(null);
    } catch (error) {
      console.error('Failed to resolve conflict:', error);
    } finally {
      setResolvingConflicts(prev => ({ ...prev, [conflictId]: false }));
    }
  };

  const handleIgnore = async (conflictId: string) => {
    try {
      await onIgnore(conflictId);
      setSelectedConflict(null);
    } catch (error) {
      console.error('Failed to ignore conflict:', error);
    }
  };

  const activeConflicts = conflicts.filter(c => c.status === 'detected');
  const resolvingConflictsCount = conflicts.filter(c => c.status === 'resolving').length;

  if (activeConflicts.length === 0 && resolvingConflictsCount === 0) {
    return (
      <div style={{
        backgroundColor: 'var(--sap-background-color)',
        border: '1px solid var(--sap-border-color)',
        borderRadius: 'var(--sap-border-radius)',
        padding: 'var(--sap-space-lg)',
        textAlign: 'center'
      }}>
        <CheckCircle size={48} color="var(--sap-status-success)" style={{ marginBottom: '16px' }} />
        <h3 style={{
          margin: '0 0 8px',
          fontSize: 'var(--sap-font-size-large)',
          fontWeight: 'var(--sap-font-weight-semibold)',
          color: 'var(--sap-text-color)'
        }}>
          No Active Conflicts
        </h3>
        <p style={{
          margin: 0,
          fontSize: 'var(--sap-font-size-medium)',
          color: 'var(--sap-text-color-secondary)'
        }}>
          All booking conflicts have been resolved or are being processed.
        </p>
      </div>
    );
  }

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
            <AlertTriangle size={20} color="var(--sap-status-warning)" />
            <h3 style={{
              margin: 0,
              fontSize: 'var(--sap-font-size-large)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              Booking Conflicts ({activeConflicts.length})
            </h3>
          </div>

          {resolvingConflictsCount > 0 && (
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-status-information)'
            }}>
              <RefreshCw size={14} style={{ animation: 'spin 1s linear infinite' }} />
              {resolvingConflictsCount} resolving...
            </div>
          )}
        </div>
      </div>

      {/* Conflicts List */}
      <div style={{ padding: 'var(--sap-space-md)' }}>
        {activeConflicts.map(conflict => (
          <div
            key={conflict.id}
            style={{
              backgroundColor: 'var(--sap-background-color)',
              border: `1px solid ${selectedConflict === conflict.id ? 'var(--sap-status-information)' : 'var(--sap-border-color)'}`,
              borderRadius: 'var(--sap-border-radius)',
              marginBottom: 'var(--sap-space-md)',
              overflow: 'hidden'
            }}
          >
            {/* Conflict Header */}
            <div
              style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: selectedConflict === conflict.id 
                  ? 'var(--sap-status-information-background)' 
                  : 'var(--sap-background-color-secondary)',
                cursor: 'pointer',
                borderBottom: selectedConflict === conflict.id ? '1px solid var(--sap-border-color)' : 'none'
              }}
              onClick={() => {
                const newSelected = selectedConflict === conflict.id ? null : conflict.id;
                setSelectedConflict(newSelected);
                if (newSelected) {
                  handleGetSuggestions(newSelected);
                }
              }}
            >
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
                  {getConflictTypeIcon(conflict.conflictType)}
                  <div>
                    <h4 style={{
                      margin: 0,
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-semibold)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {getConflictTypeLabel(conflict.conflictType)}
                    </h4>
                    <p style={{
                      margin: 0,
                      fontSize: 'var(--sap-font-size-small)',
                      color: 'var(--sap-text-color-secondary)'
                    }}>
                      Detected {format(new Date(conflict.detectedAt), 'MMM dd, HH:mm')}
                    </p>
                  </div>
                </div>

                <div style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  {selectedConflict === conflict.id ? '▼' : '▶'}
                </div>
              </div>

              {/* Conflict Summary */}
              <div style={{
                marginTop: 'var(--sap-space-sm)',
                display: 'grid',
                gridTemplateColumns: '1fr 1fr',
                gap: 'var(--sap-space-md)'
              }}>
                {/* Primary Booking */}
                <div style={{
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: 'var(--sap-background-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-border-color)'
                }}>
                  <div style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {conflict.primaryBooking.booking_number}
                    </span>
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      color: getPriorityColor(conflict.primaryBooking.priority_level),
                      fontWeight: 'var(--sap-font-weight-medium)',
                      textTransform: 'uppercase'
                    }}>
                      {conflict.primaryBooking.priority_level}
                    </span>
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)',
                    lineHeight: 1.4
                  }}>
                    <div>{conflict.primaryBooking.user.name}</div>
                    <div>{conflict.primaryBooking.vehicle.registration_number}</div>
                    <div>{format(new Date(conflict.primaryBooking.start_datetime), 'MMM dd, HH:mm')} - {format(new Date(conflict.primaryBooking.end_datetime), 'HH:mm')}</div>
                  </div>
                </div>

                {/* Conflicting Booking */}
                <div style={{
                  padding: 'var(--sap-space-sm)',
                  backgroundColor: 'var(--sap-background-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-status-error)'
                }}>
                  <div style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {conflict.conflictingBooking.booking_number}
                    </span>
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      color: getPriorityColor(conflict.conflictingBooking.priority_level),
                      fontWeight: 'var(--sap-font-weight-medium)',
                      textTransform: 'uppercase'
                    }}>
                      {conflict.conflictingBooking.priority_level}
                    </span>
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)',
                    lineHeight: 1.4
                  }}>
                    <div>{conflict.conflictingBooking.user.name}</div>
                    <div>{conflict.conflictingBooking.vehicle.registration_number}</div>
                    <div>{format(new Date(conflict.conflictingBooking.start_datetime), 'MMM dd, HH:mm')} - {format(new Date(conflict.conflictingBooking.end_datetime), 'HH:mm')}</div>
                  </div>
                </div>
              </div>
            </div>

            {/* Resolution Suggestions */}
            {selectedConflict === conflict.id && (
              <div style={{ padding: 'var(--sap-space-md)' }}>
                <div style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-xs)',
                  marginBottom: 'var(--sap-space-md)'
                }}>
                  <Lightbulb size={16} color="var(--sap-status-information)" />
                  <h5 style={{
                    margin: 0,
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-semibold)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Resolution Suggestions
                  </h5>
                </div>

                {loadingSuggestions[conflict.id] ? (
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    padding: 'var(--sap-space-lg)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    <RefreshCw size={16} style={{ animation: 'spin 1s linear infinite', marginRight: '8px' }} />
                    Loading suggestions...
                  </div>
                ) : suggestions[conflict.id] ? (
                  <div style={{
                    display: 'flex',
                    flexDirection: 'column',
                    gap: 'var(--sap-space-sm)'
                  }}>
                    {suggestions[conflict.id].map(suggestion => (
                      <div
                        key={suggestion.id}
                        style={{
                          padding: 'var(--sap-space-md)',
                          backgroundColor: 'var(--sap-background-color-secondary)',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)'
                        }}
                      >
                        <div style={{
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'flex-start',
                          marginBottom: 'var(--sap-space-sm)'
                        }}>
                          <div style={{ flex: 1 }}>
                            <h6 style={{
                              margin: '0 0 4px',
                              fontSize: 'var(--sap-font-size-medium)',
                              fontWeight: 'var(--sap-font-weight-semibold)',
                              color: 'var(--sap-text-color)'
                            }}>
                              {suggestion.title}
                            </h6>
                            <p style={{
                              margin: 0,
                              fontSize: 'var(--sap-font-size-small)',
                              color: 'var(--sap-text-color-secondary)',
                              lineHeight: 1.4
                            }}>
                              {suggestion.description}
                            </p>
                          </div>

                          <div style={{
                            display: 'flex',
                            gap: 'var(--sap-space-xs)',
                            marginLeft: 'var(--sap-space-sm)'
                          }}>
                            <span style={{
                              padding: '2px 6px',
                              borderRadius: '10px',
                              fontSize: '10px',
                              fontWeight: 'var(--sap-font-weight-medium)',
                              backgroundColor: getImpactColor(suggestion.impact),
                              color: 'white'
                            }}>
                              {suggestion.impact} impact
                            </span>
                            <span style={{
                              padding: '2px 6px',
                              borderRadius: '10px',
                              fontSize: '10px',
                              fontWeight: 'var(--sap-font-weight-medium)',
                              backgroundColor: getFeasibilityColor(suggestion.feasibility),
                              color: 'white'
                            }}>
                              {suggestion.feasibility}
                            </span>
                          </div>
                        </div>

                        <div style={{
                          display: 'flex',
                          gap: 'var(--sap-space-xs)',
                          justifyContent: 'flex-end'
                        }}>
                          <button
                            onClick={() => handleResolve(conflict.id, suggestion)}
                            disabled={resolvingConflicts[conflict.id]}
                            style={{
                              display: 'flex',
                              alignItems: 'center',
                              gap: 'var(--sap-space-xs)',
                              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                              backgroundColor: 'var(--sap-status-success)',
                              color: 'white',
                              border: 'none',
                              borderRadius: 'var(--sap-border-radius)',
                              fontSize: 'var(--sap-font-size-small)',
                              cursor: resolvingConflicts[conflict.id] ? 'not-allowed' : 'pointer',
                              opacity: resolvingConflicts[conflict.id] ? 0.6 : 1
                            }}
                          >
                            {resolvingConflicts[conflict.id] ? (
                              <RefreshCw size={12} style={{ animation: 'spin 1s linear infinite' }} />
                            ) : (
                              <CheckCircle size={12} />
                            )}
                            Apply Solution
                          </button>
                        </div>
                      </div>
                    ))}

                    {/* Manual Actions */}
                    <div style={{
                      display: 'flex',
                      gap: 'var(--sap-space-sm)',
                      justifyContent: 'flex-end',
                      paddingTop: 'var(--sap-space-sm)',
                      borderTop: '1px solid var(--sap-border-color)'
                    }}>
                      <button
                        onClick={() => handleIgnore(conflict.id)}
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-xs)',
                          padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                          backgroundColor: 'transparent',
                          color: 'var(--sap-text-color-secondary)',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          fontSize: 'var(--sap-font-size-small)',
                          cursor: 'pointer'
                        }}
                      >
                        <X size={12} />
                        Ignore Conflict
                      </button>
                    </div>
                  </div>
                ) : (
                  <div style={{
                    textAlign: 'center',
                    padding: 'var(--sap-space-lg)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    No suggestions available for this conflict.
                  </div>
                )}
              </div>
            )}
          </div>
        ))}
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

export default ConflictResolver;