import React from 'react';
import { Head } from '@inertiajs/react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { 
  Wrench, 
  Clock, 
  RefreshCw, 
  AlertTriangle,
  Home,
  Shield
} from 'lucide-react';

interface Props {
  message: string;
  title?: string;
  estimated_completion?: string | null;
}

export default function Maintenance({ message, title = 'System Under Maintenance', estimated_completion }: Props) {
  const handleRefresh = () => {
    window.location.reload();
  };

  const handleGoHome = () => {
    window.location.href = '/login';
  };

  return (
    <>
      <Head title={title} />
      
      {/* Use login portal container styling */}
      <div className="login-portal-container">
        {/* Main Content */}
        <div className="login-form-section">
          <div className="max-w-lg w-full mx-auto space-y-8">
            {/* Official Header - matching login style */}
            <div className="text-center space-y-4 fade-in">
              {/* SDATIMS Logo */}
              <div className="welcome-logo-container">
                <img 
                  src="/storage/logo-sdatims.png" 
                  alt="SDATIMS Logo" 
                  className="welcome-logo-image"
                />
              </div>
              
              {/* Official Title */}
              <div className="space-y-2">
                <h1 className="welcome-title font-bold" style={{ fontSize: '1.5rem', color: '#0B5D4C' }}>
                  State Department for Administration and Transport
                </h1>
                <h2 className="welcome-description font-bold" style={{ fontSize: '1.125rem', marginBottom: '0.75rem', color: '#0B5D4C' }}>
                  Fleet Management Information System
                </h2>
                <div className="w-24 h-1 mx-auto rounded-full" style={{ backgroundColor: '#C5A830' }}></div>
              </div>
            </div>

            {/* Maintenance Notice Card - using login form card style */}
            <div className="form-card fade-in-up">
              <div className="form-header" style={{ 
                background: 'linear-gradient(135deg, #0B5D4C 0%, #0a4d3f 100%)',
                color: 'white',
                borderRadius: '0.75rem 0.75rem 0 0',
                margin: '-2rem',
                marginBottom: '1.5rem',
                padding: '2rem'
              }}>
                <div className="mx-auto h-14 w-14 bg-white/20 rounded-full flex items-center justify-center mb-3">
                  <Wrench className="h-7 w-7 text-white" />
                </div>
                <h2 className="form-title font-bold" style={{ color: 'white' }}>{title}</h2>
                <p className="form-subtitle font-bold" style={{ color: 'white' }}>
                  System temporarily unavailable for scheduled maintenance
                </p>
              </div>
              
              <div className="form-content space-y-6">
                {/* Official Notice */}
                <div className="p-4 rounded-lg border" style={{ 
                  backgroundColor: 'rgba(197, 168, 48, 0.1)',
                  borderColor: '#C5A830',
                  color: '#0B5D4C'
                }}>
                  <div className="flex items-start space-x-3">
                    <Shield className="h-5 w-5 mt-0.5" style={{ color: '#C5A830' }} />
                    <div>
                      <p className="font-medium">
                        <strong>Official Notice:</strong> {message}
                      </p>
                    </div>
                  </div>
                </div>

                {/* Estimated Completion */}
                {estimated_completion && (
                  <div className="flex items-center space-x-3 p-4 rounded-lg border" style={{
                    backgroundColor: '#E6F4EF',
                    borderColor: '#0B5D4C',
                    color: '#0B5D4C'
                  }}>
                    <Clock className="h-5 w-5" />
                    <div>
                      <p className="font-medium text-sm">Estimated Completion Time</p>
                      <p className="text-sm">{estimated_completion}</p>
                    </div>
                  </div>
                )}

                {/* Action Buttons - using login button style */}
                <div className="space-y-3 pt-2">
                  <button 
                    onClick={handleRefresh}
                    className="submit-button"
                  >
                    <div className="submit-button-content">
                      <RefreshCw className="h-4 w-4" />
                      <span>Check System Status</span>
                    </div>
                  </button>
                  
                  <button 
                    onClick={handleGoHome}
                    className="w-full py-3 px-4 border-2 rounded-lg font-medium transition-all duration-300 hover:transform hover:-translate-y-0.5"
                    style={{
                      borderColor: '#0B5D4C',
                      color: '#0B5D4C',
                      backgroundColor: 'transparent'
                    }}
                    onMouseEnter={(e) => {
                      e.currentTarget.style.backgroundColor = '#E6F4EF';
                    }}
                    onMouseLeave={(e) => {
                      e.currentTarget.style.backgroundColor = 'transparent';
                    }}
                  >
                    <div className="flex items-center justify-center space-x-2">
                      <Home className="h-4 w-4" />
                      <span>Return to Login</span>
                    </div>
                  </button>
                </div>

                {/* Contact Information */}
                <div className="text-center pt-4 border-t space-y-3" style={{ borderColor: '#E5E7EB' }}>
                  <div className="space-y-1">
                    <p className="text-sm font-medium" style={{ color: '#0B5D4C' }}>
                      For Technical Support
                    </p>
                    <p className="text-xs" style={{ color: '#6B7280' }}>
                      Contact your system administrator or IT support team
                    </p>
                  </div>
                  
                  <div className="text-xs space-y-1" style={{ color: '#6B7280' }}>
                    <p>We apologize for any inconvenience caused during this maintenance period.</p>
                    <p>This maintenance ensures optimal system performance and security.</p>
                  </div>
                </div>
              </div>
            </div>

            {/* System Information Footer - matching login footer */}
            <div className="login-footer">
              <div className="flex items-center justify-center space-x-6 text-xs" style={{ color: '#0B5D4C' }}>
                <span className="flex items-center space-x-1">
                  <div className="w-2 h-2 rounded-full" style={{ backgroundColor: '#C5A830' }}></div>
                  <span>Status: Under Maintenance</span>
                </span>
                <span>•</span>
                <span>Service Code: 503</span>
                <span>•</span>
                <span>SDATIMS v2.0</span>
              </div>
              
              {/* Official Footer */}
              <div className="copyright-notice">
                <p>© 2025 State Department for Administration and Transport</p>
                <p>Government of Kenya - Official System</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </>
  );
}