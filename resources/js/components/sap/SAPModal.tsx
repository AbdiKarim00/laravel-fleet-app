import React, { useEffect } from 'react';
import { X } from 'lucide-react';
import { SAPButton } from './SAPButton';

interface SAPModalProps {
  isOpen: boolean;
  onClose: () => void;
  title: string;
  subtitle?: string;
  children: React.ReactNode;
  actions?: React.ReactNode;
  size?: 'sm' | 'md' | 'lg' | 'xl';
  showCloseButton?: boolean;
  closeOnOverlayClick?: boolean;
}

export function SAPModal({
  isOpen,
  onClose,
  title,
  subtitle,
  children,
  size = 'md',
  showCloseButton = true,
  closeOnOverlayClick = true
}: SAPModalProps) {
  // Handle escape key
  useEffect(() => {
    const handleEscape = (e: KeyboardEvent) => {
      if (e.key === 'Escape' && isOpen) {
        onClose();
      }
    };

    if (isOpen) {
      document.addEventListener('keydown', handleEscape);
      document.body.style.overflow = 'hidden';
    }

    return () => {
      document.removeEventListener('keydown', handleEscape);
      document.body.style.overflow = 'unset';
    };
  }, [isOpen, onClose]);

  if (!isOpen) return null;

  const sizeClasses = {
    sm: { maxWidth: '400px' },
    md: { maxWidth: '600px' },
    lg: { maxWidth: '800px' },
    xl: { maxWidth: '1200px' }
  };

  return (
    <div
      style={{
        position: 'fixed',
        top: 0,
        left: 0,
        right: 0,
        bottom: 0,
        backgroundColor: 'rgba(0, 0, 0, 0.5)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        zIndex: 1000,
        padding: 'var(--sap-space-lg)'
      }}
      onClick={closeOnOverlayClick ? onClose : undefined}
    >
      <div
        style={{
          backgroundColor: 'var(--auth-white)',
          borderRadius: 'var(--sap-border-radius-large)',
          boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)',
          width: '100%',
          ...sizeClasses[size],
          maxHeight: '90vh',
          overflow: 'hidden',
          display: 'flex',
          flexDirection: 'column'
        }}
        onClick={(e) => e.stopPropagation()}
      >
        {/* Header */}
        <div
          style={{
            padding: 'var(--sap-space-lg)',
            borderBottom: '1px solid var(--sap-border-color)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between'
          }}
        >
          <div>
            <h2
              style={{
                fontSize: 'var(--sap-font-header-3)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)',
                margin: 0,
                marginBottom: subtitle ? 'var(--sap-space-xs)' : 0
              }}
            >
              {title}
            </h2>
            {subtitle && (
              <p
                style={{
                  fontSize: 'var(--sap-font-body)',
                  color: 'var(--auth-gray-600)',
                  margin: 0
                }}
              >
                {subtitle}
              </p>
            )}
          </div>
          
          {showCloseButton && (
            <SAPButton
              variant="ghost"
              size="sm"
              onClick={onClose}
              icon={<X size={16} />}
              style={{
                padding: 'var(--sap-space-xs)',
                minWidth: 'auto'
              }}
            />
          )}
        </div>

        {/* Content */}
        <div
          style={{
            flex: 1,
            overflow: 'auto',
            padding: 'var(--sap-space-lg)'
          }}
        >
          {children}
        </div>
      </div>
    </div>
  );
}

export default SAPModal;