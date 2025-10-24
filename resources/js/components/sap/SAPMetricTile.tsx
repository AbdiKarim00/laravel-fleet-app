import React, { ReactNode } from 'react';

interface SAPMetricTileProps {
  title: string;
  value: string | number;
  icon: ReactNode;
  variant?: 'primary' | 'success' | 'warning' | 'error' | 'accent' | 'neutral' | 'info';
  subtitle?: string;
  color?: string;
  badge?: ReactNode;
  change?: {
    value: string;
    trend: 'up' | 'down' | 'neutral';
  };
  onClick?: () => void;
  className?: string;
  children?: ReactNode;
}

export function SAPMetricTile({ 
  title, 
  value, 
  icon, 
  variant = 'primary', 
  subtitle,
  badge,
  change, 
  onClick,
  className = '',
  children 
}: SAPMetricTileProps) {
  return (
    <div 
      className={`sap-metric-tile ${variant} ${onClick ? 'cursor-pointer' : ''} ${className}`}
      onClick={onClick}
    >
      <div className="sap-metric-header">
        <div className="sap-metric-info">
          <div className="sap-metric-title">{title}</div>
          {subtitle && (
            <div className="sap-metric-subtitle">{subtitle}</div>
          )}
          <div className="sap-metric-value">{value}</div>
          {badge && (
            <div className="sap-metric-badge">{badge}</div>
          )}
          {change && (
            <div className={`sap-metric-change ${change.trend}`}>
              {change.trend === 'up' && '↗'}
              {change.trend === 'down' && '↘'}
              {change.trend === 'neutral' && '→'}
              {change.value}
            </div>
          )}
        </div>
        <div className="sap-metric-icon">
          {icon}
        </div>
      </div>
      {children && (
        <div className="sap-metric-children mt-2">
          {children}
        </div>
      )}
    </div>
  );
}

export default SAPMetricTile;