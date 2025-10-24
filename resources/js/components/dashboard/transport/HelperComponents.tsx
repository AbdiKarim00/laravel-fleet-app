import React, { useState } from 'react';

export interface StatusTileProps {
  status: 'healthy' | 'warning' | 'error';
  label: string;
  icon: React.ReactNode;
  onClick?: () => void;
}

export const StatusTile: React.FC<StatusTileProps> = ({
  status,
  label,
  icon,
  onClick,
}) => {
  const [isHovered, setIsHovered] = useState(false);

  const getColor = () => {
    switch (status) {
      case 'healthy':
        return '#0d7c47';
      case 'warning':
        return '#b45309';
      case 'error':
        return '#b91c1c';
    }
  };

  const getBackgroundColor = () => {
    switch (status) {
      case 'healthy':
        return '#f0fdf4';
      case 'warning':
        return '#fef3c7';
      case 'error':
        return '#fef2f2';
    }
  };

  const getTextColor = () => {
    switch (status) {
      case 'healthy':
        return '#064e3b';
      case 'warning':
        return '#92400e';
      case 'error':
        return '#7f1d1d';
    }
  };

  const getIconColor = () => {
    return 'white';
  };

  return (
    <div
      className='status-tile'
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
      }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onClick={onClick}
      role={onClick ? 'button' : 'status'}
      tabIndex={onClick ? 0 : -1}
      aria-label={`${label} status: ${status}`}
      onKeyDown={e => {
        if (onClick && (e.key === 'Enter' || e.key === ' ')) {
          e.preventDefault();
          onClick();
        }
      }}
    >
      <div
        className='status-icon'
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
          boxShadow: '0 2px 4px rgba(0,0,0,0.1)',
        }}
        aria-hidden='true'
      >
        {icon}
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: getTextColor(),
          marginBottom: '2px',
        }}
      >
        {label}
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--accessible-gray)',
          textTransform: 'capitalize',
          fontWeight: '500',
        }}
      >
        {status}
      </div>
    </div>
  );
};

export interface StatusRowProps {
  label: string;
  value: number;
  color: string;
  backgroundColor: string;
}

export const StatusRow: React.FC<StatusRowProps> = ({
  label,
  value,
  color,
  backgroundColor
}) => {
  return (
    <div style={{
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      padding: 'var(--sap-space-md)',
      backgroundColor: backgroundColor,
      borderRadius: 'var(--sap-border-radius)',
      border: `1px solid ${color}20`,
      minHeight: '44px',
      gap: 'var(--sap-space-sm)',
      transition: 'all 0.2s ease',
    }}>
      <span style={{
        fontSize: 'var(--sap-font-body)',
        color: 'var(--theme-text-primary)',
        fontWeight: 'var(--auth-font-medium)',
        flex: '1',
        textAlign: 'left'
      }}>
        {label}:
      </span>
      <span style={{
        fontSize: 'var(--sap-font-body)',
        fontWeight: 'var(--auth-font-bold)',
        color: color,
        flexShrink: 0
      }}>
        {value}
      </span>
    </div>
  );
};

export interface QuickActionCardProps {
  title: string;
  icon: React.ReactNode;
  color: string;
  onClick: () => void;
}

export const QuickActionCard: React.FC<QuickActionCardProps> = ({
  title,
  icon,
  color,
  onClick
}) => {
  const [isHovered, setIsHovered] = useState(false);

  return (
    <div
      style={{
        padding: 'var(--sap-space-lg)',
        backgroundColor: isHovered ? `${color}20` : `${color}10`,
        border: `2px solid ${color}30`,
        borderRadius: 'var(--sap-border-radius)',
        textAlign: 'center',
        cursor: 'pointer',
        transition: 'all 0.2s ease',
        minHeight: '100px',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        gap: 'var(--sap-space-sm)',
        transform: isHovered ? 'translateY(-2px)' : 'translateY(0)',
        boxShadow: isHovered ? '0 4px 12px rgba(0,0,0,0.1)' : 'none',
      }}
      onClick={onClick}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onTouchStart={() => setIsHovered(true)}
      onTouchEnd={() => setIsHovered(false)}
    >
      <div style={{
        color: color,
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center'
      }}>
        {icon}
      </div>
      <div style={{
        fontSize: 'var(--sap-font-body)',
        fontWeight: 'var(--auth-font-semibold)',
        color: 'var(--theme-text-primary)',
        lineHeight: '1.2',
        textAlign: 'center'
      }}>
        {title}
      </div>
    </div>
  );
};
