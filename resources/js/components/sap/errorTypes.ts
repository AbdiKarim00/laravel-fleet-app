/**
 * Error handling types and utilities for SAP components
 * 
 * This file contains standardized error types, error boundaries, and error handling utilities
 * to ensure consistent error handling across the SAP component library.
 */

// Base error types
export type ErrorType = 
  | 'validation'     // Validation errors
  | 'network'        // Network/HTTP errors
  | 'authentication' // Authentication/authorization errors
  | 'server'         // Server-side errors
  | 'client'         // Client-side errors
  | 'timeout'        // Timeout errors
  | 'not_found'      // Resource not found errors
  | 'unknown';       // Unknown/unexpected errors

// Standardized error interface
export interface SAPError {
  type: ErrorType;
  message: string;
  code?: string;
  details?: Record<string, any>;
  timestamp: Date;
  stack?: string;
}

// Error boundary props
export interface ErrorBoundaryProps {
  fallback?: React.ReactNode;
  onError?: (error: Error, errorInfo: React.ErrorInfo) => void;
  children: React.ReactNode;
}

// Error boundary state
export interface ErrorBoundaryState {
  hasError: boolean;
  error?: Error;
  errorInfo?: React.ErrorInfo;
}

// Component error state
export interface ComponentErrorState {
  error?: SAPError;
  loading: boolean;
  retryCount: number;
}

// Async component props with error handling
export interface AsyncComponentProps<T> {
  data?: T;
  loading?: boolean;
  error?: SAPError;
  onRetry?: () => void;
  retryCount?: number;
  maxRetries?: number;
}

// HTTP error details
export interface HttpErrorDetails {
  status?: number;
  statusText?: string;
  url?: string;
  method?: string;
}

// Validation error details
export interface ValidationErrorDetails {
  field?: string;
  value?: any;
  constraints?: string[];
}

// Error handler function type
export type ErrorHandler = (error: unknown) => SAPError;

// Retry configuration
export interface RetryConfig {
  maxRetries: number;
  delay: number;
  exponentialBackoff: boolean;
  retryableErrors: ErrorType[];
}

// Default retry configuration
export const DEFAULT_RETRY_CONFIG: RetryConfig = {
  maxRetries: 3,
  delay: 1000,
  exponentialBackoff: true,
  retryableErrors: ['network', 'server', 'timeout']
};

// Utility functions for error handling

/**
 * Creates a standardized SAPError from various error sources
 */
export function createSAPError(error: unknown, type: ErrorType = 'unknown'): SAPError {
  const timestamp = new Date();
  
  if (error instanceof Error) {
    return {
      type,
      message: error.message,
      stack: error.stack,
      timestamp
    };
  }
  
  if (typeof error === 'string') {
    return {
      type,
      message: error,
      timestamp
    };
  }
  
  return {
    type,
    message: 'An unknown error occurred',
    timestamp
  };
}

/**
 * Determines if an error is retryable based on configuration
 */
export function isRetryableError(error: SAPError, config: RetryConfig = DEFAULT_RETRY_CONFIG): boolean {
  return config.retryableErrors.includes(error.type);
}

/**
 * Formats an error for display to users
 */
export function formatErrorForDisplay(error: SAPError): string {
  switch (error.type) {
    case 'validation':
      return `Validation error: ${error.message}`;
    case 'network':
      return 'Network error. Please check your connection and try again.';
    case 'authentication':
      return 'Authentication error. Please log in and try again.';
    case 'server':
      return 'Server error. Please try again later.';
    case 'timeout':
      return 'Request timed out. Please try again.';
    case 'not_found':
      return 'Resource not found.';
    default:
      return error.message || 'An unexpected error occurred. Please try again.';
  }
}

/**
 * Creates an error from an HTTP response
 */
export function createHttpError(response: Response, details?: HttpErrorDetails): SAPError {
  return {
    type: getErrorTypeFromStatus(response.status),
    message: response.statusText || `HTTP ${response.status}`,
    code: response.status.toString(),
    details: {
      ...details,
      status: response.status,
      statusText: response.statusText,
      url: response.url
    },
    timestamp: new Date()
  };
}

/**
 * Determines error type from HTTP status code
 */
export function getErrorTypeFromStatus(status: number): ErrorType {
  if (status >= 400 && status < 500) {
    switch (status) {
      case 400:
        return 'validation';
      case 401:
      case 403:
        return 'authentication';
      case 404:
        return 'not_found';
      case 408:
        return 'timeout';
      default:
        return 'client';
    }
  }
  
  if (status >= 500) {
    return 'server';
  }
  
  return 'unknown';
}

/**
 * Creates a validation error
 */
export function createValidationError(message: string, field?: string, constraints?: string[]): SAPError {
  return {
    type: 'validation',
    message,
    details: field ? { field, constraints } : undefined,
    timestamp: new Date()
  };
}

/**
 * Creates a network error
 */
export function createNetworkError(message: string = 'Network error'): SAPError {
  return {
    type: 'network',
    message,
    timestamp: new Date()
  };
}

/**
 * Sleep function for retry delays
 */
export function sleep(ms: number): Promise<void> {
  return new Promise(resolve => setTimeout(resolve, ms));
}

/**
 * Retry function with exponential backoff
 */
export async function retryWithBackoff<T>(
  fn: () => Promise<T>,
  config: RetryConfig = DEFAULT_RETRY_CONFIG
): Promise<T> {
  let lastError: unknown;
  
  for (let i = 0; i <= config.maxRetries; i++) {
    try {
      return await fn();
    } catch (error) {
      lastError = error;
      
      if (i < config.maxRetries) {
        const sapError = createSAPError(error);
        if (isRetryableError(sapError, config)) {
          const delay = config.exponentialBackoff 
            ? config.delay * Math.pow(2, i)
            : config.delay;
          
          await sleep(delay);
          continue;
        }
      }
      
      throw error;
    }
  }
  
  throw lastError;
}