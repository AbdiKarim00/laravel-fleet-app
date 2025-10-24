import React from 'react';
import { usePage } from '@inertiajs/react';
import SessionTimeoutWarning from './SessionTimeoutWarning';

interface PageProps {
  auth?: {
    user?: {
      id: number;
      name: string;
      email: string;
    };
  };
  [key: string]: any;
}

/**
 * SessionManager - Centralized session management component
 * 
 * This component automatically manages session timeout warnings based on:
 * - User authentication status
 * - Current page context
 * - Environment configuration
 */
export default function SessionManager() {
  const { props } = usePage<PageProps>();
  
  // Only show session timeout for authenticated users
  const isAuthenticated = props.auth && props.auth.user;
  
  // Don't show on authentication pages
  const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';
  const isAuthPage = currentPath.includes('/login') || 
                    currentPath.includes('/register') || 
                    currentPath.includes('/reset-password') || 
                    currentPath.includes('/forgot-password') ||
                    currentPath.includes('/access-request') ||
                    currentPath.includes('/contact-admin');

  // Configuration based on environment
  const config = {
    // Longer intervals in production to reduce server load
    checkInterval: process.env.NODE_ENV === 'production' ? 120000 : 60000, // 2 minutes prod, 1 minute dev
    warningThreshold: 300, // 5 minutes warning
    enablePolling: isAuthenticated && !isAuthPage,
  };

  // Don't render anything if not needed
  if (!config.enablePolling) {
    return null;
  }

  return (
    <SessionTimeoutWarning
      warningThreshold={config.warningThreshold}
      checkInterval={config.checkInterval}
      enablePolling={config.enablePolling}
    />
  );
}