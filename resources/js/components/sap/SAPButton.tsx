import React, { ReactNode, ButtonHTMLAttributes } from 'react';
import { Slot } from '@radix-ui/react-slot';
import { Loader2 } from 'lucide-react';
import { ButtonProps } from './types';

interface SAPButtonProps extends ButtonHTMLAttributes<HTMLButtonElement>, ButtonProps {}

export function SAPButton({
  variant = 'primary',
  size = 'md',
  loading = false,
  icon,
  children,
  actionType,
  className = '',
  disabled,
  fullWidth = false,
  style,
  asChild = false,
  ...props
}: SAPButtonProps) {
  const getButtonClass = () => {
    let baseClass = 'sap-btn';

    if (variant === 'action') {
      baseClass = 'sap-action-btn';
      if (actionType) {
        baseClass += ` ${actionType}`;
      }
    } else {
      baseClass += ` sap-btn-${variant}`;
    }

    return `${baseClass} ${className}`;
  };

  const buttonStyle = {
    ...(fullWidth && { width: '100%' }),
    ...style
  };

  const Comp = asChild ? Slot : 'button';

  // When using asChild, we need to ensure only one child element is rendered
  // and we don't add loading states or icons that would interfere with the Slot
  if (asChild) {
    return (
      <Comp
        className={getButtonClass()}
        style={buttonStyle}
        {...props}
      >
        {children}
      </Comp>
    );
  }

  return (
    <Comp
      className={getButtonClass()}
      disabled={disabled || loading}
      style={buttonStyle}
      {...props}
    >
      {loading ? (
        <Loader2 size={16} className="animate-spin" />
      ) : icon ? (
        icon
      ) : null}
      {children && <span>{children}</span>}
    </Comp>
  );
}

export default SAPButton;