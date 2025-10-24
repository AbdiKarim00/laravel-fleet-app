import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BookingCalendar from '@/Components/Bookings/BookingCalendar';
import CreateBookingModal from '@/Components/Bookings/CreateBookingModal';
import RecurringBookingModal from '@/Components/Bookings/RecurringBookingModal';
import BookingCard from '@/Components/Bookings/BookingCard';
import { PageProps } from '@/types';
import { format } from 'date-fns';
import { Calendar, Plus, Repeat, Filter, ArrowLeft } from 'lucide-react';

interface Booking {
  id: number;
  booking_number: string;
  status: string;
  start_datetime: string;
  end_datetime: string;
  destination?: string;
  purpose: string;
  passenger_count: number;
  vehicle?: any;
  pool?: any;
  user?: any;
  priority_level: string;
}

interface Pool {
  id: number;
  name: string;
  vehicles: any[];
}

interface BookingCalendarPageProps extends PageProps {
  bookings: Booking[];
  pools: Pool[];
  drivers: any[];
  departments: any[];
  selectedDate?: string;
}

export default function BookingCalendarPage({
  auth,
  bookings,
  pools,
  drivers,
  departments,
  selectedDate
}: BookingCalendarPageProps) {
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [showRecurringModal, setShowRecurringModal] = useState(false);
  const [selectedBookingDate, setSelectedBookingDate] = useState<Date | null>(
    selectedDate ? new Date(selectedDate) : null
  );
  const [selectedBookings, setSelectedBookings] = useState<Booking[]>([]);
  const [viewMode, setViewMode] = useState<'month' | 'week'>('month');

  const handleDateClick = (date: Date) => {
    setSelectedBookingDate(date);
    const dayBookings = bookings.filter(booking => {
      const bookingStart = new Date(booking.start_datetime);
      const bookingEnd = new Date(booking.end_datetime);
      return (
        bookingStart.toDateString() === date.toDateString() ||
        bookingEnd.toDateString() === date.toDateString() ||
        (bookingStart <= date && bookingEnd >= date)
      );
    });
    setSelectedBookings(dayBookings);
  };

  const handleBookingClick = (booking: Booking) => {
    router.visit(`/fleet-management/bookings/${booking.id}`);
  };

  const handleCreateBooking = (date?: Date) => {
    if (date) {
      setSelectedBookingDate(date);
    }
    setShowCreateModal(true);
  };

  const handleCreateRecurring = () => {
    setShowRecurringModal(true);
  };

  const handleViewBooking = (booking: Booking) => {
    router.visit(`/fleet-management/bookings/${booking.id}`);
  };

  const handleEditBooking = (booking: Booking) => {
    router.visit(`/fleet-management/bookings/${booking.id}/edit`);
  };

  const handleCancelBooking = (booking: Booking) => {
    if (confirm('Are you sure you want to cancel this booking?')) {
      router.post(`/fleet-management/bookings/${booking.id}/cancel`, {
        reason: 'Cancelled by user'
      }, {
        onSuccess: () => {
          router.reload();
        }
      });
    }
  };

  const handleSuccess = () => {
    router.reload();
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
              Booking Calendar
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
            <span>Calendar</span>
          </div>
        </div>
      }
    >
      <Head title="Booking Calendar" />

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
            <Calendar size={20} color="var(--sap-icon-color)" />
            <span style={{
              fontSize: 'var(--sap-font-size-medium)',
              fontWeight: 'var(--sap-font-weight-medium)',
              color: 'var(--sap-text-color)'
            }}>
              {bookings.length} bookings this month
            </span>
          </div>

          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)'
          }}>
            {/* View Mode Toggle */}
            <div style={{
              display: 'flex',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              overflow: 'hidden'
            }}>
              <button
                onClick={() => setViewMode('month')}
                style={{
                  padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                  backgroundColor: viewMode === 'month' 
                    ? 'var(--sap-button-primary-background)' 
                    : 'var(--sap-background-color)',
                  color: viewMode === 'month' 
                    ? 'var(--sap-button-primary-text)' 
                    : 'var(--sap-text-color)',
                  border: 'none',
                  fontSize: 'var(--sap-font-size-small)',
                  cursor: 'pointer'
                }}
              >
                Month
              </button>
              <button
                onClick={() => setViewMode('week')}
                style={{
                  padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                  backgroundColor: viewMode === 'week' 
                    ? 'var(--sap-button-primary-background)' 
                    : 'var(--sap-background-color)',
                  color: viewMode === 'week' 
                    ? 'var(--sap-button-primary-text)' 
                    : 'var(--sap-text-color)',
                  border: 'none',
                  borderLeft: '1px solid var(--sap-border-color)',
                  fontSize: 'var(--sap-font-size-small)',
                  cursor: 'pointer'
                }}
              >
                Week
              </button>
            </div>

            <button
              onClick={() => handleCreateBooking()}
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
                padding: 'var(--sap-space-sm) var(--sap-space-md)',
                backgroundColor: 'var(--sap-button-primary-background)',
                color: 'var(--sap-button-primary-text)',
                border: 'none',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-medium)',
                fontWeight: 'var(--sap-font-weight-medium)',
                cursor: 'pointer'
              }}
            >
              <Plus size={16} />
              New Booking
            </button>

            <button
              onClick={handleCreateRecurring}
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
                cursor: 'pointer'
              }}
            >
              <Repeat size={16} />
              Recurring
            </button>
          </div>
        </div>

        {/* Main Content Grid */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: '1fr 350px',
          gap: 'var(--sap-space-lg)'
        }}>
          {/* Calendar */}
          <div>
            <BookingCalendar
              bookings={bookings}
              onDateClick={handleDateClick}
              onBookingClick={handleBookingClick}
              onCreateBooking={handleCreateBooking}
              selectedDate={selectedBookingDate || undefined}
              viewMode={viewMode}
            />
          </div>

          {/* Sidebar */}
          <div style={{
            display: 'flex',
            flexDirection: 'column',
            gap: 'var(--sap-space-md)'
          }}>
            {/* Selected Date Info */}
            {selectedBookingDate && (
              <div style={{
                backgroundColor: 'var(--sap-background-color)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                padding: 'var(--sap-space-md)',
                boxShadow: 'var(--sap-shadow-level-1)'
              }}>
                <h3 style={{
                  margin: '0 0 var(--sap-space-sm)',
                  fontSize: 'var(--sap-font-size-large)',
                  fontWeight: 'var(--sap-font-weight-semibold)',
                  color: 'var(--sap-text-color)'
                }}>
                  {format(selectedBookingDate, 'EEEE, MMMM dd')}
                </h3>
                
                <div style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  alignItems: 'center',
                  marginBottom: 'var(--sap-space-sm)'
                }}>
                  <span style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    {selectedBookings.length} booking{selectedBookings.length !== 1 ? 's' : ''}
                  </span>
                  
                  <button
                    onClick={() => handleCreateBooking(selectedBookingDate)}
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                      backgroundColor: 'var(--sap-button-primary-background)',
                      color: 'var(--sap-button-primary-text)',
                      border: 'none',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-small)',
                      cursor: 'pointer'
                    }}
                  >
                    <Plus size={14} />
                    Add
                  </button>
                </div>

                {/* Bookings for Selected Date */}
                <div style={{
                  display: 'flex',
                  flexDirection: 'column',
                  gap: 'var(--sap-space-sm)',
                  maxHeight: '300px',
                  overflowY: 'auto'
                }}>
                  {selectedBookings.length === 0 ? (
                    <div style={{
                      textAlign: 'center',
                      padding: 'var(--sap-space-md)',
                      color: 'var(--sap-text-color-secondary)',
                      fontSize: 'var(--sap-font-size-small)',
                      fontStyle: 'italic'
                    }}>
                      No bookings for this date
                    </div>
                  ) : (
                    selectedBookings.map(booking => (
                      <BookingCard
                        key={booking.id}
                        booking={booking}
                        onView={handleViewBooking}
                        onEdit={handleEditBooking}
                        onCancel={handleCancelBooking}
                        compact={true}
                        showActions={true}
                      />
                    ))
                  )}
                </div>
              </div>
            )}

            {/* Quick Stats */}
            <div style={{
              backgroundColor: 'var(--sap-background-color)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              padding: 'var(--sap-space-md)',
              boxShadow: 'var(--sap-shadow-level-1)'
            }}>
              <h3 style={{
                margin: '0 0 var(--sap-space-md)',
                fontSize: 'var(--sap-font-size-large)',
                fontWeight: 'var(--sap-font-weight-semibold)',
                color: 'var(--sap-text-color)'
              }}>
                Quick Stats
              </h3>

              <div style={{
                display: 'flex',
                flexDirection: 'column',
                gap: 'var(--sap-space-sm)'
              }}>
                {[
                  { 
                    label: 'Pending', 
                    count: bookings.filter(b => b.status === 'pending').length,
                    color: 'var(--sap-status-warning)'
                  },
                  { 
                    label: 'Approved', 
                    count: bookings.filter(b => b.status === 'approved').length,
                    color: 'var(--sap-status-success)'
                  },
                  { 
                    label: 'Active', 
                    count: bookings.filter(b => ['dispatched', 'in_progress'].includes(b.status)).length,
                    color: 'var(--sap-status-information)'
                  },
                  { 
                    label: 'Completed', 
                    count: bookings.filter(b => b.status === 'completed').length,
                    color: 'var(--sap-status-neutral)'
                  }
                ].map(stat => (
                  <div
                    key={stat.label}
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                      padding: 'var(--sap-space-xs)',
                      borderRadius: 'var(--sap-border-radius)',
                      backgroundColor: 'var(--sap-background-color-secondary)'
                    }}
                  >
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      color: 'var(--sap-text-color-secondary)'
                    }}>
                      {stat.label}
                    </span>
                    <span style={{
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-bold)',
                      color: stat.color
                    }}>
                      {stat.count}
                    </span>
                  </div>
                ))}
              </div>
            </div>

            {/* Legend */}
            <div style={{
              backgroundColor: 'var(--sap-background-color)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              padding: 'var(--sap-space-md)',
              boxShadow: 'var(--sap-shadow-level-1)'
            }}>
              <h4 style={{
                margin: '0 0 var(--sap-space-sm)',
                fontSize: 'var(--sap-font-size-medium)',
                fontWeight: 'var(--sap-font-weight-semibold)',
                color: 'var(--sap-text-color)'
              }}>
                Status Legend
              </h4>
              
              <div style={{
                display: 'flex',
                flexDirection: 'column',
                gap: 'var(--sap-space-xs)'
              }}>
                {[
                  { status: 'pending', label: 'Pending', color: 'var(--sap-status-warning)' },
                  { status: 'approved', label: 'Approved', color: 'var(--sap-status-success)' },
                  { status: 'dispatched', label: 'Active', color: 'var(--sap-status-information)' },
                  { status: 'completed', label: 'Completed', color: 'var(--sap-status-success)' }
                ].map(({ status, label, color }) => (
                  <div
                    key={status}
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-small)',
                      color: 'var(--sap-text-color-secondary)'
                    }}
                  >
                    <div style={{
                      width: '12px',
                      height: '12px',
                      borderRadius: '2px',
                      backgroundColor: color
                    }} />
                    <span>{label}</span>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Modals */}
      <CreateBookingModal
        isOpen={showCreateModal}
        onClose={() => setShowCreateModal(false)}
        pools={pools}
        drivers={drivers}
        departments={departments}
        onSuccess={handleSuccess}
      />

      <RecurringBookingModal
        isOpen={showRecurringModal}
        onClose={() => setShowRecurringModal(false)}
        pools={pools}
        onSuccess={handleSuccess}
      />
    </AuthenticatedLayout>
  );
}