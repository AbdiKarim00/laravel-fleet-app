import React, { createContext, useContext, useMemo, useState, useCallback } from 'react';

export type ToastType = 'success' | 'error' | 'warning' | 'info';

export interface ToastItem {
  id: number;
  type: ToastType;
  message: string;
  timeout?: number;
  persistent?: boolean;
}

interface ToastContextValue {
  addToast: (t: Omit<ToastItem, 'id'>) => void;
  removeToast: (id: number) => void;
  clearAllToasts: () => void;
  toasts: ToastItem[];
  // Convenience methods
  showSuccess: (message: string, timeout?: number) => void;
  showError: (message: string, persistent?: boolean) => void;
  showWarning: (message: string, timeout?: number) => void;
  showInfo: (message: string, timeout?: number) => void;
}

const ToastContext = createContext<ToastContextValue | undefined>(undefined);

export function ToastProvider({ children }: { children: React.ReactNode }) {
  const [toasts, setToasts] = useState<ToastItem[]>([]);

  const addToast = useCallback((t: Omit<ToastItem, 'id'>) => {
    const id = Date.now() + Math.floor(Math.random() * 1000);
    const newToast = { ...t, id };
    
    setToasts(prev => {
      // Limit to 5 toasts maximum
      const updated = [...prev, newToast];
      return updated.length > 5 ? updated.slice(-5) : updated;
    });

    // Auto-dismiss logic
    if (!t.persistent) {
      const timeout = t.timeout ?? (t.type === 'success' || t.type === 'info' ? 4000 : 6000);
      setTimeout(() => {
        setToasts(prev => prev.filter(x => x.id !== id));
      }, timeout);
    }
  }, []);

  const removeToast = useCallback((id: number) => {
    setToasts(prev => prev.filter(t => t.id !== id));
  }, []);

  const clearAllToasts = useCallback(() => {
    setToasts([]);
  }, []);

  // Convenience methods
  const showSuccess = useCallback((message: string, timeout = 4000) => {
    addToast({ type: 'success', message, timeout });
  }, [addToast]);

  const showError = useCallback((message: string, persistent = false) => {
    addToast({ type: 'error', message, persistent, timeout: persistent ? 0 : 8000 });
  }, [addToast]);

  const showWarning = useCallback((message: string, timeout = 6000) => {
    addToast({ type: 'warning', message, timeout });
  }, [addToast]);

  const showInfo = useCallback((message: string, timeout = 4000) => {
    addToast({ type: 'info', message, timeout });
  }, [addToast]);

  const value = useMemo(() => ({
    addToast,
    removeToast,
    clearAllToasts,
    toasts,
    showSuccess,
    showError,
    showWarning,
    showInfo
  }), [toasts, addToast, removeToast, clearAllToasts, showSuccess, showError, showWarning, showInfo]);

  return (
    <ToastContext.Provider value={value}>{children}</ToastContext.Provider>
  );
}

export function useToastContext() {
  const ctx = useContext(ToastContext);
  if (!ctx) throw new Error('useToastContext must be used within ToastProvider');
  return ctx;
}

// Custom hook for easier usage
export function useToast() {
  return useToastContext();
}
