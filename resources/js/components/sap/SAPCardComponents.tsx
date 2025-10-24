import React, { ReactNode } from 'react';

interface SAPCardHeaderProps {
  children: ReactNode;
  className?: string;
}

export function SAPCardHeader({ children, className = '' }: SAPCardHeaderProps) {
  return (
    <div className={`sap-card-header ${className}`}>
      {children}
    </div>
  );
}

interface SAPCardTitleProps {
  children: ReactNode;
  className?: string;
}

export function SAPCardTitle({ children, className = '' }: SAPCardTitleProps) {
  return (
    <h3 className={`sap-card-title ${className}`}>
      {children}
    </h3>
  );
}

interface SAPCardDescriptionProps {
  children: ReactNode;
  className?: string;
}

export function SAPCardDescription({ children, className = '' }: SAPCardDescriptionProps) {
  return (
    <p className={`sap-card-subtitle ${className}`}>
      {children}
    </p>
  );
}

interface SAPCardContentProps {
  children: ReactNode;
  className?: string;
}

export function SAPCardContent({ children, className = '' }: SAPCardContentProps) {
  return (
    <div className={`sap-card-content ${className}`}>
      {children}
    </div>
  );
}
