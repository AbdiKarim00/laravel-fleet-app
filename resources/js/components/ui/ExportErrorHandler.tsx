import React from 'react';
import { AlertTriangle, WifiOff, Clock, Server, Database, RefreshCw, XCircle, HelpCircle } from 'lucide-react';
import { SAPButton } from '@/components/sap/SAPButton';

interface ExportError {
  message: string;
  type: 'network' | 'timeout' | 'validation' | 'server' | 'size' | 'rate_limit' | 'unknown';
  retryCount: number;
  details?: any;
}

interface ExportErrorHandlerProps {
  error: ExportError;
  onRetry: () => void;
  onReset: () => void;
  isRetrying: boolean;
  maxRetries?: number;
  className?: string;
}

const ExportErrorHandler: React.FC<ExportErrorHandlerProps> = ({
  error,
  onRetry,
  onReset,
  isRetrying,
  maxRetries = 3,
  className = '',
}) => {
  const getErrorIcon = () => {
    switch (error.type) {
      case 'network':
        return <WifiOff className="h-6 w-6 text-red-500" />;
      case 'timeout':
        return <Clock className="h-6 w-6 text-yellow-500" />;
      case 'validation':
        return <AlertTriangle className="h-6 w-6 text-orange-500" />;
      case 'server':
        return <Server className="h-6 w-6 text-red-500" />;
      case 'size':
        return <Database className="h-6 w-6 text-purple-500" />;
      case 'rate_limit':
        return <AlertTriangle className="h-6 w-6 text-yellow-500" />;
      default:
        return <XCircle className="h-6 w-6 text-red-500" />;
    }
  };

  const getErrorMessage = () => {
    switch (error.type) {
      case 'network':
        return 'Network Connection Lost';
      case 'timeout':
        return 'Request Timeout';
      case 'validation':
        return 'Invalid Export Parameters';
      case 'server':
        return 'Server Error';
      case 'size':
        return 'Export Too Large';
      case 'rate_limit':
        return 'Rate Limit Exceeded';
      default:
        return 'Export Failed';
    }
  };

  const getErrorDescription = () => {
    switch (error.type) {
      case 'network':
        return 'Unable to connect to the export service. Please check your internet connection and try again.';
      case 'timeout':
        return 'The export request took too long to complete. This may be due to a large dataset or server load.';
      case 'validation':
        return 'The export parameters are invalid. Please review your export settings and try again.';
      case 'server':
        return 'An internal server error occurred while processing your export. Our team has been notified.';
      case 'size':
        return 'The requested export is too large to process. Try reducing the date range or selected sections.';
      case 'rate_limit':
        return 'Too many export requests have been made. Please wait a few minutes and try again.';
      default:
        return error.message || 'An unexpected error occurred during the export process.';
    }
  };

  const getErrorSuggestions = () => {
    const suggestions = [];
    
    switch (error.type) {
      case 'network':
        suggestions.push('Check your internet connection');
        suggestions.push('Try again in a few minutes');
        break;
      case 'timeout':
        suggestions.push('Reduce the date range or selected sections');
        suggestions.push('Try again during off-peak hours');
        break;
      case 'validation':
        suggestions.push('Review your export parameters');
        suggestions.push('Ensure all required fields are filled');
        break;
      case 'server':
        suggestions.push('Try again in a few minutes');
        suggestions.push('Contact support if the issue persists');
        break;
      case 'size':
        suggestions.push('Select fewer sections or a smaller date range');
        suggestions.push('Consider breaking the export into multiple smaller exports');
        break;
      case 'rate_limit':
        suggestions.push('Wait a few minutes before trying again');
        suggestions.push('Consider scheduling exports for off-peak hours');
        break;
      default:
        suggestions.push('Try again in a few minutes');
        suggestions.push('Contact support if the issue persists');
        break;
    }
    
    return suggestions;
  };

  const canRetry = error.retryCount < maxRetries;

  return (
    <div className={`export-error-handler ${className}`}>
      <div className="sap-card sap-card-error">
        <div className="sap-card-header">
          <div className="sap-card-icon">
            {getErrorIcon()}
          </div>
          <div className="sap-card-title">
            <h3 className="text-lg font-semibold">{getErrorMessage()}</h3>
            <p className="text-sm text-gray-600 mt-1">{getErrorDescription()}</p>
          </div>
        </div>
        
        <div className="sap-card-content">
          {error.details && (
            <div className="sap-error-details">
              <h4 className="font-medium text-sm mb-2">Error Details:</h4>
              <pre className="text-xs bg-gray-100 p-3 rounded overflow-x-auto">
                {typeof error.details === 'string' ? error.details : JSON.stringify(error.details, null, 2)}
              </pre>
            </div>
          )}
          
          <div className="sap-error-suggestions">
            <h4 className="font-medium text-sm mb-2">Suggestions:</h4>
            <ul className="list-disc list-inside space-y-1 text-sm">
              {getErrorSuggestions().map((suggestion, index) => (
                <li key={index} className="text-gray-700">{suggestion}</li>
              ))}
            </ul>
          </div>
          
          <div className="sap-error-info mt-4 text-xs text-gray-500">
            <p>Attempt {error.retryCount + 1} of {maxRetries + 1}</p>
          </div>
        </div>
        
        <div className="sap-card-actions">
          {canRetry ? (
            <SAPButton
              variant="primary"
              onClick={onRetry}
              disabled={isRetrying}
              loading={isRetrying}
              icon={<RefreshCw className={`h-4 w-4 ${isRetrying ? 'animate-spin' : ''}`} />}
            >
              {isRetrying ? 'Retrying...' : 'Try Again'}
            </SAPButton>
          ) : (
            <div className="sap-error-max-retries">
              <p className="text-sm text-gray-600 mb-3">
                Maximum retry attempts reached. Please review your export settings or contact support.
              </p>
            </div>
          )}
          
          <SAPButton
            variant="secondary"
            onClick={onReset}
          >
            Start Over
          </SAPButton>
        </div>
      </div>
    </div>
  );
};

export default ExportErrorHandler;