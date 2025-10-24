import { LoginCredentials, LoginFormErrors, ValidationSchema } from '@/types/auth';

// Validation schema for login form
export const loginValidationSchema: ValidationSchema = {
  personal_number: {
    required: true,
    pattern: /^[0-9]{8,12}$/,
    message: 'Personal number is required',
  },
  password: {
    required: true,
    minLength: 8,
    message: 'Password must be at least 8 characters',
  },
};

// Validate login form data
export const validateLoginForm = (data: LoginCredentials): LoginFormErrors => {
  const errors: LoginFormErrors = {};

  // Validate personal number
  if (!data.personal_number.trim()) {
    errors.personal_number = 'Personal number is required';
  }

  // Validate password
  if (!data.password) {
    errors.password = 'Password is required';
  } else if (data.password.length < loginValidationSchema.password.minLength) {
    errors.password = loginValidationSchema.password.message;
  }

  return errors;
};

// Debounce function for real-time validation
export const debounce = <T extends (...args: any[]) => any>(
  func: T,
  delay: number
): ((...args: Parameters<T>) => void) => {
  let timeoutId: NodeJS.Timeout;
  
  return (...args: Parameters<T>) => {
    clearTimeout(timeoutId);
    timeoutId = setTimeout(() => func(...args), delay);
  };
};

// Format personal number (uppercase, remove spaces)
export const formatPersonalNumber = (value: string): string => {
  return value.replace(/\s+/g, '').toUpperCase();
};

// Check password strength
export const getPasswordStrength = (password: string): {
  score: number;
  feedback: string[];
} => {
  const feedback: string[] = [];
  let score = 0;

  if (password.length >= 8) score += 1;
  else feedback.push('Use at least 8 characters');

  if (/[a-z]/.test(password)) score += 1;
  else feedback.push('Include lowercase letters');

  if (/[A-Z]/.test(password)) score += 1;
  else feedback.push('Include uppercase letters');

  if (/\d/.test(password)) score += 1;
  else feedback.push('Include numbers');

  if (/[^a-zA-Z0-9]/.test(password)) score += 1;
  else feedback.push('Include special characters');

  return { score, feedback };
};

// Error message mapping for server responses
export const errorMessages = {
  'invalid_credentials': 'Invalid personal number or password',
  'account_locked': 'Account temporarily locked. Contact administrator.',
  'network_error': 'Connection failed. Please check your internet connection.',
  'server_error': 'System temporarily unavailable. Please try again later.',
  'validation_error': 'Please check your input and try again.',
  'session_expired': 'Your session has expired. Please sign in again.',
  'too_many_attempts': 'Too many login attempts. Please try again later.',
} as const;

// Get user-friendly error message
export const getErrorMessage = (errorCode: string): string => {
  return errorMessages[errorCode as keyof typeof errorMessages] || 'An unexpected error occurred. Please try again.';
};