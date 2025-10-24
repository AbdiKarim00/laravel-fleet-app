import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BookingAnalytics from '@/Components/Bookings/BookingAnalytics';
import { PageProps } from '@/types';
import { ArrowLeft, BarChart3, Download, RefreshCw } from 'lucide-react';

interface BookingAnalyticsPageProps extends PageProps {
  analyticsData: {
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
  };
  dateRange: {
    from: string;
    to: string;
  };
}

export default function BookingAnalyticsPage({
  auth,
  analyticsData,
  dateRange
}: BookingAnalyticsPageProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleDateRangeChange = (from: string, to: string) => {
    router.visit(`/fleet-management/bookings/analytics?from=${from}&to=${to}`, {
      preserveState: true,
      preserveScroll: true
    });
  };

  const handleExport = (format: 'pdf' | 'excel') => {
    const url = `/fleet-management/bookings/analytics/export?format=${format}&from=${dateRange.from}&to=${dateRange.to}`;
    window.open(url, '_blank');
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false)
    });
  };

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
              onClick={() => router.visit('/fleet-management/bookings')}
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
              Booking Analytics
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
            <span>Bookings</span>
            <span>›</span>
            <span>Analytics</span>
          </div>
        </div>
      }
    >
      <Head title="Booking Analytics" />

      <div style={{
        padding: 'var(--sap-space-lg)',
        maxWidth: '1400px',
        margin: '0 auto'
      }}>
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
          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)'
          }}>
            <BarChart3 size={20} color="var(--sap-icon-color)" />
            <span style={{
              fontSize: 'var(--sap-font-size-medium)',
              fontWeight: 'var(--sap-font-weight-medium)',
              color: 'var(--sap-text-color)'
            }}>
              Analytics Dashboard
            </span>
          </div>

          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)'
          }}>
            <button
              onClick={handleRefresh}
              disabled={isRefreshing}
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
                cursor: isRefreshing ? 'not-allowed' : 'pointer',
                opacity: isRefreshing ? 0.6 : 1
              }}
            >
              <RefreshCw size={16} style={{ 
                animation: isRefreshing ? 'spin 1s linear infinite' : 'none' 
              }} />
              {isRefreshing ? 'Refreshing...' : 'Refresh'}
            </button>

            <div style={{
              display: 'flex',
              gap: 'var(--sap-space-xs)'
            }}>
              <button
                onClick={() => handleExport('excel')}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-xs)',
                  padding: 'var(--sap-space-sm) var(--sap-space-md)',
                  backgroundColor: 'var(--sap-status-success)',
                  color: 'white',
                  border: 'none',
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-size-medium)',
                  cursor: 'pointer'
                }}
              >
                <Download size={16} />
                Excel
              </button>

              <button
                onClick={() => handleExport('pdf')}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-xs)',
                  padding: 'var(--sap-space-sm) var(--sap-space-md)',
                  backgroundColor: 'var(--sap-status-error)',
                  color: 'white',
                  border: 'none',
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-size-medium)',
                  cursor: 'pointer'
                }}
              >
                <Download size={16} />
                PDF
              </button>
            </div>
          </div>
        </div>

        {/* Key Performance Indicators */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
          gap: 'var(--sap-space-md)',
          marginBottom: 'var(--sap-space-lg)'
        }}>
          {/* Total Bookings */}
          <div style={{
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            padding: 'var(--sap-space-lg)',
            textAlign: 'center',
            boxShadow: 'var(--sap-shadow-level-1)'
          }}>
            <div style={{
              fontSize: 'var(--sap-font-size-xxl)',
              fontWeight: 'var(--sap-font-weight-bold)',
              color: 'var(--sap-status-information)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              {analyticsData.totalBookings.toLocaleString()}
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-medium)',
              color: 'var(--sap-text-color)',
              fontWeight: 'var(--sap-font-weight-medium)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              Total Bookings
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              {dateRange.from} to {dateRange.to}
            </div>
          </div>

          {/* Utilization Rate */}
          <div style={{
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            padding: 'var(--sap-space-lg)',
            textAlign: 'center',
            boxShadow: 'var(--sap-shadow-level-1)'
          }}>
            <div style={{
              fontSize: 'var(--sap-font-size-xxl)',
              fontWeight: 'var(--sap-font-weight-bold)',
              color: analyticsData.utilizationRate > 70 
                ? 'var(--sap-status-success)' 
                : analyticsData.utilizationRate > 40 
                ? 'var(--sap-status-warning)' 
                : 'var(--sap-status-error)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              {Math.round(analyticsData.utilizationRate)}%
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-medium)',
              color: 'var(--sap-text-color)',
              fontWeight: 'var(--sap-font-weight-medium)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              Fleet Utilization
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              {analyticsData.utilizationRate > 70 ? 'Excellent' : 
               analyticsData.utilizationRate > 40 ? 'Good' : 'Needs Improvement'}
            </div>
          </div>

          {/* Average Duration */}
          <div style={{
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            padding: 'var(--sap-space-lg)',
            textAlign: 'center',
            boxShadow: 'var(--sap-shadow-level-1)'
          }}>
            <div style={{
              fontSize: 'var(--sap-font-size-xxl)',
              fontWeight: 'var(--sap-font-weight-bold)',
              color: 'var(--sap-status-neutral)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              {analyticsData.averageBookingDuration}h
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-medium)',
              color: 'var(--sap-text-color)',
              fontWeight: 'var(--sap-font-weight-medium)',
              marginBottom: 'var(--sap-space-xs)'
            }}>
              Avg Duration
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              Per booking
            </div>
          </div>

          {/* Completion Rate */}
          <div style={{
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            padding: 'var(--sap-space-lg)',
            textAlign: 'center',
            boxShadow: 'var(--sap-shadow-level-1)'
          }}>
            {(() => {
              const completed = analyticsData.bookingsByStatus.completed || 0;
              const total = analyticsData.totalBookings;
              const completionRate = total > 0 ? Math.round((completed / total) * 100) : 0;
              
              return (
                <>
                  <div style={{
                    fontSize: 'var(--sap-font-size-xxl)',
                    fontWeight: 'var(--sap-font-weight-bold)',
                    color: completionRate > 80 
                      ? 'var(--sap-status-success)' 
                      : completionRate > 60 
                      ? 'var(--sap-status-warning)' 
                      : 'var(--sap-status-error)',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    {completionRate}%
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    Completion Rate
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    {completed} of {total} completed
                  </div>
                </>
              );
            })()}
          </div>
        </div>

        {/* Analytics Component */}
        <BookingAnalytics
          data={analyticsData}
          dateRange={dateRange}
          onDateRangeChange={handleDateRangeChange}
          onExport={handleExport}
        />

        {/* Summary Statistics */}
        <div style={{
          marginTop: 'var(--sap-space-lg)',
          backgroundColor: 'var(--sap-background-color)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          padding: 'var(--sap-space-lg)',
          boxShadow: 'var(--sap-shadow-level-1)'
        }}>
          <h3 style={{
            margin: '0 0 var(--sap-space-md)',
            fontSize: 'var(--sap-font-size-large)',
            fontWeight: 'var(--sap-font-weight-semibold)',
            color: 'var(--sap-text-color)'
          }}>
            Summary Statistics
          </h3>

          <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))',
            gap: 'var(--sap-space-md)'
          }}>
            {/* Utilization Summary */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-color-secondary)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)'
            }}>
              <h4 style={{
                margin: '0 0 var(--sap-space-sm)',
                fontSize: 'var(--sap-font-size-medium)',
                fontWeight: 'var(--sap-font-weight-semibold)',
                color: 'var(--sap-text-color)'
              }}>
                Fleet Utilization
              </h4>
              <p style={{
                margin: 0,
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-text-color)',
                lineHeight: 1.5
              }}>
                Current utilization rate is {Math.round(analyticsData.utilizationRate)}% for the selected period.
              </p>
            </div>

            {/* Peak Hours Summary */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-color-secondary)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)'
            }}>
              <h4 style={{
                margin: '0 0 var(--sap-space-sm)',
                fontSize: 'var(--sap-font-size-medium)',
                fontWeight: 'var(--sap-font-weight-semibold)',
                color: 'var(--sap-text-color)'
              }}>
                Peak Usage Hours
              </h4>
              <p style={{
                margin: 0,
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-text-color)',
                lineHeight: 1.5
              }}>
                {(() => {
                  const peakHour = Object.entries(analyticsData.peakHours)
                    .reduce((a, b) => analyticsData.peakHours[a[0]] > analyticsData.peakHours[b[0]] ? a : b)[0];
                  return `Most bookings occur at ${peakHour}:00 with ${analyticsData.peakHours[peakHour]} bookings.`;
                })()}
              </p>
            </div>

            {/* Booking Trends Summary */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-color-secondary)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)'
            }}>
              <h4 style={{
                margin: '0 0 var(--sap-space-sm)',
                fontSize: 'var(--sap-font-size-medium)',
                fontWeight: 'var(--sap-font-weight-semibold)',
                color: 'var(--sap-text-color)'
              }}>
                Monthly Activity
              </h4>
              <p style={{
                margin: 0,
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-text-color)',
                lineHeight: 1.5
              }}>
                {(() => {
                  const recentMonths = analyticsData.monthlyTrends.slice(-2);
                  if (recentMonths.length >= 2) {
                    const trend = recentMonths[1].bookings > recentMonths[0].bookings ? 'increased' : 'decreased';
                    const percentage = Math.abs(((recentMonths[1].bookings - recentMonths[0].bookings) / recentMonths[0].bookings) * 100);
                    return `Booking volume has ${trend} by ${Math.round(percentage)}% compared to the previous month.`;
                  }
                  return 'Monthly trend data will be available with more booking history.';
                })()}
              </p>
            </div>
          </div>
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