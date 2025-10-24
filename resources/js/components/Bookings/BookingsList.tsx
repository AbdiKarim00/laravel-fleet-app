import React, { useState } from 'react';
import BookingCard from './BookingCard';
import BookingStatusBadge from './BookingStatusBadge';
import { Search, Filter, Plus, Calendar, Clock } from 'lucide-react';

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

interface BookingsListProps {
  bookings: Booking[];
  onCreateBooking?: () => void;
  onViewBooking?: (booking: Booking) => void;
  onEditBooking?: (booking: Booking) => void;
  onCancelBooking?: (booking: Booking) => void;
  showCreateButton?: boolean;
  title?: string;
  compact?: boolean;
  maxHeight?: string;
}

const BookingsList: React.FC<BookingsListProps> = ({
  bookings,
  onCreateBooking,
  onViewBooking,
  onEditBooking,
  onCancelBooking,
  showCreateButton = true,
  title = "Vehicle Bookings",
  compact = false,
  maxHeight
}) => {
  const [searchTerm, setSearchTerm] = useState('');
  const [statusFilter, setStatusFilter] = useState('all');
  const [priorityFilter, setPriorityFilter] = useState('all');

  // Filter bookings based on search and filters
  const filteredBookings = bookings.filter(booking => {
    const matchesSearch = !searchTerm || 
      booking.booking_number.toLowerCase().includes(searchTerm.toLowerCase()) ||
      booking.destination?.toLowerCase().includes(searchTerm.toLowerCase()) ||
      booking.vehicle?.registration_number.toLowerCase().includes(searchTerm.toLowerCase());

    const matchesStatus = statusFilter === 'all' || booking.status === statusFilter;
    const matchesPriority = priorityFilter === 'all' || booking.priority_level === priorityFilter;

    return matchesSearch && matchesStatus && matchesPriority;
  });

  // Get unique statuses and priorities for filters
  const availableStatuses = [...new Set(bookings.map(b => b.status))];
  const availablePriorities = [...new Set(bookings.map(b => b.priority_level))];

  // Get booking statistics
  const stats = {
    total: bookings.length,
    pending: bookings.filter(b => b.status === 'pending').length,
    approved: bookings.filter(b => b.status === 'approved').length,
    active: bookings.filter(b => ['dispatched', 'in_progress'].includes(b.status)).length,
    completed: bookings.filter(b => b.status === 'completed').length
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
          marginBottom: compact ? 0 : 'var(--sap-space-sm)'
        }}>
          <h2 style={{
            margin: 0,
            fontSize: compact ? 'var(--sap-font-size-large)' : 'var(--sap-font-size-xl)',
            fontWeight: 'var(--sap-font-weight-semibold)',
            color: 'var(--sap-text-color)'
          }}>
            {title}
          </h2>
          
          {showCreateButton && onCreateBooking && (
            <button
              onClick={onCreateBooking}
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
                cursor: 'pointer',
                transition: 'all 0.2s ease'
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.backgroundColor = 'var(--sap-button-primary-background-hover)';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.backgroundColor = 'var(--sap-button-primary-background)';
              }}
            >
              <Plus size={16} />
              New Booking
            </button>
          )}
        </div>

        {/* Statistics */}
        {!compact && (
          <div style={{
            display: 'flex',
            gap: 'var(--sap-space-md)',
            marginBottom: 'var(--sap-space-md)'
          }}>
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
              backgroundColor: 'var(--sap-background-color)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--sap-border-color)'
            }}>
              <Calendar size={16} color="var(--sap-icon-color)" />
              <span style={{ fontSize: 'var(--sap-font-size-small)', color: 'var(--sap-text-color-secondary)' }}>
                Total: {stats.total}
              </span>
            </div>
            
            {stats.pending > 0 && (
              <div style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                backgroundColor: 'var(--sap-status-warning-background)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-status-warning)'
              }}>
                <Clock size={16} color="var(--sap-status-warning)" />
                <span style={{ fontSize: 'var(--sap-font-size-small)', color: 'var(--sap-status-warning)' }}>
                  Pending: {stats.pending}
                </span>
              </div>
            )}

            {stats.active > 0 && (
              <div style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                backgroundColor: 'var(--sap-status-information-background)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-status-information)'
              }}>
                <div style={{
                  width: '16px',
                  height: '16px',
                  backgroundColor: 'var(--sap-status-information)',
                  borderRadius: '50%',
                  animation: 'pulse 2s infinite'
                }} />
                <span style={{ fontSize: 'var(--sap-font-size-small)', color: 'var(--sap-status-information)' }}>
                  Active: {stats.active}
                </span>
              </div>
            )}
          </div>
        )}

        {/* Search and Filters */}
        <div style={{
          display: 'flex',
          gap: 'var(--sap-space-sm)',
          flexWrap: 'wrap'
        }}>
          {/* Search */}
          <div style={{ position: 'relative', flex: '1', minWidth: '200px' }}>
            <Search 
              size={16} 
              color="var(--sap-icon-color)"
              style={{
                position: 'absolute',
                left: 'var(--sap-space-sm)',
                top: '50%',
                transform: 'translateY(-50%)',
                pointerEvents: 'none'
              }}
            />
            <input
              type="text"
              placeholder="Search bookings..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              style={{
                width: '100%',
                padding: 'var(--sap-space-sm) var(--sap-space-sm) var(--sap-space-sm) 36px',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-medium)',
                backgroundColor: 'var(--sap-background-color)',
                color: 'var(--sap-text-color)'
              }}
            />
          </div>

          {/* Status Filter */}
          <select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            style={{
              padding: 'var(--sap-space-sm)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              fontSize: 'var(--sap-font-size-medium)',
              backgroundColor: 'var(--sap-background-color)',
              color: 'var(--sap-text-color)',
              minWidth: '120px'
            }}
          >
            <option value="all">All Status</option>
            {availableStatuses.map(status => (
              <option key={status} value={status}>
                {status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ')}
              </option>
            ))}
          </select>

          {/* Priority Filter */}
          <select
            value={priorityFilter}
            onChange={(e) => setPriorityFilter(e.target.value)}
            style={{
              padding: 'var(--sap-space-sm)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              fontSize: 'var(--sap-font-size-medium)',
              backgroundColor: 'var(--sap-background-color)',
              color: 'var(--sap-text-color)',
              minWidth: '120px'
            }}
          >
            <option value="all">All Priority</option>
            {availablePriorities.map(priority => (
              <option key={priority} value={priority}>
                {priority.charAt(0).toUpperCase() + priority.slice(1)}
              </option>
            ))}
          </select>
        </div>
      </div>

      {/* Bookings List */}
      <div style={{
        padding: 'var(--sap-space-md)',
        maxHeight: maxHeight || (compact ? '400px' : 'none'),
        overflowY: maxHeight || compact ? 'auto' : 'visible'
      }}>
        {filteredBookings.length === 0 ? (
          <div style={{
            textAlign: 'center',
            padding: 'var(--sap-space-xl)',
            color: 'var(--sap-text-color-secondary)'
          }}>
            {bookings.length === 0 ? (
              <div>
                <Calendar size={48} color="var(--sap-icon-color)" style={{ margin: '0 auto 16px' }} />
                <h3 style={{ margin: '0 0 8px', color: 'var(--sap-text-color)' }}>No bookings yet</h3>
                <p style={{ margin: 0 }}>Create your first vehicle booking to get started.</p>
                {showCreateButton && onCreateBooking && (
                  <button
                    onClick={onCreateBooking}
                    style={{
                      marginTop: 'var(--sap-space-md)',
                      padding: 'var(--sap-space-sm) var(--sap-space-md)',
                      backgroundColor: 'var(--sap-button-primary-background)',
                      color: 'var(--sap-button-primary-text)',
                      border: 'none',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      cursor: 'pointer'
                    }}
                  >
                    Create First Booking
                  </button>
                )}
              </div>
            ) : (
              <div>
                <Filter size={48} color="var(--sap-icon-color)" style={{ margin: '0 auto 16px' }} />
                <h3 style={{ margin: '0 0 8px', color: 'var(--sap-text-color)' }}>No matching bookings</h3>
                <p style={{ margin: 0 }}>Try adjusting your search or filter criteria.</p>
              </div>
            )}
          </div>
        ) : (
          <div>
            {filteredBookings.map(booking => (
              <BookingCard
                key={booking.id}
                booking={booking}
                onView={onViewBooking}
                onEdit={onEditBooking}
                onCancel={onCancelBooking}
                compact={compact}
              />
            ))}
          </div>
        )}
      </div>

      {/* Footer with results count */}
      {filteredBookings.length > 0 && (
        <div style={{
          padding: 'var(--sap-space-sm) var(--sap-space-md)',
          borderTop: '1px solid var(--sap-border-color)',
          backgroundColor: 'var(--sap-background-color-secondary)',
          fontSize: 'var(--sap-font-size-small)',
          color: 'var(--sap-text-color-secondary)',
          textAlign: 'center'
        }}>
          Showing {filteredBookings.length} of {bookings.length} bookings
        </div>
      )}
    </div>
  );
};

export default BookingsList;