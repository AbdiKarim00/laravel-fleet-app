import React from 'react';

interface SubmitButtonProps {
  isLoading: boolean;
  disabled?: boolean;
  children: React.ReactNode;
  loadingText?: string;
  onClick?: () => void;
  type?: 'button' | 'submit';
}

export const SubmitButton: React.FC<SubmitButtonProps> = ({
  isLoading,
  disabled = false,
  children,
  loadingText = 'Signing in...',
  onClick,
  type = 'submit',
}) => {
  return (
    <button
      type={type}
      onClick={onClick}
      disabled={disabled || isLoading}
      className="submit-button focus-visible"
      aria-describedby="submit-button-status"
    >
      <div className="submit-button-content">
        {isLoading && <div className="loading-spinner" aria-hidden="true" />}
        <span>{isLoading ? loadingText : children}</span>
      </div>
      <div id="submit-button-status" className="sr-only">
        {isLoading ? 'Signing in, please wait' : 'Ready to sign in'}
      </div>
    </button>
  );
};