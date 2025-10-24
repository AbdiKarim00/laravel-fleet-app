import React, { ReactNode, CSSProperties } from 'react';
import { CardProps } from './types';

interface SAPCardProps extends CardProps {}

export function SAPCard({ 
  title, 
  subtitle, 
  children, 
  className = '', 
  actions, 
  icon, 
  style, 
  onClick,
  onMouseEnter,
  onMouseLeave
}: SAPCardProps) {
  return (
    <div 
      className={`sap-card ${className}`} 
      style={style}
      onClick={onClick}
      onMouseEnter={onMouseEnter}
      onMouseLeave={onMouseLeave}
    >
      {(title || subtitle || actions || icon) && (
        <div className="sap-card-header">
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            {icon && (
              <div className="sap-card-icon" style={{ 
                color: 'var(--brand-primary)',
                display: 'flex',
                alignItems: 'center'
              }}>
                {icon}
              </div>
            )}
            <div>
              {title && <div className="sap-card-title">{title}</div>}
              {subtitle && <div className="sap-card-subtitle">{subtitle}</div>}
            </div>
          </div>
          {actions && <div className="sap-card-actions">{actions}</div>}
        </div>
      )}
      <div className="sap-card-content">
        {children}
      </div>
    </div>
  );
}

export default SAPCard;