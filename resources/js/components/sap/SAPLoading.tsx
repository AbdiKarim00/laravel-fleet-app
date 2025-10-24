import React from 'react';
import { Loader2 } from 'lucide-react';

interface SAPLoadingProps {
  size?: 'sm' | 'md' | 'lg';
  variant?: 'spinner' | 'dots' | 'pulse';
  text?: string;
  overlay?: boolean;
  className?: string;
}

export function SAPLoading({
  size = 'md',
  variant = 'spinner',
  text,
  overlay = false,
  className = ''
}: SAPLoadingProps) {
  const renderSpinner = () => {
    switch (variant) {
      case 'spinner':
        return <Loader2 className={`sap-loading-spinner sap-loading-${size} animate-spin`} />;
      
      case 'dots':
        return (
          <div className={`sap-loading-dots sap-loading-${size}`}>
            <div className="sap-loading-dot"></div>
            <div className="sap-loading-dot"></div>
            <div className="sap-loading-dot"></div>
          </div>
        );
      
      case 'pulse':
        return (
          <div className={`sap-loading-pulse sap-loading-${size}`}>
            <div className="sap-loading-pulse-bar"></div>
            <div className="sap-loading-pulse-bar"></div>
            <div className="sap-loading-pulse-bar"></div>
          </div>
        );
      
      default:
        return <Loader2 className={`sap-loading-spinner sap-loading-${size} animate-spin`} />;
    }
  };

  const content = (
    <div className={`sap-loading ${className}`}>
      {renderSpinner()}
      {text && <div className="sap-loading-text">{text}</div>}
    </div>
  );

  if (overlay) {
    return (
      <div className="sap-loading-overlay">
        {content}
      </div>
    );
  }

  return content;
}

export default SAPLoading;