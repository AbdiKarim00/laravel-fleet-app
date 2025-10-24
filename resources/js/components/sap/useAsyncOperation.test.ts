import { describe, it, expect, vi } from 'vitest';
import { renderHook, act } from '@testing-library/react';
import { useAsyncOperation } from './useAsyncOperation';

describe('useAsyncOperation', () => {
  it('should initialize with correct default state', () => {
    const { result } = renderHook(() => useAsyncOperation());
    
    expect(result.current.loading).toBe(false);
    expect(result.current.error).toBeUndefined();
    expect(result.current.retryCount).toBe(0);
    expect(result.current.data).toBeUndefined();
  });

  it('should execute operation and set loading state', async () => {
    const { result } = renderHook(() => useAsyncOperation());
    
    const operation = vi.fn().mockResolvedValue('test data');
    
    await act(async () => {
      await result.current.execute(operation);
    });
    
    expect(operation).toHaveBeenCalled();
    expect(result.current.loading).toBe(false);
    expect(result.current.data).toBe('test data');
    expect(result.current.error).toBeUndefined();
  });

  it('should handle operation errors', async () => {
    const { result } = renderHook(() => useAsyncOperation());
    
    const error = new Error('Test error');
    const operation = vi.fn().mockRejectedValue(error);
    
    await act(async () => {
      await result.current.execute(operation);
    });
    
    expect(operation).toHaveBeenCalled();
    expect(result.current.loading).toBe(false);
    expect(result.current.error).toBeDefined();
    expect(result.current.error?.message).toBe('Test error');
    expect(result.current.retryCount).toBe(1);
  });

  it('should call onSuccess callback on successful operation', async () => {
    const onSuccess = vi.fn();
    const { result } = renderHook(() => useAsyncOperation({ onSuccess }));
    
    const operation = vi.fn().mockResolvedValue('test data');
    
    await act(async () => {
      await result.current.execute(operation);
    });
    
    expect(onSuccess).toHaveBeenCalledWith('test data');
  });

  it('should call onError callback on failed operation', async () => {
    const onError = vi.fn();
    const { result } = renderHook(() => useAsyncOperation({ onError }));
    
    const error = new Error('Test error');
    const operation = vi.fn().mockRejectedValue(error);
    
    await act(async () => {
      await result.current.execute(operation);
    });
    
    expect(onError).toHaveBeenCalled();
    expect(onError.mock.calls[0][0]).toHaveProperty('message', 'Test error');
  });

  it('should retry operation', async () => {
    const { result } = renderHook(() => useAsyncOperation());
    
    const error = new Error('Test error');
    const operation = vi.fn()
      .mockRejectedValueOnce(error)
      .mockResolvedValueOnce('test data');
    
    await act(async () => {
      await result.current.execute(operation);
    });
    
    expect(result.current.retryCount).toBe(1);
    expect(result.current.error).toBeDefined();
    
    await act(async () => {
      await result.current.retry();
    });
    
    expect(operation).toHaveBeenCalledTimes(2);
    expect(result.current.data).toBe('test data');
    expect(result.current.error).toBeUndefined();
  });

  it('should reset state', async () => {
    const { result } = renderHook(() => useAsyncOperation());
    
    const operation = vi.fn().mockResolvedValue('test data');
    
    await act(async () => {
      await result.current.execute(operation);
    });
    
    expect(result.current.data).toBe('test data');
    
    act(() => {
      result.current.reset();
    });
    
    expect(result.current.loading).toBe(false);
    expect(result.current.error).toBeUndefined();
    expect(result.current.retryCount).toBe(0);
    expect(result.current.data).toBeUndefined();
  });
});