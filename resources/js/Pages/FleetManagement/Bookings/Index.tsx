import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BookingsList from '@/Components/Bookings/BookingsList';
import CreateBookingModal from '@/Components/Bookings/CreateBookingModal';
import { PageProps } from '@/types';

interface Pool {
  id: number;
  name: string;
  vehicles: Vehicle[];
}

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  passenger_capacity: number;
}

interface Driver {
  id: number;
  name: string;
}

interface Department {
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
  user?: any;
  priority_level: string;
}

interface BookingsIndexProps extends PageProps {
  bookings: {
    data: Booking[];
    links: any;
    meta: any;
  };
  pools: Pool[];
  drivers: Driver[];
  departments: Department[];
  filters: {
    status?: string;
    pool_id?: string;
    vehicle_id?: string;
    user_id?: string;
    date_from?: string;
    date_to?: string;
    search?: string;
  };
  statusOptions: Record<string, string>;
  priorityOptions: Record<string, string>;
  bookingTypes: Record<string, string>;
}

export default function BookingsIndex({
  auth,
  bookings,
  pools,
  drivers,
  departments,
  filters,
  statusOptions,
  priorityOptions,
  bookingTypes
}: BookingsIndexProps) {
  const [showCreateModal, setShowCreateModal] = useState(false);

  const handleCreateBooking = () => {
    setShowCreateModal(true);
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
          // Refresh the page to show updated data
          router.reload();
        }
      });
    }
  };

  const handleCreateSuccess = () => {
    // Refresh the page to show the new booking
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
          <h2 style={{
            fontSize: 'var(--sap-font-size-xl)',
            fontWeight: 'var(--sap-font-weight-semibold)',
            color: 'var(--sap-text-color)',
            margin: 0
          }}>
            Vehicle Bookings
          </h2>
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
          </div>
        </div>
      }
    >
      <Head title="Vehicle Bookings" />

      <div style={{
        padding: 'var(--sap-space-lg)',
        maxWidth: '1400px',
        margin: '0 auto'
      }}>
        {/* Page Header with Statistics */}
        <div style={{
          marginBottom: 'var(--sap-space-lg)',
          padding: 'var(--sap-space-lg)',
          backgroundColor: 'var(--sap-background-color)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          boxShadow: 'var(--sap-shadow-level-1)'
        }}>
          <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
            gap: 'var(--sap-space-md)',
            marginBottom: 'var(--sap-space-md)'
          }}>
            {/* Total Bookings */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-color-secondary)',
              borderRadius: 'var(--sap-border-radius)',
              textAlign: 'center'
            }}>
              <div style={{
                fontSize: 'var(--sap-font-size-xxl)',
                fontWeight: 'var(--sap-font-weight-bold)',
                color: 'var(--sap-text-color)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {bookings.meta.total}
              </div>
              <div style={{
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-text-color-secondary)'
              }}>
                Total Bookings
              </div>
            </div>

            {/* Pending Bookings */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-status-warning-background)',
              borderRadius: 'var(--sap-border-radius)',
              textAlign: 'center',
              border: '1px solid var(--sap-status-warning)'
            }}>
              <div style={{
                fontSize: 'var(--sap-font-size-xxl)',
                fontWeight: 'var(--sap-font-weight-bold)',
                color: 'var(--sap-status-warning)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {bookings.data.filter(b => b.status === 'pending').length}
              </div>
              <div style={{
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-status-warning)'
              }}>
                Pending Approval
              </div>
            </div>

            {/* Active Bookings */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-status-information-background)',
              borderRadius: 'var(--sap-border-radius)',
              textAlign: 'center',
              border: '1px solid var(--sap-status-information)'
            }}>
              <div style={{
                fontSize: 'var(--sap-font-size-xxl)',
                fontWeight: 'var(--sap-font-weight-bold)',
                color: 'var(--sap-status-information)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {bookings.data.filter(b => ['approved', 'dispatched', 'in_progress'].includes(b.status)).length}
              </div>
              <div style={{
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-status-information)'
              }}>
                Active Bookings
              </div>
            </div>

            {/* Completed Bookings */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-status-success-background)',
              borderRadius: 'var(--sap-border-radius)',
              textAlign: 'center',
              border: '1px solid var(--sap-status-success)'
            }}>
              <div style={{
                fontSize: 'var(--sap-font-size-xxl)',
                fontWeight: 'var(--sap-font-weight-bold)',
                color: 'var(--sap-status-success)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {bookings.data.filter(b => b.status === 'completed').length}
              </div>
              <div style={{
                fontSize: 'var(--sap-font-size-small)',
                color: 'var(--sap-status-success)'
              }}>
                Completed
              </div>
            </div>
          </div>

          {/* Quick Actions */}
          <div style={{
            display: 'flex',
            gap: 'var(--sap-space-sm)',
            justifyContent: 'center',
            paddingTop: 'var(--sap-space-md)',
            borderTop: '1px solid var(--sap-border-color)'
          }}>
            <button
              onClick={handleCreateBooking}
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
              + Create New Booking
            </button>

            <button
              onClick={() => router.visit('/fleet-management/bookings?status=pending')}
              style={{
                padding: 'var(--sap-space-sm) var(--sap-space-md)',
                backgroundColor: 'transparent',
                color: 'var(--sap-status-warning)',
                border: '1px solid var(--sap-status-warning)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-medium)',
                cursor: 'pointer',
                transition: 'all 0.2s ease'
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.backgroundColor = 'var(--sap-status-warning)';
                e.currentTarget.style.color = 'white';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.backgroundColor = 'transparent';
                e.currentTarget.style.color = 'var(--sap-status-warning)';
              }}
            >
              View Pending Approvals
            </button>

            <button
              onClick={() => router.visit('/fleet-management/calendar')}
              style={{
                padding: 'var(--sap-space-sm) var(--sap-space-md)',
                backgroundColor: 'transparent',
                color: 'var(--sap-text-color)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-medium)',
                cursor: 'pointer',
                transition: 'all 0.2s ease'
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.backgroundColor = 'var(--sap-background-color-secondary)';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.backgroundColor = 'transparent';
              }}
            >
              Calendar View
            </button>
          </div>
        </div>

        {/* Bookings List */}
        <BookingsList
          bookings={bookings.data}
          onCreateBooking={handleCreateBooking}
          onViewBooking={handleViewBooking}
          onEditBooking={handleEditBooking}
          onCancelBooking={handleCancelBooking}
          showCreateButton={false} // We have it in the header
        />

        {/* Pagination */}
        {bookings.meta.last_page > 1 && (
          <div style={{
            marginTop: 'var(--sap-space-lg)',
            display: 'flex',
            justifyContent: 'center',
            gap: 'var(--sap-space-xs)'
          }}>
            {bookings.links.map((link: any, index: number) => (
              <button
                key={index}
                onClick={() => link.url && router.visit(link.url)}
                disabled={!link.url}
                style={{
                  padding: 'var(--sap-space-sm)',
                  minWidth: '40px',
                  backgroundColor: link.active ? 'var(--sap-button-primary-background)' : 'transparent',
                  color: link.active ? 'white' : link.url ? 'var(--sap-link-color)' : 'var(--sap-text-color-secondary)',
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-size-small)',
                  cursor: link.url ? 'pointer' : 'not-allowed',
                  opacity: link.url ? 1 : 0.5
                }}
                dangerouslySetInnerHTML={{ __html: link.label }}
              />
            ))}
          </div>
        )}
      </div>

      {/* Create Booking Modal */}
      <CreateBookingModal
        isOpen={showCreateModal}
        onClose={() => setShowCreateModal(false)}
        pools={pools}
        drivers={drivers}
        departments={departments}
        onSuccess={handleCreateSuccess}
      />
    </AuthenticatedLayout>
  );
}