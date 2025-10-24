import React from 'react';
import { X, Download, CheckCircle, AlertCircle, Info, AlertTriangle } from 'lucide-react';
import { SAPButton } from '@/components/sap/SAPButton';
import { SAPCard } from '@/components/sap/SAPCard';

interface ExportNotificationProps {
  type: 'success' | 'error' | 'warning' | 'info';
  title: string;
  message: string;
  filename?: string;
  downloadUrl?: string;
  onClose: () => void;
  autoClose?: boolean;
  duration?: number;
  className?: string;
}

const ExportNotification: React.FC<ExportNotificationProps> = ({
  type,
  title,
  message,
  filename,
  downloadUrl,
  onClose,
  className = '',
}) => {
  const getIcon = () => {
    switch (type) {
      case 'success':
        return <CheckCircle className="h-5 w-5 text-green-500" />;
      case 'error':
        return <AlertCircle className="h-5 w-5 text-red-500" />;
      case 'warning':
        return <AlertTriangle className="h-5 w-5 text-yellow-500" />;
      case 'info':
        return <Info className="h-5 w-5 text-blue-500" />;
      default:
        return null;
    }
  };

  const getTypeClass = () => {
    switch (type) {
      case 'success':
        return 'border-green-200 bg-green-50';
      case 'error':
        return 'border-red-200 bg-red-50';
      case 'warning':
        return 'border-yellow-200 bg-yellow-50';
      case 'info':
        return 'border-blue-200 bg-blue-50';
      default:
        return '';
    }
  };

  return (
    <SAPCard className={`export-notification ${getTypeClass()} ${className} mb-2`}>
      <div className="flex items-start gap-3">
        <div className="mt-0.5">
          {getIcon()}
        </div>
        
        <div className="flex-1">
          <div className="flex items-start justify-between">
            <h4 className="font-medium text-gray-900">{title}</h4>
            <SAPButton
              variant="ghost"
              size="sm"
              icon={<X className="h-4 w-4" />}
              onClick={onClose}
              aria-label="Close notification"
            />
          </div>
          
          <p className="mt-1 text-sm text-gray-600">{message}</p>
          
          {filename && downloadUrl && (
            <div className="mt-3 flex items-center gap-2">
              <span className="text-xs text-gray-500 truncate">{filename}</span>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Download className="h-4 w-4" />}
                onClick={() => window.open(downloadUrl, '_blank')}
              >
                Download
              </SAPButton>
            </div>
          )}
        </div>
      </div>
    </SAPCard>
  );
};

export default ExportNotification;