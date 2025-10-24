// Authentication-related TypeScript interfaces

export interface LoginCredentials {
    personal_number: string;
  password: string;
  remember_me: boolean;
}

export interface AuthenticationRequest extends LoginCredentials {
  device_info?: {
    user_agent: string;
    ip_address: string;
    device_type: 'desktop' | 'mobile' | 'tablet';
  };
}

export interface AuthenticationResponse {
  success: boolean;
  user?: {
    id: string;
    name: string;
    role: string;
    permissions: string[];
    dashboard_preferences?: Record<string, any>;
  };
  token?: string;
  redirect_url?: string;
  error?: {
    code: string;
    message: string;
    field?: string;
  };
}

export interface ValidationSchema {
  personal_number: {
    required: true;
    pattern: RegExp;
    message: string;
  };
  password: {
    required: true;
    minLength: number;
    message: string;
  };
}

export interface LoginFormState {
  personalNumber: string;
  password: string;
  rememberMe: boolean;
  isSubmitting: boolean;
  errors: Record<string, string>;
  showPassword: boolean;
}

export interface LoginFormErrors {
  personal_number?: string;
  password?: string;
  general?: string;
}

export interface FeatureHighlight {
  icon: string;
  text: string;
  description?: string;
}

export interface LoginPageProps {
  errors?: LoginFormErrors;
  status?: string;
  canResetPassword?: boolean;
}