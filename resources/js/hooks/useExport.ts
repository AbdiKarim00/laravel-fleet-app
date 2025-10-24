import { useState, useCallback } from 'react';
import { router } from '@inertiajs/react';
import { useNotification } from '@/contexts/NotificationContext';

interface ExportOptions {
  format: string;
  sections?: string[];
  date_range?: string;
  [key: string]: any;
}

interface ExportResult {
  success: boolean;
  download_url?: string;
  format?: string;
  timestamp?: string;
  filename?: string;
  message?: string;
  downloaded?: boolean;
  retryCount?: number;
  fileSize?: string;
  recordCount?: number;
}

interface ExportProgress {
  stage: 'preparing' | 'processing' | 'generating' | 'finalizing' | 'complete' | 'error';
  percentage: number;
  message: string;
  estimatedTime?: string;
  startTime?: number;
  currentStep?: string;
}

interface ExportState {
  isExporting: boolean;
  progress: ExportProgress | null;
  result: ExportResult | null;
  error: string | null;
}

export function useExport() {
  const [exportState, setExportState] = useState<ExportState>({
    isExporting: false,
    progress: null,
    result: null,
    error: null,
  });
  
  const { addNotification } = useNotification();

  const updateProgress = useCallback((stage: ExportProgress['stage'], percentage: number, message: string, currentStep?: string) => {
    const now = Date.now();
    setExportState(prev => ({
      ...prev,
      progress: {
        stage,
        percentage,
        message,
        currentStep,
        startTime: prev.progress?.startTime || now,
        estimatedTime: calculateEstimatedTime(prev.progress?.startTime || now, percentage),
      },
    }));
  }, []);

  const calculateEstimatedTime = (startTime: number, percentage: number): string => {
    if (percentage <= 0) return 'Calculating...';
    
    const elapsed = Date.now() - startTime;
    const totalEstimated = (elapsed / percentage) * 100;
    const remaining = totalEstimated - elapsed;
    
    if (remaining < 1000) return 'Almost done...';
    if (remaining < 60000) return `${Math.ceil(remaining / 1000)}s remaining`;
    return `${Math.ceil(remaining / 60000)}m remaining`;
  };

  const exportData = useCallback(async (endpoint: string, options: ExportOptions, retryCount = 0): Promise<ExportResult> => {
    const startTime = Date.now();
    
    setExportState({
      isExporting: true,
      progress: {
        stage: 'preparing',
        percentage: 0,
        message: 'Initializing export...',
        startTime,
      },
      result: null,
      error: null,
    });

    // Simulate progress updates for better UX
    const progressInterval = setInterval(() => {
      setExportState(prev => {
        if (!prev.isExporting || !prev.progress) return prev;
        
        const elapsed = Date.now() - startTime;
        let newPercentage = prev.progress.percentage;
        let newStage = prev.progress.stage;
        let newMessage = prev.progress.message;
        let currentStep = prev.progress.currentStep;

        // Simulate realistic progress based on time elapsed
        if (elapsed < 2000) {
          newPercentage = Math.min(15, (elapsed / 2000) * 15);
          newStage = 'preparing';
          newMessage = 'Preparing export request...';
          currentStep = 'Validating parameters';
        } else if (elapsed < 5000) {
          newPercentage = Math.min(35, 15 + ((elapsed - 2000) / 3000) * 20);
          newStage = 'processing';
          newMessage = 'Processing data...';
          currentStep = 'Querying database';
        } else if (elapsed < 15000) {
          newPercentage = Math.min(70, 35 + ((elapsed - 5000) / 10000) * 35);
          newStage = 'generating';
          newMessage = 'Generating report...';
          currentStep = `Formatting ${options.format.toUpperCase()} file`;
        } else {
          newPercentage = Math.min(90, 70 + ((elapsed - 15000) / 5000) * 20);
          newStage = 'finalizing';
          newMessage = 'Finalizing export...';
          currentStep = 'Preparing download';
        }

        return {
          ...prev,
          progress: {
            ...prev.progress,
            percentage: newPercentage,
            stage: newStage,
            message: newMessage,
            currentStep,
            estimatedTime: calculateEstimatedTime(startTime, newPercentage),
          },
        };
      });
    }, 500);

    return new Promise((resolve) => {
      const timeout = setTimeout(() => {
        clearInterval(progressInterval);
        
        const timeoutResult: ExportResult = {
          success: false,
          message: 'Export request timed out. This usually happens with large datasets. Please try reducing your selection or contact support.',
          retryCount,
        };
        
        setExportState({
          isExporting: false,
          progress: {
            stage: 'error',
            percentage: 0,
            message: 'Export timed out',
          },
          result: timeoutResult,
          error: timeoutResult.message,
        });

        addNotification({
          type: 'error',
          title: 'Export Timeout',
          message: 'The export took too long to complete. Please try with a smaller dataset.',
          duration: 8000,
        });

        resolve(timeoutResult);
      }, 120000); // 2 minute timeout

      router.post(endpoint, options, {
        onSuccess: (page: any) => {
          clearTimeout(timeout);
          clearInterval(progressInterval);
          
          // Check multiple possible locations for flash data
          const flashData = page.props?.flash || page.props?.flashData || page.flash;
          
          if (flashData?.success) {
            const result: ExportResult = {
              success: true,
              download_url: flashData.download_url,
              format: flashData.format,
              timestamp: flashData.timestamp,
              filename: flashData.filename,
              message: flashData.message,
              downloaded: false,
              retryCount,
              fileSize: flashData.file_size,
              recordCount: flashData.record_count,
            };
            
            setExportState({
              isExporting: false,
              progress: {
                stage: 'complete',
                percentage: 100,
                message: 'Export completed successfully!',
              },
              result,
              error: null,
            });

            addNotification({
              type: 'success',
              title: 'Export Complete',
              message: `Your ${options.format.toUpperCase()} report has been generated successfully.`,
              duration: 5000,
            });

            resolve(result);
          } else {
            // Check if there are any error messages in the response
            let errorMessage = 'Export completed but download information is missing. Please try again.';
            
            if (page.props?.errors?.export) {
              errorMessage = page.props.errors.export;
            } else if (flashData?.error) {
              errorMessage = flashData.error;
            } else if (flashData?.message && !flashData?.success) {
              errorMessage = flashData.message;
            }
            
            const errorResult: ExportResult = {
              success: false,
              message: errorMessage,
              retryCount,
            };
            
            setExportState({
              isExporting: false,
              progress: {
                stage: 'error',
                percentage: 0,
                message: 'Export failed',
              },
              result: errorResult,
              error: errorResult.message,
            });

            addNotification({
              type: 'error',
              title: 'Export Error',
              message: errorResult.message,
              duration: 6000,
            });

            resolve(errorResult);
          }
        },
        onError: (errors: any) => {
          clearTimeout(timeout);
          clearInterval(progressInterval);
          
          let errorMessage = 'Export failed. Please try again.';
          let errorType = 'error';
          
          // Enhanced error handling with specific messages
          if (errors.export) {
            errorMessage = errors.export;
          } else if (errors.message) {
            errorMessage = errors.message;
          } else if (typeof errors === 'string') {
            errorMessage = errors;
          } else if (errors.response?.status === 422) {
            errorMessage = 'Invalid export parameters. Please check your selections and try again.';
            errorType = 'warning';
          } else if (errors.response?.status === 500) {
            errorMessage = 'Server error occurred during export. Our team has been notified. Please try again later.';
          } else if (errors.response?.status === 413) {
            errorMessage = 'Export data is too large. Please reduce your selection and try again.';
            errorType = 'warning';
          } else if (errors.response?.status === 503) {
            errorMessage = 'Export service is temporarily unavailable. Please try again in a few minutes.';
          } else if (errors.response?.status === 429) {
            errorMessage = 'Too many export requests. Please wait a moment before trying again.';
            errorType = 'warning';
          } else if (!navigator.onLine) {
            errorMessage = 'No internet connection. Please check your connection and try again.';
          }
          
          const result: ExportResult = {
            success: false,
            message: errorMessage,
            retryCount,
          };
          
          setExportState({
            isExporting: false,
            progress: {
              stage: 'error',
              percentage: 0,
              message: 'Export failed',
            },
            result,
            error: errorMessage,
          });

          addNotification({
            type: errorType as 'error' | 'warning',
            title: 'Export Failed',
            message: errorMessage,
            duration: errorType === 'warning' ? 6000 : 8000,
          });

          resolve(result);
        },
        onFinish: () => {
          clearTimeout(timeout);
          clearInterval(progressInterval);
        },
      });
    });
  }, [addNotification, calculateEstimatedTime]);

  const downloadFile = useCallback((url: string, filename?: string) => {
    if (!url) {
      addNotification({
        type: 'error',
        title: 'Download Error',
        message: 'No download URL provided. Please try generating the export again.',
        duration: 5000,
      });
      return;
    }

    try {
      // Handle both relative and absolute URLs
      const downloadUrl = url.startsWith('http') ? url : window.location.origin + url;
      
      // Create a temporary link element for better download handling
      const link = document.createElement('a');
      link.href = downloadUrl;
      link.download = filename || ''; // Use provided filename or let browser determine
      link.style.display = 'none';
      
      // Add to DOM, click, and remove
      document.body.appendChild(link);
      link.click();
      
      // Clean up after a short delay
      setTimeout(() => {
        if (document.body.contains(link)) {
          document.body.removeChild(link);
        }
      }, 100);
      
      // Track successful download
      setExportState(prev => ({
        ...prev,
        result: prev.result ? { ...prev.result, downloaded: true } : null,
      }));

      addNotification({
        type: 'info',
        title: 'Download Started',
        message: filename ? `Downloading ${filename}...` : 'Your file download has started.',
        duration: 3000,
      });
      
    } catch (error) {
      console.error('Failed to download file:', error);
      
      // Fallback: try opening in new window
      try {
        const downloadUrl = url.startsWith('http') ? url : window.location.origin + url;
        window.open(downloadUrl, '_blank');
        
        addNotification({
          type: 'warning',
          title: 'Download Opened in New Tab',
          message: 'The file has been opened in a new tab. Please save it from there.',
          duration: 5000,
        });
      } catch (fallbackError) {
        console.error('Fallback download also failed:', fallbackError);
        
        addNotification({
          type: 'error',
          title: 'Download Failed',
          message: 'Unable to download the file. Please try again or contact support.',
          duration: 6000,
        });
      }
    }
  }, [addNotification]);

  const reset = useCallback(() => {
    setExportState({
      isExporting: false,
      progress: null,
      result: null,
      error: null,
    });
  }, []);

  const retry = useCallback(async (endpoint: string, options: ExportOptions) => {
    const currentRetryCount = (exportState.result?.retryCount || 0) + 1;
    
    if (currentRetryCount > 3) {
      addNotification({
        type: 'error',
        title: 'Too Many Retries',
        message: 'Maximum retry attempts reached. Please contact support if the issue persists.',
        duration: 8000,
      });
      return exportState.result || { success: false, message: 'Maximum retries exceeded', retryCount: currentRetryCount };
    }
    
    return exportData(endpoint, options, currentRetryCount);
  }, [exportData, exportState.result, addNotification]);

  const validateConnection = useCallback(() => {
    return navigator.onLine;
  }, []);

  const getExportSummary = useCallback(() => {
    const { result, progress } = exportState;
    
    if (!result) return null;
    
    return {
      success: result.success,
      format: result.format,
      filename: result.filename,
      fileSize: result.fileSize,
      recordCount: result.recordCount,
      timestamp: result.timestamp,
      retryCount: result.retryCount,
      stage: progress?.stage,
      message: result.message,
    };
  }, [exportState]);

  return {
    // State
    isExporting: exportState.isExporting,
    exportResult: exportState.result,
    exportProgress: exportState.progress,
    exportError: exportState.error,
    
    // Actions
    exportData,
    downloadFile,
    reset,
    retry,
    
    // Utilities
    validateConnection,
    getExportSummary,
  };
}