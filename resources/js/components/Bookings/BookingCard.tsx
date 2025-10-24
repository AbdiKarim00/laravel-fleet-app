import React from 'react';
import { format } from 'date-fns';
import BookingStatusBadge from './BookingStatusBadge';
import { Calendar, Clock, MapPin, User, Car } from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
}

interface Pool {
  id: number;
  name: string;
}

interface User {
  id: number;
  name: string;
}

interface Booking {
  id: number;
  booking_number: string;
  status: string;
  start_datetime: string;
  end_datetime: string;
  destination?: string;
  purpose: string;
  passenger_count: number;
  vehicle?: Vehicle;
  pool?: Pool;
  user?: User;
  priority_level: string;
}

interface BookingCardProps {
  booking: Booking;
  onView?: (booking: Booking) => void;
  onEdit?: (booking: Booking) => void;
  onCancel?: (booking: Booking) => void;
  showActions?: boolean;
  compact?: boolean;
}

const BookingCard: React.FC<BookingCardProps> = ({
  booking,
  onView,
  onEdit,
  onCancel,
  showActions = true,
  compact = false
}) => {
  const formatDateTime = (dateTime: string) => {
    return format(new Date(dateTime), 'MMM dd, yyyy HH:mm');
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

  const canEdit = booking.status === 'pending';
  const canCancel = ['pending', 'approved'].includes(booking.status);

  return (
    <div
      style={{
        backgroundColor: 'var(--sap-background-color)',
        border: '1px solid var(--sap-border-color)',
        borderRadius: 'var(--sap-border-radius)',
        padding: compact ? 'var(--sap-space-sm)' : 'var(--sap-space-md)',
        marginBottom: 'var(--sap-space-sm)',
        boxShadow: 'var(--sap-shadow-level-1)',
        transition: 'all 0.2s ease',
        cursor: onView ? 'pointer' : 'default'
      }}
      onClick={() => onView?.(booking)}
      onMouseEnter={(e) => {
        if (onView) {
          e.currentTarget.style.boxShadow = 'var(--sap-shadow-level-2)';
          e.currentTarget.style.transform = 'translateY(-1px)';
        }
      }}
      onMouseLeave={(e) => {
        if (onView) {
          e.currentTarget.style.boxShadow = 'var(--sap-shadow-level-1)';
          e.currentTarget.style.transform = 'translateY(0)';
        }
      }}
    >
      {/* Header */}
      <div style={{
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'flex-start',
        marginBottom: 'var(--sap-space-sm)'
      }}>
        <div>
          <h3 style={{
            margin: 0,
            fontSize: compact ? 'var(--sap-font-size-medium)' : 'var(--sap-font-size-large)',
            fontWeight: 'var(--sap-font-weight-semibold)',
            color: 'var(--sap-text-color)'
          }}>
            {booking.booking_number}
          </h3>
          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-xs)',
            marginTop: '2px'
          }}>
            <span style={{
              fontSize: 'var(--sap-font-size-small)',
              color: getPriorityColor(booking.priority_level),
              fontWeight: 'var(--sap-font-weight-medium)',
              textTransform: 'uppercase'
            }}>
              {booking.priority_level} Priority
            </span>
          </div>
        </div>
        <BookingStatusBadge status={booking.status} size={compact ? 'sm' : 'md'} />
      </div>

      {/* Content */}
      <div style={{
        display: 'grid',
        gridTemplateColumns: compact ? '1fr' : 'repeat(auto-fit, minmax(200px, 1fr))',
        gap: 'var(--sap-space-sm)',
        marginBottom: compact ? 'var(--sap-space-sm)' : 'var(--sap-space-md)'
      }}>
        {/* Date & Time */}
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
          <Calendar size={16} color="var(--sap-icon-color)" />
          <div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              Start: {formatDateTime(booking.start_datetime)}
            </div>
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              End: {formatDateTime(booking.end_datetime)}
            </div>
          </div>
        </div>

        {/* Vehicle Info */}
        {booking.vehicle && (
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <Car size={16} color="var(--sap-icon-color)" />
            <div>
              <div style={{
                fontSize: 'var(--sap-font-size-small)',
                fontWeight: 'var(--sap-font-weight-medium)',
                color: 'var(--sap-text-color)'
              }}>
                {booking.vehicle.registration_number}
              </div>
              <div style={{
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-text-color-secondary)'
              }}>
                {booking.vehicle.make_model}
              </div>
            </div>
          </div>
        )}

        {/* Pool Info */}
        {booking.pool && (
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <div style={{
              width: '16px',
              height: '16px',
              backgroundColor: 'var(--sap-status-information)',
              borderRadius: '50%',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              fontSize: '10px',
              color: 'white'
            }}>
              P
            </div>
            <div>
              <div style={{
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-text-color-secondary)'
              }}>
                Pool: {booking.pool.name}
              </div>
            </div>
          </div>
        )}

        {/* Destination */}
        {booking.destination && (
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <MapPin size={16} color="var(--sap-icon-color)" />
            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              {booking.destination}
            </div>
          </div>
        )}

        {/* Passengers */}
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
          <User size={16} color="var(--sap-icon-color)" />
          <div style={{
            fontSize: 'var(--sap-font-size-small)',
            color: 'var(--sap-text-color-secondary)'
          }}>
            {booking.passenger_count} passenger{booking.passenger_count !== 1 ? 's' : ''}
          </div>
        </div>
      </div>

      {/* Purpose */}
      {!compact && (
        <div style={{
          padding: 'var(--sap-space-xs) var(--sap-space-sm)',
          backgroundColor: 'var(--sap-background-color-secondary)',
          borderRadius: 'var(--sap-border-radius)',
          marginBottom: 'var(--sap-space-sm)'
        }}>
          <div style={{
            fontSize: 'var(--sap-font-size-small)',
            color: 'var(--sap-text-color-secondary)',
            textTransform: 'capitalize'
          }}>
            Purpose: {booking.purpose.replace('_', ' ')}
          </div>
        </div>
      )}

      {/* Actions */}
      {showActions && (
        <div style={{
          display: 'flex',
          gap: 'var(--sap-space-xs)',
          justifyContent: 'flex-end',
          paddingTop: 'var(--sap-space-sm)',
          borderTop: '1px solid var(--sap-border-color)'
        }}>
          {onView && (
            <button
              onClick={(e) => {
                e.stopPropagation();
                onView(booking);
              }}
              style={{
                padding: '4px 8px',
                fontSize: 'var(--sap-font-size-small)',
                backgroundColor: 'transparent',
                color: 'var(--sap-link-color)',
                border: '1px solid var(--sap-link-color)',
                borderRadius: 'var(--sap-border-radius)',
                cursor: 'pointer',
                transition: 'all 0.2s ease'
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.backgroundColor = 'var(--sap-link-color)';
                e.currentTarget.style.color = 'white';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.backgroundColor = 'transparent';
                e.currentTarget.style.color = 'var(--sap-link-color)';
              }}
            >
              View Details
            </button>
          )}

          {canEdit && onEdit && (
            <button
              onClick={(e) => {
                e.stopPropagation();
                onEdit(booking);
              }}
              style={{
                padding: '4px 8px',
                fontSize: 'var(--sap-font-size-small)',
                backgroundColor: 'transparent',
                color: 'var(--sap-status-information)',
                border: '1px solid var(--sap-status-information)',
                borderRadius: 'var(--sap-border-radius)',
                cursor: 'pointer',
                transition: 'all 0.2s ease'
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.backgroundColor = 'var(--sap-status-information)';
                e.currentTarget.style.color = 'white';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.backgroundColor = 'transparent';
                e.currentTarget.style.color = 'var(--sap-status-information)';
              }}
            >
              Edit
            </button>
          )}

          {canCancel && onCancel && (
            <button
              onClick={(e) => {
                e.stopPropagation();
                onCancel(booking);
              }}
              style={{
                padding: '4px 8px',
                fontSize: 'var(--sap-font-size-small)',
                backgroundColor: 'transparent',
                color: 'var(--sap-status-error)',
                border: '1px solid var(--sap-status-error)',
                borderRadius: 'var(--sap-border-radius)',
                cursor: 'pointer',
                transition: 'all 0.2s ease'
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.backgroundColor = 'var(--sap-status-error)';
                e.currentTarget.style.color = 'white';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.backgroundColor = 'transparent';
                e.currentTarget.style.color = 'var(--sap-status-error)';
              }}
            >
              Cancel
            </button>
          )}
        </div>
      )}
    </div>
  );
};

export default BookingCard;