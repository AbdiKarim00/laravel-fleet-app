import React, { ReactNode, CSSProperties } from 'react';

interface TransportQuickActionCardProps {
  title: string;
  icon: ReactNode;
  color: string;
  onClick: () => void;
  className?: string;
  style?: CSSProperties;
  subtitle?: string;
  badge?: ReactNode;
  disabled?: boolean;
}

export function TransportQuickActionCard({
  title,
  icon,
  color,
  onClick,
  className = '',
  style = {},
  subtitle,
  badge,
  disabled = false,
}: TransportQuickActionCardProps) {
  const handleMouseEnter = (e: React.MouseEvent<HTMLDivElement>) => {
    if (!disabled) {
      e.currentTarget.style.backgroundColor = `${color}20`;
      e.currentTarget.style.transform = 'translateY(-2px)';
      e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
    }
  };

  const handleMouseLeave = (e: React.MouseEvent<HTMLDivElement>) => {
    if (!disabled) {
      e.currentTarget.style.backgroundColor = `${color}10`;
      e.currentTarget.style.transform = 'translateY(0)';
      e.currentTarget.style.boxShadow = 'none';
    }
  };

  const handleClick = () => {
    if (!disabled) {
      onClick();
    }
  };

  return (
    <div
      className={`transport-quick-action-card ${className} ${disabled ? 'disabled' : ''}`}
      style={{
        padding: 'var(--sap-space-lg)',
        backgroundColor: disabled ? 'var(--sap-background-2)' : `${color}10`,
        border: `2px solid ${disabled ? 'var(--sap-border-color)' : `${color}30`}`,
        borderRadius: 'var(--sap-border-radius)',
        textAlign: 'center',
        cursor: disabled ? 'not-allowed' : 'pointer',
        transition: 'all 0.2s ease',
        opacity: disabled ? 0.6 : 1,
        position: 'relative',
        ...style,
      }}
      onClick={handleClick}
      onMouseEnter={handleMouseEnter}
      onMouseLeave={handleMouseLeave}
      role="button"
      tabIndex={disabled ? -1 : 0}
      aria-disabled={disabled}
      onKeyDown={(e) => {
        if (!disabled && (e.key === 'Enter' || e.key === ' ')) {
          e.preventDefault();
          onClick();
        }
      }}
    >
      {badge && (
        <div
          style={{
            position: 'absolute',
            top: 'var(--sap-space-sm)',
            right: 'var(--sap-space-sm)',
          }}
        >
          {badge}
        </div>
      )}
      <div
        style={{
          color: disabled ? 'var(--auth-gray-400)' : color,
          marginBottom: 'var(--sap-space-sm)',
          display: 'flex',
          justifyContent: 'center',
        }}
      >
        {icon}
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: disabled ? 'var(--auth-gray-400)' : color,
          marginBottom: subtitle ? '4px' : '0',
        }}
      >
        {title}
      </div>
      {subtitle && (
        <div
          style={{
            fontSize: 'var(--sap-font-caption)',
            color: disabled ? 'var(--auth-gray-400)' : 'var(--auth-gray-600)',
          }}
        >
          {subtitle}
        </div>
      )}
    </div>
  );
}

export default TransportQuickActionCard;