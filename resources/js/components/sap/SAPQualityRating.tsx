import React, { useState } from 'react';
import { Star } from 'lucide-react';

interface SAPQualityRatingProps {
  rating?: number;
  onRatingChange?: (rating: number) => void;
  readonly?: boolean;
  showLabels?: boolean;
  size?: 'small' | 'medium' | 'large';
  maxRating?: number;
  className?: string;
  label?: string;
  helperText?: string;
  error?: string;
  disabled?: boolean;
}

const RATING_LABELS = {
  1: 'Poor',
  2: 'Fair',
  3: 'Good',
  4: 'Very Good',
  5: 'Excellent'
};

const SIZE_CONFIG = {
  small: {
    starSize: 16,
    fontSize: 'var(--sap-font-caption)',
    gap: 'var(--sap-space-xs)'
  },
  medium: {
    starSize: 20,
    fontSize: 'var(--sap-font-body)',
    gap: 'var(--sap-space-sm)'
  },
  large: {
    starSize: 24,
    fontSize: 'var(--sap-font-header-4)',
    gap: 'var(--sap-space-md)'
  }
};

export default function SAPQualityRating({
  rating = 0,
  onRatingChange,
  readonly = false,
  showLabels = false,
  size = 'medium',
  maxRating = 5,
  className = '',
  label,
  helperText,
  error,
  disabled = false
}: SAPQualityRatingProps) {
  const [hoverRating, setHoverRating] = useState(0);
  const [isHovering, setIsHovering] = useState(false);

  const sizeConfig = SIZE_CONFIG[size];
  const isInteractive = !readonly && !disabled && onRatingChange;
  const displayRating = isHovering ? hoverRating : rating;

  const handleStarClick = (starRating: number) => {
    if (!isInteractive) return;
    
    // Allow clicking the same star to clear the rating
    const newRating = rating === starRating ? 0 : starRating;
    onRatingChange?.(newRating);
  };

  const handleStarHover = (starRating: number) => {
    if (!isInteractive) return;
    setHoverRating(starRating);
    setIsHovering(true);
  };

  const handleMouseLeave = () => {
    if (!isInteractive) return;
    setIsHovering(false);
    setHoverRating(0);
  };

  const getStarColor = (starIndex: number): string => {
    const isActive = starIndex <= displayRating;
    
    if (disabled) {
      return isActive ? 'var(--auth-gray-300)' : 'var(--auth-gray-200)';
    }
    
    if (readonly) {
      return isActive ? 'var(--auth-warning)' : 'var(--auth-gray-300)';
    }
    
    if (isActive) {
      return isHovering ? 'var(--auth-warning)' : 'var(--auth-warning)';
    }
    
    return 'var(--auth-gray-300)';
  };

  const getRatingLabel = (ratingValue: number): string => {
    if (ratingValue === 0) return 'No rating';
    return RATING_LABELS[ratingValue as keyof typeof RATING_LABELS] || `${ratingValue} stars`;
  };

  return (
    <div className={`sap-quality-rating ${className}`}>
      {label && (
        <label className="sap-form-label" style={{ marginBottom: 'var(--sap-space-sm)' }}>
          {label}
        </label>
      )}

      <div
        className="sap-rating-container"
        style={{
          display: 'flex',
          alignItems: 'center',
          gap: sizeConfig.gap
        }}
        onMouseLeave={handleMouseLeave}
      >
        {/* Stars */}
        <div
          className="sap-rating-stars"
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: '2px'
          }}
        >
          {Array.from({ length: maxRating }, (_, index) => {
            const starIndex = index + 1;
            const isActive = starIndex <= displayRating;
            
            return (
              <button
                key={starIndex}
                type="button"
                className={`sap-rating-star ${isActive ? 'active' : ''} ${isInteractive ? 'interactive' : ''}`}
                onClick={() => handleStarClick(starIndex)}
                onMouseEnter={() => handleStarHover(starIndex)}
                disabled={disabled}
                aria-label={`Rate ${starIndex} star${starIndex !== 1 ? 's' : ''}`}
                style={{
                  background: 'none',
                  border: 'none',
                  padding: '2px',
                  cursor: isInteractive ? 'pointer' : 'default',
                  borderRadius: 'var(--sap-border-radius-small)',
                  transition: 'all 0.2s ease',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center'
                }}
                onFocus={(e) => {
                  if (isInteractive) {
                    e.target.style.outline = '2px solid var(--brand-primary)';
                    e.target.style.outlineOffset = '2px';
                  }
                }}
                onBlur={(e) => {
                  e.target.style.outline = 'none';
                }}
              >
                <Star
                  size={sizeConfig.starSize}
                  fill={isActive ? getStarColor(starIndex) : 'none'}
                  stroke={getStarColor(starIndex)}
                  strokeWidth={isActive ? 0 : 2}
                  style={{
                    transition: 'all 0.2s ease'
                  }}
                />
              </button>
            );
          })}
        </div>

        {/* Rating Value and Label */}
        <div
          className="sap-rating-info"
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-xs)'
          }}
        >
          {/* Numeric Rating */}
          <span
            className="sap-rating-value"
            style={{
              fontSize: sizeConfig.fontSize,
              fontWeight: '600',
              color: disabled ? 'var(--sap-text-disabled)' : 'var(--auth-gray-700)',
              minWidth: '20px'
            }}
          >
            {displayRating > 0 ? displayRating : '—'}
          </span>

          {/* Rating Label */}
          {showLabels && (
            <span
              className="sap-rating-label"
              style={{
                fontSize: sizeConfig.fontSize,
                color: disabled ? 'var(--sap-text-disabled)' : 'var(--auth-gray-600)',
                fontStyle: displayRating === 0 ? 'italic' : 'normal'
              }}
            >
              {getRatingLabel(displayRating)}
            </span>
          )}
        </div>
      </div>

      {/* Helper Text */}
      {helperText && !error && (
        <div style={{ 
          fontSize: 'var(--sap-font-caption)', 
          color: 'var(--auth-gray-600)', 
          marginTop: 'var(--sap-space-xs)' 
        }}>
          {helperText}
        </div>
      )}

      {/* Error Message */}
      {error && (
        <div style={{ 
          fontSize: 'var(--sap-font-caption)', 
          color: 'var(--auth-error)', 
          marginTop: 'var(--sap-space-xs)' 
        }}>
          {error}
        </div>
      )}

      {/* Accessibility: Screen reader only text */}
      <div
        style={{
          position: 'absolute',
          width: '1px',
          height: '1px',
          padding: 0,
          margin: '-1px',
          overflow: 'hidden',
          clip: 'rect(0, 0, 0, 0)',
          whiteSpace: 'nowrap',
          border: 0
        }}
        aria-live="polite"
        aria-atomic="true"
      >
        {isInteractive && isHovering && `Hovering over ${hoverRating} star${hoverRating !== 1 ? 's' : ''}`}
        {rating > 0 && `Current rating: ${rating} out of ${maxRating} stars`}
      </div>
    </div>
  );
}