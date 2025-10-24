import React from 'react';
import { FileSpreadsheet, FileText, FileCode, Loader2, CheckCircle } from 'lucide-react';
import SAPProgress from '@/components/sap/SAPProgress';

interface ExportProgressIndicatorProps {
  progress: {
    status: 'initializing' | 'processing' | 'generating' | 'compressing' | 'uploading' | 'completed' | 'failed';
    percentage: number;
    message: string;
    currentStep?: number;
    totalSteps?: number;
  };
  format: string;
  className?: string;
}

const ExportProgressIndicator: React.FC<ExportProgressIndicatorProps> = ({
  progress,
  format,
  className = '',
}) => {
  const getFormatIcon = () => {
    switch (format.toLowerCase()) {
      case 'excel':
        return <FileSpreadsheet className="h-5 w-5 text-green-500" />;
      case 'pdf':
        return <FileText className="h-5 w-5 text-red-500" />;
      case 'csv':
        return <FileText className="h-5 w-5 text-blue-500" />;
      case 'json':
        return <FileCode className="h-5 w-5 text-yellow-500" />;
      default:
        return <FileText className="h-5 w-5 text-gray-500" />;
    }
  };

  const getStatusMessage = () => {
    switch (progress.status) {
      case 'initializing':
        return 'Initializing export process...';
      case 'processing':
        return 'Processing data...';
      case 'generating':
        return 'Generating export file...';
      case 'compressing':
        return 'Compressing file...';
      case 'uploading':
        return 'Uploading file...';
      case 'completed':
        return 'Export completed successfully!';
      case 'failed':
        return 'Export failed';
      default:
        return progress.message || 'Processing...';
    }
  };

  const getStatusIcon = () => {
    if (progress.status === 'completed') {
      return <CheckCircle className="h-5 w-5 text-green-500" />;
    }
    
    if (progress.status === 'failed') {
      return <div className="h-5 w-5 text-red-500">⚠️</div>;
    }
    
    return <Loader2 className="h-5 w-5 text-blue-500 animate-spin" />;
  };

  const getStepInfo = () => {
    if (progress.currentStep && progress.totalSteps) {
      return `Step ${progress.currentStep} of ${progress.totalSteps}`;
    }
    return '';
  };

  return (
    <div className={`export-progress-indicator ${className}`}>
      <div className="sap-card sap-card-progress">
        <div className="sap-progress-header">
          <div className="sap-progress-format">
            {getFormatIcon()}
            <span className="sap-progress-format-label">{format.toUpperCase()}</span>
          </div>
          
          <div className="sap-progress-status">
            {getStatusIcon()}
            <span className="sap-progress-status-label">{getStatusMessage()}</span>
          </div>
        </div>
        
        <div className="sap-progress-bar-container">
          <SAPProgress 
            value={progress.percentage} 
            max={100}
            className="sap-progress-bar"
          />
          <div className="sap-progress-percentage">
            {Math.round(progress.percentage)}%
          </div>
        </div>
        
        {getStepInfo() && (
          <div className="sap-progress-steps">
            {getStepInfo()}
          </div>
        )}
        
        <div className="sap-progress-message">
          {progress.message}
        </div>
      </div>
    </div>
  );
};

export default ExportProgressIndicator;