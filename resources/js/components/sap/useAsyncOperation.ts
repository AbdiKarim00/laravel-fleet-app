import { useState, useCallback, useRef } from 'react';
import { 
  SAPError, 
  ComponentErrorState, 
  AsyncComponentProps,
  createSAPError,
  retryWithBackoff,
  DEFAULT_RETRY_CONFIG,
  RetryConfig
} from './errorTypes';

/**
 * Hook for handling async operations with standardized error handling
 * 
 * This hook provides a consistent way to handle async operations, loading states,
 * and error handling across SAP components.
 */

interface UseAsyncOperationOptions<T> {
  onSuccess?: (data: T) => void;
  onError?: (error: SAPError) => void;
  onRetry?: () => void;
  maxRetries?: number;
  retryConfig?: RetryConfig;
}

interface AsyncOperationResult<T> extends ComponentErrorState {
  data?: T;
  execute: (operation: () => Promise<T>) => Promise<void>;
  retry: () => void;
  reset: () => void;
}

export function useAsyncOperation<T>(
  options: UseAsyncOperationOptions<T> = {}
): AsyncOperationResult<T> {
  const [state, setState] = useState<ComponentErrorState>({
    loading: false,
    retryCount: 0
  });
  
  const [data, setData] = useState<T | undefined>(undefined);
  const operationRef = useRef<(() => Promise<T>) | undefined>(undefined);
  
  const { 
    onSuccess, 
    onError, 
    onRetry,
    maxRetries = 3,
    retryConfig = DEFAULT_RETRY_CONFIG
  } = options;

  const execute = useCallback(async (operation: () => Promise<T>) => {
    setState(prev => ({ ...prev, loading: true, error: undefined }));
    operationRef.current = operation;
    
    try {
      // If maxRetries > 0, use retry logic
      let result: T;
      if (maxRetries > 0) {
        result = await retryWithBackoff(operation, {
          ...retryConfig,
          maxRetries
        });
      } else {
        result = await operation();
      }
      
      setData(result);
      setState(prev => ({ ...prev, loading: false, error: undefined }));
      
      if (onSuccess) {
        onSuccess(result);
      }
    } catch (error) {
      const sapError = createSAPError(error);
      setState(prev => ({
        ...prev,
        loading: false,
        error: sapError,
        retryCount: prev.retryCount + 1
      }));
      
      if (onError) {
        onError(sapError);
      }
    }
  }, [onSuccess, onError, maxRetries, retryConfig]);

  const retry = useCallback(() => {
    if (operationRef.current) {
      if (onRetry) {
        onRetry();
      }
      execute(operationRef.current);
    }
  }, [execute, onRetry]);

  const reset = useCallback(() => {
    setState({
      loading: false,
      retryCount: 0
    });
    setData(undefined);
  }, []);

  return {
    ...state,
    data,
    execute,
    retry,
    reset
  };
}

export default useAsyncOperation;