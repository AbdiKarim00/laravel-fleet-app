import React, { useState, useRef, useEffect } from 'react';
import { Calendar, ChevronDown, X } from 'lucide-react';
import SAPButton from './SAPButton';

interface DateRangePreset {
  label: string;
  value: string;
  startDate: Date;
  endDate: Date;
}

interface SAPDateRangePickerProps {
  startDate?: Date;
  endDate?: Date;
  onDateChange: (startDate: Date | null, endDate: Date | null) => void;
  presets?: DateRangePreset[];
  maxDate?: Date;
  minDate?: Date;
  disabled?: boolean;
  className?: string;
  label?: string;
  helperText?: string;
  error?: string;
  placeholder?: string;
}

const DEFAULT_PRESETS: DateRangePreset[] = [
  {
    label: 'Last 7 days',
    value: 'last_7_days',
    startDate: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000),
    endDate: new Date()
  },
  {
    label: 'Last 30 days',
    value: 'last_30_days',
    startDate: new Date(Date.now() - 30 * 24 * 60 * 60 * 1000),
    endDate: new Date()
  },
  {
    label: 'Last 3 months',
    value: 'last_3_months',
    startDate: new Date(Date.now() - 90 * 24 * 60 * 60 * 1000),
    endDate: new Date()
  },
  {
    label: 'This year',
    value: 'this_year',
    startDate: new Date(new Date().getFullYear(), 0, 1),
    endDate: new Date()
  }
];

export default function SAPDateRangePicker({
  startDate,
  endDate,
  onDateChange,
  presets = DEFAULT_PRESETS,
  maxDate,
  minDate,
  disabled = false,
  className = '',
  label,
  helperText,
  error,
  placeholder = 'Select date range'
}: SAPDateRangePickerProps) {
  const [isOpen, setIsOpen] = useState(false);
  const [selectedStartDate, setSelectedStartDate] = useState<Date | null>(startDate || null);
  const [selectedEndDate, setSelectedEndDate] = useState<Date | null>(endDate || null);
  const [currentMonth, setCurrentMonth] = useState(new Date());
  const [selectingStart, setSelectingStart] = useState(true);
  const dropdownRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (dropdownRef.current && !dropdownRef.current.contains(event.target as Node)) {
        setIsOpen(false);
      }
    };

    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  const formatDate = (date: Date): string => {
    return date.toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  };

  const formatDateRange = (): string => {
    if (selectedStartDate && selectedEndDate) {
      return `${formatDate(selectedStartDate)} - ${formatDate(selectedEndDate)}`;
    }
    if (selectedStartDate) {
      return `${formatDate(selectedStartDate)} - Select end date`;
    }
    return placeholder;
  };

  const isDateInRange = (date: Date): boolean => {
    if (!selectedStartDate || !selectedEndDate) return false;
    return date >= selectedStartDate && date <= selectedEndDate;
  };

  const isDateSelected = (date: Date): boolean => {
    if (selectedStartDate && date.toDateString() === selectedStartDate.toDateString()) return true;
    if (selectedEndDate && date.toDateString() === selectedEndDate.toDateString()) return true;
    return false;
  };

  const isDateDisabled = (date: Date): boolean => {
    if (minDate && date < minDate) return true;
    if (maxDate && date > maxDate) return true;
    return false;
  };

  const handleDateClick = (date: Date) => {
    if (isDateDisabled(date)) return;

    if (selectingStart || !selectedStartDate) {
      setSelectedStartDate(date);
      setSelectedEndDate(null);
      setSelectingStart(false);
    } else {
      if (date < selectedStartDate) {
        setSelectedStartDate(date);
        setSelectedEndDate(selectedStartDate);
      } else {
        setSelectedEndDate(date);
      }
      setSelectingStart(true);
    }
  };

  const handlePresetClick = (preset: DateRangePreset) => {
    setSelectedStartDate(preset.startDate);
    setSelectedEndDate(preset.endDate);
    setSelectingStart(true);
  };

  const handleApply = () => {
    onDateChange(selectedStartDate, selectedEndDate);
    setIsOpen(false);
  };

  const handleClear = () => {
    setSelectedStartDate(null);
    setSelectedEndDate(null);
    setSelectingStart(true);
    onDateChange(null, null);
  };

  const navigateMonth = (direction: 'prev' | 'next') => {
    const newMonth = new Date(currentMonth);
    if (direction === 'prev') {
      newMonth.setMonth(newMonth.getMonth() - 1);
    } else {
      newMonth.setMonth(newMonth.getMonth() + 1);
    }
    setCurrentMonth(newMonth);
  };

  const getDaysInMonth = (date: Date): Date[] => {
    const year = date.getFullYear();
    const month = date.getMonth();
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const daysInMonth = lastDay.getDate();
    const startingDayOfWeek = firstDay.getDay();

    const days: Date[] = [];

    // Add empty cells for days before the first day of the month
    for (let i = 0; i < startingDayOfWeek; i++) {
      const prevDate = new Date(year, month, -startingDayOfWeek + i + 1);
      days.push(prevDate);
    }

    // Add days of the current month
    for (let day = 1; day <= daysInMonth; day++) {
      days.push(new Date(year, month, day));
    }

    // Add days from next month to fill the grid
    const remainingCells = 42 - days.length; // 6 rows × 7 days = 42 cells
    for (let day = 1; day <= remainingCells; day++) {
      days.push(new Date(year, month + 1, day));
    }

    return days;
  };

  const monthDays = getDaysInMonth(currentMonth);
  const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
  ];
  const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

  return (
    <div className={`sap-date-range-picker ${className}`} ref={dropdownRef}>
      {label && (
        <label className="sap-form-label" style={{ marginBottom: 'var(--sap-space-sm)' }}>
          {label}
        </label>
      )}

      {/* Input Field */}
      <div
        className="sap-date-range-input"
        onClick={() => !disabled && setIsOpen(!isOpen)}
        style={{
          position: 'relative',
          width: '100%',
          padding: 'var(--sap-space-sm) var(--sap-space-md)',
          border: `1px solid ${error ? 'var(--auth-error)' : 'var(--sap-border-color)'}`,
          borderRadius: 'var(--sap-border-radius)',
          backgroundColor: disabled ? 'var(--sap-background-disabled)' : 'var(--sap-background-color)',
          color: disabled ? 'var(--sap-text-disabled)' : 'var(--auth-gray-900)',
          cursor: disabled ? 'not-allowed' : 'pointer',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          fontSize: 'var(--sap-font-body)',
          transition: 'border-color 0.2s ease, box-shadow 0.2s ease'
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          <Calendar size={16} style={{ color: 'var(--auth-gray-400)' }} />
          <span style={{ color: selectedStartDate || selectedEndDate ? 'var(--auth-gray-900)' : 'var(--auth-gray-500)' }}>
            {formatDateRange()}
          </span>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
          {(selectedStartDate || selectedEndDate) && !disabled && (
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                handleClear();
              }}
              style={{
                background: 'none',
                border: 'none',
                padding: '2px',
                cursor: 'pointer',
                color: 'var(--auth-gray-400)',
                borderRadius: '2px'
              }}
            >
              <X size={14} />
            </button>
          )}
          <ChevronDown 
            size={16} 
            style={{ 
              color: 'var(--auth-gray-400)',
              transform: isOpen ? 'rotate(180deg)' : 'rotate(0deg)',
              transition: 'transform 0.2s ease'
            }} 
          />
        </div>
      </div>

      {helperText && !error && (
        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: 'var(--sap-space-xs)' }}>
          {helperText}
        </div>
      )}

      {error && (
        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-error)', marginTop: 'var(--sap-space-xs)' }}>
          {error}
        </div>
      )}

      {/* Dropdown */}
      {isOpen && (
        <div
          className="sap-date-range-dropdown"
          style={{
            position: 'absolute',
            top: '100%',
            left: 0,
            right: 0,
            zIndex: 1000,
            backgroundColor: 'var(--sap-background-color)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            boxShadow: 'var(--sap-elevation-2)',
            marginTop: 'var(--sap-space-xs)',
            padding: 'var(--sap-space-md)',
            minWidth: '320px'
          }}
        >
          <div style={{ display: 'flex', gap: 'var(--sap-space-md)' }}>
            {/* Presets */}
            <div style={{ minWidth: '140px' }}>
              <div style={{ 
                fontSize: 'var(--sap-font-caption)', 
                fontWeight: '600', 
                color: 'var(--auth-gray-700)',
                marginBottom: 'var(--sap-space-sm)',
                textTransform: 'uppercase',
                letterSpacing: '0.5px'
              }}>
                Quick Select
              </div>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                {presets.map((preset) => (
                  <button
                    key={preset.value}
                    type="button"
                    onClick={() => handlePresetClick(preset)}
                    style={{
                      background: 'none',
                      border: 'none',
                      padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                      textAlign: 'left',
                      fontSize: 'var(--sap-font-body)',
                      color: 'var(--auth-gray-700)',
                      cursor: 'pointer',
                      borderRadius: 'var(--sap-border-radius-small)',
                      transition: 'background-color 0.2s ease'
                    }}
                    onMouseEnter={(e) => {
                      e.currentTarget.style.backgroundColor = 'var(--auth-gray-100)';
                    }}
                    onMouseLeave={(e) => {
                      e.currentTarget.style.backgroundColor = 'transparent';
                    }}
                  >
                    {preset.label}
                  </button>
                ))}
              </div>
            </div>

            {/* Calendar */}
            <div style={{ flex: 1 }}>
              {/* Calendar Header */}
              <div style={{ 
                display: 'flex', 
                alignItems: 'center', 
                justifyContent: 'space-between',
                marginBottom: 'var(--sap-space-md)'
              }}>
                <button
                  type="button"
                  onClick={() => navigateMonth('prev')}
                  style={{
                    background: 'none',
                    border: 'none',
                    padding: 'var(--sap-space-xs)',
                    cursor: 'pointer',
                    borderRadius: 'var(--sap-border-radius-small)',
                    color: 'var(--auth-gray-600)'
                  }}
                >
                  ‹
                </button>
                <div style={{ 
                  fontSize: 'var(--sap-font-body)', 
                  fontWeight: '600', 
                  color: 'var(--auth-gray-900)'
                }}>
                  {monthNames[currentMonth.getMonth()]} {currentMonth.getFullYear()}
                </div>
                <button
                  type="button"
                  onClick={() => navigateMonth('next')}
                  style={{
                    background: 'none',
                    border: 'none',
                    padding: 'var(--sap-space-xs)',
                    cursor: 'pointer',
                    borderRadius: 'var(--sap-border-radius-small)',
                    color: 'var(--auth-gray-600)'
                  }}
                >
                  ›
                </button>
              </div>

              {/* Day Names */}
              <div style={{ 
                display: 'grid', 
                gridTemplateColumns: 'repeat(7, 1fr)', 
                gap: '2px',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {dayNames.map((day) => (
                  <div
                    key={day}
                    style={{
                      padding: 'var(--sap-space-xs)',
                      textAlign: 'center',
                      fontSize: 'var(--sap-font-caption)',
                      fontWeight: '600',
                      color: 'var(--auth-gray-500)'
                    }}
                  >
                    {day}
                  </div>
                ))}
              </div>

              {/* Calendar Days */}
              <div style={{ 
                display: 'grid', 
                gridTemplateColumns: 'repeat(7, 1fr)', 
                gap: '2px'
              }}>
                {monthDays.map((date, index) => {
                  const isCurrentMonth = date.getMonth() === currentMonth.getMonth();
                  const isSelected = isDateSelected(date);
                  const isInRange = isDateInRange(date);
                  const isDisabled = isDateDisabled(date);
                  const isToday = date.toDateString() === new Date().toDateString();

                  return (
                    <button
                      key={index}
                      type="button"
                      onClick={() => handleDateClick(date)}
                      disabled={isDisabled}
                      style={{
                        padding: 'var(--sap-space-xs)',
                        border: 'none',
                        borderRadius: 'var(--sap-border-radius-small)',
                        fontSize: 'var(--sap-font-body)',
                        cursor: isDisabled ? 'not-allowed' : 'pointer',
                        backgroundColor: isSelected 
                          ? 'var(--brand-primary)' 
                          : isInRange 
                            ? 'rgba(11, 93, 76, 0.1)' 
                            : 'transparent',
                        color: isSelected 
                          ? 'white' 
                          : isDisabled 
                            ? 'var(--auth-gray-300)'
                            : !isCurrentMonth 
                              ? 'var(--auth-gray-400)'
                              : isToday
                                ? 'var(--brand-primary)'
                                : 'var(--auth-gray-700)',
                        fontWeight: isToday ? '600' : 'normal',
                        transition: 'all 0.2s ease',
                        minHeight: '32px'
                      }}
                      onMouseEnter={(e) => {
                        if (!isDisabled && !isSelected) {
                          e.currentTarget.style.backgroundColor = 'var(--auth-gray-100)';
                        }
                      }}
                      onMouseLeave={(e) => {
                        if (!isDisabled && !isSelected && !isInRange) {
                          e.currentTarget.style.backgroundColor = 'transparent';
                        }
                      }}
                    >
                      {date.getDate()}
                    </button>
                  );
                })}
              </div>

              {/* Action Buttons */}
              <div style={{ 
                display: 'flex', 
                justifyContent: 'space-between', 
                alignItems: 'center',
                marginTop: 'var(--sap-space-md)',
                paddingTop: 'var(--sap-space-md)',
                borderTop: '1px solid var(--sap-border-color)'
              }}>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {selectingStart ? 'Select start date' : 'Select end date'}
                </div>
                <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
                  <SAPButton
                    variant="ghost"
                    size="sm"
                    onClick={() => setIsOpen(false)}
                  >
                    Cancel
                  </SAPButton>
                  <SAPButton
                    variant="primary"
                    size="sm"
                    onClick={handleApply}
                    disabled={!selectedStartDate || !selectedEndDate}
                  >
                    Apply
                  </SAPButton>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}