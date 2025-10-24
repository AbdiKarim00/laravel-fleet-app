import React, { FormEvent, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { InputField } from './InputField';

interface ForgotPasswordModalProps {
  isOpen: boolean;
  onClose: () => void;
  logo?: string;
  companyName?: string;
  className?: string;
}

export const ForgotPasswordModal: React.FC<ForgotPasswordModalProps> = ({ 
  isOpen, 
  onClose, 
  logo,
  companyName = 'SDATIMS',
  className = ''
}) => {
  const { data, setData, post, processing, reset } = useForm({
    email: '',
  });

  const [formErrors, setFormErrors] = useState<Record<string, string>>({});
  const [status, setStatus] = useState<string>('');

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault();
    
    // Client-side validation
    const newErrors: Record<string, string> = {};
    
    if (!data.email.trim()) {
      newErrors.email = 'Email address is required';
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) {
      newErrors.email = 'Please enter a valid email address';
    }
    
    if (Object.keys(newErrors).length > 0) {
      setFormErrors(newErrors);
      return;
    }
    
    // Clear errors and submit
    setFormErrors({});
    post('/forgot-password', {
      onSuccess: () => {
        setStatus('Password reset link sent to your email address.');
        reset();
      },
      onError: (errors) => {
        setFormErrors(errors as Record<string, string>);
      }
    });
  };

  const handleInputChange = (field: string, value: string) => {
    setData(field as any, value);
    
    // Clear field-specific error
    if (formErrors[field]) {
      setFormErrors(prev => ({
        ...prev,
        [field]: undefined
      }));
    }
  };

  const handleClose = () => {
    reset();
    setFormErrors({});
    setStatus('');
    onClose();
  };

  if (!isOpen) return null;

  return (
    <div 
      className={`modal-overlay ${className}`} 
      onClick={handleClose}
      role="dialog"
      aria-modal="true"
      aria-labelledby="modal-title"
      aria-describedby="modal-subtitle"
    >
      <div 
        className="modal-container" 
        onClick={(e) => e.stopPropagation()}
        role="document"
      >
        <div className="modal-header">
          <div className="modal-logo">
            <img 
              src={logo || '/logo-sdatims.png'} 
              alt={`${companyName} Logo`} 
              className="modal-logo-image"
              loading="eager"
              onError={(e) => {
                console.warn('Logo failed to load:', e.currentTarget.src);
              }}
            />
          </div>
          <h2 id="modal-title" className="modal-title">Reset Your Password</h2>
          <p id="modal-subtitle" className="modal-subtitle">
            Enter your email address to receive a secure reset link
          </p>
          <button 
            onClick={handleClose}
            className="modal-close-btn"
            type="button"
            aria-label="Close modal"
            title="Close"
          >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div className="modal-body">
          {/* Status Messages */}
          {status && (
            <div className="modal-alert modal-alert--success">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <div>
                <h3>Email Sent Successfully</h3>
                <p>{status}</p>
              </div>
            </div>
          )}

          {formErrors.general && (
            <div className="modal-alert modal-alert--error">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
              </svg>
              <div>
                <h3>Error</h3>
                <p>{formErrors.general}</p>
              </div>
            </div>
          )}

          {/* Form */}
          <form onSubmit={handleSubmit} className="modal-form">
            <InputField
              type="email"
              name="email"
              label="Email Address"
              value={data.email}
              onChange={(value) => handleInputChange('email', value)}
              error={formErrors.email}
              required
              autoComplete="email"
              placeholder="Enter your registered email address"
              icon={
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                </svg>
              }
            />

            <div className="modal-actions">
              <button
                type="button"
                onClick={handleClose}
                className="modal-btn modal-btn--secondary"
              >
                Cancel
              </button>
              <button
                type="submit"
                disabled={processing}
                className="modal-btn modal-btn--primary"
              >
                {processing ? (
                  <>
                    <div className="modal-spinner"></div>
                    Sending...
                  </>
                ) : (
                  <>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    Send Reset Link
                  </>
                )}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}