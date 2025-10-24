import { describe, it, expect, vi } from 'vitest';
import { 
  createSAPError, 
  createHttpError, 
  createValidationError, 
  createNetworkError,
  getErrorTypeFromStatus,
  formatErrorForDisplay,
  isRetryableError,
  sleep
} from './errorTypes';

describe('errorTypes', () => {
  describe('createSAPError', () => {
    it('should create error from Error instance', () => {
      const error = new Error('Test error');
      const sapError = createSAPError(error, 'network');
      
      expect(sapError.type).toBe('network');
      expect(sapError.message).toBe('Test error');
      expect(sapError.timestamp).toBeInstanceOf(Date);
    });

    it('should create error from string', () => {
      const sapError = createSAPError('String error', 'validation');
      
      expect(sapError.type).toBe('validation');
      expect(sapError.message).toBe('String error');
      expect(sapError.timestamp).toBeInstanceOf(Date);
    });

    it('should create default error for unknown types', () => {
      const sapError = createSAPError({});
      
      expect(sapError.type).toBe('unknown');
      expect(sapError.message).toBe('An unknown error occurred');
      expect(sapError.timestamp).toBeInstanceOf(Date);
    });
  });

  describe('createHttpError', () => {
    it('should create HTTP error from response', () => {
      const response = new Response(null, {
        status: 404,
        statusText: 'Not Found'
      });
      
      const sapError = createHttpError(response);
      
      expect(sapError.type).toBe('not_found');
      expect(sapError.message).toBe('Not Found');
      expect(sapError.code).toBe('404');
      expect(sapError.timestamp).toBeInstanceOf(Date);
    });
  });

  describe('createValidationError', () => {
    it('should create validation error', () => {
      const sapError = createValidationError('Field is required', 'email');
      
      expect(sapError.type).toBe('validation');
      expect(sapError.message).toBe('Field is required');
      expect(sapError.details?.field).toBe('email');
      expect(sapError.timestamp).toBeInstanceOf(Date);
    });
  });

  describe('createNetworkError', () => {
    it('should create network error with default message', () => {
      const sapError = createNetworkError();
      
      expect(sapError.type).toBe('network');
      expect(sapError.message).toBe('Network error');
      expect(sapError.timestamp).toBeInstanceOf(Date);
    });

    it('should create network error with custom message', () => {
      const sapError = createNetworkError('Connection timeout');
      
      expect(sapError.type).toBe('network');
      expect(sapError.message).toBe('Connection timeout');
      expect(sapError.timestamp).toBeInstanceOf(Date);
    });
  });

  describe('getErrorTypeFromStatus', () => {
    it('should return validation for 400 status', () => {
      expect(getErrorTypeFromStatus(400)).toBe('validation');
    });

    it('should return authentication for 401 status', () => {
      expect(getErrorTypeFromStatus(401)).toBe('authentication');
    });

    it('should return authentication for 403 status', () => {
      expect(getErrorTypeFromStatus(403)).toBe('authentication');
    });

    it('should return not_found for 404 status', () => {
      expect(getErrorTypeFromStatus(404)).toBe('not_found');
    });

    it('should return timeout for 408 status', () => {
      expect(getErrorTypeFromStatus(408)).toBe('timeout');
    });

    it('should return client for other 4xx status', () => {
      expect(getErrorTypeFromStatus(422)).toBe('client');
    });

    it('should return server for 5xx status', () => {
      expect(getErrorTypeFromStatus(500)).toBe('server');
    });

    it('should return unknown for other status codes', () => {
      expect(getErrorTypeFromStatus(200)).toBe('unknown');
    });
  });

  describe('formatErrorForDisplay', () => {
    it('should format validation error', () => {
      const error = createSAPError('Invalid email', 'validation');
      const message = formatErrorForDisplay(error);
      
      expect(message).toBe('Validation error: Invalid email');
    });

    it('should format network error', () => {
      const error = createSAPError('Network issue', 'network');
      const message = formatErrorForDisplay(error);
      
      expect(message).toBe('Network error. Please check your connection and try again.');
    });

    it('should format authentication error', () => {
      const error = createSAPError('Not authorized', 'authentication');
      const message = formatErrorForDisplay(error);
      
      expect(message).toBe('Authentication error. Please log in and try again.');
    });

    it('should format server error', () => {
      const error = createSAPError('Server issue', 'server');
      const message = formatErrorForDisplay(error);
      
      expect(message).toBe('Server error. Please try again later.');
    });

    it('should format timeout error', () => {
      const error = createSAPError('Request timeout', 'timeout');
      const message = formatErrorForDisplay(error);
      
      expect(message).toBe('Request timed out. Please try again.');
    });

    it('should format not found error', () => {
      const error = createSAPError('Resource not found', 'not_found');
      const message = formatErrorForDisplay(error);
      
      expect(message).toBe('Resource not found.');
    });

    it('should format unknown error with message', () => {
      const error = createSAPError('Something went wrong', 'unknown');
      const message = formatErrorForDisplay(error);
      
      expect(message).toBe('Something went wrong');
    });

    it('should format unknown error without message', () => {
      const error = createSAPError({}, 'unknown');
      const message = formatErrorForDisplay(error);
      
      expect(message).toBe('An unknown error occurred');
    });
  });

  describe('isRetryableError', () => {
    it('should return true for retryable errors', () => {
      const networkError = createSAPError('Network error', 'network');
      const serverError = createSAPError('Server error', 'server');
      const timeoutError = createSAPError('Timeout error', 'timeout');
      
      expect(isRetryableError(networkError)).toBe(true);
      expect(isRetryableError(serverError)).toBe(true);
      expect(isRetryableError(timeoutError)).toBe(true);
    });

    it('should return false for non-retryable errors', () => {
      const validationError = createSAPError('Validation error', 'validation');
      const authError = createSAPError('Auth error', 'authentication');
      
      expect(isRetryableError(validationError)).toBe(false);
      expect(isRetryableError(authError)).toBe(false);
    });
  });

  describe('sleep', () => {
    it('should resolve after specified time', async () => {
      const start = Date.now();
      await sleep(10);
      const end = Date.now();
      
      expect(end - start).toBeGreaterThanOrEqual(9); // Allow for small timing variations
    });
  });
});