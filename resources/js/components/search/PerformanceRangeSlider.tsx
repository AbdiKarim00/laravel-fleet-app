import React, { useState, useEffect, useRef } from 'react';
import { Star, TrendingUp, DollarSign, Briefcase } from 'lucide-react';

interface RangeValue {
  min?: number;
  max?: number;
}

interface PerformanceRangeSliderProps {
  type: 'rating' | 'jobs' | 'spending';
  value?: RangeValue;
  onChange: (value: RangeValue) => void;
  label?: string;
  min?: number;
  max?: number;
  step?: number;
  formatValue?: (value: number) => string;
  disabled?: boolean;
  className?: string;
}

const DEFAULT_CONFIGS = {
  rating: {
    min: 0,
    max: 5,
    step: 0.1,
    formatValue: (value: number) => `${value.toFixed(1)} ⭐`,
    icon: Star,
    color: '#f59e0b',
  },
  jobs: {
    min: 0,
    max: 100,
    step: 1,
    formatValue: (value: number) => `${value} jobs`,
    icon: Briefcase,
    color: '#3b82f6',
  },
  spending: {
    min: 0,
    max: 1000000,
    step: 1000,
    formatValue: (value: number) => `KES ${value.toLocaleString()}`,
    icon: DollarSign,
    color: '#10b981',
  },
};

export default function PerformanceRangeSlider({
  type,
  value = {},
  onChange,
  label,
  min: propMin,
  max: propMax,
  step: propStep,
  formatValue: propFormatValue,
  disabled = false,
  className = '',
}: PerformanceRangeSliderProps) {
  const config = DEFAULT_CONFIGS[type];
  const min = propMin ?? config.min;
  const max = propMax ?? config.max;
  const step = propStep ?? config.step;
  const formatValue = propFormatValue ?? config.formatValue;
  const Icon = config.icon;

  const [minValue, setMinValue] = useState(value.min ?? min);
  const [maxValue, setMaxValue] = useState(value.max ?? max);
  const [isDragging, setIsDragging] = useState<'min' | 'max' | null>(null);

  const sliderRef = useRef<HTMLDivElement>(null);
  const minThumbRef = useRef<HTMLDivElement>(null);
  const maxThumbRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    setMinValue(value.min ?? min);
    setMaxValue(value.max ?? max);
  }, [value, min, max]);

  const getPercentage = (val: number) => ((val - min) / (max - min)) * 100;

  const handleMouseDown = (thumb: 'min' | 'max') => (e: React.MouseEvent) => {
    if (disabled) return;
    e.preventDefault();
    setIsDragging(thumb);
  };

  const handleMouseMove = (e: MouseEvent) => {
    if (!isDragging || !sliderRef.current || disabled) return;

    const rect = sliderRef.current.getBoundingClientRect();
    const percentage = Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100));
    const newValue = min + (percentage / 100) * (max - min);
    const steppedValue = Math.round(newValue / step) * step;

    if (isDragging === 'min') {
      const newMin = Math.min(steppedValue, maxValue - step);
      setMinValue(Math.max(min, newMin));
    } else if (isDragging === 'max') {
      const newMax = Math.max(steppedValue, minValue + step);
      setMaxValue(Math.min(max, newMax));
    }
  };

  const handleMouseUp = () => {
    if (isDragging) {
      onChange({
        min: minValue === min ? undefined : minValue,
        max: maxValue === max ? undefined : maxValue,
      });
      setIsDragging(null);
    }
  };

  useEffect(() => {
    if (isDragging) {
      document.addEventListener('mousemove', handleMouseMove);
      document.addEventListener('mouseup', handleMouseUp);
      return () => {
        document.removeEventListener('mousemove', handleMouseMove);
        document.removeEventListener('mouseup', handleMouseUp);
      };
    }
  }, [isDragging, minValue, maxValue]);

  const handleInputChange = (thumb: 'min' | 'max', inputValue: string) => {
    if (disabled) return;
    
    const numValue = parseFloat(inputValue);
    if (isNaN(numValue)) return;

    if (thumb === 'min') {
      const newMin = Math.max(min, Math.min(numValue, maxValue - step));
      setMinValue(newMin);
      onChange({
        min: newMin === min ? undefined : newMin,
        max: maxValue === max ? undefined : maxValue,
      });
    } else {
      const newMax = Math.min(max, Math.max(numValue, minValue + step));
      setMaxValue(newMax);
      onChange({
        min: minValue === min ? undefined : minValue,
        max: newMax === max ? undefined : newMax,
      });
    }
  };

  const handleReset = () => {
    if (disabled) return;
    setMinValue(min);
    setMaxValue(max);
    onChange({ min: undefined, max: undefined });
  };

  const hasCustomRange = minValue !== min || maxValue !== max;

  return (
    <div className={`performance-range-slider ${className}`} style={{
      opacity: disabled ? 0.6 : 1,
      pointerEvents: disabled ? 'none' : 'auto',
    }}>
      {/* Header */}
      <div style={{
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        marginBottom: 'var(--sap-space-md)',
      }}>
        <div style={{
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--sap-space-xs)',
        }}>
          <Icon size={16} style={{ color: config.color }} />
          <span style={{
            fontSize: 'var(--sap-font-body)',
            fontWeight: 'var(--auth-font-medium)',
            color: 'var(--auth-gray-700)',
          }}>
            {label || `${type.charAt(0).toUpperCase() + type.slice(1)} Range`}
          </span>
        </div>
        
        {hasCustomRange && (
          <button
            type="button"
            onClick={handleReset}
            style={{
              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
              border: 'none',
              backgroundColor: 'transparent',
              color: 'var(--auth-gray-500)',
              fontSize: 'var(--sap-font-caption)',
              cursor: 'pointer',
              borderRadius: 'var(--sap-border-radius-sm)',
              transition: 'all 0.2s ease',
            }}
            onMouseEnter={(e) => {
              e.currentTarget.style.backgroundColor = 'var(--sap-background-level-1)';
              e.currentTarget.style.color = 'var(--auth-gray-700)';
            }}
            onMouseLeave={(e) => {
              e.currentTarget.style.backgroundColor = 'transparent';
              e.currentTarget.style.color = 'var(--auth-gray-500)';
            }}
          >
            Reset
          </button>
        )}
      </div>

      {/* Slider Track */}
      <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
        <div
          ref={sliderRef}
          style={{
            position: 'relative',
            height: '6px',
            backgroundColor: 'var(--sap-background-level-2)',
            borderRadius: '3px',
            cursor: disabled ? 'not-allowed' : 'pointer',
          }}
        >
          {/* Active Range */}
          <div
            style={{
              position: 'absolute',
              left: `${getPercentage(minValue)}%`,
              width: `${getPercentage(maxValue) - getPercentage(minValue)}%`,
              height: '100%',
              backgroundColor: config.color,
              borderRadius: '3px',
              transition: isDragging ? 'none' : 'all 0.2s ease',
            }}
          />

          {/* Min Thumb */}
          <div
            ref={minThumbRef}
            onMouseDown={handleMouseDown('min')}
            style={{
              position: 'absolute',
              left: `${getPercentage(minValue)}%`,
              top: '50%',
              transform: 'translate(-50%, -50%)',
              width: '20px',
              height: '20px',
              backgroundColor: 'white',
              border: `2px solid ${config.color}`,
              borderRadius: '50%',
              cursor: disabled ? 'not-allowed' : 'grab',
              boxShadow: '0 2px 4px rgba(0, 0, 0, 0.1)',
              transition: isDragging === 'min' ? 'none' : 'all 0.2s ease',
              zIndex: isDragging === 'min' ? 10 : 5,
            }}
            onMouseEnter={(e) => {
              if (!disabled) {
                e.currentTarget.style.transform = 'translate(-50%, -50%) scale(1.1)';
              }
            }}
            onMouseLeave={(e) => {
              if (!disabled) {
                e.currentTarget.style.transform = 'translate(-50%, -50%) scale(1)';
              }
            }}
          />

          {/* Max Thumb */}
          <div
            ref={maxThumbRef}
            onMouseDown={handleMouseDown('max')}
            style={{
              position: 'absolute',
              left: `${getPercentage(maxValue)}%`,
              top: '50%',
              transform: 'translate(-50%, -50%)',
              width: '20px',
              height: '20px',
              backgroundColor: 'white',
              border: `2px solid ${config.color}`,
              borderRadius: '50%',
              cursor: disabled ? 'not-allowed' : 'grab',
              boxShadow: '0 2px 4px rgba(0, 0, 0, 0.1)',
              transition: isDragging === 'max' ? 'none' : 'all 0.2s ease',
              zIndex: isDragging === 'max' ? 10 : 5,
            }}
            onMouseEnter={(e) => {
              if (!disabled) {
                e.currentTarget.style.transform = 'translate(-50%, -50%) scale(1.1)';
              }
            }}
            onMouseLeave={(e) => {
              if (!disabled) {
                e.currentTarget.style.transform = 'translate(-50%, -50%) scale(1)';
              }
            }}
          />
        </div>

        {/* Value Labels */}
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          marginTop: 'var(--sap-space-sm)',
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--auth-gray-600)',
        }}>
          <span>{formatValue(min)}</span>
          <span>{formatValue(max)}</span>
        </div>
      </div>

      {/* Input Fields */}
      <div style={{
        display: 'grid',
        gridTemplateColumns: '1fr 1fr',
        gap: 'var(--sap-space-md)',
      }}>
        <div>
          <label style={{
            display: 'block',
            marginBottom: 'var(--sap-space-xs)',
            fontSize: 'var(--sap-font-caption)',
            fontWeight: 'var(--auth-font-medium)',
            color: 'var(--auth-gray-600)',
          }}>
            Minimum
          </label>
          <input
            type="number"
            value={minValue}
            onChange={(e) => handleInputChange('min', e.target.value)}
            min={min}
            max={max}
            step={step}
            disabled={disabled}
            style={{
              width: '100%',
              padding: 'var(--sap-space-sm)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              fontSize: 'var(--sap-font-body)',
              backgroundColor: disabled ? 'var(--sap-background-disabled)' : 'var(--sap-background-input)',
              color: disabled ? 'var(--auth-gray-400)' : 'var(--auth-gray-700)',
            }}
          />
          <div style={{
            marginTop: 'var(--sap-space-xs)',
            fontSize: 'var(--sap-font-caption)',
            color: 'var(--auth-gray-500)',
          }}>
            {formatValue(minValue)}
          </div>
        </div>

        <div>
          <label style={{
            display: 'block',
            marginBottom: 'var(--sap-space-xs)',
            fontSize: 'var(--sap-font-caption)',
            fontWeight: 'var(--auth-font-medium)',
            color: 'var(--auth-gray-600)',
          }}>
            Maximum
          </label>
          <input
            type="number"
            value={maxValue}
            onChange={(e) => handleInputChange('max', e.target.value)}
            min={min}
            max={max}
            step={step}
            disabled={disabled}
            style={{
              width: '100%',
              padding: 'var(--sap-space-sm)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              fontSize: 'var(--sap-font-body)',
              backgroundColor: disabled ? 'var(--sap-background-disabled)' : 'var(--sap-background-input)',
              color: disabled ? 'var(--auth-gray-400)' : 'var(--auth-gray-700)',
            }}
          />
          <div style={{
            marginTop: 'var(--sap-space-xs)',
            fontSize: 'var(--sap-font-caption)',
            color: 'var(--auth-gray-500)',
          }}>
            {formatValue(maxValue)}
          </div>
        </div>
      </div>

      {/* Current Selection Summary */}
      {hasCustomRange && (
        <div style={{
          marginTop: 'var(--sap-space-md)',
          padding: 'var(--sap-space-sm)',
          backgroundColor: 'var(--sap-background-level-1)',
          borderRadius: 'var(--sap-border-radius-sm)',
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--auth-gray-600)',
          textAlign: 'center',
        }}>
          Selected range: {formatValue(minValue)} - {formatValue(maxValue)}
        </div>
      )}
    </div>
  );
}