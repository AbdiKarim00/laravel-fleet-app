import React from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import BookingStatusBadge from '@/Components/Bookings/BookingStatusBadge';
import { PageProps } from '@/types';
import { format } from 'date-fns';
import { 
  Calendar, 
  Clock, 
  MapPin, 
  User, 
  Car, 
  Edit, 
  X, 
  CheckCircle, 
  ArrowLeft,
  FileText,
  Users,
  Fuel,
  AlertCircle
} from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  passenger_capacity: number;
}

interface Pool {
  id: number;
  name: string;
}

interface User {
  id: number;
  name: string;
  email: string;
}

interface Department {
  id: number;
  name: string;
}

interface Driver {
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
  special_requirements?: string[];
  pickup_location?: string;
  dropoff_location?: string;
  estimated_mileage?: number;
  actual_mileage?: number;
  fuel_card_required: boolean;
  fuel_consumed?: number;
  priority_level: string;
  booking_type: string;
  trip_notes?: string;
  rejection_reason?: string;
  cancellation_reason?: string;
  vehicle?: Vehicle;
  pool?: Pool;
  user?: User;
  department?: Department;
  driver?: Driver;
  approver?: User;
  approved_at?: string;
  rejected_at?: string;
  cancelled_at?: string;
  dispatched_at?: string;
  returned_at?: string;
  created_at: string;
  updated_at: string;
}

interface BookingShowProps extends PageProps {
  booking: Booking;
  canApprove: boolean;
  canCancel: boolean;
  canModify: boolean;
  workflowStatus?: any;
}

export default function BookingShow({
  auth,
  booking,
  canApprove,
  canCancel,
  canModify,
  workflowStatus
}: BookingShowProps) {
  const formatDateTime = (dateTime: string) => {
    return format(new Date(dateTime), 'EEEE, MMMM dd, yyyy \'at\' HH:mm');
  };

  const formatDate = (dateTime: string) => {
    return format(new Date(dateTime), 'MMM dd, yyyy HH:mm');
  };

  const handleApprove = () => {
    const comments = prompt('Add approval comments (optional):');
    router.post(`/fleet-management/bookings/${booking.id}/approve`, {
      comments: comments || ''
    });
  };

  const handleReject = () => {
    const reason = prompt('Please provide a reason for rejection:');
    if (reason) {
      router.post(`/fleet-management/bookings/${booking.id}/reject`, {
        reason
      });
    }
  };

  const handleCancel = () => {
    const reason = prompt('Please provide a reason for cancellation:');
    if (reason) {
      router.post(`/fleet-management/bookings/${booking.id}/cancel`, {
        reason
      });
    }
  };

  const handleDispatch = () => {
    if (confirm('Mark this booking as dispatched?')) {
      router.post(`/fleet-management/bookings/${booking.id}/dispatch`);
    }
  };

  const handleComplete = () => {
    const actualMileage = prompt('Enter actual mileage (km):');
    const fuelConsumed = prompt('Enter fuel consumed (liters, optional):');
    const tripNotes = prompt('Add trip notes (optional):');
    
    if (actualMileage) {
      router.post(`/fleet-management/bookings/${booking.id}/complete`, {
        actual_mileage: parseFloat(actualMileage),
        fuel_consumed: fuelConsumed ? parseFloat(fuelConsumed) : null,
        trip_notes: tripNotes || '',
        damage_reported: false
      });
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
              Booking Details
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
            <span>{booking.booking_number}</span>
          </div>
        </div>
      }
    >
      <Head title={`Booking ${booking.booking_number}`} />

      <div style={{
        padding: 'var(--sap-space-lg)',
        maxWidth: '1200px',
        margin: '0 auto'
      }}>
        {/* Header Card */}
        <div style={{
          backgroundColor: 'var(--sap-background-color)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          padding: 'var(--sap-space-lg)',
          marginBottom: 'var(--sap-space-lg)',
          boxShadow: 'var(--sap-shadow-level-1)'
        }}>
          <div style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'flex-start',
            marginBottom: 'var(--sap-space-md)'
          }}>
            <div>
              <h1 style={{
                margin: '0 0 8px',
                fontSize: 'var(--sap-font-size-xxl)',
                fontWeight: 'var(--sap-font-weight-bold)',
                color: 'var(--sap-text-color)'
              }}>
                {booking.booking_number}
              </h1>
              <div style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-sm)',
                marginBottom: 'var(--sap-space-sm)'
              }}>
                <BookingStatusBadge status={booking.status} size="lg" />
                <span style={{
                  fontSize: 'var(--sap-font-size-medium)',
                  color: getPriorityColor(booking.priority_level),
                  fontWeight: 'var(--sap-font-weight-medium)',
                  textTransform: 'uppercase'
                }}>
                  {booking.priority_level} Priority
                </span>
              </div>
              <p style={{
                margin: 0,
                fontSize: 'var(--sap-font-size-medium)',
                color: 'var(--sap-text-color-secondary)'
              }}>
                Created on {formatDate(booking.created_at)} by {booking.user?.name}
              </p>
            </div>

            {/* Action Buttons */}
            <div style={{
              display: 'flex',
              gap: 'var(--sap-space-sm)',
              flexWrap: 'wrap'
            }}>
              {canModify && (
                <button
                  onClick={() => router.visit(`/fleet-management/bookings/${booking.id}/edit`)}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    padding: 'var(--sap-space-sm) var(--sap-space-md)',
                    backgroundColor: 'var(--sap-status-information)',
                    color: 'white',
                    border: 'none',
                    borderRadius: 'var(--sap-border-radius)',
                    fontSize: 'var(--sap-font-size-medium)',
                    cursor: 'pointer'
                  }}
                >
                  <Edit size={16} />
                  Edit
                </button>
              )}

              {canApprove && booking.status === 'pending' && (
                <>
                  <button
                    onClick={handleApprove}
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
                    <CheckCircle size={16} />
                    Approve
                  </button>
                  <button
                    onClick={handleReject}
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
                    <X size={16} />
                    Reject
                  </button>
                </>
              )}

              {booking.status === 'approved' && (
                <button
                  onClick={handleDispatch}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    padding: 'var(--sap-space-sm) var(--sap-space-md)',
                    backgroundColor: 'var(--sap-status-information)',
                    color: 'white',
                    border: 'none',
                    borderRadius: 'var(--sap-border-radius)',
                    fontSize: 'var(--sap-font-size-medium)',
                    cursor: 'pointer'
                  }}
                >
                  <Car size={16} />
                  Dispatch
                </button>
              )}

              {booking.status === 'dispatched' && (
                <button
                  onClick={handleComplete}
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
                  <CheckCircle size={16} />
                  Complete
                </button>
              )}

              {canCancel && (
                <button
                  onClick={handleCancel}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    padding: 'var(--sap-space-sm) var(--sap-space-md)',
                    backgroundColor: 'transparent',
                    color: 'var(--sap-status-error)',
                    border: '1px solid var(--sap-status-error)',
                    borderRadius: 'var(--sap-border-radius)',
                    fontSize: 'var(--sap-font-size-medium)',
                    cursor: 'pointer'
                  }}
                >
                  <X size={16} />
                  Cancel
                </button>
              )}
            </div>
          </div>
        </div>

        {/* Main Content Grid */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: '2fr 1fr',
          gap: 'var(--sap-space-lg)'
        }}>
          {/* Left Column - Booking Details */}
          <div style={{
            display: 'flex',
            flexDirection: 'column',
            gap: 'var(--sap-space-lg)'
          }}>
            {/* Trip Information */}
            <div style={{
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
                Trip Information
              </h3>

              <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
                gap: 'var(--sap-space-md)'
              }}>
                {/* Date & Time */}
                <div>
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    <Calendar size={16} color="var(--sap-icon-color)" />
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color-secondary)'
                    }}>
                      Schedule
                    </span>
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)',
                    marginBottom: '4px'
                  }}>
                    <strong>Start:</strong> {formatDateTime(booking.start_datetime)}
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    <strong>End:</strong> {formatDateTime(booking.end_datetime)}
                  </div>
                </div>

                {/* Purpose */}
                <div>
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    <FileText size={16} color="var(--sap-icon-color)" />
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color-secondary)'
                    }}>
                      Purpose
                    </span>
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)',
                    textTransform: 'capitalize'
                  }}>
                    {booking.purpose.replace('_', ' ')}
                  </div>
                </div>

                {/* Passengers */}
                <div>
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    marginBottom: 'var(--sap-space-xs)'
                  }}>
                    <Users size={16} color="var(--sap-icon-color)" />
                    <span style={{
                      fontSize: 'var(--sap-font-size-small)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color-secondary)'
                    }}>
                      Passengers
                    </span>
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    {booking.passenger_count} passenger{booking.passenger_count !== 1 ? 's' : ''}
                  </div>
                </div>

                {/* Destination */}
                {booking.destination && (
                  <div>
                    <div style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      marginBottom: 'var(--sap-space-xs)'
                    }}>
                      <MapPin size={16} color="var(--sap-icon-color)" />
                      <span style={{
                        fontSize: 'var(--sap-font-size-small)',
                        fontWeight: 'var(--sap-font-weight-medium)',
                        color: 'var(--sap-text-color-secondary)'
                      }}>
                        Destination
                      </span>
                    </div>
                    <div style={{
                      fontSize: 'var(--sap-font-size-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {booking.destination}
                    </div>
                  </div>
                )}

                {/* Pickup/Dropoff */}
                {(booking.pickup_location || booking.dropoff_location) && (
                  <div>
                    <div style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      marginBottom: 'var(--sap-space-xs)'
                    }}>
                      <MapPin size={16} color="var(--sap-icon-color)" />
                      <span style={{
                        fontSize: 'var(--sap-font-size-small)',
                        fontWeight: 'var(--sap-font-weight-medium)',
                        color: 'var(--sap-text-color-secondary)'
                      }}>
                        Locations
                      </span>
                    </div>
                    {booking.pickup_location && (
                      <div style={{
                        fontSize: 'var(--sap-font-size-medium)',
                        color: 'var(--sap-text-color)',
                        marginBottom: '4px'
                      }}>
                        <strong>Pickup:</strong> {booking.pickup_location}
                      </div>
                    )}
                    {booking.dropoff_location && (
                      <div style={{
                        fontSize: 'var(--sap-font-size-medium)',
                        color: 'var(--sap-text-color)'
                      }}>
                        <strong>Dropoff:</strong> {booking.dropoff_location}
                      </div>
                    )}
                  </div>
                )}

                {/* Mileage */}
                {(booking.estimated_mileage || booking.actual_mileage) && (
                  <div>
                    <div style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      marginBottom: 'var(--sap-space-xs)'
                    }}>
                      <Car size={16} color="var(--sap-icon-color)" />
                      <span style={{
                        fontSize: 'var(--sap-font-size-small)',
                        fontWeight: 'var(--sap-font-weight-medium)',
                        color: 'var(--sap-text-color-secondary)'
                      }}>
                        Mileage
                      </span>
                    </div>
                    {booking.estimated_mileage && (
                      <div style={{
                        fontSize: 'var(--sap-font-size-medium)',
                        color: 'var(--sap-text-color)',
                        marginBottom: '4px'
                      }}>
                        <strong>Estimated:</strong> {booking.estimated_mileage} km
                      </div>
                    )}
                    {booking.actual_mileage && (
                      <div style={{
                        fontSize: 'var(--sap-font-size-medium)',
                        color: 'var(--sap-text-color)'
                      }}>
                        <strong>Actual:</strong> {booking.actual_mileage} km
                      </div>
                    )}
                  </div>
                )}

                {/* Fuel */}
                {(booking.fuel_card_required || booking.fuel_consumed) && (
                  <div>
                    <div style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      marginBottom: 'var(--sap-space-xs)'
                    }}>
                      <Fuel size={16} color="var(--sap-icon-color)" />
                      <span style={{
                        fontSize: 'var(--sap-font-size-small)',
                        fontWeight: 'var(--sap-font-weight-medium)',
                        color: 'var(--sap-text-color-secondary)'
                      }}>
                        Fuel
                      </span>
                    </div>
                    <div style={{
                      fontSize: 'var(--sap-font-size-medium)',
                      color: 'var(--sap-text-color)',
                      marginBottom: '4px'
                    }}>
                      <strong>Card Required:</strong> {booking.fuel_card_required ? 'Yes' : 'No'}
                    </div>
                    {booking.fuel_consumed && (
                      <div style={{
                        fontSize: 'var(--sap-font-size-medium)',
                        color: 'var(--sap-text-color)'
                      }}>
                        <strong>Consumed:</strong> {booking.fuel_consumed} L
                      </div>
                    )}
                  </div>
                )}
              </div>

              {/* Special Requirements */}
              {booking.special_requirements && booking.special_requirements.length > 0 && (
                <div style={{
                  marginTop: 'var(--sap-space-md)',
                  padding: 'var(--sap-space-md)',
                  backgroundColor: 'var(--sap-background-color-secondary)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-border-color)'
                }}>
                  <h4 style={{
                    margin: '0 0 var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Special Requirements
                  </h4>
                  <ul style={{
                    margin: 0,
                    paddingLeft: '20px',
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    {booking.special_requirements.map((req, index) => (
                      <li key={index}>{req}</li>
                    ))}
                  </ul>
                </div>
              )}

              {/* Trip Notes */}
              {booking.trip_notes && (
                <div style={{
                  marginTop: 'var(--sap-space-md)',
                  padding: 'var(--sap-space-md)',
                  backgroundColor: 'var(--sap-background-color-secondary)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-border-color)'
                }}>
                  <h4 style={{
                    margin: '0 0 var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Trip Notes
                  </h4>
                  <p style={{
                    margin: 0,
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)',
                    lineHeight: 1.5
                  }}>
                    {booking.trip_notes}
                  </p>
                </div>
              )}
            </div>

            {/* Status Messages */}
            {(booking.rejection_reason || booking.cancellation_reason) && (
              <div style={{
                backgroundColor: 'var(--sap-status-error-background)',
                border: '1px solid var(--sap-status-error)',
                borderRadius: 'var(--sap-border-radius)',
                padding: 'var(--sap-space-lg)',
                display: 'flex',
                alignItems: 'flex-start',
                gap: 'var(--sap-space-sm)'
              }}>
                <AlertCircle size={20} color="var(--sap-status-error)" />
                <div>
                  <h4 style={{
                    margin: '0 0 8px',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-status-error)'
                  }}>
                    {booking.rejection_reason ? 'Booking Rejected' : 'Booking Cancelled'}
                  </h4>
                  <p style={{
                    margin: 0,
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    {booking.rejection_reason || booking.cancellation_reason}
                  </p>
                </div>
              </div>
            )}
          </div>

          {/* Right Column - Resource Details */}
          <div style={{
            display: 'flex',
            flexDirection: 'column',
            gap: 'var(--sap-space-lg)'
          }}>
            {/* Vehicle Information */}
            {booking.vehicle && (
              <div style={{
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
                  Vehicle
                </h3>
                <div style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-sm)',
                  marginBottom: 'var(--sap-space-sm)'
                }}>
                  <Car size={24} color="var(--sap-icon-color)" />
                  <div>
                    <div style={{
                      fontSize: 'var(--sap-font-size-large)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      {booking.vehicle.registration_number}
                    </div>
                    <div style={{
                      fontSize: 'var(--sap-font-size-medium)',
                      color: 'var(--sap-text-color-secondary)'
                    }}>
                      {booking.vehicle.make_model}
                    </div>
                  </div>
                </div>
                <div style={{
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  Capacity: {booking.vehicle.passenger_capacity} passengers
                </div>
              </div>
            )}

            {/* Pool Information */}
            {booking.pool && (
              <div style={{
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
                  Vehicle Pool
                </h3>
                <div style={{
                  fontSize: 'var(--sap-font-size-medium)',
                  color: 'var(--sap-text-color)'
                }}>
                  {booking.pool.name}
                </div>
              </div>
            )}

            {/* Driver Information */}
            {booking.driver && (
              <div style={{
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
                  Driver
                </h3>
                <div style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-sm)'
                }}>
                  <User size={24} color="var(--sap-icon-color)" />
                  <div style={{
                    fontSize: 'var(--sap-font-size-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    {booking.driver.name}
                  </div>
                </div>
              </div>
            )}

            {/* Booking Timeline */}
            <div style={{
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
                Timeline
              </h3>
              <div style={{
                display: 'flex',
                flexDirection: 'column',
                gap: 'var(--sap-space-sm)'
              }}>
                <div style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-sm)',
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  <Clock size={16} />
                  <span>Created: {formatDate(booking.created_at)}</span>
                </div>
                {booking.approved_at && (
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-status-success)'
                  }}>
                    <CheckCircle size={16} />
                    <span>Approved: {formatDate(booking.approved_at)}</span>
                  </div>
                )}
                {booking.dispatched_at && (
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-status-information)'
                  }}>
                    <Car size={16} />
                    <span>Dispatched: {formatDate(booking.dispatched_at)}</span>
                  </div>
                )}
                {booking.returned_at && (
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-status-success)'
                  }}>
                    <CheckCircle size={16} />
                    <span>Completed: {formatDate(booking.returned_at)}</span>
                  </div>
                )}
                {booking.rejected_at && (
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-status-error)'
                  }}>
                    <X size={16} />
                    <span>Rejected: {formatDate(booking.rejected_at)}</span>
                  </div>
                )}
                {booking.cancelled_at && (
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-status-error)'
                  }}>
                    <X size={16} />
                    <span>Cancelled: {formatDate(booking.cancelled_at)}</span>
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>
      </div>
    </AuthenticatedLayout>
  );
}