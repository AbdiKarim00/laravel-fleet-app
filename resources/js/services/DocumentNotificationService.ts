import React from 'react';
import { toast } from 'sonner';
import { 
  CheckCircle, 
  AlertTriangle, 
  X, 
  Upload, 
  Download, 
  FileText,
  Clock,
  Shield
} from 'lucide-react';

export interface DocumentNotification {
  type: 'success' | 'error' | 'warning' | 'info';
  title: string;
  message: string;
  action?: {
    label: string;
    onClick: () => void;
  };
}

export class DocumentNotificationService {
  // Document Upload Notifications
  static uploadSuccess(fileName: string, count: number = 1) {
    if (count === 1) {
      toast.success('Document Uploaded', {
        description: `${fileName} has been uploaded successfully.`,
        // icon: <Upload className="h-4 w-4" />
      });
    } else {
      toast.success('Documents Uploaded', {
        description: `${count} documents have been uploaded successfully.`,
        // icon: <Upload className="h-4 w-4" />
      });
    }
  }

  static uploadError(fileName: string, error: string) {
    toast.error('Upload Failed', {
      description: `Failed to upload ${fileName}: ${error}`,
      // icon: <X className="h-4 w-4" />
    });
  }

  static uploadProgress(fileName: string, progress: number) {
    if (progress === 100) {
      toast.success('Upload Complete', {
        description: `${fileName} uploaded successfully.`,
        duration: 2000,
        // icon: <CheckCircle className="h-4 w-4" />
      });
    }
  }

  // Document Verification Notifications
  static verificationSuccess(documentName: string) {
    toast.success('Document Verified', {
      description: `${documentName} has been verified and approved.`,
      // icon: Shield // Removed JSX icon for .ts file
    });
  }

  static verificationRejected(documentName: string, reason?: string) {
    toast.error('Document Rejected', {
      description: `${documentName} verification was rejected.${reason ? ` Reason: ${reason}` : ''}`,
      // icon: <X className="h-4 w-4" />
    });
  }

  static verificationPending(documentName: string) {
    toast.info('Verification Pending', {
      description: `${documentName} is pending verification.`,
      // icon: Clock // Removed JSX icon for .ts file
    });
  }

  // Document Expiry Notifications
  static expiryWarning(documentName: string, daysUntilExpiry: number) {
    const message = daysUntilExpiry > 0 
      ? `${documentName} expires in ${daysUntilExpiry} days.`
      : `${documentName} has expired.`;

    toast.warning('Document Expiry Alert', {
      description: message,
      // icon: AlertTriangle, // Removed JSX icon for .ts file
      duration: 5000
    });
  }

  static expiryReminder(documents: Array<{ name: string; daysUntilExpiry: number }>) {
    const expiredCount = documents.filter(d => d.daysUntilExpiry <= 0).length;
    const expiringCount = documents.filter(d => d.daysUntilExpiry > 0 && d.daysUntilExpiry <= 30).length;

    let message = '';
    if (expiredCount > 0 && expiringCount > 0) {
      message = `${expiredCount} documents have expired and ${expiringCount} are expiring soon.`;
    } else if (expiredCount > 0) {
      message = `${expiredCount} documents have expired.`;
    } else if (expiringCount > 0) {
      message = `${expiringCount} documents are expiring soon.`;
    }

    if (message) {
      toast.warning('Document Expiry Alert', {
        description: message,
        // icon: AlertTriangle, // Removed JSX icon for .ts file
        duration: 8000,
        action: {
          label: 'View Documents',
          onClick: () => {
            // Navigate to documents page
            window.location.href = '/transport/documents';
          }
        }
      });
    }
  }

  // Document Download Notifications
  static downloadSuccess(fileName: string) {
    toast.success('Download Started', {
      description: `${fileName} download has started.`,
      // icon: Download // Removed JSX icon for .ts file
      duration: 3000
    });
  }

  static downloadError(fileName: string, error: string) {
    toast.error('Download Failed', {
      description: `Failed to download ${fileName}: ${error}`,
      // icon: <X className="h-4 w-4" />
    });
  }

  // Document Deletion Notifications
  static deleteSuccess(fileName: string) {
    toast.success('Document Deleted', {
      description: `${fileName} has been deleted successfully.`
      // icon: CheckCircle // Removed JSX icon for .ts file
    });
  }

  static deleteError(fileName: string, error: string) {
    toast.error('Delete Failed', {
      description: `Failed to delete ${fileName}: ${error}`
      // icon: X // Removed JSX icon for .ts file
    });
  }

  // Bulk Operations
  static bulkUploadSuccess(successCount: number, totalCount: number) {
    if (successCount === totalCount) {
      toast.success('Bulk Upload Complete', {
        description: `All ${totalCount} documents uploaded successfully.`,
        // icon: <Upload className="h-4 w-4" />
      });
    } else {
      toast.warning('Bulk Upload Partial', {
        description: `${successCount} of ${totalCount} documents uploaded successfully.`,
        // icon: AlertTriangle // Removed JSX icon for .ts file
      });
    }
  }

  static bulkDeleteSuccess(count: number) {
    toast.success('Bulk Delete Complete', {
      description: `${count} documents deleted successfully.`,
      // icon: CheckCircle // Commented out due to type issues
    });
  }

  // Work Order Document Notifications
  static workOrderDocumentAttached(workOrderNumber: string, documentCount: number) {
    toast.success('Documents Attached', {
      description: `${documentCount} document(s) attached to work order ${workOrderNumber}.`,
      // icon: FileText // Commented out due to type issues
    });
  }

  static workOrderCompletionWithDocuments(workOrderNumber: string, documentCount: number) {
    toast.success('Work Order Completed', {
      description: `${workOrderNumber} completed with ${documentCount} completion document(s).`,
      // icon: CheckCircle // Commented out due to type issues
    });
  }

  // File Validation Notifications
  static fileSizeError(fileName: string, maxSize: string) {
    toast.error('File Too Large', {
      description: `${fileName} exceeds the maximum file size of ${maxSize}.`,
      // icon: <X className="h-4 w-4" />
    });
  }

  static fileTypeError(fileName: string, allowedTypes: string[]) {
    toast.error('Invalid File Type', {
      description: `${fileName} is not a supported file type. Allowed: ${allowedTypes.join(', ')}`,
      // icon: <X className="h-4 w-4" />
    });
  }

  static fileCountError(maxFiles: number) {
    toast.error('Too Many Files', {
      description: `Maximum of ${maxFiles} files allowed.`,
      // icon: <X className="h-4 w-4" />
    });
  }

  // System Notifications
  static systemError(operation: string, error?: string) {
    toast.error('System Error', {
      description: `Failed to ${operation}.${error ? ` ${error}` : ' Please try again or contact support.'}`,
      // icon: <X className="h-4 w-4" />,
      duration: 5000
    });
  }

  static networkError() {
    toast.error('Network Error', {
      description: 'Unable to connect to the server. Please check your connection and try again.',
      // icon: <X className="h-4 w-4" />,
      duration: 5000
    });
  }

  // Custom notification
  static custom(notification: DocumentNotification) {
    const toastFn = toast[notification.type];
    toastFn(notification.title, {
      description: notification.message,
      action: notification.action
    });
  }

  // Provider-specific notifications
  static providerDocumentUpdate(providerName: string, action: string) {
    toast.info('Provider Documents Updated', {
      description: `${providerName} documents have been ${action}.`,
      // icon: FileText // Commented out due to type issues
    });
  }

  static providerComplianceAlert(providerName: string, issueCount: number) {
    toast.warning('Compliance Alert', {
      description: `${providerName} has ${issueCount} document compliance issue(s).`,
      // icon: AlertTriangle, // Commented out due to type issues
      duration: 8000
    });
  }

  // Search and Filter Notifications
  static searchResults(count: number, query: string) {
    if (count === 0) {
      toast.info('No Results Found', {
        description: `No documents found matching "${query}".`,
        // icon: FileText // Commented out due to type issues
      });
    } else {
      toast.success('Search Complete', {
        description: `Found ${count} document(s) matching "${query}".`,
        // icon: FileText, // Commented out due to type issues
        duration: 3000
      });
    }
  }

  static filterApplied(filterCount: number, resultCount: number) {
    toast.info('Filters Applied', {
      description: `${filterCount} filter(s) applied, showing ${resultCount} document(s).`,
      // icon: FileText, // Commented out due to type issues
      duration: 3000
    });
  }
}