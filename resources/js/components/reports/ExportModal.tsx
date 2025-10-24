import { useState, useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import {
  X,
  Download,
  FileSpreadsheet,
  FileText,
  FileCode,
  Calendar,
  Filter,
  CheckCircle,
  AlertCircle,
  Loader2,
  RefreshCw,
  AlertTriangle,
  Wifi,
  WifiOff
} from 'lucide-react';
import ExportProgressIndicator from '@/components/ui/ExportProgressIndicator';
import ExportErrorHandler from '@/components/ui/ExportErrorHandler';
import { SAPButton } from '@/components/sap/SAPButton';
import { useExport } from '@/hooks/useExport';

interface ExportModalProps {
  isOpen: boolean;
  onClose: () => void;
  reportType: string;
  exportEndpoint: string;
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



export default function ExportModal({
  isOpen,
  onClose,
  reportType,
  exportEndpoint,
  availableSections = [],
  availableDateRanges = [
    { key: '7d', label: 'Last 7 days' },
    { key: '30d', label: 'Last 30 days' },
    { key: '90d', label: 'Last 90 days' },
    { key: '1y', label: 'Last year' },
  ],
  availableFilters = [],
}: ExportModalProps) {
  const [selectedSections, setSelectedSections] = useState<string[]>(
    availableSections.map(s => s.key)
  );

  const {
    isExporting,
    exportResult,
    exportProgress,
    exportError,
    exportData,
    downloadFile,
    reset: resetExport,
    retry: retryExport,
    validateConnection,
    getExportSummary
  } = useExport();

  const { data, setData, reset } = useForm({
    format: 'excel' as string,
    sections: selectedSections as string[],
    date_range: '30d' as string,
  });

  // Update form data when sections change
  useEffect(() => {
    setData('sections' as keyof typeof data, selectedSections);
  }, [selectedSections, setData]);

  // Auto-download when export is successful
  useEffect(() => {
    if (exportResult?.success && exportResult?.download_url && !exportResult.downloaded) {
      // Small delay to ensure UI updates are visible
      const timer = setTimeout(() => {
        downloadFile(exportResult.download_url);
        // Mark as downloaded to prevent multiple downloads
        exportResult.downloaded = true;
      }, 1000);

      return () => clearTimeout(timer);
    }
  }, [exportResult, downloadFile]);

  const exportFormats = [
    {
      key: 'excel',
      label: 'Excel (.xlsx)',
      icon: FileSpreadsheet,
      description: 'Spreadsheet format with multiple sheets and formatting',
    },
    {
      key: 'pdf',
      label: 'PDF (.pdf)',
      icon: FileText,
      description: 'Formatted document suitable for printing and sharing',
    },
    {
      key: 'csv',
      label: 'CSV (.csv)',
      icon: FileText,
      description: 'Simple comma-separated values for data analysis',
    },
    {
      key: 'json',
      label: 'JSON (.json)',
      icon: FileCode,
      description: 'Structured data format for API integration',
    },
  ];

  const handleSectionToggle = (sectionKey: string) => {
    const newSections = selectedSections.includes(sectionKey)
      ? selectedSections.filter(s => s !== sectionKey)
      : [...selectedSections, sectionKey];

    setSelectedSections(newSections);
    setData('sections', newSections);
  };

  const handleExport = async () => {
    // Validate connection first
    if (!validateConnection()) {
      return;
    }

    // Validate that at least one section is selected if sections are available
    if (availableSections.length > 0 && selectedSections.length === 0) {
      return;
    }

    const exportOptions = {
      ...data,
      sections: selectedSections,
    };

    try {
      await exportData(exportEndpoint, exportOptions);
    } catch (error) {
      console.error('Export failed:', error);
    }
  };

  const handleDownload = () => {
    if (exportResult?.download_url) {
      downloadFile(exportResult.download_url);
      handleClose();
    }
  };

  const handleRetry = async () => {
    if (!validateConnection()) {
      return;
    }

    const exportOptions = {
      ...data,
      sections: selectedSections,
    };

    try {
      await retryExport(exportEndpoint, exportOptions);
    } catch (error) {
      console.error('Retry failed:', error);
    }
  };

  const handleClose = () => {
    resetExport();
    reset();
    onClose();
  };

  // Determine current status
  const getExportStatus = () => {
    if (isExporting) return 'exporting';
    if (exportResult?.success) return 'success';
    if (exportResult && !exportResult.success) return 'error';
    return 'idle';
  };

  const exportStatus = getExportStatus();

  // Helper function to determine error type from message
  const getErrorType = (message?: string | any): 'network' | 'timeout' | 'validation' | 'server' | 'size' | 'rate_limit' | 'unknown' => {
    if (!message) return 'unknown';

    // Ensure message is a string
    const messageStr = typeof message === 'string' ? message : String(message);
    const msg = messageStr.toLowerCase();

    if (msg.includes('network') || msg.includes('connection') || msg.includes('offline')) {
      return 'network';
    }
    if (msg.includes('timeout') || msg.includes('timed out')) {
      return 'timeout';
    }
    if (msg.includes('invalid') || msg.includes('validation') || msg.includes('parameter')) {
      return 'validation';
    }
    if (msg.includes('server error') || msg.includes('500') || msg.includes('internal')) {
      return 'server';
    }
    if (msg.includes('too large') || msg.includes('size') || msg.includes('413')) {
      return 'size';
    }
    if (msg.includes('too many') || msg.includes('rate limit') || msg.includes('429')) {
      return 'rate_limit';
    }

    return 'unknown';
  };

  if (!isOpen) return null;

  return (
    <div className="modal-overlay">
      <div className="modal-container export-modal">
        <div className="sap-form-container">
          <div className="sap-form-header">
            <h2 className="sap-form-title">
              <Download size={20} />
              Export {reportType} Report
            </h2>
            <button onClick={handleClose} className="modal-close-btn">
              <X size={20} />
            </button>
          </div>

          <div className="sap-form-content">
            {exportStatus === 'success' ? (
              <div className="export-success">
                <div className="export-success-icon">
                  <CheckCircle size={48} className="text-green-500" />
                </div>
                <h3>Export Complete!</h3>
                <p>Your {reportType} report has been generated and downloaded successfully.</p>
                <div className="export-success-details">
                  <div className="export-detail-item">
                    <span className="export-detail-label">Format:</span>
                    <span className="export-detail-value">{exportResult?.format?.toUpperCase()}</span>
                  </div>
                  {exportResult?.filename && (
                    <div className="export-detail-item">
                      <span className="export-detail-label">Filename:</span>
                      <span className="export-detail-value">{exportResult.filename}</span>
                    </div>
                  )}
                  <div className="export-detail-item">
                    <span className="export-detail-label">Generated:</span>
                    <span className="export-detail-value">{new Date().toLocaleString()}</span>
                  </div>
                </div>
                {exportResult?.download_url && (
                  <div className="export-success-actions">
                    <SAPButton
                      variant="primary"
                      onClick={handleDownload}
                      icon={<Download size={16} />}
                    >
                      Download Again
                    </SAPButton>
                  </div>
                )}
              </div>
            ) : exportStatus === 'error' ? (
              <ExportErrorHandler
                error={{
                  message: exportResult?.message || exportError || 'An unexpected error occurred during export.',
                  type: getErrorType(exportResult?.message || exportError),
                  retryCount: exportResult?.retryCount || 0,
                  details: exportError,
                }}
                onRetry={handleRetry}
                onReset={() => resetExport()}
                isRetrying={isExporting}
                maxRetries={3}
              />
            ) : (
              <>
                {/* Format Selection */}
                <div className="export-section">
                  <h3 className="export-section-title">
                    <FileText size={16} />
                    Export Format
                  </h3>
                  <div className="sap-card-grid">
                    {exportFormats.map((format) => {
                      const IconComponent = format.icon;
                      const isSelected = data.format === format.key;
                      return (
                        <div
                          key={format.key}
                          className={`sap-format-card ${isSelected ? 'selected' : ''}`}
                          onClick={() => setData('format', format.key)}
                        >
                          <input
                            type="radio"
                            name="format"
                            value={format.key}
                            checked={isSelected}
                            onChange={(e) => setData('format', e.target.value)}
                            className="sap-format-radio"
                          />
                          <div className="sap-format-content">
                            <div className="sap-format-header">
                              <div className="sap-format-icon">
                                <IconComponent size={20} />
                              </div>
                              <span className="sap-format-label">{format.label}</span>
                              {isSelected && (
                                <div className="sap-format-check">
                                  <CheckCircle size={16} />
                                </div>
                              )}
                            </div>
                            <p className="sap-format-description">{format.description}</p>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>

                {/* Sections Selection */}
                {availableSections.length > 0 && (
                  <div className="export-section">
                    <div className="export-section-header">
                      <h3 className="export-section-title">
                        <Filter size={16} />
                        Report Sections
                      </h3>
                      <div className="section-counter">
                        {selectedSections.length} of {availableSections.length} selected
                      </div>
                    </div>
                    <div className="sections-grid">
                      {availableSections.map((section, index) => (
                        <div key={section.key}>
                          <label
                            className={`section-option ${selectedSections.includes(section.key) ? 'selected' : ''}`}
                          >
                            <div className="section-checkbox">
                              <input
                                type="checkbox"
                                checked={selectedSections.includes(section.key)}
                                onChange={() => handleSectionToggle(section.key)}
                              />
                              <div className="checkbox-indicator">
                                {selectedSections.includes(section.key) && (
                                  <CheckCircle size={16} className="text-green-500" />
                                )}
                              </div>
                            </div>
                            <div className="section-content">
                              <span className="section-label">{section.label}</span>
                              {section.description && (
                                <p className="section-description">{section.description}</p>
                              )}
                            </div>
                          </label>
                          {index < availableSections.length - 1 && (
                            <div className="section-divider"></div>
                          )}
                        </div>
                      ))}
                    </div>
                    <div className="section-actions">
                      <button
                        type="button"
                        onClick={() => {
                          const allKeys = availableSections.map(s => s.key);
                          setSelectedSections(allKeys);
                          setData('sections', allKeys);
                        }}
                        className="section-action-btn"
                        disabled={selectedSections.length === availableSections.length}
                      >
                        Select All
                      </button>
                      <button
                        type="button"
                        onClick={() => {
                          setSelectedSections([]);
                          setData('sections', []);
                        }}
                        className="section-action-btn"
                        disabled={selectedSections.length === 0}
                      >
                        Clear All
                      </button>
                    </div>
                    {availableSections.length > 0 && selectedSections.length === 0 && (
                      <div className="section-validation-message">
                        <AlertTriangle size={16} className="text-yellow-500" />
                        <span className="text-sm text-yellow-700">
                          Please select at least one section to export.
                        </span>
                      </div>
                    )}
                  </div>
                )}

                {/* Date Range Selection */}
                {availableDateRanges.length > 0 && (
                  <div className="export-section">
                    <h3 className="export-section-title">
                      <Calendar size={16} />
                      Date Range
                    </h3>
                    <div className="sap-date-range-grid">
                      {availableDateRanges.map((range) => {
                        const isSelected = data.date_range === range.key;
                        return (
                          <div
                            key={range.key}
                            className={`sap-date-range-card ${isSelected ? 'selected' : ''}`}
                            onClick={() => setData('date_range', range.key)}
                          >
                            <input
                              type="radio"
                              name="date_range"
                              value={range.key}
                              checked={isSelected}
                              onChange={(e) => setData('date_range', e.target.value)}
                              className="sap-date-range-radio"
                            />
                            <div className="sap-date-range-content">
                              <span className="sap-date-range-label">{range.label}</span>
                              {isSelected && (
                                <div className="sap-date-range-check">
                                  <CheckCircle size={14} />
                                </div>
                              )}
                            </div>
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}

                {/* Additional Filters */}
                {availableFilters.map((filter) => (
                  <div key={filter.key} className="export-section">
                    <h3 className="export-section-title">
                      <Filter size={16} />
                      {filter.label}
                    </h3>
                    <select
                      value={data[filter.key] || ''}
                      onChange={(e) => setData(filter.key as any, e.target.value)}
                      className="sap-select"
                    >
                      <option value="">All</option>
                      {filter.options.map((option) => (
                        <option key={option.value} value={option.value}>
                          {option.label}
                        </option>
                      ))}
                    </select>
                  </div>
                ))}
              </>
            )}
          </div>

          <div className="sap-form-actions">
            {exportStatus === 'idle' && (
              <>
                <SAPButton
                  variant="primary"
                  onClick={handleExport}
                  disabled={isExporting || (availableSections.length > 0 && selectedSections.length === 0)}
                  loading={isExporting}
                  icon={<Download size={16} />}
                >
                  {isExporting ? 'Generating...' : 'Generate & Download'}
                </SAPButton>
                <SAPButton
                  variant="secondary"
                  onClick={handleClose}
                  disabled={isExporting}
                >
                  Cancel
                </SAPButton>
              </>
            )}

            {exportStatus === 'exporting' && exportProgress && (
              <div className="export-progress">
                <ExportProgressIndicator
                  progress={exportProgress}
                  format={data.format}
                />
                <div className="export-progress-details mt-6">
                  <div className="export-progress-info grid grid-cols-2 gap-4 text-sm">
                    <div className="export-progress-item">
                      <span className="font-medium">Format:</span>
                      <span className="ml-2">{data.format.toUpperCase()}</span>
                    </div>
                    {selectedSections.length > 0 && (
                      <div className="export-progress-item">
                        <span className="font-medium">Sections:</span>
                        <span className="ml-2">{selectedSections.length} selected</span>
                      </div>
                    )}
                    <div className="export-progress-item">
                      <span className="font-medium">Date Range:</span>
                      <span className="ml-2">{availableDateRanges.find(r => r.key === data.date_range)?.label || data.date_range}</span>
                    </div>
                    <div className="export-progress-item">
                      <span className="font-medium">Connection:</span>
                      <span className="ml-2 flex items-center">
                        {navigator.onLine ? (
                          <>
                            <Wifi size={14} className="text-green-500 mr-1" />
                            Online
                          </>
                        ) : (
                          <>
                            <WifiOff size={14} className="text-red-500 mr-1" />
                            Offline
                          </>
                        )}
                      </span>
                    </div>
                  </div>
                  <div className="export-progress-note mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <p className="text-sm text-blue-800">
                      Large exports may take a few moments to complete. Please don't close this window.
                    </p>
                  </div>
                </div>
              </div>
            )}

            {(exportStatus === 'success' || exportStatus === 'error') && (
              <SAPButton
                variant="secondary"
                onClick={handleClose}
              >
                Close
              </SAPButton>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}