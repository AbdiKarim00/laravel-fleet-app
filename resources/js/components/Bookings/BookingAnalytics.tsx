import React, { useState, useEffect } from 'react';
import { BarChart3, PieChart, TrendingUp, Calendar, Clock, Users, Car, Filter, Download } from 'lucide-react';

interface BookingAnalyticsData {
  totalBookings: number;
  bookingsByStatus: Record<string, number>;
  bookingsByPriority: Record<string, number>;
  bookingsByPurpose: Record<string, number>;
  bookingsByPool: Record<string, number>;
  utilizationRate: number;
  averageBookingDuration: number;
  peakHours: Record<string, number>;
  monthlyTrends: Array<{
    month: string;
    bookings: number;
    completed: number;
    cancelled: number;
  }>;
  topUsers: Array<{
    name: string;
    bookings: number;
    completionRate: number;
  }>;
  vehicleUtilization: Array<{
    vehicle: string;
    bookings: number;
    hoursUsed: number;
    utilizationRate: number;
  }>;
}

interface BookingAnalyticsProps {
  data: BookingAnalyticsData;
  dateRange: {
    from: string;
    to: string;
  };
  onDateRangeChange?: (from: string, to: string) => void;
  onExport?: (format: 'pdf' | 'excel') => void;
}

const BookingAnalytics: React.FC<BookingAnalyticsProps> = ({
  data,
  dateRange,
  onDateRangeChange,
  onExport
}) => {
  const [activeTab, setActiveTab] = useState<'overview' | 'trends' | 'utilization' | 'performance'>('overview');

  // Chart component for simple bar charts
  const SimpleBarChart = ({ data: chartData, title, color = 'var(--sap-status-information)' }: {
    data: Record<string, number>;
    title: string;
    color?: string;
  }) => {
    const maxValue = Math.max(...Object.values(chartData));
    
    return (
      <div style={{
        backgroundColor: 'var(--sap-background-color)',
        border: '1px solid var(--sap-border-color)',
        borderRadius: 'var(--sap-border-radius)',
        padding: 'var(--sap-space-md)'
      }}>
        <h4 style={{
          margin: '0 0 var(--sap-space-md)',
          fontSize: 'var(--sap-font-size-medium)',
          fontWeight: 'var(--sap-font-weight-semibold)',
          color: 'var(--sap-text-color)'
        }}>
          {title}
        </h4>
        
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
          {Object.entries(chartData).map(([key, value]) => (
            <div key={key} style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
              <div style={{
                minWidth: '80px',
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-text-color-secondary)',
                textTransform: 'capitalize'
              }}>
                {key.replace('_', ' ')}
              </div>
              <div style={{
                flex: 1,
                height: '20px',
                backgroundColor: 'var(--sap-background-color-secondary)',
                borderRadius: '10px',
                overflow: 'hidden',
                position: 'relative'
              }}>
                <div style={{
                  height: '100%',
                  width: `${(value / maxValue) * 100}%`,
                  backgroundColor: color,
                  borderRadius: '10px',
                  transition: 'width 0.3s ease'
                }} />
              </div>
              <div style={{
                minWidth: '40px',
                textAlign: 'right',
                fontSize: 'var(--sap-font-size-small)',
                fontWeight: 'var(--sap-font-weight-medium)',
                color: 'var(--sap-text-color)'
              }}>
                {value}
              </div>
            </div>
          ))}
        </div>
      </div>
    );
  };

  // Donut chart component
  const DonutChart = ({ value, max, label, color = 'var(--sap-status-information)' }: {
    value: number;
    max: number;
    label: string;
    color?: string;
  }) => {
    const percentage = max > 0 ? (value / max) * 100 : 0;
    const circumference = 2 * Math.PI * 40;
    const strokeDasharray = circumference;
    const strokeDashoffset = circumference - (percentage / 100) * circumference;

    return (
      <div style={{
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        gap: 'var(--sap-space-sm)'
      }}>
        <div style={{ position: 'relative', width: '100px', height: '100px' }}>
          <svg width="100" height="100" style={{ transform: 'rotate(-90deg)' }}>
            <circle
              cx="50"
              cy="50"
              r="40"
              stroke="var(--sap-background-color-secondary)"
              strokeWidth="8"
              fill="transparent"
            />
            <circle
              cx="50"
              cy="50"
              r="40"
              stroke={color}
              strokeWidth="8"
              fill="transparent"
              strokeDasharray={strokeDasharray}
              strokeDashoffset={strokeDashoffset}
              strokeLinecap="round"
              style={{ transition: 'stroke-dashoffset 0.5s ease' }}
            />
          </svg>
          <div style={{
            position: 'absolute',
            top: '50%',
            left: '50%',
            transform: 'translate(-50%, -50%)',
            textAlign: 'center'
          }}>
            <div style={{
              fontSize: 'var(--sap-font-size-large)',
              fontWeight: 'var(--sap-font-weight-bold)',
              color: 'var(--sap-text-color)'
            }}>
              {Math.round(percentage)}%
            </div>
          </div>
        </div>
        <div style={{
          textAlign: 'center',
          fontSize: 'var(--sap-font-size-small)',
          color: 'var(--sap-text-color-secondary)'
        }}>
          {label}
        </div>
      </div>
    );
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
          alignItems: 'center',
          marginBottom: 'var(--sap-space-sm)'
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
              Booking Analytics
            </h3>
          </div>

          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)'
          }}>
            {onExport && (
              <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
                <button
                  onClick={() => onExport('excel')}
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
                  <Download size={14} />
                  Excel
                </button>
                <button
                  onClick={() => onExport('pdf')}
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
                  <Download size={14} />
                  PDF
                </button>
              </div>
            )}
          </div>
        </div>

        {/* Date Range Filter */}
        {onDateRangeChange && (
          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)'
          }}>
            <Filter size={16} color="var(--sap-icon-color)" />
            <input
              type="date"
              value={dateRange.from}
              onChange={(e) => onDateRangeChange(e.target.value, dateRange.to)}
              style={{
                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-small)',
                backgroundColor: 'var(--sap-background-color)'
              }}
            />
            <span style={{ color: 'var(--sap-text-color-secondary)' }}>to</span>
            <input
              type="date"
              value={dateRange.to}
              onChange={(e) => onDateRangeChange(dateRange.from, e.target.value)}
              style={{
                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-small)',
                backgroundColor: 'var(--sap-background-color)'
              }}
            />
          </div>
        )}

        {/* Tabs */}
        <div style={{
          display: 'flex',
          gap: 'var(--sap-space-xs)',
          marginTop: 'var(--sap-space-sm)'
        }}>
          {[
            { key: 'overview', label: 'Overview', icon: <BarChart3 size={16} /> },
            { key: 'trends', label: 'Trends', icon: <TrendingUp size={16} /> },
            { key: 'utilization', label: 'Utilization', icon: <Car size={16} /> },
            { key: 'performance', label: 'Performance', icon: <Users size={16} /> }
          ].map(tab => (
            <button
              key={tab.key}
              onClick={() => setActiveTab(tab.key as any)}
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                backgroundColor: activeTab === tab.key 
                  ? 'var(--sap-button-primary-background)' 
                  : 'transparent',
                color: activeTab === tab.key 
                  ? 'var(--sap-button-primary-text)' 
                  : 'var(--sap-text-color)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-small)',
                cursor: 'pointer',
                transition: 'all 0.2s ease'
              }}
            >
              {tab.icon}
              {tab.label}
            </button>
          ))}
        </div>
      </div>

      {/* Content */}
      <div style={{ padding: 'var(--sap-space-md)' }}>
        {activeTab === 'overview' && (
          <div>
            {/* Key Metrics */}
            <div style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
              gap: 'var(--sap-space-md)',
              marginBottom: 'var(--sap-space-lg)'
            }}>
              <div style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-background-color-secondary)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-border-color)',
                textAlign: 'center'
              }}>
                <div style={{
                  fontSize: 'var(--sap-font-size-xxl)',
                  fontWeight: 'var(--sap-font-weight-bold)',
                  color: 'var(--sap-text-color)',
                  marginBottom: 'var(--sap-space-xs)'
                }}>
                  {data.totalBookings}
                </div>
                <div style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  Total Bookings
                </div>
              </div>

              <div style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-background-color-secondary)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-border-color)',
                textAlign: 'center'
              }}>
                <div style={{
                  fontSize: 'var(--sap-font-size-xxl)',
                  fontWeight: 'var(--sap-font-weight-bold)',
                  color: 'var(--sap-status-information)',
                  marginBottom: 'var(--sap-space-xs)'
                }}>
                  {Math.round(data.utilizationRate)}%
                </div>
                <div style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  Utilization Rate
                </div>
              </div>

              <div style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-background-color-secondary)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-border-color)',
                textAlign: 'center'
              }}>
                <div style={{
                  fontSize: 'var(--sap-font-size-xxl)',
                  fontWeight: 'var(--sap-font-weight-bold)',
                  color: 'var(--sap-status-success)',
                  marginBottom: 'var(--sap-space-xs)'
                }}>
                  {data.averageBookingDuration}h
                </div>
                <div style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  Avg Duration
                </div>
              </div>
            </div>

            {/* Charts Grid */}
            <div style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))',
              gap: 'var(--sap-space-md)'
            }}>
              <SimpleBarChart
                data={data.bookingsByStatus}
                title="Bookings by Status"
                color="var(--sap-status-information)"
              />
              
              <SimpleBarChart
                data={data.bookingsByPriority}
                title="Bookings by Priority"
                color="var(--sap-status-warning)"
              />
              
              <SimpleBarChart
                data={data.bookingsByPurpose}
                title="Bookings by Purpose"
                color="var(--sap-status-success)"
              />
              
              <SimpleBarChart
                data={data.bookingsByPool}
                title="Bookings by Pool"
                color="var(--sap-status-neutral)"
              />
            </div>
          </div>
        )}      
  {activeTab === 'trends' && (
          <div>
            <h4 style={{
              margin: '0 0 var(--sap-space-md)',
              fontSize: 'var(--sap-font-size-large)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              Monthly Booking Trends
            </h4>
            
            <div style={{
              backgroundColor: 'var(--sap-background-color)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              padding: 'var(--sap-space-md)'
            }}>
              <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))',
                gap: 'var(--sap-space-sm)'
              }}>
                {data.monthlyTrends.map((trend, index) => (
                  <div
                    key={index}
                    style={{
                      padding: 'var(--sap-space-sm)',
                      backgroundColor: 'var(--sap-background-color-secondary)',
                      borderRadius: 'var(--sap-border-radius)',
                      textAlign: 'center'
                    }}
                  >
                    <div style={{
                      fontSize: 'var(--sap-font-size-small)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)',
                      marginBottom: 'var(--sap-space-xs)'
                    }}>
                      {trend.month}
                    </div>
                    <div style={{
                      fontSize: 'var(--sap-font-size-large)',
                      fontWeight: 'var(--sap-font-weight-bold)',
                      color: 'var(--sap-status-information)',
                      marginBottom: '4px'
                    }}>
                      {trend.bookings}
                    </div>
                    <div style={{
                      fontSize: 'var(--sap-font-size-small)',
                      color: 'var(--sap-text-color-secondary)'
                    }}>
                      {trend.completed} completed
                    </div>
                    <div style={{
                      fontSize: 'var(--sap-font-size-small)',
                      color: 'var(--sap-status-error)'
                    }}>
                      {trend.cancelled} cancelled
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* Peak Hours */}
            <div style={{ marginTop: 'var(--sap-space-lg)' }}>
              <SimpleBarChart
                data={data.peakHours}
                title="Peak Booking Hours"
                color="var(--sap-status-warning)"
              />
            </div>
          </div>
        )}

        {activeTab === 'utilization' && (
          <div>
            <h4 style={{
              margin: '0 0 var(--sap-space-md)',
              fontSize: 'var(--sap-font-size-large)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              Vehicle Utilization
            </h4>

            <div style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
              gap: 'var(--sap-space-md)'
            }}>
              {data.vehicleUtilization.map((vehicle, index) => (
                <div
                  key={index}
                  style={{
                    backgroundColor: 'var(--sap-background-color)',
                    border: '1px solid var(--sap-border-color)',
                    borderRadius: 'var(--sap-border-radius)',
                    padding: 'var(--sap-space-md)'
                  }}
                >
                  <div style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    marginBottom: 'var(--sap-space-sm)'
                  }}>
                    <h5 style={{
                      margin: 0,
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-semibold)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {vehicle.vehicle}
                    </h5>
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      fontWeight: 'var(--sap-font-weight-bold)',
                      color: vehicle.utilizationRate > 70 
                        ? 'var(--sap-status-success)' 
                        : vehicle.utilizationRate > 40 
                        ? 'var(--sap-status-warning)' 
                        : 'var(--sap-status-error)'
                    }}>
                      {Math.round(vehicle.utilizationRate)}%
                    </span>
                  </div>

                  <div style={{
                    display: 'flex',
                    flexDirection: 'column',
                    gap: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                      <span>Bookings:</span>
                      <span>{vehicle.bookings}</span>
                    </div>
                    <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                      <span>Hours Used:</span>
                      <span>{vehicle.hoursUsed}h</span>
                    </div>
                  </div>

                  <div style={{
                    marginTop: 'var(--sap-space-sm)',
                    height: '8px',
                    backgroundColor: 'var(--sap-background-color-secondary)',
                    borderRadius: '4px',
                    overflow: 'hidden'
                  }}>
                    <div style={{
                      height: '100%',
                      width: `${vehicle.utilizationRate}%`,
                      backgroundColor: vehicle.utilizationRate > 70 
                        ? 'var(--sap-status-success)' 
                        : vehicle.utilizationRate > 40 
                        ? 'var(--sap-status-warning)' 
                        : 'var(--sap-status-error)',
                      borderRadius: '4px',
                      transition: 'width 0.3s ease'
                    }} />
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}

        {activeTab === 'performance' && (
          <div>
            <h4 style={{
              margin: '0 0 var(--sap-space-md)',
              fontSize: 'var(--sap-font-size-large)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              User Performance
            </h4>

            <div style={{
              backgroundColor: 'var(--sap-background-color)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              overflow: 'hidden'
            }}>
              <div style={{
                display: 'grid',
                gridTemplateColumns: '2fr 1fr 1fr',
                gap: 'var(--sap-space-sm)',
                padding: 'var(--sap-space-sm)',
                backgroundColor: 'var(--sap-background-color-secondary)',
                fontSize: 'var(--sap-font-size-small)',
                fontWeight: 'var(--sap-font-weight-medium)',
                color: 'var(--sap-text-color-secondary)'
              }}>
                <div>User</div>
                <div>Bookings</div>
                <div>Completion Rate</div>
              </div>

              {data.topUsers.map((user, index) => (
                <div
                  key={index}
                  style={{
                    display: 'grid',
                    gridTemplateColumns: '2fr 1fr 1fr',
                    gap: 'var(--sap-space-sm)',
                    padding: 'var(--sap-space-sm)',
                    borderBottom: index < data.topUsers.length - 1 ? '1px solid var(--sap-border-color)' : 'none',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color)'
                  }}
                >
                  <div style={{ fontWeight: 'var(--sap-font-weight-medium)' }}>
                    {user.name}
                  </div>
                  <div>{user.bookings}</div>
                  <div style={{
                    color: user.completionRate > 90 
                      ? 'var(--sap-status-success)' 
                      : user.completionRate > 70 
                      ? 'var(--sap-status-warning)' 
                      : 'var(--sap-status-error)'
                  }}>
                    {Math.round(user.completionRate)}%
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default BookingAnalytics;