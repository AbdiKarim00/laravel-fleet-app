import React, { useState, useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import { X, Calendar, Clock, Repeat, AlertCircle, Info } from 'lucide-react';
import { format, addDays, addWeeks, addMonths, eachDayOfInterval } from 'date-fns';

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

interface RecurringBookingModalProps {
  isOpen: boolean;
  onClose: () => void;
  pools: Pool[];
  onSuccess?: () => void;
}

interface RecurringPattern {
  frequency: 'daily' | 'weekly' | 'monthly';
  interval: number;
  daysOfWeek?: number[];
  endType: 'date' | 'occurrences';
  endDate?: string;
  occurrences?: number;
}

interface RecurringBookingData {
  vehicle_id: string;
  pool_id: string;
  start_datetime: string;
  end_datetime: string;
  purpose: string;
  destination: string;
  passenger_count: number;
  priority_level: string;
  recurring_pattern: RecurringPattern;
}

const RecurringBookingModal: React.FC<RecurringBookingModalProps> = ({
  isOpen,
  onClose,
  pools,
  onSuccess
}) => {
  const [selectedPool, setSelectedPool] = useState<Pool | null>(null);
  const [availableVehicles, setAvailableVehicles] = useState<Vehicle[]>([]);
  const [previewDates, setPreviewDates] = useState<Date[]>([]);

  const { data, setData, post, processing, errors, reset } = useForm<RecurringBookingData>({
    vehicle_id: '',
    pool_id: '',
    start_datetime: '',
    end_datetime: '',
    purpose: 'official',
    destination: '',
    passenger_count: 1,
    priority_level: 'medium',
    recurring_pattern: {
      frequency: 'weekly',
      interval: 1,
      daysOfWeek: [1], // Monday
      endType: 'occurrences',
      occurrences: 4
    }
  });

  // Set default times
  useEffect(() => {
    if (isOpen && !data.start_datetime) {
      const nextMonday = new Date();
      const daysUntilMonday = (1 + 7 - nextMonday.getDay()) % 7 || 7;
      nextMonday.setDate(nextMonday.getDate() + daysUntilMonday);
      nextMonday.setHours(9, 0, 0, 0);
      
      const endTime = new Date(nextMonday);
      endTime.setHours(17, 0, 0, 0);

      setData({
        ...data,
        start_datetime: nextMonday.toISOString().slice(0, 16),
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
      setData('vehicle_id', '');
    }
  }, [data.pool_id]);

  // Generate preview dates
  useEffect(() => {
    if (data.start_datetime && data.recurring_pattern) {
      const dates = generateRecurringDates(
        new Date(data.start_datetime),
        data.recurring_pattern
      );
      setPreviewDates(dates.slice(0, 10)); // Show first 10 occurrences
    }
  }, [data.start_datetime, data.recurring_pattern]);

  const generateRecurringDates = (startDate: Date, pattern: RecurringPattern): Date[] => {
    const dates: Date[] = [];
    let currentDate = new Date(startDate);
    let count = 0;
    const maxOccurrences = pattern.endType === 'occurrences' ? pattern.occurrences || 1 : 52;
    const endDate = pattern.endType === 'date' && pattern.endDate ? new Date(pattern.endDate) : null;

    while (count < maxOccurrences && (!endDate || currentDate <= endDate)) {
      if (pattern.frequency === 'daily') {
        dates.push(new Date(currentDate));
        currentDate = addDays(currentDate, pattern.interval);
      } else if (pattern.frequency === 'weekly') {
        if (pattern.daysOfWeek && pattern.daysOfWeek.length > 0) {
          // For weekly, generate dates for each selected day of the week
          const weekStart = new Date(currentDate);
          weekStart.setDate(weekStart.getDate() - weekStart.getDay()); // Start of week (Sunday)
          
          pattern.daysOfWeek.forEach(dayOfWeek => {
            const dateForDay = new Date(weekStart);
            dateForDay.setDate(weekStart.getDate() + dayOfWeek);
            dateForDay.setHours(startDate.getHours(), startDate.getMinutes(), 0, 0);
            
            if (dateForDay >= startDate && (!endDate || dateForDay <= endDate) && count < maxOccurrences) {
              dates.push(new Date(dateForDay));
              count++;
            }
          });
          
          currentDate = addWeeks(currentDate, pattern.interval);
        }
      } else if (pattern.frequency === 'monthly') {
        dates.push(new Date(currentDate));
        currentDate = addMonths(currentDate, pattern.interval);
      }
      
      if (pattern.frequency !== 'weekly') {
        count++;
      }
    }

    return dates;
  };

  const handleRecurringPatternChange = (field: keyof RecurringPattern, value: any) => {
    setData('recurring_pattern', {
      ...data.recurring_pattern,
      [field]: value
    });
  };

  const handleDayOfWeekToggle = (dayOfWeek: number) => {
    const currentDays = data.recurring_pattern.daysOfWeek || [];
    const newDays = currentDays.includes(dayOfWeek)
      ? currentDays.filter(d => d !== dayOfWeek)
      : [...currentDays, dayOfWeek].sort();
    
    handleRecurringPatternChange('daysOfWeek', newDays);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    post('/fleet-management/bookings/recurring', {
      onSuccess: () => {
        reset();
        onSuccess?.();
        onClose();
      }
    });
  };

  const handleClose = () => {
    reset();
    onClose();
  };

  if (!isOpen) return null;

  const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  const totalOccurrences = previewDates.length;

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
        maxWidth: '900px',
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
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <Repeat size={20} color="var(--sap-icon-color)" />
            <h2 style={{
              margin: 0,
              fontSize: 'var(--sap-font-size-xl)',
              fontWeight: 'var(--sap-font-weight-semibold)',
              color: 'var(--sap-text-color)'
            }}>
              Create Recurring Booking
            </h2>
          </div>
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
            <div style={{
              display: 'grid',
              gridTemplateColumns: '1fr 1fr',
              gap: 'var(--sap-space-lg)'
            }}>
              {/* Left Column - Basic Details */}
              <div>
                <h3 style={{
                  margin: '0 0 var(--sap-space-md)',
                  fontSize: 'var(--sap-font-size-large)',
                  fontWeight: 'var(--sap-font-weight-semibold)',
                  color: 'var(--sap-text-color)'
                }}>
                  Booking Details
                </h3>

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
                        {vehicle.registration_number} - {vehicle.make_model}
                      </option>
                    ))}
                  </select>
                </div> 
               {/* Time Selection */}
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
                      Start Time *
                    </label>
                    <input
                      type="datetime-local"
                      value={data.start_datetime}
                      onChange={(e) => setData('start_datetime', e.target.value)}
                      required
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
                      End Time *
                    </label>
                    <input
                      type="datetime-local"
                      value={data.end_datetime}
                      onChange={(e) => setData('end_datetime', e.target.value)}
                      required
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

                {/* Purpose and Other Details */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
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
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  >
                    <option value="official">Official Business</option>
                    <option value="transport">Staff Transport</option>
                    <option value="delivery">Delivery/Pickup</option>
                    <option value="training">Training/Education</option>
                  </select>
                </div>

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
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  />
                </div>

                <div style={{
                  display: 'grid',
                  gridTemplateColumns: '1fr 1fr',
                  gap: 'var(--sap-space-sm)'
                }}>
                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      Passengers *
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
                      Priority *
                    </label>
                    <select
                      value={data.priority_level}
                      onChange={(e) => setData('priority_level', e.target.value)}
                      required
                      style={{
                        width: '100%',
                        padding: 'var(--sap-space-sm)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        fontSize: 'var(--sap-font-size-medium)',
                        backgroundColor: 'var(--sap-background-color)'
                      }}
                    >
                      <option value="low">Low</option>
                      <option value="medium">Medium</option>
                      <option value="high">High</option>
                      <option value="urgent">Urgent</option>
                    </select>
                  </div>
                </div>
              </div>

              {/* Right Column - Recurring Pattern */}
              <div>
                <h3 style={{
                  margin: '0 0 var(--sap-space-md)',
                  fontSize: 'var(--sap-font-size-large)',
                  fontWeight: 'var(--sap-font-weight-semibold)',
                  color: 'var(--sap-text-color)'
                }}>
                  Recurring Pattern
                </h3>

                {/* Frequency */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Frequency *
                  </label>
                  <select
                    value={data.recurring_pattern.frequency}
                    onChange={(e) => handleRecurringPatternChange('frequency', e.target.value)}
                    style={{
                      width: '100%',
                      padding: 'var(--sap-space-sm)',
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-medium)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  >
                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="monthly">Monthly</option>
                  </select>
                </div>

                {/* Interval */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Every {data.recurring_pattern.interval} {data.recurring_pattern.frequency === 'daily' ? 'day(s)' : data.recurring_pattern.frequency === 'weekly' ? 'week(s)' : 'month(s)'}
                  </label>
                  <input
                    type="number"
                    min="1"
                    max="12"
                    value={data.recurring_pattern.interval}
                    onChange={(e) => handleRecurringPatternChange('interval', parseInt(e.target.value) || 1)}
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
           {/* Days of Week (for weekly) */}
                {data.recurring_pattern.frequency === 'weekly' && (
                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      Days of Week *
                    </label>
                    <div style={{
                      display: 'grid',
                      gridTemplateColumns: 'repeat(7, 1fr)',
                      gap: 'var(--sap-space-xs)'
                    }}>
                      {dayNames.map((day, index) => (
                        <button
                          key={index}
                          type="button"
                          onClick={() => handleDayOfWeekToggle(index)}
                          style={{
                            padding: 'var(--sap-space-xs)',
                            border: '1px solid var(--sap-border-color)',
                            borderRadius: 'var(--sap-border-radius)',
                            backgroundColor: (data.recurring_pattern.daysOfWeek || []).includes(index)
                              ? 'var(--sap-button-primary-background)'
                              : 'var(--sap-background-color)',
                            color: (data.recurring_pattern.daysOfWeek || []).includes(index)
                              ? 'var(--sap-button-primary-text)'
                              : 'var(--sap-text-color)',
                            fontSize: 'var(--sap-font-size-small)',
                            cursor: 'pointer',
                            transition: 'all 0.2s ease'
                          }}
                        >
                          {day}
                        </button>
                      ))}
                    </div>
                  </div>
                )}

                {/* End Type */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                  <label style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-medium)',
                    color: 'var(--sap-text-color)'
                  }}>
                    End Condition *
                  </label>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    <label style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      cursor: 'pointer'
                    }}>
                      <input
                        type="radio"
                        name="endType"
                        value="occurrences"
                        checked={data.recurring_pattern.endType === 'occurrences'}
                        onChange={(e) => handleRecurringPatternChange('endType', e.target.value)}
                      />
                      <span>After</span>
                      <input
                        type="number"
                        min="1"
                        max="52"
                        value={data.recurring_pattern.occurrences || 4}
                        onChange={(e) => handleRecurringPatternChange('occurrences', parseInt(e.target.value) || 4)}
                        disabled={data.recurring_pattern.endType !== 'occurrences'}
                        style={{
                          width: '60px',
                          padding: '4px',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          fontSize: 'var(--sap-font-size-small)',
                          backgroundColor: 'var(--sap-background-color)'
                        }}
                      />
                      <span>occurrences</span>
                    </label>

                    <label style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      cursor: 'pointer'
                    }}>
                      <input
                        type="radio"
                        name="endType"
                        value="date"
                        checked={data.recurring_pattern.endType === 'date'}
                        onChange={(e) => handleRecurringPatternChange('endType', e.target.value)}
                      />
                      <span>Until</span>
                      <input
                        type="date"
                        value={data.recurring_pattern.endDate || ''}
                        onChange={(e) => handleRecurringPatternChange('endDate', e.target.value)}
                        disabled={data.recurring_pattern.endType !== 'date'}
                        style={{
                          padding: '4px',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          fontSize: 'var(--sap-font-size-small)',
                          backgroundColor: 'var(--sap-background-color)'
                        }}
                      />
                    </label>
                  </div>
                </div>

                {/* Preview */}
                <div style={{
                  padding: 'var(--sap-space-md)',
                  backgroundColor: 'var(--sap-background-color-secondary)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--sap-border-color)'
                }}>
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    marginBottom: 'var(--sap-space-sm)'
                  }}>
                    <Info size={16} color="var(--sap-status-information)" />
                    <h4 style={{
                      margin: 0,
                      fontSize: 'var(--sap-font-size-medium)',
                      fontWeight: 'var(--sap-font-weight-medium)',
                      color: 'var(--sap-text-color)'
                    }}>
                      Preview ({totalOccurrences} bookings)
                    </h4>
                  </div>
                  
                  <div style={{
                    maxHeight: '200px',
                    overflowY: 'auto',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color-secondary)'
                  }}>
                    {previewDates.length > 0 ? (
                      <div style={{ display: 'flex', flexDirection: 'column', gap: '2px' }}>
                        {previewDates.map((date, index) => (
                          <div key={index}>
                            {index + 1}. {format(date, 'EEEE, MMMM dd, yyyy')}
                          </div>
                        ))}
                        {totalOccurrences > 10 && (
                          <div style={{ fontStyle: 'italic', marginTop: 'var(--sap-space-xs)' }}>
                            ... and {totalOccurrences - 10} more
                          </div>
                        )}
                      </div>
                    ) : (
                      <div style={{ fontStyle: 'italic' }}>
                        Configure the pattern to see preview
                      </div>
                    )}
                  </div>
                </div>
              </div>
            </div>
          </div>

          {/* Footer */}
          <div style={{
            padding: 'var(--sap-space-md)',
            borderTop: '1px solid var(--sap-border-color)',
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center'
          }}>
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              <AlertCircle size={16} />
              <span>This will create {totalOccurrences} individual bookings</span>
            </div>

            <div style={{
              display: 'flex',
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
                disabled={processing || totalOccurrences === 0}
                style={{
                  padding: 'var(--sap-space-sm) var(--sap-space-md)',
                  backgroundColor: 'var(--sap-button-primary-background)',
                  color: 'white',
                  border: 'none',
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-size-medium)',
                  cursor: (processing || totalOccurrences === 0) ? 'not-allowed' : 'pointer',
                  opacity: (processing || totalOccurrences === 0) ? 0.6 : 1
                }}
              >
                {processing ? 'Creating...' : `Create ${totalOccurrences} Bookings`}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  );
};

export default RecurringBookingModal;