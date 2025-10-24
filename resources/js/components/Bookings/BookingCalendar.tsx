import React, { useState, useEffect } from 'react';
import { format, startOfMonth, endOfMonth, eachDayOfInterval, isSameDay, isToday, isSameMonth, addMonths, subMonths } from 'date-fns';
import { ChevronLeft, ChevronRight, Calendar, Plus, Eye } from 'lucide-react';
import BookingStatusBadge from './BookingStatusBadge';

interface Booking {
  id: number;
  booking_number: string;
  status: string;
  start_datetime: string;
  end_datetime: string;
  vehicle?: {
    registration_number: string;
  };
  user?: {
    name: string;
  };
  priority_level: string;
}

interface BookingCalendarProps {
  bookings: Booking[];
  onDateClick?: (date: Date) => void;
  onBookingClick?: (booking: Booking) => void;
  onCreateBooking?: (date?: Date) => void;
  selectedDate?: Date;
  viewMode?: 'month' | 'week';
}

const BookingCalendar: React.FC<BookingCalendarProps> = ({
  bookings,
  onDateClick,
  onBookingClick,
  onCreateBooking,
  selectedDate,
  viewMode = 'month'
}) => {
  const [currentDate, setCurrentDate] = useState(selectedDate || new Date());
  const [hoveredDate, setHoveredDate] = useState<Date | null>(null);

  const monthStart = startOfMonth(currentDate);
  const monthEnd = endOfMonth(currentDate);
  const calendarDays = eachDayOfInterval({ start: monthStart, end: monthEnd });

  const getBookingsForDate = (date: Date) => {
    return bookings.filter(booking => {
      const bookingStart = new Date(booking.start_datetime);
      const bookingEnd = new Date(booking.end_datetime);
      return (
        isSameDay(bookingStart, date) ||
        isSameDay(bookingEnd, date) ||
        (bookingStart <= date && bookingEnd >= date)
      );
    });
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'pending':
        return 'var(--sap-status-warning)';
      case 'approved':
        return 'var(--sap-status-success)';
      case 'dispatched':
        return 'var(--sap-status-information)';
      case 'in_progress':
        return 'var(--sap-status-information)';
      case 'completed':
        return 'var(--sap-status-success)';
      case 'rejected':
      case 'cancelled':
        return 'var(--sap-status-error)';
      default:
        return 'var(--sap-status-neutral)';
    }
  };

  const navigateMonth = (direction: 'prev' | 'next') => {
    setCurrentDate(prev => 
      direction === 'prev' ? subMonths(prev, 1) : addMonths(prev, 1)
    );
  };

  const handleDateClick = (date: Date) => {
    onDateClick?.(date);
  };

  const handleBookingClick = (booking: Booking, e: React.MouseEvent) => {
    e.stopPropagation();
    onBookingClick?.(booking);
  };

  return (
    <div style={{
      backgroundColor: 'var(--sap-background-color)',
      border: '1px solid var(--sap-border-color)',
      borderRadius: 'var(--sap-border-radius)',
      overflow: 'hidden'
    }}>
      {/* Calendar Header */}
      <div style={{
        padding: 'var(--sap-space-md)',
        borderBottom: '1px solid var(--sap-border-color)',
        backgroundColor: 'var(--sap-background-color-secondary)',
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'center'
      }}>
        <div style={{
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--sap-space-sm)'
        }}>
          <Calendar size={20} color="var(--sap-icon-color)" />
          <h3 style={{
            margin: 0,
            fontSize: 'var(--sap-font-size-large)',
            fontWeight: 'var(--sap-font-weight-semibold)',
            color: 'var(--sap-text-color)'
          }}>
            {format(currentDate, 'MMMM yyyy')}
          </h3>
        </div>

        <div style={{
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--sap-space-sm)'
        }}>
          {onCreateBooking && (
            <button
              onClick={() => onCreateBooking()}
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
              New
            </button>
          )}
          
          <button
            onClick={() => navigateMonth('prev')}
            style={{
              padding: 'var(--sap-space-xs)',
              backgroundColor: 'transparent',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              cursor: 'pointer',
              color: 'var(--sap-icon-color)'
            }}
          >
            <ChevronLeft size={16} />
          </button>
          
          <button
            onClick={() => setCurrentDate(new Date())}
            style={{
              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
              backgroundColor: 'transparent',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              cursor: 'pointer',
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color)'
            }}
          >
            Today
          </button>
          
          <button
            onClick={() => navigateMonth('next')}
            style={{
              padding: 'var(--sap-space-xs)',
              backgroundColor: 'transparent',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              cursor: 'pointer',
              color: 'var(--sap-icon-color)'
            }}
          >
            <ChevronRight size={16} />
          </button>
        </div>
      </div>      
{/* Calendar Grid */}
      <div style={{
        display: 'grid',
        gridTemplateColumns: 'repeat(7, 1fr)',
        backgroundColor: 'var(--sap-background-color)'
      }}>
        {/* Day Headers */}
        {['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map(day => (
          <div
            key={day}
            style={{
              padding: 'var(--sap-space-sm)',
              textAlign: 'center',
              fontSize: 'var(--sap-font-size-small)',
              fontWeight: 'var(--sap-font-weight-medium)',
              color: 'var(--sap-text-color-secondary)',
              backgroundColor: 'var(--sap-background-color-secondary)',
              borderBottom: '1px solid var(--sap-border-color)'
            }}
          >
            {day}
          </div>
        ))}

        {/* Calendar Days */}
        {calendarDays.map(date => {
          const dayBookings = getBookingsForDate(date);
          const isCurrentMonth = isSameMonth(date, currentDate);
          const isTodayDate = isToday(date);
          const isSelected = selectedDate && isSameDay(date, selectedDate);
          const isHovered = hoveredDate && isSameDay(date, hoveredDate);

          return (
            <div
              key={date.toISOString()}
              onClick={() => handleDateClick(date)}
              onMouseEnter={() => setHoveredDate(date)}
              onMouseLeave={() => setHoveredDate(null)}
              style={{
                minHeight: '100px',
                padding: 'var(--sap-space-xs)',
                border: '1px solid var(--sap-border-color)',
                backgroundColor: isSelected 
                  ? 'var(--sap-status-information-background)'
                  : isHovered
                  ? 'var(--sap-background-color-secondary)'
                  : 'var(--sap-background-color)',
                cursor: 'pointer',
                opacity: isCurrentMonth ? 1 : 0.5,
                transition: 'all 0.2s ease',
                display: 'flex',
                flexDirection: 'column',
                position: 'relative'
              }}
            >
              {/* Date Number */}
              <div style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                <span style={{
                  fontSize: 'var(--sap-font-size-small)',
                  fontWeight: isTodayDate ? 'var(--sap-font-weight-bold)' : 'var(--sap-font-weight-medium)',
                  color: isTodayDate 
                    ? 'white' 
                    : isCurrentMonth 
                    ? 'var(--sap-text-color)' 
                    : 'var(--sap-text-color-secondary)',
                  backgroundColor: isTodayDate ? 'var(--sap-status-information)' : 'transparent',
                  borderRadius: isTodayDate ? '50%' : '0',
                  width: isTodayDate ? '20px' : 'auto',
                  height: isTodayDate ? '20px' : 'auto',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center'
                }}>
                  {format(date, 'd')}
                </span>

                {dayBookings.length > 0 && (
                  <span style={{
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)',
                    backgroundColor: 'var(--sap-background-color-secondary)',
                    borderRadius: '10px',
                    padding: '1px 4px',
                    minWidth: '16px',
                    textAlign: 'center'
                  }}>
                    {dayBookings.length}
                  </span>
                )}
              </div>

              {/* Bookings */}
              <div style={{
                flex: 1,
                display: 'flex',
                flexDirection: 'column',
                gap: '2px',
                overflow: 'hidden'
              }}>
                {dayBookings.slice(0, 3).map(booking => (
                  <div
                    key={booking.id}
                    onClick={(e) => handleBookingClick(booking, e)}
                    style={{
                      padding: '2px 4px',
                      borderRadius: '3px',
                      backgroundColor: getStatusColor(booking.status),
                      color: 'white',
                      fontSize: '10px',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      cursor: 'pointer',
                      overflow: 'hidden',
                      textOverflow: 'ellipsis',
                      whiteSpace: 'nowrap',
                      transition: 'all 0.2s ease'
                    }}
                    onMouseEnter={(e) => {
                      e.currentTarget.style.transform = 'scale(1.02)';
                      e.currentTarget.style.zIndex = '10';
                    }}
                    onMouseLeave={(e) => {
                      e.currentTarget.style.transform = 'scale(1)';
                      e.currentTarget.style.zIndex = '1';
                    }}
                    title={`${booking.booking_number} - ${booking.vehicle?.registration_number || 'No vehicle'} - ${booking.user?.name || 'Unknown user'}`}
                  >
                    {booking.booking_number}
                  </div>
                ))}

                {dayBookings.length > 3 && (
                  <div style={{
                    fontSize: '9px',
                    color: 'var(--sap-text-color-secondary)',
                    textAlign: 'center',
                    fontStyle: 'italic',
                    padding: '1px'
                  }}>
                    +{dayBookings.length - 3} more
                  </div>
                )}
              </div>
            </div>
          );
        })}
      </div>

      {/* Legend */}
      <div style={{
        padding: 'var(--sap-space-sm)',
        borderTop: '1px solid var(--sap-border-color)',
        backgroundColor: 'var(--sap-background-color-secondary)',
        display: 'flex',
        gap: 'var(--sap-space-md)',
        flexWrap: 'wrap',
        justifyContent: 'center'
      }}>
        {[
          { status: 'pending', label: 'Pending' },
          { status: 'approved', label: 'Approved' },
          { status: 'dispatched', label: 'Active' },
          { status: 'completed', label: 'Completed' }
        ].map(({ status, label }) => (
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
              backgroundColor: getStatusColor(status)
            }} />
            <span>{label}</span>
          </div>
        ))}
      </div>
    </div>
  );
};

export default BookingCalendar;