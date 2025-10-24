import React, { useState, useEffect } from 'react';
import { Calendar, ChevronLeft, ChevronRight, X } from 'lucide-react';
import { SAPButton, SAPInput } from '@/components/sap';

interface DateRange {
  start?: string;
  end?: string;
}

interface DateRangePickerProps {
  value?: DateRange;
  onChange: (range: DateRange) => void;
  label?: string;
  placeholder?: string;
  disabled?: boolean;
  minDate?: string;
  maxDate?: string;
  presets?: Array<{
    label: string;
    value: DateRange;
  }>;
  className?: string;
}

const DEFAULT_PRESETS = [
  {
    label: 'Today',
    value: {
      start: new Date().toISOString().split('T')[0],
      end: new Date().toISOString().split('T')[0],
    },
  },
  {
    label: 'Yesterday',
    value: {
      start: new Date(Date.now() - 24 * 60 * 60 * 1000).toISOString().split('T')[0],
      end: new Date(Date.now() - 24 * 60 * 60 * 1000).toISOString().split('T')[0],
    },
  },
  {
    label: 'Last 7 days',
    value: {
      start: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
      end: new Date().toISOString().split('T')[0],
    },
  },
  {
    label: 'Last 30 days',
    value: {
      start: new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
      end: new Date().toISOString().split('T')[0],
    },
  },
  {
    label: 'Last 90 days',
    value: {
      start: new Date(Date.now() - 90 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
      end: new Date().toISOString().split('T')[0],
    },
  },
  {
    label: 'This month',
    value: {
      start: new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0],
      end: new Date().toISOString().split('T')[0],
    },
  },
  {
    label: 'Last month',
    value: (() => {
      const lastMonth = new Date();
      lastMonth.setMonth(lastMonth.getMonth() - 1);
      const start = new Date(lastMonth.getFullYear(), lastMonth.getMonth(), 1);
      const end = new Date(lastMonth.getFullYear(), lastMonth.getMonth() + 1, 0);
      return {
        start: start.toISOString().split('T')[0],
        end: end.toISOString().split('T')[0],
      };
    })(),
  },
  {
    label: 'This year',
    value: {
      start: new Date(new Date().getFullYear(), 0, 1).toISOString().split('T')[0],
      end: new Date().toISOString().split('T')[0],
    },
  },
];

export default function DateRangePicker({
  value = {},
  onChange,
  label,
  placeholder = 'Select date range',
  disabled = false,
  minDate,
  maxDate,
  presets = DEFAULT_PRESETS,
  className = '',
}: DateRangePickerProps) {
  const [isOpen, setIsOpen] = useState(false);
  const [startDate, setStartDate] = useState(value.start || '');
  const [endDate, setEndDate] = useState(value.end || '');
  const [tempStart, setTempStart] = useState(value.start || '');
  const [tempEnd, setTempEnd] = useState(value.end || '');

  useEffect(() => {
    setStartDate(value.start || '');
    setEndDate(value.end || '');
    setTempStart(value.start || '');
    setTempEnd(value.end || '');
  }, [value]);

  const formatDateRange = (start?: string, end?: string): string => {
    if (!start && !end) return '';
    if (start && end) {
      if (start === end) {
        return new Date(start).toLocaleDateString();
      }
      return `${new Date(start).toLocaleDateString()} - ${new Date(end).toLocaleDateString()}`;
    }
    if (start) return `From ${new Date(start).toLocaleDateString()}`;
    if (end) return `Until ${new Date(end).toLocaleDateString()}`;
    return '';
  };

  const handleApply = () => {
    setStartDate(tempStart);
    setEndDate(tempEnd);
    onChange({ start: tempStart || undefined, end: tempEnd || undefined });
    setIsOpen(false);
  };

  const handleCancel = () => {
    setTempStart(startDate);
    setTempEnd(endDate);
    setIsOpen(false);
  };

  const handleClear = () => {
    setStartDate('');
    setEndDate('');
    setTempStart('');
    setTempEnd('');
    onChange({ start: undefined, end: undefined });
    setIsOpen(false);
  };

  const handlePresetClick = (preset: { label: string; value: DateRange }) => {
    setTempStart(preset.value.start || '');
    setTempEnd(preset.value.end || '');
  };

  const validateDateRange = (start: string, end: string): boolean => {
    if (!start || !end) return true;
    return new Date(start) <= new Date(end);
  };

  const isValidRange = validateDateRange(tempStart, tempEnd);

  return (
    <div className={`date-range-picker ${className}`} style={{ position: 'relative' }}>
      {label && (
        <label style={{
          display: 'block',
          marginBottom: 'var(--sap-space-xs)',
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-medium)',
          color: 'var(--auth-gray-700)',
        }}>
          {label}
        </label>
      )}

      {/* Trigger Button */}
      <button
        type="button"
        onClick={() => !disabled && setIsOpen(!isOpen)}
        disabled={disabled}
        style={{
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          width: '100%',
          padding: 'var(--sap-space-sm) var(--sap-space-md)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          backgroundColor: disabled ? 'var(--sap-background-disabled)' : 'var(--sap-background-input)',
          color: disabled ? 'var(--auth-gray-400)' : 'var(--auth-gray-700)',
          fontSize: 'var(--sap-font-body)',
          cursor: disabled ? 'not-allowed' : 'pointer',
          transition: 'all 0.2s ease',
        }}
        onMouseEnter={(e) => {
          if (!disabled) {
            e.currentTarget.style.borderColor = 'var(--sap-border-color-hover)';
          }
        }}
        onMouseLeave={(e) => {
          if (!disabled) {
            e.currentTarget.style.borderColor = 'var(--sap-border-color)';
          }
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
          <Calendar size={16} />
          <span>
            {formatDateRange(startDate, endDate) || placeholder}
          </span>
        </div>
        {(startDate || endDate) && !disabled && (
          <button
            type="button"
            onClick={(e) => {
              e.stopPropagation();
              handleClear();
            }}
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              width: '20px',
              height: '20px',
              border: 'none',
              background: 'none',
              cursor: 'pointer',
              color: 'var(--auth-gray-500)',
              borderRadius: '50%',
            }}
            onMouseEnter={(e) => {
              e.currentTarget.style.backgroundColor = 'var(--sap-background-level-3)';
            }}
            onMouseLeave={(e) => {
              e.currentTarget.style.backgroundColor = 'transparent';
            }}
          >
            <X size={14} />
          </button>
        )}
      </button>

      {/* Dropdown Panel */}
      {isOpen && (
        <div style={{
          position: 'absolute',
          top: '100%',
          left: 0,
          right: 0,
          zIndex: 1000,
          marginTop: 'var(--sap-space-xs)',
          padding: 'var(--sap-space-lg)',
          backgroundColor: 'var(--sap-background-level-0)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          boxShadow: 'var(--sap-shadow-level-2)',
          minWidth: '400px',
        }}>
          <div style={{ display: 'flex', gap: 'var(--sap-space-lg)' }}>
            {/* Date Inputs */}
            <div style={{ flex: 1 }}>
              <h4 style={{ 
                margin: '0 0 var(--sap-space-md) 0',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
              }}>
                Custom Range
              </h4>
              
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <SAPInput
                  type="date"
                  label="Start Date"
                  value={tempStart}
                  onChange={(e) => setTempStart(e.target.value)}
                  min={minDate}
                  max={maxDate}
                />
                
                <SAPInput
                  type="date"
                  label="End Date"
                  value={tempEnd}
                  onChange={(e) => setTempEnd(e.target.value)}
                  min={minDate}
                  max={maxDate}
                />

                {!isValidRange && (
                  <div style={{
                    padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                    backgroundColor: 'var(--sap-background-error)',
                    color: 'var(--sap-text-error)',
                    fontSize: 'var(--sap-font-caption)',
                    borderRadius: 'var(--sap-border-radius-sm)',
                  }}>
                    End date must be after start date
                  </div>
                )}
              </div>
            </div>

            {/* Presets */}
            <div style={{ flex: 1 }}>
              <h4 style={{ 
                margin: '0 0 var(--sap-space-md) 0',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
              }}>
                Quick Select
              </h4>
              
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                {presets.map((preset, index) => (
                  <button
                    key={index}
                    type="button"
                    onClick={() => handlePresetClick(preset)}
                    style={{
                      padding: 'var(--sap-space-sm)',
                      border: 'none',
                      backgroundColor: 'transparent',
                      color: 'var(--auth-gray-700)',
                      fontSize: 'var(--sap-font-body)',
                      textAlign: 'left',
                      cursor: 'pointer',
                      borderRadius: 'var(--sap-border-radius-sm)',
                      transition: 'background-color 0.2s ease',
                    }}
                    onMouseEnter={(e) => {
                      e.currentTarget.style.backgroundColor = 'var(--sap-background-level-1)';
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
          </div>

          {/* Action Buttons */}
          <div style={{
            display: 'flex',
            justifyContent: 'flex-end',
            gap: 'var(--sap-space-sm)',
            marginTop: 'var(--sap-space-lg)',
            paddingTop: 'var(--sap-space-lg)',
            borderTop: '1px solid var(--sap-border-color)',
          }}>
            <SAPButton variant="ghost" onClick={handleCancel}>
              Cancel
            </SAPButton>
            <SAPButton variant="ghost" onClick={handleClear}>
              Clear
            </SAPButton>
            <SAPButton 
              variant="primary" 
              onClick={handleApply}
              disabled={!isValidRange}
            >
              Apply
            </SAPButton>
          </div>
        </div>
      )}
    </div>
  );
}