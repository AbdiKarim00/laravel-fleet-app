import { router } from '@inertiajs/react';

export interface ExportConfig {
  endpoint: string;
  reportType: string;
  availableSections?: Array<{
    key: string;
    label: string;
    description?: string;
  }>;
  availableDateRanges?: Array<{
    key: string;
    label: string;
  }>;
  availableFilters?: Array<{
    key: string;
    label: string;
    options: Array<{ value: string; label: string }>;
  }>;
}

export interface ExportOptions {
  format: string;
  sections?: string[];
  date_range?: string;
  [key: string]: any;
}

export interface ExportResult {
  success: boolean;
  download_url?: string;
  format?: string;
  timestamp?: string;
  filename?: string;
  message?: string;
}

export class ExportService {
  static async exportReport(config: ExportConfig, options: ExportOptions): Promise<ExportResult> {
    // Validate export options before sending
    const validationError = this.validateExportOptions(options);
    if (validationError) {
      return {
        success: false,
        message: validationError,
      };
    }

    return new Promise((resolve) => {
      const timeout = setTimeout(() => {
        resolve({
          success: false,
          message: 'Export request timed out. Please try again with a smaller dataset.',
        });
      }, 120000); // 2 minute timeout

      router.post(config.endpoint, options, {
        onSuccess: (page: any) => {
          clearTimeout(timeout);
          const flashData = page.props?.flash;
          
          if (flashData?.success) {
            const result: ExportResult = {
              success: true,
              download_url: flashData.download_url,
              format: flashData.format,
              timestamp: flashData.timestamp,
              filename: flashData.filename,
              message: flashData.message,
            };
            resolve(result);
          } else {
            resolve({
              success: false,
              message: 'Export completed but download information is missing.',
            });
          }
        },
        onError: (errors: any) => {
          clearTimeout(timeout);
          const result: ExportResult = {
            success: false,
            message: this.parseErrorMessage(errors),
          };
          resolve(result);
        },
        onFinish: () => {
          clearTimeout(timeout);
        },
      });
    });
  }

  /**
   * Validate export options
   */
  static validateExportOptions(options: ExportOptions): string | null {
    if (!options.format) {
      return 'Export format is required.';
    }

    const validFormats = ['excel', 'pdf', 'csv', 'json'];
    if (!validFormats.includes(options.format)) {
      return `Invalid export format. Supported formats: ${validFormats.join(', ')}.`;
    }

    if (options.sections && Array.isArray(options.sections) && options.sections.length === 0) {
      return 'At least one section must be selected for export.';
    }

    return null;
  }

  /**
   * Parse error messages from different sources
   */
  static parseErrorMessage(errors: any): string {
    if (errors.export) {
      return errors.export;
    }
    
    if (errors.message) {
      return errors.message;
    }
    
    if (typeof errors === 'string') {
      return errors;
    }
    
    if (errors.response?.status === 422) {
      return 'Invalid export parameters. Please check your selections and try again.';
    }
    
    if (errors.response?.status === 500) {
      return 'Server error occurred during export. Please try again later.';
    }
    
    if (errors.response?.status === 413) {
      return 'Export data is too large. Please reduce your selection and try again.';
    }
    
    if (errors.response?.status === 404) {
      return 'Export endpoint not found. Please contact support.';
    }
    
    return 'Export failed. Please try again.';
  }

  static downloadFile(url: string): boolean {
    if (!url) {
      console.error('No download URL provided');
      return false;
    }

    try {
      // Handle both relative and absolute URLs
      const downloadUrl = url.startsWith('http') ? url : window.location.origin + url;
      
      // Create a temporary link element for better download handling
      const link = document.createElement('a');
      link.href = downloadUrl;
      link.download = ''; // Let the browser determine the filename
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
      
      return true;
    } catch (error) {
      console.error('Failed to download file:', error);
      
      // Fallback: try opening in new window
      try {
        const downloadUrl = url.startsWith('http') ? url : window.location.origin + url;
        window.open(downloadUrl, '_blank');
        return true;
      } catch (fallbackError) {
        console.error('Fallback download also failed:', fallbackError);
        return false;
      }
    }
  }

  static getDefaultFormats() {
    return [
      {
        key: 'excel',
        label: 'Excel (.xlsx)',
        icon: 'FileSpreadsheet',
        description: 'Spreadsheet format with multiple sheets and formatting',
      },
      {
        key: 'pdf',
        label: 'PDF (.pdf)',
        icon: 'FileText',
        description: 'Formatted document suitable for printing and sharing',
      },
      {
        key: 'csv',
        label: 'CSV (.csv)',
        icon: 'FileText',
        description: 'Simple comma-separated values for data analysis',
      },
      {
        key: 'json',
        label: 'JSON (.json)',
        icon: 'FileCode',
        description: 'Structured data format for API integration',
      },
    ];
  }

  static getDefaultDateRanges() {
    return [
      { key: '7d', label: 'Last 7 days' },
      { key: '30d', label: 'Last 30 days' },
      { key: '90d', label: 'Last 90 days' },
      { key: '1y', label: 'Last year' },
    ];
  }

  /**
   * Check if browser supports file downloads
   */
  static supportsDownload(): boolean {
    return typeof document !== 'undefined' && 'createElement' in document;
  }

  /**
   * Estimate export size based on options
   */
  static estimateExportSize(options: ExportOptions): 'small' | 'medium' | 'large' {
    let score = 0;
    
    // Format scoring
    if (options.format === 'pdf') score += 3;
    else if (options.format === 'excel') score += 2;
    else score += 1;
    
    // Date range scoring
    if (options.date_range === '1y') score += 4;
    else if (options.date_range === '90d') score += 3;
    else if (options.date_range === '30d') score += 2;
    else score += 1;
    
    // Sections scoring
    if (options.sections && options.sections.length > 3) score += 2;
    else if (options.sections && options.sections.length > 1) score += 1;
    
    if (score >= 7) return 'large';
    if (score >= 4) return 'medium';
    return 'small';
  }

  /**
   * Get estimated processing time
   */
  static getEstimatedTime(options: ExportOptions): string {
    const size = this.estimateExportSize(options);
    
    switch (size) {
      case 'large':
        return '1-2 minutes';
      case 'medium':
        return '30-60 seconds';
      default:
        return '10-30 seconds';
    }
  }
}