import React, { useState, useEffect, FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { LoginFormErrors, FeatureHighlight, LoginCredentials } from '@/types/auth';


import {
  ResponsiveContainer,
  WelcomePanel,
  MobileHeader,
  FormCard,
  InputField,
  RememberMeCheckbox,
  SubmitButton,
  LoginFooter,
} from '@/components/auth';

interface CorporateLoginProps {
  errors?: LoginFormErrors;
  status?: string;
  canResetPassword?: boolean;
}

export default function CorporateLogin({ 
  errors = {}, 
  status, 
  canResetPassword = true 
}: CorporateLoginProps) {
  const { data, setData, post, processing, reset } = useForm<LoginCredentials>({
    personal_number: '',
    password: '',
    remember_me: false,
  });

  const [formErrors, setFormErrors] = useState<LoginFormErrors>(errors);

  // Feature highlights for the welcome panel
  const features: FeatureHighlight[] = [
    {
      icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
      </svg>`,
      text: 'Secure Login',
      description: 'Multi-layer security with encryption and audit trails'
    },
    {
      icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
      </svg>`,
      text: 'Fast Access',
      description: 'Optimized performance for quick fleet operations'
    },
    {
      icon: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"></path>
      </svg>`,
      text: '24/7 Support',
      description: 'Dedicated technical support for fleet operations'
    }
  ];

  // Update form errors when props change
  useEffect(() => {
    setFormErrors(errors);
  }, [errors]);

  // Clear errors when user starts typing
  const handleInputChange = (field: keyof LoginCredentials, value: string | boolean) => {
    setData(field, value);
    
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
          companyName="Fleet Portal"
          features={features}
        />
        
        {/* Login Form Section */}
        <div className="login-form-section">
          {/* Mobile Header */}
          <MobileHeader companyName="Fleet Portal" />
          
          {/* Status Message */}
          {status && (
            <div className="mb-6 p-4 bg-green-50 border border-green-200 rounded-md">
              <p className="text-sm text-green-700">{status}</p>
            </div>
          )}
          
          {/* General Error Message */}
          {formErrors.general && (
            <div className="mb-6 p-4 bg-red-50 border border-red-200 rounded-md" role="alert">
              <p className="text-sm text-red-700">{formErrors.general}</p>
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
                checked={data.remember_me}
                onChange={(checked) => handleInputChange('remember_me', checked)}
                disabled={processing}
              />
              
              {canResetPassword && (
                <div className="forgot-password-container">
                  <a 
                    href="/forgot-password" 
                    className="forgot-password-link focus-visible"
                    tabIndex={processing ? -1 : 0}
                  >
                    Forgot your password?
                  </a>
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
            showContactAdmin={true}
            contactAdminUrl="/contact-admin"
            companyName="Government of Kenya"
          />
        </div>
      </ResponsiveContainer>
    </>
  );
}