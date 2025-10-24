import React, { ReactNode } from 'react';
import { BadgeProps } from './types';

interface SAPBadgeProps extends BadgeProps {
  icon?: ReactNode;
}

export function SAPBadge({ 
  children, 
  variant = 'neutral', 
  size = 'md',
  icon,
  className = '' 
}: SAPBadgeProps) {
  return (
    <div className={`sap-badge ${variant} ${size} ${className}`}>
      {icon && <span className="sap-badge-icon">{icon}</span>}
      <span>{children}</span>
    </div>
  );
}

export default SAPBadge;