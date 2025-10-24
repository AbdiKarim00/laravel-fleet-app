interface ExportOptions {
  format: string;
  sections?: string[];
  date_range?: string;
  date_from?: string;
  date_to?: string;
  [key: string]: any;
}

interface ValidationResult {
  isValid: boolean;
  errors: string[];
  warnings: string[];
}

interface ValidationRule {
  field: string;
  validator: (value: any, options: ExportOptions) => string | null;
  required?: boolean;
}

export class ExportValidator {
  private static readonly SUPPORTED_FORMATS = ['excel', 'pdf', 'csv', 'json'];
  private static readonly MAX_DATE_RANGE_DAYS = 365;
  private static readonly MAX_SECTIONS = 10;

  private static rules: ValidationRule[] = [
    {
      field: 'format',
      required: true,
      validator: (value: string) => {
        if (!value) return 'Export format is required';
        if (!ExportValidator.SUPPORTED_FORMATS.includes(value.toLowerCase())) {
          return `Unsupported format: ${value}. Supported formats: ${ExportValidator.SUPPORTED_FORMATS.join(', ')}`;
        }
        return null;
      },
    },
    {
      field: 'sections',
      validator: (value: string[], options: ExportOptions) => {
        if (!value || !Array.isArray(value)) return null;
        
        if (value.length === 0) {
          return 'At least one section must be selected';
        }
        
        if (value.length > ExportValidator.MAX_SECTIONS) {
          return `Too many sections selected. Maximum allowed: ${ExportValidator.MAX_SECTIONS}`;
        }
        
        // Check for duplicate sections
        const uniqueSections = new Set(value);
        if (uniqueSections.size !== value.length) {
          return 'Duplicate sections detected';
        }
        
        return null;
      },
    },
    {
      field: 'date_range',
      validator: (value: string, options: ExportOptions) => {
        if (!value) return null;
        
        // If custom date range is used, validate date_from and date_to
        if (value === 'custom') {
          if (!options.date_from || !options.date_to) {
            return 'Custom date range requires both start and end dates';
          }
          
          const fromDate = new Date(options.date_from);
          const toDate = new Date(options.date_to);
          
          if (isNaN(fromDate.getTime()) || isNaN(toDate.getTime())) {
            return 'Invalid date format';
          }
          
          if (fromDate >= toDate) {
            return 'Start date must be before end date';
          }
          
          const daysDiff = Math.ceil((toDate.getTime() - fromDate.getTime()) / (1000 * 60 * 60 * 24));
          if (daysDiff > ExportValidator.MAX_DATE_RANGE_DAYS) {
            return `Date range too large. Maximum allowed: ${ExportValidator.MAX_DATE_RANGE_DAYS} days`;
          }
        }
        
        return null;
      },
    },
    {
      field: 'file_size_estimate',
      validator: (value: number) => {
        if (typeof value !== 'number') return null;
        
        const maxSizeMB = 100; // 100MB limit
        if (value > maxSizeMB * 1024 * 1024) {
          return `Estimated file size (${Math.round(value / 1024 / 1024)}MB) exceeds maximum allowed (${maxSizeMB}MB)`;
        }
        
        return null;
      },
    },
  ];

  static validate(options: ExportOptions): ValidationResult {
    const errors: string[] = [];
    const warnings: string[] = [];

    // Run all validation rules
    for (const rule of this.rules) {
      const value = options[rule.field];
      
      // Check required fields
      if (rule.required && (value === undefined || value === null || value === '')) {
        errors.push(`${rule.field} is required`);
        continue;
      }
      
      // Run validator if value exists
      if (value !== undefined && value !== null && value !== '') {
        const error = rule.validator(value, options);
        if (error) {
          errors.push(error);
        }
      }
    }

    // Additional business logic validations
    const businessValidation = this.validateBusinessRules(options);
    errors.push(...businessValidation.errors);
    warnings.push(...businessValidation.warnings);

    return {
      isValid: errors.length === 0,
      errors,
      warnings,
    };
  }

  private static validateBusinessRules(options: ExportOptions): { errors: string[]; warnings: string[] } {
    const errors: string[] = [];
    const warnings: string[] = [];

    // PDF format limitations
    if (options.format === 'pdf') {
      if (options.sections && options.sections.length > 5) {
        warnings.push('PDF exports with many sections may take longer to generate');
      }
      
      // Check for sections that don't work well with PDF
      const pdfUnfriendlySections = ['raw_data', 'detailed_logs'];
      const problematicSections = options.sections?.filter(s => pdfUnfriendlySections.includes(s)) || [];
      if (problematicSections.length > 0) {
        warnings.push(`Sections ${problematicSections.join(', ')} may not display well in PDF format`);
      }
    }

    // Large dataset warnings
    if (options.date_range) {
      const largeDateRanges = ['1y', '2y', 'all'];
      if (largeDateRanges.includes(options.date_range)) {
        warnings.push('Large date ranges may result in slower export generation');
        
        if (options.format === 'excel' && options.sections && options.sections.length > 3) {
          warnings.push('Consider using CSV format for large datasets with multiple sections');
        }
      }
    }

    // Format-specific validations
    if (options.format === 'json') {
      if (options.sections && options.sections.includes('charts')) {
        errors.push('Chart sections are not supported in JSON format');
      }
    }

    // Performance warnings
    const heavySections = ['detailed_analytics', 'full_audit_log', 'complete_history'];
    const selectedHeavySections = options.sections?.filter(s => heavySections.includes(s)) || [];
    if (selectedHeavySections.length > 1) {
      warnings.push('Multiple heavy sections selected. Export may take longer than usual');
    }

    // Security validations
    if (options.include_sensitive_data === true) {
      warnings.push('Export includes sensitive data. Ensure secure handling of the downloaded file');
    }

    return { errors, warnings };
  }

  static validateFileSize(estimatedRecords: number, format: string, sections: string[] = []): ValidationResult {
    const errors: string[] = [];
    const warnings: string[] = [];

    // Estimate file size based on format and content
    let bytesPerRecord = 100; // Base estimate

    switch (format.toLowerCase()) {
      case 'excel':
        bytesPerRecord = 150;
        break;
      case 'pdf':
        bytesPerRecord = 200;
        break;
      case 'csv':
        bytesPerRecord = 80;
        break;
      case 'json':
        bytesPerRecord = 120;
        break;
    }

    // Adjust for sections
    bytesPerRecord *= Math.max(1, sections.length * 0.3);

    const estimatedSizeBytes = estimatedRecords * bytesPerRecord;
    const estimatedSizeMB = estimatedSizeBytes / (1024 * 1024);

    if (estimatedSizeMB > 100) {
      errors.push(`Estimated file size (${Math.round(estimatedSizeMB)}MB) exceeds maximum limit (100MB)`);
    } else if (estimatedSizeMB > 50) {
      warnings.push(`Large file size estimated (${Math.round(estimatedSizeMB)}MB). Consider reducing the dataset`);
    } else if (estimatedSizeMB > 20) {
      warnings.push(`Moderate file size estimated (${Math.round(estimatedSizeMB)}MB). Export may take a few minutes`);
    }

    return {
      isValid: errors.length === 0,
      errors,
      warnings,
    };
  }

  static validateConnection(): ValidationResult {
    const errors: string[] = [];
    const warnings: string[] = [];

    if (!navigator.onLine) {
      errors.push('No internet connection detected. Please check your connection and try again');
    }

    // Check connection speed if available
    if ('connection' in navigator) {
      const connection = (navigator as any).connection;
      if (connection && connection.effectiveType) {
        if (connection.effectiveType === 'slow-2g' || connection.effectiveType === '2g') {
          warnings.push('Slow internet connection detected. Export may take longer than usual');
        }
      }
    }

    return {
      isValid: errors.length === 0,
      errors,
      warnings,
    };
  }

  static getRecommendations(options: ExportOptions): string[] {
    const recommendations: string[] = [];

    // Format recommendations
    if (options.sections && options.sections.length > 5) {
      if (options.format === 'pdf') {
        recommendations.push('Consider using Excel format for better handling of multiple sections');
      }
    }

    // Date range recommendations
    if (options.date_range === '1y' || options.date_range === 'all') {
      recommendations.push('For large date ranges, consider exporting in smaller chunks');
      recommendations.push('Use CSV format for faster processing of large datasets');
    }

    // Performance recommendations
    if (options.format === 'excel' && options.sections && options.sections.length > 7) {
      recommendations.push('Excel exports with many sections may be slower. Consider CSV for better performance');
    }

    // Security recommendations
    if (options.include_personal_data === true) {
      recommendations.push('Ensure exported files are stored securely and deleted when no longer needed');
    }

    return recommendations;
  }

  static sanitizeOptions(options: ExportOptions): ExportOptions {
    const sanitized = { ...options };

    // Sanitize format
    if (sanitized.format) {
      sanitized.format = sanitized.format.toLowerCase().trim();
    }

    // Sanitize sections
    if (sanitized.sections && Array.isArray(sanitized.sections)) {
      sanitized.sections = sanitized.sections
        .filter(s => typeof s === 'string' && s.trim().length > 0)
        .map(s => s.trim())
        .slice(0, ExportValidator.MAX_SECTIONS); // Limit to max sections
    }

    // Sanitize dates
    if (sanitized.date_from) {
      const date = new Date(sanitized.date_from);
      if (!isNaN(date.getTime())) {
        sanitized.date_from = date.toISOString().split('T')[0];
      } else {
        delete sanitized.date_from;
      }
    }

    if (sanitized.date_to) {
      const date = new Date(sanitized.date_to);
      if (!isNaN(date.getTime())) {
        sanitized.date_to = date.toISOString().split('T')[0];
      } else {
        delete sanitized.date_to;
      }
    }

    return sanitized;
  }
}