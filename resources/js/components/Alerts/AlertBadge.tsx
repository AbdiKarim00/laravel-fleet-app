import React from 'react';
import { Bell, AlertTriangle, Clock, Wrench } from 'lucide-react';

interface AlertBadgeProps {
  count: number;
  severity?: 'low' | 'medium' | 'high' | 'critical';
  onClick?: () => void;
  size?: 'sm' | 'md' | 'lg';
}

const AlertBadge: React.FC<AlertBadgeProps> = ({
  count,
  severity = 'medium',
  onClick,
  size = 'md'
}) => {
  const getSeverityColor = (severity: string) => {
    switch (severity) {
      case 'critical':
        return 'var(--sap-status-error)';
      case 'high':
        return 'var(--sap-status-warning)';
      case 'medium':
        return 'var(--sap-status-information)';
      case 'low':
        return 'var(--sap-status-neutral)';
      default:
        return 'var(--sap-status-information)';
    }
  };

  const getSizeStyles = (size: string) => {
    switch (size) {
      case 'sm':
        return { width: '20px', height: '20px', fontSize: '10px' };
      case 'lg':
        return { width: '32px', height: '32px', fontSize: '14px' };
      default:
        return { width: '24px', height: '24px', fontSize: '12px' };
    }
  };

  const getIconSize = (size: string) => {
    switch (size) {
      case 'sm': return 12;
      case 'lg': return 20;
      default: return 16;
    }
  };

  if (count === 0) {
    return (
      <button
        onClick={onClick}
        style={{
          background: 'none',
          border: 'none',
          cursor: 'pointer',
          padding: 'var(--sap-space-xs)',
          borderRadius: 'var(--sap-border-radius)',
          color: 'var(--sap-icon-color)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center'
        }}
      >
        <Bell size={getIconSize(size)} />
      </button>
    );
  }

  const sizeStyles = getSizeStyles(size);
  const severityColor = getSeverityColor(severity);

  return (
    <button
      onClick={onClick}
      style={{
        position: 'relative',
        background: 'none',
        border: 'none',
        cursor: 'pointer',
        padding: 'var(--sap-space-xs)',
        borderRadius: 'var(--sap-border-radius)',
        color: 'var(--sap-icon-color)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center'
      }}
    >
      <Bell size={getIconSize(size)} />
      
      {/* Badge */}
      <div
        style={{
          position: 'absolute',
          top: '2px',
          right: '2px',
          ...sizeStyles,
          backgroundColor: severityColor,
          color: 'white',
          borderRadius: '50%',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          fontWeight: 'var(--sap-font-weight-bold)',
          minWidth: sizeStyles.width,
          animation: severity === 'critical' ? 'pulse 2s infinite' : 'none',
          boxShadow: '0 2px 4px rgba(0,0,0,0.2)'
        }}
      >
        {count > 99 ? '99+' : count}
      </div>

      <style>{`
        @keyframes pulse {
          0% { opacity: 1; }
          50% { opacity: 0.7; }
          100% { opacity: 1; }
        }
      `}</style>
    </button>
  );
};

export default AlertBadge;