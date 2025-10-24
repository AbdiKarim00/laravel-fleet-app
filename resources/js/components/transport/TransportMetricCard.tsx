import React, { ReactNode, CSSProperties } from 'react';
import { SAPCard } from '@/components/sap';

interface TransportMetricCardProps {
  title: string;
  value: string | number;
  icon: ReactNode;
  color?: string;
  backgroundColor?: string;
  onClick?: () => void;
  className?: string;
  style?: CSSProperties;
  subtitle?: string;
  badge?: ReactNode;
  trend?: {
    value: string | number;
    direction: 'up' | 'down' | 'neutral';
    color?: string;
  };
}

export function TransportMetricCard({
  title,
  value,
  icon,
  color = 'var(--auth-primary)',
  backgroundColor = 'var(--sap-primary-background)',
  onClick,
  className = '',
  style = {},
  subtitle,
  badge,
  trend,
}: TransportMetricCardProps) {
  const cardStyle: CSSProperties = {
    backgroundColor,
    border: `2px solid ${color}`,
    cursor: onClick ? 'pointer' : 'default',
    transition: 'all 0.2s ease',
    ...style,
  };

  const handleMouseEnter = (e: React.MouseEvent<HTMLDivElement>) => {
    if (onClick) {
      e.currentTarget.style.transform = 'translateY(-2px)';
      e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
    }
  };

  const handleMouseLeave = (e: React.MouseEvent<HTMLDivElement>) => {
    if (onClick) {
      e.currentTarget.style.transform = 'translateY(0)';
      e.currentTarget.style.boxShadow = 'none';
    }
  };

  return (
    <SAPCard
      className={`transport-metric-card ${className}`}
      style={cardStyle}
      onClick={onClick}
      onMouseEnter={handleMouseEnter}
      onMouseLeave={handleMouseLeave}
    >
      <div
        style={{
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          padding: 'var(--sap-space-lg)',
        }}
      >
        <div style={{ flex: 1 }}>
          <div
            style={{
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--auth-gray-600)',
              marginBottom: '4px',
            }}
          >
            {title}
          </div>
          {subtitle && (
            <div
              style={{
                fontSize: 'var(--sap-font-caption)',
                color: 'var(--auth-gray-500)',
                marginBottom: '2px',
              }}
            >
              {subtitle}
            </div>
          )}
          <div
            style={{
              fontSize: 'var(--sap-font-header-2)',
              fontWeight: 'var(--auth-font-bold)',
              color: 'var(--auth-gray-900)',
              marginBottom: trend || badge ? '4px' : '0',
            }}
          >
            {value}
          </div>
          {trend && (
            <div
              style={{
                fontSize: 'var(--sap-font-caption)',
                color: trend.color || (
                  trend.direction === 'up' ? 'var(--sap-success)' :
                  trend.direction === 'down' ? 'var(--sap-error)' :
                  'var(--auth-gray-600)'
                ),
                display: 'flex',
                alignItems: 'center',
                gap: '2px',
              }}
            >
              {trend.direction === 'up' && '↗'}
              {trend.direction === 'down' && '↘'}
              {trend.direction === 'neutral' && '→'}
              {trend.value}
            </div>
          )}
          {badge && (
            <div style={{ marginTop: '4px' }}>
              {badge}
            </div>
          )}
        </div>
        <div
          style={{
            color: color,
            opacity: 0.8,
            marginLeft: 'var(--sap-space-md)',
          }}
        >
          {icon}
        </div>
      </div>
    </SAPCard>
  );
}

export default TransportMetricCard;