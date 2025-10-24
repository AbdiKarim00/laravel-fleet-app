import './bootstrap';
import '../css/app.css';

import { createRoot } from 'react-dom/client';
import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ThemeProvider } from '@/components/theme-provider';
import { ErrorBoundary } from '@/components/error-boundary';
import { NotificationProvider } from '@/contexts/NotificationContext';
import { ToastProvider, SAPToast } from '@/components/sap';
import { initializeTheme } from '@/utils/themeManager';

import { Ziggy } from 'ziggy';

// Initialize theme manager early
initializeTheme();

const appName = import.meta.env.VITE_APP_NAME || 'SDATIMS';

/**
 * Configure Inertia.js CSRF token handling
 * This ensures all Inertia requests include the CSRF token
 */

createInertiaApp({
  title: title => `${title} - ${appName}`,
  resolve: name =>
    resolvePageComponent(
      `./Pages/${name}.tsx`,
      import.meta.glob('./Pages/**/*.tsx', { eager: false })
    ),
  setup({ el, App, props }) {
    console.log('Inertia app setup initiated.');

    // Register service worker for PWA capabilities (only in production)
    if ('serviceWorker' in navigator && process.env.NODE_ENV === 'production') {
      navigator.serviceWorker
        .register('/service-worker.js')
        .then(registration => {
          console.log('Service Worker registered with scope:', registration.scope);
        })
        .catch(error => {
          console.error('Service Worker registration failed:', error);
        });
    }

    // Configure dynamic CSRF token for all Inertia requests
    router.on('before', event => {
      // Get fresh CSRF token for each request
      const freshToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
      if (freshToken) {
        event.detail.visit.headers = {
          ...event.detail.visit.headers,
          'X-CSRF-TOKEN': freshToken,
        };
      } else {
        console.error('❌ CSRF token not found for request');
      }
    });

    // Update CSRF token in meta tag when page props change
    router.on('success', event => {
      const page = event.detail.page;
      if (page.props.csrf_token) {
        const metaTag = document.querySelector('meta[name="csrf-token"]');
        if (metaTag) {
          metaTag.setAttribute('content', page.props.csrf_token as string);
        }
      }
    });

    console.log('✅ Dynamic CSRF token configured for Inertia requests');

    const root = createRoot(el);

    root.render(
      <ErrorBoundary>
        <ThemeProvider defaultTheme='system' storageKey='fleet-ui-theme'>
          <NotificationProvider>
            <ToastProvider>
              <App {...props} />
              <SAPToast />
            </ToastProvider>
          </NotificationProvider>
        </ThemeProvider>
      </ErrorBoundary>
    );
  },
  progress: {
    color: '#3b82f6', // Fleet primary color
  },
});

// Make Ziggy routes globally available
declare global {
  interface Window {
    Ziggy: import('ziggy').ZiggyConfig;
    route: (name: string, params?: any) => string;
  }
}

window.Ziggy = Ziggy;

// Make route function globally available
window.route = (name: string, params?: any) => {
  const ziggy = window.Ziggy;
  if (!ziggy || !ziggy.routes[name]) {
    console.warn(`Route '${name}' not found`);
    return '#';
  }

  let url = ziggy.routes[name].uri;

  if (params) {
    Object.keys(params).forEach(key => {
      url = url.replace(`{${key}}`, params[key]);
    });
  }

  // For Inertia, we only need the relative path, not the full URL
  // Inertia will handle adding the base URL automatically
  return url.startsWith('/') ? url : `/${url}`;
};
