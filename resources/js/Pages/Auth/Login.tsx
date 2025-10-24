import React, { useState, useEffect, FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { LoginFormErrors, FeatureHighlight } from '@/types/auth';
import {
  ResponsiveContainer,
  WelcomePanel,
  MobileHeader,
  FormCard,
  InputField,
  RememberMeCheckbox,
  SubmitButton,
  LoginFooter,
  ForgotPasswordModal,
} from '@/components/auth';

interface LoginProps {
  errors?: LoginFormErrors;
  status?: string;
  canResetPassword?: boolean;
}

export default function Login({ 
  errors = {}, 
  status, 
  canResetPassword = true 
}: LoginProps) {
  const { data, setData, post, processing, reset } = useForm({
    personal_number: '',
    password: '',
    remember: false,
  });

  const [formErrors, setFormErrors] = useState<LoginFormErrors>(errors);
  const [showForgotPasswordModal, setShowForgotPasswordModal] = useState(false);

  // Feature highlights for the welcome panel - ERP/Government focused
  const features: FeatureHighlight[] = [
    {
      icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
      </svg>`,
      text: 'Government Security',
      description: 'Enterprise-grade security with government compliance standards'
    },
    {
      icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
      </svg>`,
      text: 'Real-time Analytics',
      description: 'Live fleet monitoring and comprehensive reporting dashboard'
    },
    {
      icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
      </svg>`,
      text: 'Multi-Department Access',
      description: 'Centralized platform for all government transport departments'
    },
    {
      icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
      </svg>`,
      text: '24/7 Operations',
      description: 'Round-the-clock system availability with dedicated support'
    }
  ];

  // Update form errors when props change
  useEffect(() => {
    setFormErrors(errors);
  }, [errors]);

  // Clear errors when user starts typing
  const handleInputChange = (field: string, value: string | boolean) => {
    setData(field as any, value);
    
    // Clear field-specific error
    if (formErrors[field as keyof LoginFormErrors]) {
      setFormErrors(prev => ({
        ...prev,
        [field]: undefined
      }));
    }
    
    // Clear general error
    if (formErrors.general) {
      setFormErrors(prev => ({
        ...prev,
        general: undefined
      }));
    }
  };

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault();
    
    // Client-side validation
    const newErrors: LoginFormErrors = {};
    
    if (!data.personal_number.trim()) {
      newErrors.personal_number = 'Personal number is required';
    }
    
    if (!data.password) {
      newErrors.password = 'Password is required';
    } else if (data.password.length < 8) {
      newErrors.password = 'Password must be at least 8 characters';
    }
    
    if (Object.keys(newErrors).length > 0) {
      setFormErrors(newErrors);
      return;
    }
    
    // Submit form
    post('/login', {
      onError: (errors) => {
        setFormErrors(errors as LoginFormErrors);
      },
      onSuccess: () => {
        reset();
      }
    });
  };

  return (
    <>
      <Head title="Sign In - Fleet Management Portal" />
      
      <ResponsiveContainer>
        {/* Welcome Panel - Desktop Only */}
        <WelcomePanel
          companyName="SDATIMS"
          features={features}
        />
        
        {/* Login Form Section */}
        <div className="login-form-section">
          {/* Mobile Header */}
          <MobileHeader companyName="Fleet Portal" />
          
          {/* Status Message */}
          {status && (
            <div className="status-message status-message--success" role="status">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <span>{status}</span>
            </div>
          )}
          
          {/* General Error Message */}
          {formErrors.general && (
            <div className="status-message status-message--error" role="alert">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
              </svg>
              <span>{formErrors.general}</span>
            </div>
          )}
          
          <FormCard
            title="Sign In"
            subtitle="Enter your credentials to access the fleet management system"
            isLoading={processing}
          >
            <form onSubmit={handleSubmit} noValidate>
              <InputField
                type="text"
                name="personal_number"
                label="Personal Number"
                value={data.personal_number}
                onChange={(value) => handleInputChange('personal_number', value.toUpperCase())}
                error={formErrors.personal_number}
                required
                autoComplete="username"
                placeholder="Enter your personal number"
              />
              
              <InputField
                type="password"
                name="password"
                label="Password"
                value={data.password}
                onChange={(value) => handleInputChange('password', value)}
                error={formErrors.password}
                required
                autoComplete="current-password"
                placeholder="Enter your password"
              />
              
              <RememberMeCheckbox
                checked={data.remember}
                onChange={(checked) => handleInputChange('remember', checked)}
                disabled={processing}
              />
              
              {canResetPassword && (
                <div className="forgot-password-container">
                  <button 
                    type="button"
                    onClick={() => setShowForgotPasswordModal(true)}
                    className="forgot-password-link"
                    tabIndex={processing ? -1 : 0}
                  >
                    Forgot your password?
                  </button>
                </div>
              )}
              
              <SubmitButton
                isLoading={processing}
                disabled={processing}
                loadingText="Signing in..."
              >
                Sign In
              </SubmitButton>
            </form>
          </FormCard>
          
          <LoginFooter
            showAccessRequest={true}
            accessRequestUrl="/access-request"
            companyName="Government of Kenya"
          />
        </div>
      </ResponsiveContainer>

      {/* Forgot Password Modal */}
      <ForgotPasswordModal
        isOpen={showForgotPasswordModal}
        onClose={() => setShowForgotPasswordModal(false)}
        companyName="SDATIMS"
        logo="/storage/logo-sdatims.png"
      />
    </>
  );
}