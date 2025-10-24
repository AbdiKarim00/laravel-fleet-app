import React from 'react';

interface BookingStatusBadgeProps {
  status: string;
  size?: 'sm' | 'md' | 'lg';
}

const BookingStatusBadge: React.FC<BookingStatusBadgeProps> = ({ status, size = 'md' }) => {
  const getStatusConfig = (status: string) => {
    switch (status) {
      case 'pending':
        return {
          label: 'Pending Approval',
          color: 'var(--sap-status-warning)',
          backgroundColor: 'var(--sap-status-warning-background)',
          icon: '⏳'
        };
      case 'approved':
        return {
          label: 'Approved',
          color: 'var(--sap-status-success)',
          backgroundColor: 'var(--sap-status-success-background)',
          icon: '✅'
        };
      case 'rejected':
        return {
          label: 'Rejected',
          color: 'var(--sap-status-error)',
          backgroundColor: 'var(--sap-status-error-background)',
          icon: '❌'
        };
      case 'cancelled':
        return {
          label: 'Cancelled',
          color: 'var(--sap-status-neutral)',
          backgroundColor: 'var(--sap-status-neutral-background)',
          icon: '🚫'
        };
      case 'dispatched':
        return {
          label: 'Dispatched',
          color: 'var(--sap-status-information)',
          backgroundColor: 'var(--sap-status-information-background)',
          icon: '🚗'
        };
      case 'in_progress':
        return {
          label: 'In Progress',
          color: 'var(--sap-status-information)',
          backgroundColor: 'var(--sap-status-information-background)',
          icon: '🔄'
        };
      case 'completed':
        return {
          label: 'Completed',
          color: 'var(--sap-status-success)',
          backgroundColor: 'var(--sap-status-success-background)',
          icon: '✅'
        };
      case 'overdue':
        return {
          label: 'Overdue',
          color: 'var(--sap-status-error)',
          backgroundColor: 'var(--sap-status-error-background)',
          icon: '⚠️'
        };
      default:
        return {
          label: status,
          color: 'var(--sap-status-neutral)',
          backgroundColor: 'var(--sap-status-neutral-background)',
          icon: '❓'
        };
    }
  };

  const getSizeStyles = (size: string) => {
    switch (size) {
      case 'sm':
        return {
          fontSize: 'var(--sap-font-size-small)',
          padding: '2px 6px',
          borderRadius: '8px'
        };
      case 'lg':
        return {
          fontSize: 'var(--sap-font-size-medium)',
          padding: '6px 12px',
          borderRadius: '12px'
        };
      default: // md
        return {
          fontSize: 'var(--sap-font-size-small)',
          padding: '4px 8px',
          borderRadius: '10px'
        };
    }
  };

  const config = getStatusConfig(status);
  const sizeStyles = getSizeStyles(size);

  return (
    <span
      style={{
        display: 'inline-flex',
        alignItems: 'center',
        gap: '4px',
        color: config.color,
        backgroundColor: config.backgroundColor,
        border: `1px solid ${config.color}`,
        fontWeight: 'var(--sap-font-weight-medium)',
        whiteSpace: 'nowrap',
        ...sizeStyles
      }}
    >
      <span>{config.icon}</span>
      <span>{config.label}</span>
    </span>
  );
};

export default BookingStatusBadge;