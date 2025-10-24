import React, { useState, useEffect, useRef } from 'react';
import { toast } from 'sonner';
import {
  SAPModal,
  SAPButton,
  SAPBadge,
} from '@/components/sap';
import {
  Download,
  CheckCircle,
  XCircle,
  Clock,
  FileText,
  AlertTriangle,
  RefreshCw,
} from 'lucide-react';

interface ExportProgress {
  id: number;
  status: 'pending' | 'processing' | 'completed' | 'failed';
  progress: number;
  total_records: number;
  processed_records: number;
  file_name: string;
  file_size?: number;
  download_url?: string;
  error_message?: string;
  started_at?: string;
  completed_at?: string;
}

interface ExportProgressModalProps {
  isOpen: boolean;
  onClose: () => void;
  exportId: number;
  onComplete?: (result: ExportProgress) => void;
}

export default function ExportProgressModal({
  isOpen,
  onClose,
  exportId,
  onComplete,
}: ExportProgressModalProps) {
  const [progress, setProgress] = useState<ExportProgress | null>(null);
  const [isPolling, setIsPolling] = useState(true);
  const intervalRef = useRef<NodeJS.Timeout | null>(null);

  useEffect(() => {
    if (isOpen && exportId) {
      startPolling();
    }

    return () => {
      if (intervalRef.current) {
        clearInterval(intervalRef.current);
      }
    };
  }, [isOpen, exportId]);

  const startPolling = () => {
    // Initial fetch
    fetchProgress();

    // Poll every 2 seconds
    intervalRef.current = setInterval(() => {
      if (isPolling) {
        fetchProgress();
      }
    }, 2000);
  };

  const fetchProgress = async () => {
    try {
      const response = await fetch(`/api/exports/${exportId}`);
      const data = await response.json();

      if (data.success) {
        const progressData = data.data;
        setProgress(progressData);

        // Stop polling if completed or failed
        if (progressData.status === 'completed' || progressData.status === 'failed') {
          setIsPolling(false);
          if (intervalRef.current) {
            clearInterval(intervalRef.current);
          }

          if (progressData.status === 'completed') {
            toast.success('Export completed successfully');
            onComplete?.(progressData);
          } else if (progressData.status === 'failed') {
            toast.error('Export failed: ' + (progressData.error_message || 'Unknown error'));
          }
        }
      }
    } catch (error) {
      console.error('Failed to fetch export progress:', error);
    }
  };

  const handleDownload = () => {
    if (progress?.download_url) {
      window.open(progress.download_url, '_blank');
    }
  };

  const handleRetry = async () => {
    // This would trigger a retry of the export
    toast.info('Retry functionality not implemented yet');
  };

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'pending':
        return <Clock size={20} style={{ color: 'var(--auth-gray-500)' }} />;
      case 'processing':
        return <RefreshCw size={20} style={{ color: 'var(--sap-text-primary)', animation: 'spin 1s linear infinite' }} />;
      case 'completed':
        return <CheckCircle size={20} style={{ color: 'var(--sap-text-success)' }} />;
      case 'failed':
        return <XCircle size={20} style={{ color: 'var(--sap-text-error)' }} />;
      default:
        return <Clock size={20} style={{ color: 'var(--auth-gray-500)' }} />;
    }
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'pending':
        return 'neutral';
      case 'processing':
        return 'primary';
      case 'completed':
        return 'success';
      case 'failed':
        return 'error';
      default:
        return 'neutral';
    }
  };

  const formatFileSize = (bytes?: number) => {
    if (!bytes) return 'Unknown';
    
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return Math.round(bytes / Math.pow(1024, i) * 100) / 100 + ' ' + sizes[i];
  };

  const formatDuration = (startTime?: string, endTime?: string) => {
    if (!startTime) return 'N/A';
    
    const start = new Date(startTime);
    const end = endTime ? new Date(endTime) : new Date();
    const duration = Math.round((end.getTime() - start.getTime()) / 1000);
    
    if (duration < 60) return `${duration}s`;
    if (duration < 3600) return `${Math.floor(duration / 60)}m ${duration % 60}s`;
    return `${Math.floor(duration / 3600)}h ${Math.floor((duration % 3600) / 60)}m`;
  };

  if (!progress) {
    return (
      <SAPModal
        isOpen={isOpen}
        onClose={onClose}
        title="Export Progress"
        size="sm"
      >
        <div style={{ 
          padding: 'var(--sap-space-lg)',
          textAlign: 'center',
          color: 'var(--auth-gray-500)',
        }}>
          Loading export status...
        </div>
      </SAPModal>
    );
  }

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Export Progress"
      size="md"
    >
      <div style={{ padding: 'var(--sap-space-lg)' }}>
        {/* Status Header */}
        <div style={{
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--sap-space-md)',
          marginBottom: 'var(--sap-space-lg)',
          padding: 'var(--sap-space-md)',
          backgroundColor: 'var(--sap-background-level-1)',
          borderRadius: 'var(--sap-border-radius)',
          border: '1px solid var(--sap-border-color)',
        }}>
          {getStatusIcon(progress.status)}
          <div style={{ flex: 1 }}>
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-sm)',
              marginBottom: 'var(--sap-space-xs)',
            }}>
              <h3 style={{ margin: 0, fontSize: 'var(--sap-font-body)' }}>
                {progress.file_name}
              </h3>
              <SAPBadge variant={getStatusBadgeVariant(progress.status)}>
                {progress.status.charAt(0).toUpperCase() + progress.status.slice(1)}
              </SAPBadge>
            </div>
            <div style={{
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--auth-gray-600)',
            }}>
              Export ID: {progress.id}
            </div>
          </div>
        </div>

        {/* Progress Bar */}
        {progress.status === 'processing' && (
          <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
            <div style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              marginBottom: 'var(--sap-space-sm)',
            }}>
              <span style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)' }}>
                Processing Records
              </span>
              <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {progress.processed_records.toLocaleString()} / {progress.total_records.toLocaleString()}
              </span>
            </div>
            
            <div style={{
              width: '100%',
              height: '8px',
              backgroundColor: 'var(--sap-background-level-2)',
              borderRadius: '4px',
              overflow: 'hidden',
            }}>
              <div
                style={{
                  width: `${progress.progress}%`,
                  height: '100%',
                  backgroundColor: 'var(--sap-background-primary)',
                  borderRadius: '4px',
                  transition: 'width 0.3s ease',
                }}
              />
            </div>
            
            <div style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              marginTop: 'var(--sap-space-xs)',
            }}>
              <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {progress.progress.toFixed(1)}% complete
              </span>
              <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                Duration: {formatDuration(progress.started_at)}
              </span>
            </div>
          </div>
        )}

        {/* Export Details */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: '1fr 1fr',
          gap: 'var(--sap-space-md)',
          marginBottom: 'var(--sap-space-lg)',
        }}>
          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-level-1)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-color)',
          }}>
            <div style={{
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--auth-gray-600)',
              marginBottom: 'var(--sap-space-xs)',
            }}>
              Total Records
            </div>
            <div style={{
              fontSize: 'var(--sap-font-heading-4)',
              fontWeight: 'var(--auth-font-semibold)',
              color: 'var(--auth-gray-800)',
            }}>
              {progress.total_records.toLocaleString()}
            </div>
          </div>

          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-level-1)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-color)',
          }}>
            <div style={{
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--auth-gray-600)',
              marginBottom: 'var(--sap-space-xs)',
            }}>
              File Size
            </div>
            <div style={{
              fontSize: 'var(--sap-font-heading-4)',
              fontWeight: 'var(--auth-font-semibold)',
              color: 'var(--auth-gray-800)',
            }}>
              {formatFileSize(progress.file_size)}
            </div>
          </div>
        </div>

        {/* Error Message */}
        {progress.status === 'failed' && progress.error_message && (
          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-error)',
            color: 'var(--sap-text-error)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-error)',
            marginBottom: 'var(--sap-space-lg)',
            display: 'flex',
            alignItems: 'flex-start',
            gap: 'var(--sap-space-sm)',
          }}>
            <AlertTriangle size={16} style={{ marginTop: '2px', flexShrink: 0 }} />
            <div>
              <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
                Export Failed
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)' }}>
                {progress.error_message}
              </div>
            </div>
          </div>
        )}

        {/* Success Message */}
        {progress.status === 'completed' && (
          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-success)',
            color: 'var(--sap-text-success)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-success)',
            marginBottom: 'var(--sap-space-lg)',
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)',
          }}>
            <CheckCircle size={16} />
            <div>
              <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                Export Completed Successfully
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', marginTop: '2px' }}>
                Completed in {formatDuration(progress.started_at, progress.completed_at)}
              </div>
            </div>
          </div>
        )}

        {/* Action Buttons */}
        <div style={{
          display: 'flex',
          justifyContent: 'flex-end',
          gap: 'var(--sap-space-sm)',
          paddingTop: 'var(--sap-space-lg)',
          borderTop: '1px solid var(--sap-border-color)',
        }}>
          {progress.status === 'failed' && (
            <SAPButton
              variant="secondary"
              onClick={handleRetry}
              icon={<RefreshCw size={16} />}
            >
              Retry Export
            </SAPButton>
          )}
          
          {progress.status === 'completed' && progress.download_url && (
            <SAPButton
              variant="primary"
              onClick={handleDownload}
              icon={<Download size={16} />}
            >
              Download File
            </SAPButton>
          )}
          
          <SAPButton variant="ghost" onClick={onClose}>
            {progress.status === 'processing' ? 'Close' : 'Done'}
          </SAPButton>
        </div>

        {/* Auto-refresh indicator */}
        {progress.status === 'processing' && (
          <div style={{
            textAlign: 'center',
            marginTop: 'var(--sap-space-md)',
            fontSize: 'var(--sap-font-caption)',
            color: 'var(--auth-gray-500)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            gap: 'var(--sap-space-xs)',
          }}>
            <RefreshCw size={12} style={{ animation: 'spin 2s linear infinite' }} />
            Auto-refreshing every 2 seconds
          </div>
        )}
      </div>

      <style jsx>{`
        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `}</style>
    </SAPModal>
  );
}