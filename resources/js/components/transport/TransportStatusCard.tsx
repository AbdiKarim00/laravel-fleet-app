import React, { ReactNode, CSSProperties } from 'react';
import { SAPCard } from '@/components/sap';

interface StatusItem {
  label: string;
  value: number;
  color: string;
  backgroundColor: string;
  icon?: ReactNode;
  percentage?: number;
  trend?: {
    value: string | number;
    direction: 'up' | 'down' | 'neutral';
  };
}

interface TransportStatusCardProps {
  title: string;
  subtitle?: string;
  items: StatusItem[];
  onClick?: () => void;
  className?: string;
  style?: CSSProperties;
  actions?: ReactNode;
  showPercentages?: boolean;
  layout?: 'vertical' | 'horizontal';
}

export function TransportStatusCard({
  title,
  subtitle,
  items,
  onClick,
  className = '',
  style = {},
  actions,
  showPercentages = false,
  layout = 'vertical',
}: TransportStatusCardProps) {
  const total = items.reduce((sum, item) => sum + item.value, 0);

  const StatusRow = ({ item }: { item: StatusItem }) => {
    const percentage = total > 0 ? (item.value / total) * 100 : 0;
    
    return (
      <div
        style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          padding: 'var(--sap-space-md)',
          backgroundColor: item.backgroundColor,
          borderRadius: 'var(--sap-border-radius)',
          border: `1px solid ${item.color}20`,
          marginBottom: layout === 'vertical' ? 'var(--sap-space-sm)' : '0',
          marginRight: layout === 'horizontal' ? 'var(--sap-space-sm)' : '0',
          flex: layout === 'horizontal' ? 1 : 'none',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          {item.icon && (
            <div style={{ color: item.color, display: 'flex', alignItems: 'center' }}>
              {item.icon}
            </div>
          )}
          <span
            style={{
              fontSize: 'var(--sap-font-body)',
              color: item.color,
              fontWeight: 'var(--auth-font-medium)',
            }}
          >
            {item.label}:
          </span>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          <span
            style={{
              fontSize: 'var(--sap-font-body)',
              fontWeight: 'var(--auth-font-bold)',
              color: item.color,
            }}
          >
            {item.value}
          </span>
          {showPercentages && (
            <span
              style={{
                fontSize: 'var(--sap-font-caption)',
                color: 'var(--auth-gray-600)',
              }}
            >
              ({percentage.toFixed(1)}%)
            </span>
          )}
          {item.trend && (
            <span
              style={{
                fontSize: 'var(--sap-font-caption)',
                color: 
                  item.trend.direction === 'up' ? 'var(--sap-success)' :
                  item.trend.direction === 'down' ? 'var(--sap-error)' :
                  'var(--auth-gray-600)',
              }}
            >
              {item.trend.direction === 'up' && '↗'}
              {item.trend.direction === 'down' && '↘'}
              {item.trend.direction === 'neutral' && '→'}
              {item.trend.value}
            </span>
          )}
        </div>
      </div>
    );
  };

  return (
    <SAPCard
      title={title}
      subtitle={subtitle}
      actions={actions}
      className={`transport-status-card ${className}`}
      style={{
        border: '2px solid var(--auth-primary)',
        cursor: onClick ? 'pointer' : 'default',
        ...style,
      }}
      onClick={onClick}
    >
      {items.length > 0 ? (
        <div
          style={{
            display: 'flex',
            flexDirection: layout === 'vertical' ? 'column' : 'row',
            gap: layout === 'vertical' ? 'var(--sap-space-sm)' : 'var(--sap-space-md)',
          }}
        >
          {items.map((item, index) => (
            <StatusRow key={index} item={item} />
          ))}
        </div>
      ) : (
        <div
          style={{
            padding: 'var(--sap-space-lg)',
            textAlign: 'center',
            color: 'var(--auth-gray-600)',
          }}
        >
          Loading status information...
        </div>
      )}
    </SAPCard>
  );
}

export default TransportStatusCard;