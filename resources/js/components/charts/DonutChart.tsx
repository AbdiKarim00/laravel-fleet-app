import React, { useState } from 'react';

interface DonutChartProps {
  value: number;
  max: number;
  size?: number;
  strokeWidth?: number;
  color?: string;
  backgroundColor?: string;
  label: string;
  centerText?: string;
  onClick?: () => void;
  hasData?: boolean;
}

const DonutChart: React.FC<DonutChartProps> = ({ 
  value, 
  max, 
  size = 120, 
  strokeWidth = 12, 
  color = 'var(--auth-primary)',
  backgroundColor = '#e5e7eb',
  label,
  centerText,
  onClick,
  hasData = true
}) => {
  const [isHovered, setIsHovered] = useState(false);
  
  // Handle edge cases to prevent NaN
  const safeValue = isNaN(value) ? 0 : Math.max(0, value);
  const safeMax = isNaN(max) || max <= 0 ? 1 : max;
  const percentage = Math.min((safeValue / safeMax) * 100, 100);
  
  // Use grey color scheme when no data
  const displayColor = hasData && safeValue > 0 ? color : '#9ca3af';
  const displayBackgroundColor = hasData && safeValue > 0 ? backgroundColor : '#e5e7eb';
  
  const radius = (size - strokeWidth) / 2;
  const circumference = 2 * Math.PI * radius;
  const strokeDasharray = circumference;
  const strokeDashoffset = circumference - (percentage / 100) * circumference;

  return (
    <div 
      style={{ 
        display: 'flex', 
        flexDirection: 'column', 
        alignItems: 'center', 
        cursor: onClick ? 'pointer' : 'default',
        transition: 'transform 0.2s ease',
        transform: isHovered ? 'scale(1.05)' : 'scale(1)'
      }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onClick={onClick}
    >
      <div style={{ position: 'relative', marginBottom: 'var(--sap-space-sm)' }}>
        <svg width={size} height={size} style={{ transform: 'rotate(-90deg)' }}>
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill="none"
            stroke={displayBackgroundColor}
            strokeWidth={strokeWidth}
          />
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill="none"
            stroke={displayColor}
            strokeWidth={strokeWidth}
            strokeDasharray={strokeDasharray}
            strokeDashoffset={strokeDashoffset}
            strokeLinecap="round"
            style={{
              transition: 'stroke-dashoffset 0.5s ease-in-out',
              filter: isHovered ? 'drop-shadow(0 0 8px rgba(0,0,0,0.2))' : 'none'
            }}
          />
        </svg>
        <div style={{
          position: 'absolute',
          top: '50%',
          left: '50%',
          transform: 'translate(-50%, -50%)',
          textAlign: 'center'
        }}>
          <div style={{
            fontSize: 'var(--sap-font-header-3)',
            fontWeight: 'var(--auth-font-bold)',
            color: hasData && safeValue > 0 ? 'var(--auth-gray-900)' : '#6b7280'
          }}>
            {centerText || safeValue.toString()}
          </div>
          <div style={{
            fontSize: 'var(--sap-font-caption)',
            color: hasData && safeValue > 0 ? 'var(--auth-gray-600)' : '#9ca3af'
          }}>
            {isNaN(percentage) ? '0' : percentage.toFixed(0)}%
          </div>
        </div>
      </div>
      <div style={{
        fontSize: 'var(--sap-font-body)',
        fontWeight: 'var(--auth-font-semibold)',
        color: 'var(--auth-gray-900)',
        textAlign: 'center'
      }}>
        {label}
      </div>
    </div>
  );
};

export default DonutChart;