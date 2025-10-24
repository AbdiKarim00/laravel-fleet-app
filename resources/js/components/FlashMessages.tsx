import React, { useEffect } from 'react';
import { usePage } from '@inertiajs/react';
import { useToastContext } from '@/components/sap/toast/ToastProvider';

export function FlashMessages() {
  const { flash } = usePage<{ flash: any }>().props;
  const { addToast } = useToastContext();

  useEffect(() => {
    if (!flash) return;

    const types: Array<'success' | 'error' | 'warning' | 'info'> = ['success', 'error', 'warning', 'info'];
    types.forEach((t) => {
      const msg = flash[t];
      if (msg) {
        addToast({ type: t, message: typeof msg === 'string' ? msg : JSON.stringify(msg) });
      }
    });
  }, [flash, addToast]);

  return null;
}