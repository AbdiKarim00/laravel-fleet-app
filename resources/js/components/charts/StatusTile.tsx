import React, { useState } from 'react';

interface StatusTileProps {
  status: 'healthy' | 'warning' | 'error';
  label: string;
  icon: React.ReactNode;
  onClick?: () => void;
  value?: string | number;
}

const StatusTile: React.FC<StatusTileProps> = ({ 
  status, 
  label, 
  icon, 
  onClick,
  value
}) => {
  const [isHovered, setIsHovered] = useState(false);
  
  const getColor = () => {
    switch (status) {
      case 'healthy': return '#0d7c47'; // Deep forest green - trust, stability, growth
      case 'warning': return '#b45309'; // Deep amber - caution, attention, energy
      case 'error': return '#b91c1c'; // Deep crimson - urgency, importance, action
    }
  };

  const getBackgroundColor = () => {
    switch (status) {
      case 'healthy': return '#f0fdf4'; // Light green background - calm, reassuring
      case 'warning': return '#fef3c7'; // Light amber background - alerting but not alarming
      case 'error': return '#fef2f2'; // Light red background - urgent but not overwhelming
    }
  };

  const getTextColor = () => {
    switch (status) {
      case 'healthy': return '#064e3b'; // Very dark green - professional, confident
      case 'warning': return '#92400e'; // Dark amber - serious attention needed
      case 'error': return '#7f1d1d'; // Dark red - critical, immediate action
    }
  };

  const getIconColor = () => {
    // Use white for all icons on colored backgrounds for maximum contrast
    return 'white';
  };

  return (
    <div
      className="status-tile"
      style={{
        padding: 'var(--sap-space-lg)',
        backgroundColor: getBackgroundColor(),
        border: `2px solid ${getColor()}`,
        borderRadius: 'var(--sap-border-radius)',
        cursor: onClick ? 'pointer' : 'default',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        textAlign: 'center',
        minHeight: '100px',
        transition: 'transform 0.2s ease, box-shadow 0.2s ease',
        transform: isHovered && onClick ? 'translateY(-2px)' : 'translateY(0)',
        boxShadow: isHovered && onClick ? '0 4px 12px rgba(0,0,0,0.1)' : 'none'
      }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onClick={onClick}
      role={onClick ? 'button' : 'status'}
      tabIndex={onClick ? 0 : -1}
      aria-label={`${label} status: ${status}`}
      onKeyDown={(e) => {
        if (onClick && (e.key === 'Enter' || e.key === ' ')) {
          e.preventDefault();
          onClick();
        }
      }}
    >
      <div 
        className="status-icon"
        style={{
          width: '48px',
          height: '48px',
          backgroundColor: getColor(),
          borderRadius: '50%',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          marginBottom: 'var(--sap-space-sm)',
          color: getIconColor(),
          boxShadow: '0 2px 4px rgba(0,0,0,0.1)'
        }}
        aria-hidden="true"
      >
        {icon}
      </div>
      <div style={{
        fontSize: 'var(--sap-font-body)',
        fontWeight: 'var(--auth-font-semibold)',
        color: getTextColor(),
        marginBottom: '2px'
      }}>
        {label}
      </div>
      {value && (
        <div style={{
          fontSize: 'var(--sap-font-header-3)',
          fontWeight: 'var(--auth-font-bold)',
          color: getTextColor(),
          marginBottom: '2px'
        }}>
          {value}
        </div>
      )}
      <div style={{
        fontSize: 'var(--sap-font-caption)',
        color: 'var(--accessible-gray)', // High contrast gray for accessibility
        textTransform: 'capitalize',
        fontWeight: '500'
      }}>
        {status}
      </div>
    </div>
  );
};

export default StatusTile;