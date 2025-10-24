import React, { useState, useEffect } from 'react';
import { router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Clock, AlertTriangle } from 'lucide-react';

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

interface SessionTimeoutWarningProps {
  warningThreshold?: number; // seconds before expiry to show warning
  checkInterval?: number; // how often to check session status (ms)
  enablePolling?: boolean; // whether to enable automatic polling
}

export default function SessionTimeoutWarning({ 
  warningThreshold = 300, // 5 minutes
  checkInterval = 60000, // 1 minute (reduced from 30 seconds)
  enablePolling = true // Allow disabling of polling
}: SessionTimeoutWarningProps) {
  const [timeRemaining, setTimeRemaining] = useState<number>(0);
  const [showWarning, setShowWarning] = useState(false);
  const [showDialog, setShowDialog] = useState(false);
  const { props } = usePage<PageProps>();
  
  // Check if user is authenticated
  const isAuthenticated = props.auth && props.auth.user;

  useEffect(() => {
    // Only run if we're in a browser environment and user is authenticated and polling is enabled
    if (typeof window === 'undefined' || !isAuthenticated || !enablePolling) {
      return;
    }

    // Check if we're on a login or auth page - don't run session timeout on these pages
    const currentPath = window.location.pathname;
    if (currentPath.includes('/login') || currentPath.includes('/register') || currentPath.includes('/reset-password') || currentPath.includes('/forgot-password')) {
      return;
    }

    // Don't poll on public pages or API pages
    if (currentPath.includes('/api/') || currentPath.includes('/contact-admin') || currentPath.includes('/access-request')) {
      return;
    }

    const checkSessionStatus = async () => {
      try {
        const url = '/api/sessions/status';
        // Only log in development mode to reduce console noise
        if (process.env.NODE_ENV === 'development') {
          console.log('Checking session status at:', url);
        }
        const response = await fetch(url, {
          method: 'GET',
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          credentials: 'same-origin',
        });
        
        if (!response.ok) {
          // Session expired or user not authenticated
          if (response.status === 401) {
            router.visit('/login');
            return;
          }
          
          // Rate limited - reduce polling frequency temporarily
          if (response.status === 429) {
            if (process.env.NODE_ENV === 'development') {
              console.warn('Session status API rate limited, reducing polling frequency');
            }
            // Skip this check and wait for next interval
            return;
          }
        }

        const data = await response.json();
        setTimeRemaining(data.time_remaining);
        
        // Show warning if time is running low
        if (data.time_remaining <= warningThreshold && data.time_remaining > 0) {
          setShowWarning(true);
          
          // Show dialog for critical warning (1 minute)
          if (data.time_remaining <= 60) {
            setShowDialog(true);
          }
        } else {
          setShowWarning(false);
          setShowDialog(false);
        }
        
        // Auto-redirect if session expired
        if (data.time_remaining <= 0) {
          router.visit('/login', {
            data: { message: 'Your session has expired. Please log in again.' }
          });
        }
      } catch (error) {
        // Only log errors in development mode
        if (process.env.NODE_ENV === 'development') {
          console.error('Failed to check session status:', error);
        }
        // Don't show warnings if we can't check session status
        setShowWarning(false);
        setShowDialog(false);
      }
    };

    // Initial check
    checkSessionStatus();
    
    // Set up interval
    const interval = setInterval(checkSessionStatus, checkInterval);

    return () => clearInterval(interval);
  }, [warningThreshold, checkInterval, isAuthenticated, enablePolling]);

  const extendSession = async () => {
    try {
      const response = await fetch('/api/sessions/extend', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        credentials: 'same-origin',
      });
      
      if (response.ok) {
        const data = await response.json();
        setTimeRemaining(data.time_remaining);
        setShowWarning(false);
        setShowDialog(false);
      }
    } catch (error) {
      console.error('Failed to extend session:', error);
    }
  };

  const formatTime = (seconds: number) => {
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = seconds % 60;
    
    if (minutes > 0) {
      return `${minutes} minute${minutes > 1 ? 's' : ''} ${remainingSeconds} second${remainingSeconds !== 1 ? 's' : ''}`;
    }
    return `${remainingSeconds} second${remainingSeconds !== 1 ? 's' : ''}`;
  };

  // Don't render anything if user is not authenticated
  if (!isAuthenticated) {
    return null;
  }

  return (
    <>
      {/* Warning Banner */}
      {showWarning && !showDialog && (
        <div className="fixed top-0 left-0 right-0 z-50 p-4">
          <Alert className="max-w-md mx-auto bg-yellow-50 border-yellow-200">
            <AlertTriangle className="h-4 w-4" />
            <AlertDescription className="flex items-center justify-between">
              <span className="text-sm">
                Session expires in {formatTime(timeRemaining)}
              </span>
              <Button size="sm" onClick={extendSession}>
                Extend
              </Button>
            </AlertDescription>
          </Alert>
        </div>
      )}

      {/* Critical Warning Dialog */}
      <Dialog open={showDialog} onOpenChange={setShowDialog}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle className="flex items-center gap-2">
              <Clock className="h-5 w-5 text-red-600" />
              Session Expiring Soon
            </DialogTitle>
            <DialogDescription>
              Your session will expire in {formatTime(timeRemaining)}. 
              You will be automatically logged out unless you extend your session.
            </DialogDescription>
          </DialogHeader>
          
          <div className="flex items-center justify-center py-4">
            <div className="text-center">
              <div className="text-3xl font-bold text-red-600">
                {Math.floor(timeRemaining / 60)}:{(timeRemaining % 60).toString().padStart(2, '0')}
              </div>
              <div className="text-sm text-muted-foreground">
                Time remaining
              </div>
            </div>
          </div>

          <DialogFooter className="flex gap-2">
            <Button
              variant="outline"
              onClick={() => router.visit('/login')}
            >
              Logout Now
            </Button>
            <Button onClick={extendSession}>
              Extend Session
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </>
  );
}