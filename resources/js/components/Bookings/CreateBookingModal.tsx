import React, { useState, useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import { X, Calendar, Clock, MapPin, Users, Car, AlertCircle } from 'lucide-react';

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

interface CreateBookingModalProps {
  isOpen: boolean;
  onClose: () => void;
  pools: Pool[];
  drivers: Driver[];
  departments: Department[];
  onSuccess?: () => void;
}

interface BookingFormData {
  vehicle_id: string;
  pool_id: string;
  driver_id: string;
  department_id: string;
  start_datetime: string;
  end_datetime: string;
  purpose: string;
  destination: string;
  passenger_count: number;
  special_requirements: string[];
  pickup_location: string;
  dropoff_location: string;
  estimated_mileage: number;
  fuel_card_required: boolean;
  priority_level: string;
  booking_type: string;
}

const CreateBookingModal: React.FC<CreateBookingModalProps> = ({
  isOpen,
  onClose,
  pools,
  drivers,
  departments,
  onSuccess
}) => {
  const [selectedPool, setSelectedPool] = useState<Pool | null>(null);
  const [availableVehicles, setAvailableVehicles] = useState<Vehicle[]>([]);
  const [conflicts, setConflicts] = useState<any[]>([]);
  const [checkingConflicts, setCheckingConflicts] = useState(false);

  const { data, setData, post, processing, errors, reset } = useForm<BookingFormData>({
    vehicle_id: '',
    pool_id: '',
    driver_id: '',
    department_id: '',
    start_datetime: '',
    end_datetime: '',
    purpose: 'official',
    destination: '',
    passenger_count: 1,
    special_requirements: [],
    pickup_location: '',
    dropoff_location: '',
    estimated_mileage: 0,
    fuel_card_required: false,
    priority_level: 'medium',
    booking_type: 'single'
  });

  // Set default start time to next hour
  useEffect(() => {
    if (isOpen && !data.start_datetime) {
      const nextHour = new Date();
      nextHour.setHours(nextHour.getHours() + 1, 0, 0, 0);
      const endTime = new Date(nextHour);
      endTime.setHours(endTime.getHours() + 2);

      setData({
        ...data,
        start_datetime: nextHour.toISOString().slice(0, 16),
        end_datetime: endTime.toISOString().slice(0, 16)
      });
    }
  }, [isOpen]);

  // Update available vehicles when pool changes
  useEffect(() => {
    if (data.pool_id) {
      const pool = pools.find(p => p.id.toString() === data.pool_id);
      setSelectedPool(pool || null);
      setAvailableVehicles(pool?.vehicles || []);
      setData('vehicle_id', ''); // Reset vehicle selection
    }
  }, [data.pool_id]);

  // Check for conflicts when vehicle and dates change
  useEffect(() => {
    if (data.vehicle_id && data.start_datetime && data.end_datetime) {
      checkConflicts();
    }
  }, [data.vehicle_id, data.start_datetime, data.end_datetime]);

  const checkConflicts = async () => {
    if (!data.vehicle_id || !data.start_datetime || !data.end_datetime) return;

    setCheckingConflicts(true);
    try {
      const response = await fetch(`/fleet-management/bookings/conflicts?vehicle_id=${data.vehicle_id}&start_datetime=${data.start_datetime}&end_datetime=${data.end_datetime}`);
      const result = await response.json();
      setConflicts(result.conflicts || []);
    } catch (error) {
      console.error('Error checking conflicts:', error);
    } finally {
      setCheckingConflicts(false);
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    post('/fleet-management/bookings', {
      onSuccess: () => {
        reset();
        onSuccess?.();
        onClose();
      }
    });
  };

  const handleClose = () => {
    reset();
    setConflicts([]);
    onClose();
  };

  if (!isOpen) return null;

  const purposeOptions = [
    { value: 'official', label: 'Official Business' },
    { value: 'transport', label: 'Staff Transport' },
    { value: 'delivery', label: 'Delivery/Pickup' },
    { value: 'maintenance', label: 'Maintenance Work' },
    { value: 'emergency', label: 'Emergency Response' },
    { value: 'training', label: 'Training/Education' }
  ];

  const priorityOptions = [
    { value: 'low', label: 'Low' },
    { value: 'medium', label: 'Medium' },
    { value: 'high', label: 'High' },
    { value: 'urgent', label: 'Urgent' }
  ];

  return (
    <div style={{
      position: 'fixed',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      backgroundColor: 'rgba(0, 0, 0, 0.5)',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      zIndex: 1000,
      padding: 'var(--sap-space-md)'
    }}>
      <div style={{
        backgroundColor: 'var(--sap-background-color)',
        borderRadius: 'var(--sap-border-radius)',
        boxShadow: 'var(--sap-shadow-level-3)',
        width: '100%',
        maxWidth: '800px',
        maxHeight: '90vh',
        overflow: 'hidden',
        display: 'flex',
        flexDirection: 'column'
      }}>
        {/* Header */}
        <div style={{
          padding: 'var(--sap-space-md)',
          borderBottom: '1px solid var(--sap-border-color)',
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center'
        }}>
          <h2 style={{
            margin: 0,
            fontSize: 'var(--sap-font-size-xl)',
            fontWeight: 'var(--sap-font-weight-semibold)',
            color: 'var(--sap-text-color)'
          }}>
            Create Vehicle Booking
          </h2>
          <button
            onClick={handleClose}
            style={{
              background: 'none',
              border: 'none',
              cursor: 'pointer',
              padding: 'var(--sap-space-xs)',
              borderRadius: 'var(--sap-border-radius)',
              color: 'var(--sap-icon-color)'
            }}
          >
            <X size={20} />
          </button>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} style={{ flex: 1, overflow: 'auto' }}>
          <div style={{ padding: 'var(--sap-space-md)' }}>
            {/* Conflicts Warning */}
            {conflicts.length > 0 && (
              <div style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-status-error-background)',
                border: '1px solid var(--sap-status-error)',
                borderRadius: 'var(--sap-border-radius)',
                marginBottom: 'var(--sap-space-md)',
                display: 'flex',
                alignItems: 'flex-start',
                gap: 'var(--sap-space-sm)'
              }}>
                <AlertCircle size={20} color="var(--sap-status-error)" />
                <div>
                  <h4 style={{ margin: '0 0 8px', color: 'var(--sap-status-error)' }}>
                    Booking Conflicts Detected
                  </h4>
                  <p style={{ margin: '0 0 8px', fontSize: 'var(--sap-font-size-small)' }}>
                    The selected vehicle has conflicting bookings:
                  </p>
                  <ul style={{ margin: 0, paddingLeft: '20px' }}>
                    {conflicts.map((conflict, index) => (
                      <li key={index} style={{ fontSize: 'var(--sap-font-size-small)' }}>
                        {conflict.booking_number} ({new Date(conflict.start_datetime).toLocaleString()} - {new Date(conflict.end_datetime).toLocaleString()})
                      </li>
                    ))}
                  </ul>
                </div>
              </div>
            )}

            <div style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))',
              gap: 'var(--sap-space-md)'
            }}>
              {/* Left Column */}
              <div>
                {/* Pool Selection */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Vehicle Pool *
                  </label>
                  <select
                    value={data.pool_id}
                    onChange={(e) => setData('pool_id', e.target.value)}
                    required
                    style={{
                      width: '100%',
                      padding: 'var(--sap-space-sm)',
                      border: `1px solid ${errors.pool_id ? 'var(--sap-status-error)' : 'var(--sap-border-color)'}`,
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  >
                    <option value="">Select a pool</option>
                    {pools.map(pool => (
                      <option key={pool.id} value={pool.id}>
                        {pool.name} ({pool.vehicles.length} vehicles)
                      </option>
                    ))}
                  </select>
                  {errors.pool_id && (
                    <div style={{ color: 'var(--sap-status-error)', fontSize: 'var(--sap-font-size-small)', marginTop: '4px' }}>
                      {errors.pool_id}
                    </div>
                  )}
                </div>

                {/* Vehicle Selection */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Vehicle *
                  </label>
                  <select
                    value={data.vehicle_id}
                    onChange={(e) => setData('vehicle_id', e.target.value)}
                    required
                    disabled={!data.pool_id}
                    style={{
                      width: '100%',
                      padding: 'var(--sap-space-sm)',
                      border: `1px solid ${errors.vehicle_id ? 'var(--sap-status-error)' : 'var(--sap-border-color)'}`,
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      backgroundColor: 'var(--sap-background-color)',
                      opacity: !data.pool_id ? 0.6 : 1
                    }}
                  >
                    <option value="">Select a vehicle</option>
                    {availableVehicles.map(vehicle => (
                      <option key={vehicle.id} value={vehicle.id}>
                        {vehicle.registration_number} - {vehicle.make_model} (Capacity: {vehicle.passenger_capacity})
                      </option>
                    ))}
                  </select>
                  {errors.vehicle_id && (
                    <div style={{ color: 'var(--sap-status-error)', fontSize: 'var(--sap-font-size-small)', marginTop: '4px' }}>
                      {errors.vehicle_id}
                    </div>
                  )}
                </div>

                {/* Date and Time */}
                <div style={{
                  display: 'grid',
                  gridTemplateColumns: '1fr 1fr',
                  gap: 'var(--sap-space-sm)',
                  marginBottom: 'var(--sap-space-md)'
                }}>
                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      Start Date & Time *
                    </label>
                    <input
                      type="datetime-local"
                      value={data.start_datetime}
                      onChange={(e) => setData('start_datetime', e.target.value)}
                      required
                      style={{
                        width: '100%',
                        padding: 'var(--sap-space-sm)',
                        border: `1px solid ${errors.start_datetime ? 'var(--sap-status-error)' : 'var(--sap-border-color)'}`,
                        borderRadius: 'var(--sap-border-radius)',
                        fontSize: 'var(--sap-font-size-medium)',
                        backgroundColor: 'var(--sap-background-color)'
                      }}
                    />
                    {errors.start_datetime && (
                      <div style={{ color: 'var(--sap-status-error)', fontSize: 'var(--sap-font-size-small)', marginTop: '4px' }}>
                        {errors.start_datetime}
                      </div>
                    )}
                  </div>

                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      End Date & Time *
                    </label>
                    <input
                      type="datetime-local"
                      value={data.end_datetime}
                      onChange={(e) => setData('end_datetime', e.target.value)}
                      required
                      style={{
                        width: '100%',
                        padding: 'var(--sap-space-sm)',
                        border: `1px solid ${errors.end_datetime ? 'var(--sap-status-error)' : 'var(--sap-border-color)'}`,
                        borderRadius: 'var(--sap-border-radius)',
                        fontSize: 'var(--sap-font-size-medium)',
                        backgroundColor: 'var(--sap-background-color)'
                      }}
                    />
                    {errors.end_datetime && (
                      <div style={{ color: 'var(--sap-status-error)', fontSize: 'var(--sap-font-size-small)', marginTop: '4px' }}>
                        {errors.end_datetime}
                      </div>
                    )}
                  </div>
                </div>

                {/* Purpose and Priority */}
                <div style={{
                  display: 'grid',
                  gridTemplateColumns: '1fr 1fr',
                  gap: 'var(--sap-space-sm)',
                  marginBottom: 'var(--sap-space-md)'
                }}>
                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      Purpose *
                    </label>
                    <select
                      value={data.purpose}
                      onChange={(e) => setData('purpose', e.target.value)}
                      required
                      style={{
                        width: '100%',
                        padding: 'var(--sap-space-sm)',
                        border: `1px solid ${errors.purpose ? 'var(--sap-status-error)' : 'var(--sap-border-color)'}`,
                        borderRadius: 'var(--sap-border-radius)',
                        fontSize: 'var(--sap-font-size-medium)',
                        backgroundColor: 'var(--sap-background-color)'
                      }}
                    >
                      {purposeOptions.map(option => (
                        <option key={option.value} value={option.value}>
                          {option.label}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      Priority *
                    </label>
                    <select
                      value={data.priority_level}
                      onChange={(e) => setData('priority_level', e.target.value)}
                      required
                      style={{
                        width: '100%',
                        padding: 'var(--sap-space-sm)',
                        border: `1px solid ${errors.priority_level ? 'var(--sap-status-error)' : 'var(--sap-border-color)'}`,
                        borderRadius: 'var(--sap-border-radius)',
                        fontSize: 'var(--sap-font-size-medium)',
                        backgroundColor: 'var(--sap-background-color)'
                      }}
                    >
                      {priorityOptions.map(option => (
                        <option key={option.value} value={option.value}>
                          {option.label}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>
              </div>

              {/* Right Column */}
              <div>
                {/* Destination */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Destination
                  </label>
                  <input
                    type="text"
                    value={data.destination}
                    onChange={(e) => setData('destination', e.target.value)}
                    placeholder="Enter destination"
                    style={{
                      width: '100%',
                      padding: 'var(--sap-space-sm)',
                      border: `1px solid ${errors.destination ? 'var(--sap-status-error)' : 'var(--sap-border-color)'}`,
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  />
                </div>

                {/* Passenger Count */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Number of Passengers *
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="20"
                    value={data.passenger_count}
                    onChange={(e) => setData('passenger_count', parseInt(e.target.value) || 1)}
                    required
                    style={{
                      width: '100%',
                      padding: 'var(--sap-space-sm)',
                      border: `1px solid ${errors.passenger_count ? 'var(--sap-status-error)' : 'var(--sap-border-color)'}`,
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  />
                </div>

                {/* Pickup and Dropoff */}
                <div style={{
                  display: 'grid',
                  gridTemplateColumns: '1fr 1fr',
                  gap: 'var(--sap-space-sm)',
                  marginBottom: 'var(--sap-space-md)'
                }}>
                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      Pickup Location
                    </label>
                    <input
                      type="text"
                      value={data.pickup_location}
                      onChange={(e) => setData('pickup_location', e.target.value)}
                      placeholder="Pickup location"
                      style={{
                        width: '100%',
                        padding: 'var(--sap-space-sm)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        fontSize: 'var(--sap-font-size-medium)',
                        backgroundColor: 'var(--sap-background-color)'
                      }}
                    />
                  </div>

                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      Dropoff Location
                    </label>
                    <input
                      type="text"
                      value={data.dropoff_location}
                      onChange={(e) => setData('dropoff_location', e.target.value)}
                      placeholder="Dropoff location"
                      style={{
                        width: '100%',
                        padding: 'var(--sap-space-sm)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        fontSize: 'var(--sap-font-size-medium)',
                        backgroundColor: 'var(--sap-background-color)'
                      }}
                    />
                  </div>
                </div>

                {/* Estimated Mileage */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Estimated Mileage (km)
                  </label>
                  <input
                    type="number"
                    min="0"
                    step="0.1"
                    value={data.estimated_mileage}
                    onChange={(e) => setData('estimated_mileage', parseFloat(e.target.value) || 0)}
                    placeholder="0"
                    style={{
                      width: '100%',
                      padding: 'var(--sap-space-sm)',
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  />
                </div>

                {/* Fuel Card Required */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)',
                    cursor: 'pointer'
                  }}>
                    <input
                      type="checkbox"
                      checked={data.fuel_card_required}
                      onChange={(e) => setData('fuel_card_required', e.target.checked)}
                      style={{
                        width: '16px',
                        height: '16px'
                      }}
                    />
                    Fuel card required
                  </label>
                </div>
              </div>
            </div>
          </div>

          {/* Footer */}
          <div style={{
            padding: 'var(--sap-space-md)',
            borderTop: '1px solid var(--sap-border-color)',
            display: 'flex',
            justifyContent: 'flex-end',
            gap: 'var(--sap-space-sm)'
          }}>
            <button
              type="button"
              onClick={handleClose}
              disabled={processing}
              style={{
                padding: 'var(--sap-space-sm) var(--sap-space-md)',
                backgroundColor: 'transparent',
                color: 'var(--sap-text-color)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-medium)',
                cursor: processing ? 'not-allowed' : 'pointer',
                opacity: processing ? 0.6 : 1
              }}
            >
              Cancel
            </button>
            <button
              type="submit"
              disabled={processing || conflicts.length > 0}
              style={{
                padding: 'var(--sap-space-sm) var(--sap-space-md)',
                backgroundColor: conflicts.length > 0 ? 'var(--sap-status-error)' : 'var(--sap-button-primary-background)',
                color: 'white',
                border: 'none',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-size-medium)',
                cursor: (processing || conflicts.length > 0) ? 'not-allowed' : 'pointer',
                opacity: (processing || conflicts.length > 0) ? 0.6 : 1
              }}
            >
              {processing ? 'Creating...' : conflicts.length > 0 ? 'Resolve Conflicts First' : 'Create Booking'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default CreateBookingModal;