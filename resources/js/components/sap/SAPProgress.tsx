import React from 'react';

interface SAPProgressProps {
  value: number;
  max?: number;
  variant?: 'primary' | 'success' | 'warning' | 'error' | 'info' | 'neutral';
  className?: string;
  showValue?: boolean;
  height?: number;
}

export function SAPProgress({
  value,
  max = 100,
  variant = 'primary',
  className = '',
  showValue = false,
  height = 2.5,
}: SAPProgressProps) {
  const percentage = Math.min(100, Math.max(0, (value / max) * 100));
  
  const variantClasses = {
    primary: 'bg-blue-500',
    success: 'bg-green-500',
    warning: 'bg-yellow-500',
    error: 'bg-red-500',
    info: 'bg-blue-400',
    neutral: 'bg-gray-400',
  };

  return (
    <div className={`w-full ${className}`}>
      <div 
        className="w-full bg-gray-200 rounded-full overflow-hidden" 
        style={{ height: `${height / 4}rem` }}
      >
        <div
          className={`h-full rounded-full transition-all duration-300 ${variantClasses[variant]}`}
          style={{ width: `${percentage}%` }}
          role="progressbar"
          aria-valuenow={value}
          aria-valuemin={0}
          aria-valuemax={max}
        />
      </div>
      {showValue && (
        <div className="text-xs text-gray-500 mt-1 text-right">
          {value}%
        </div>
      )}
    </div>
  );
}

export default SAPProgress;
