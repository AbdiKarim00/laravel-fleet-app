import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Switch } from '@/components/ui/switch';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Monitor, Smartphone, Globe, Clock, MapPin, Shield, X } from 'lucide-react';

interface SessionData {
  id: string;
  user_agent: string;
  ip_address: string;
  last_activity: string;
  location?: string;
  device_type?: string;
  is_current?: boolean;
}

interface SessionsProps extends PageProps {
  activeSessions: SessionData[];
  loginHistory: any[];
  currentSessionId: string;
  userPreferences: {
    session_timeout_minutes: number;
    login_notifications_enabled: boolean;
  };
}

export default function Sessions({
  auth,
  activeSessions = [],
  loginHistory = [],
  currentSessionId,
  userPreferences,
}: SessionsProps) {
  // State for immediate UI updates
  const [notificationsEnabled, setNotificationsEnabled] = useState(
    userPreferences?.login_notifications_enabled ?? true
  );
  const [sessionTimeout, setSessionTimeout] = useState(
    userPreferences?.session_timeout_minutes?.toString() || '60'
  );
  const [isUpdating, setIsUpdating] = useState(false);

  // Process sessions data
  const sessions = activeSessions.map(session => ({
    ...session,
    is_current: session.id === currentSessionId,
    device: parseUserAgent(session.user_agent),
    device_type: getDeviceType(session.user_agent),
    last_activity: formatLastActivity(session.last_activity),
    location: session.location || 'Unknown Location',
  }));

  function parseUserAgent(userAgent: string): string {
    if (!userAgent) return 'Unknown Device';

    // Simple user agent parsing
    if (userAgent.includes('Chrome')) return 'Desktop - Chrome';
    if (userAgent.includes('Firefox')) return 'Desktop - Firefox';
    if (userAgent.includes('Safari') && userAgent.includes('Mobile')) return 'Mobile - Safari';
    if (userAgent.includes('Safari')) return 'Desktop - Safari';
    if (userAgent.includes('Edge')) return 'Desktop - Edge';

    return 'Unknown Browser';
  }

  function getDeviceType(userAgent: string): string {
    if (!userAgent) return 'desktop';

    if (
      userAgent.includes('Mobile') ||
      userAgent.includes('Android') ||
      userAgent.includes('iPhone')
    ) {
      return 'mobile';
    }

    return 'desktop';
  }

  function formatLastActivity(lastActivity: string): string {
    if (!lastActivity) return 'Unknown';

    try {
      const date = new Date(lastActivity);
      const now = new Date();
      const diffInMinutes = Math.floor((now.getTime() - date.getTime()) / (1000 * 60));

      if (diffInMinutes < 1) return 'Just now';
      if (diffInMinutes < 60) return `${diffInMinutes} minutes ago`;
      if (diffInMinutes < 1440) return `${Math.floor(diffInMinutes / 60)} hours ago`;
      return `${Math.floor(diffInMinutes / 1440)} days ago`;
    } catch (error) {
      return 'Unknown';
    }
  }

  const getDeviceIcon = (deviceType: string) => {
    switch (deviceType) {
      case 'mobile':
        return <Smartphone className='h-5 w-5' />;
      case 'desktop':
        return <Monitor className='h-5 w-5' />;
      default:
        return <Globe className='h-5 w-5' />;
    }
  };

  const handleTerminateSession = (sessionId: string) => {
    if (confirm('Are you sure you want to terminate this session?')) {
      router.post(
        '/sessions/terminate',
        {
          session_id: sessionId,
        },
        {
          preserveScroll: true,
          onSuccess: () => {
            // Success message will be handled by flash messages
          },
          onError: errors => {
            console.error('Error terminating session:', errors);
            alert('Failed to terminate session. Please try again.');
          },
        }
      );
    }
  };

  const handleTerminateAllOthers = () => {
    if (
      confirm(
        'Are you sure you want to terminate all other sessions? You will remain logged in on this device.'
      )
    ) {
      router.post(
        '/sessions/terminate-others',
        {},
        {
          preserveScroll: true,
          onSuccess: () => {
            // Success message will be handled by flash messages
          },
          onError: errors => {
            console.error('Error terminating sessions:', errors);
            alert('Failed to terminate sessions. Please try again.');
          },
        }
      );
    }
  };

  const handleTimeoutChange = (minutes: string) => {
    setSessionTimeout(minutes); // Update UI immediately

    router.post(
      '/sessions/update-timeout',
      {
        timeout_minutes: parseInt(minutes),
      },
      {
        preserveScroll: true,
        onSuccess: () => {
          // Success message will be handled by flash messages
        },
        onError: errors => {
          console.error('Error updating session timeout:', errors);
          alert('Failed to update session timeout. Please try again.');
          // Revert on error
          setSessionTimeout(userPreferences?.session_timeout_minutes?.toString() || '60');
        },
      }
    );
  };

  const handleNotificationToggle = (enabled: boolean) => {
    if (isUpdating) return; // Prevent multiple rapid clicks

    setNotificationsEnabled(enabled); // Update UI immediately
    setIsUpdating(true);

    router.post(
      '/sessions/update-notifications',
      {
        login_notifications: enabled,
      },
      {
        preserveScroll: true,
        onSuccess: () => {
          setIsUpdating(false);
          // Success message will be handled by flash messages
        },
        onError: errors => {
          setIsUpdating(false);
          console.error('Error updating notification settings:', errors);
          alert('Failed to update notification settings. Please try again.');
          // Revert on error
          setNotificationsEnabled(userPreferences?.login_notifications_enabled ?? true);
        },
      }
    );
  };

  return (
    <DashboardLayout
      title='Active Sessions'
      subtitle='Manage your active login sessions across devices'
    >
      <Head title='Sessions - SDATIMS' />

      <div className='max-w-4xl mx-auto space-y-6'>
        {/* Session Overview */}
        <Card>
          <CardHeader>
            <CardTitle className='flex items-center space-x-2'>
              <Shield className='h-5 w-5' />
              <span>Session Security</span>
            </CardTitle>
            <CardDescription>Monitor and manage your active sessions for security</CardDescription>
          </CardHeader>
          <CardContent>
            <div className='grid grid-cols-1 md:grid-cols-3 gap-4'>
              <div className='text-center p-4 border rounded-lg'>
                <div className='text-2xl font-bold text-green-600'>{sessions.length}</div>
                <div className='text-sm text-muted-foreground'>Active Sessions</div>
              </div>
              <div className='text-center p-4 border rounded-lg'>
                <div className='text-2xl font-bold text-blue-600'>1</div>
                <div className='text-sm text-muted-foreground'>Current Session</div>
              </div>
              <div className='text-center p-4 border rounded-lg'>
                <div className='text-2xl font-bold text-orange-600'>{sessions.length - 1}</div>
                <div className='text-sm text-muted-foreground'>Other Devices</div>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Active Sessions */}
        <Card>
          <CardHeader>
            <CardTitle>Active Sessions</CardTitle>
            <CardDescription>
              These are the devices that are currently logged into your account
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className='space-y-4'>
              {sessions.map(session => (
                <div
                  key={session.id}
                  className='flex items-center justify-between p-4 border rounded-lg hover:bg-accent/50 transition-colors'
                >
                  <div className='flex items-center space-x-4'>
                    <div className='p-2 bg-muted rounded-lg'>
                      {getDeviceIcon(session.device_type)}
                    </div>
                    <div className='space-y-1'>
                      <div className='flex items-center space-x-2'>
                        <p className='font-medium'>{session.device}</p>
                        {session.is_current && (
                          <Badge variant='secondary' className='text-xs'>
                            Current Session
                          </Badge>
                        )}
                      </div>
                      <div className='flex items-center space-x-4 text-sm text-muted-foreground'>
                        <div className='flex items-center space-x-1'>
                          <MapPin className='h-3 w-3' />
                          <span>{session.location}</span>
                        </div>
                        <div className='flex items-center space-x-1'>
                          <Globe className='h-3 w-3' />
                          <span>{session.ip_address}</span>
                        </div>
                        <div className='flex items-center space-x-1'>
                          <Clock className='h-3 w-3' />
                          <span>{session.last_activity}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div className='flex items-center space-x-2'>
                    {!session.is_current && (
                      <Button
                        variant='outline'
                        size='sm'
                        className='cursor-pointer hover:bg-destructive hover:text-destructive-foreground transition-colors'
                        onClick={() => handleTerminateSession(session.id)}
                      >
                        <X className='h-4 w-4 mr-1' />
                        Terminate
                      </Button>
                    )}
                  </div>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>

        {/* Session Actions */}
        <Card>
          <CardHeader>
            <CardTitle>Session Management</CardTitle>
            <CardDescription>Manage all your sessions and security settings</CardDescription>
          </CardHeader>
          <CardContent>
            <div className='space-y-4'>
              <div className='flex items-center justify-between p-4 border rounded-lg'>
                <div>
                  <h4 className='font-medium'>Terminate All Other Sessions</h4>
                  <p className='text-sm text-muted-foreground'>
                    Sign out of all devices except this one
                  </p>
                </div>
                <Button
                  variant='outline'
                  className='cursor-pointer hover:bg-destructive hover:text-destructive-foreground transition-colors'
                  onClick={handleTerminateAllOthers}
                >
                  Terminate All
                </Button>
              </div>

              <div className='flex items-center justify-between p-4 border rounded-lg'>
                <div>
                  <h4 className='font-medium'>Session Timeout</h4>
                  <p className='text-sm text-muted-foreground'>
                    Automatically sign out after period of inactivity
                  </p>
                </div>
                <div className='flex items-center space-x-2'>
                  <Select value={sessionTimeout} onValueChange={handleTimeoutChange}>
                    <SelectTrigger className='w-32 cursor-pointer hover:border-blue-500 transition-colors'>
                      <SelectValue placeholder='Select timeout' />
                    </SelectTrigger>
                    <SelectContent className='corporate-dropdown'>
                      <SelectItem
                        value='15'
                        className='cursor-pointer hover:bg-accent/30 transition-colors'
                      >
                        15 minutes
                      </SelectItem>
                      <SelectItem
                        value='30'
                        className='cursor-pointer hover:bg-accent/30 transition-colors'
                      >
                        30 minutes
                      </SelectItem>
                      <SelectItem
                        value='60'
                        className='cursor-pointer hover:bg-accent/30 transition-colors'
                      >
                        60 minutes
                      </SelectItem>
                      <SelectItem
                        value='120'
                        className='cursor-pointer hover:bg-accent/30 transition-colors'
                      >
                        2 hours
                      </SelectItem>
                      <SelectItem
                        value='240'
                        className='cursor-pointer hover:bg-accent/30 transition-colors'
                      >
                        4 hours
                      </SelectItem>
                    </SelectContent>
                  </Select>
                </div>
              </div>

              <div className='flex items-center justify-between p-4 border rounded-lg'>
                <div>
                  <h4 className='font-medium'>Login Notifications</h4>
                  <p className='text-sm text-muted-foreground'>
                    Get notified when someone logs into your account
                  </p>
                </div>
                <div className='flex items-center space-x-3'>
                  <Switch
                    checked={notificationsEnabled}
                    onCheckedChange={handleNotificationToggle}
                    disabled={isUpdating}
                    className={`cursor-pointer transition-all duration-200 ${
                      isUpdating ? 'opacity-50 cursor-not-allowed' : ''
                    } ${
                      notificationsEnabled
                        ? 'switch-enabled data-[state=checked]:bg-green-600'
                        : 'switch-disabled data-[state=unchecked]:bg-gray-300'
                    }`}
                  />
                  <span
                    className={`text-sm font-medium transition-colors ${
                      notificationsEnabled ? 'text-green-600' : 'text-gray-500'
                    }`}
                  >
                    {notificationsEnabled ? 'Enabled' : 'Disabled'}
                  </span>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        {/* Security Tips */}
        <Card>
          <CardHeader>
            <CardTitle className='flex items-center space-x-2'>
              <Shield className='h-5 w-5' />
              <span>Security Tips</span>
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className='space-y-3'>
              <div className='flex items-start space-x-3'>
                <div className='w-2 h-2 bg-blue-500 rounded-full mt-2 flex-shrink-0'></div>
                <p className='text-sm text-muted-foreground'>
                  Always log out from public or shared computers
                </p>
              </div>
              <div className='flex items-start space-x-3'>
                <div className='w-2 h-2 bg-blue-500 rounded-full mt-2 flex-shrink-0'></div>
                <p className='text-sm text-muted-foreground'>
                  Regularly review your active sessions for suspicious activity
                </p>
              </div>
              <div className='flex items-start space-x-3'>
                <div className='w-2 h-2 bg-blue-500 rounded-full mt-2 flex-shrink-0'></div>
                <p className='text-sm text-muted-foreground'>
                  Use strong, unique passwords and enable two-factor authentication
                </p>
              </div>
              <div className='flex items-start space-x-3'>
                <div className='w-2 h-2 bg-blue-500 rounded-full mt-2 flex-shrink-0'></div>
                <p className='text-sm text-muted-foreground'>
                  Keep your browser and operating system up to date
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}
