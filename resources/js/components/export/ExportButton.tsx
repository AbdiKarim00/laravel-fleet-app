import React, { useState } from 'react';
import { toast } from 'sonner';
import {
  SAPButton,
  SAPModal,
  SAPSelect,
  SAPCheckbox,
  SAPBadge,
} from '@/components/sap';
import ExportProgressModal from './ExportProgressModal';
import {
  Download,
  FileSpreadsheet,
  FileText,
  File,
  Settings,
  Clock,
} from 'lucide-react';

interface ExportTemplate {
  id: number;
  name: string;
  description?: string;
  type: string;
  format: string;
  is_default: boolean;
  columns: Record<string, string>;
}

interface ExportButtonProps {
  searchCriteria?: any;
  disabled?: boolean;
  variant?: 'primary' | 'secondary' | 'ghost';
  size?: 'sm' | 'md' | 'lg';
  className?: string;
  onExportStart?: () => void;
  onExportComplete?: (result: any) => void;
}

const FORMAT_OPTIONS = [
  {
    value: 'excel',
    label: 'Excel (.xlsx)',
    icon: FileSpreadsheet,
    description: 'Spreadsheet format with formatting and formulas',
  },
  {
    value: 'csv',
    label: 'CSV (.csv)',
    icon: FileText,
    description: 'Comma-separated values for data import',
  },
  {
    value: 'pdf',
    label: 'PDF (.pdf)',
    icon: File,
    description: 'Formatted document for printing and sharing',
  },
];

export default function ExportButton({
  searchCriteria = {},
  disabled = false,
  variant = 'secondary',
  size = 'md',
  className = '',
  onExportStart,
  onExportComplete,
}: ExportButtonProps) {
  const [showModal, setShowModal] = useState(false);
  const [showProgress, setShowProgress] = useState(false);
  const [selectedFormat, setSelectedFormat] = useState('excel');
  const [selectedTemplate, setSelectedTemplate] = useState<number | null>(null);
  const [useCustomColumns, setUseCustomColumns] = useState(false);
  const [templates, setTemplates] = useState<ExportTemplate[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const [currentExportId, setCurrentExportId] = useState<number | null>(null);

  const loadTemplates = async (format: string) => {
    try {
      const response = await fetch(`/api/exports/templates?type=service_providers&format=${format}`);
      const data = await response.json();
      
      if (data.success) {
        setTemplates(data.data);
        // Auto-select default template
        const defaultTemplate = data.data.find((t: ExportTemplate) => t.is_default);
        if (defaultTemplate) {
          setSelectedTemplate(defaultTemplate.id);
        }
      }
    } catch (error) {
      console.error('Failed to load templates:', error);
    }
  };

  const handleFormatChange = (format: string) => {
    setSelectedFormat(format);
    setSelectedTemplate(null);
    loadTemplates(format);
  };

  const handleExport = async () => {
    if (isLoading) return;

    setIsLoading(true);
    onExportStart?.();

    try {
      const response = await fetch('/api/exports', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        body: JSON.stringify({
          type: 'service_providers',
          format: selectedFormat,
          criteria: searchCriteria,
          template_id: selectedTemplate,
        }),
      });

      const data = await response.json();

      if (data.success) {
        const result = data.data;
        
        if (result.status === 'completed') {
          // Small export completed immediately
          toast.success('Export completed successfully');
          onExportComplete?.(result);
          
          // Auto-download
          if (result.download_url) {
            window.open(result.download_url, '_blank');
          }
        } else if (result.status === 'queued') {
          // Large export queued for background processing
          toast.success('Export started - processing in background');
          setCurrentExportId(result.export_id);
          setShowProgress(true);
        }
        
        setShowModal(false);
      } else {
        toast.error(data.message || 'Export failed');
      }
    } catch (error) {
      toast.error('Export failed');
    } finally {
      setIsLoading(false);
    }
  };

  const getFormatIcon = (format: string) => {
    const option = FORMAT_OPTIONS.find(opt => opt.value === format);
    return option ? option.icon : File;
  };

  const getRecordCount = () => {
    // Estimate record count based on search criteria
    // This could be enhanced with an actual count API call
    const hasFilters = Object.keys(searchCriteria).length > 0;
    return hasFilters ? 'Filtered results' : 'All records';
  };

  return (
    <>
      <SAPButton
        variant={variant}
        size={size}
        onClick={() => {
          setShowModal(true);
          loadTemplates(selectedFormat);
        }}
        disabled={disabled}
        className={className}
        icon={<Download size={16} />}
      >
        Export
      </SAPButton>

      {/* Export Configuration Modal */}
      <SAPModal
        isOpen={showModal}
        onClose={() => setShowModal(false)}
        title="Export Service Providers"
        size="md"
      >
        <div style={{ padding: 'var(--sap-space-lg)' }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Export Summary */}
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--sap-background-level-1)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--sap-border-color)',
            }}>
              <h4 style={{ margin: '0 0 var(--sap-space-sm) 0', fontSize: 'var(--sap-font-body)' }}>
                Export Summary
              </h4>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <SAPBadge variant="neutral">
                  {getRecordCount()}
                </SAPBadge>
                {Object.keys(searchCriteria).length > 0 && (
                  <SAPBadge variant="primary">
                    {Object.keys(searchCriteria).length} filters applied
                  </SAPBadge>
                )}
              </div>
            </div>

            {/* Format Selection */}
            <div>
              <label style={{
                display: 'block',
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-medium)',
                color: 'var(--auth-gray-700)',
              }}>
                Export Format
              </label>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                {FORMAT_OPTIONS.map((option) => {
                  const Icon = option.icon;
                  return (
                    <div
                      key={option.value}
                      onClick={() => handleFormatChange(option.value)}
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: 'var(--sap-space-md)',
                        padding: 'var(--sap-space-md)',
                        border: `2px solid ${selectedFormat === option.value ? 'var(--sap-border-color-primary)' : 'var(--sap-border-color)'}`,
                        borderRadius: 'var(--sap-border-radius)',
                        cursor: 'pointer',
                        backgroundColor: selectedFormat === option.value ? 'var(--sap-background-primary-subtle)' : 'var(--sap-background-level-0)',
                        transition: 'all 0.2s ease',
                      }}
                      onMouseEnter={(e) => {
                        if (selectedFormat !== option.value) {
                          e.currentTarget.style.borderColor = 'var(--sap-border-color-hover)';
                          e.currentTarget.style.backgroundColor = 'var(--sap-background-level-1)';
                        }
                      }}
                      onMouseLeave={(e) => {
                        if (selectedFormat !== option.value) {
                          e.currentTarget.style.borderColor = 'var(--sap-border-color)';
                          e.currentTarget.style.backgroundColor = 'var(--sap-background-level-0)';
                        }
                      }}
                    >
                      <Icon size={24} style={{ 
                        color: selectedFormat === option.value ? 'var(--sap-text-primary)' : 'var(--auth-gray-600)' 
                      }} />
                      <div style={{ flex: 1 }}>
                        <div style={{
                          fontWeight: 'var(--auth-font-semibold)',
                          color: selectedFormat === option.value ? 'var(--sap-text-primary)' : 'var(--auth-gray-700)',
                          marginBottom: '2px',
                        }}>
                          {option.label}
                        </div>
                        <div style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-600)',
                        }}>
                          {option.description}
                        </div>
                      </div>
                      <div style={{
                        width: '20px',
                        height: '20px',
                        borderRadius: '50%',
                        border: `2px solid ${selectedFormat === option.value ? 'var(--sap-border-color-primary)' : 'var(--sap-border-color)'}`,
                        backgroundColor: selectedFormat === option.value ? 'var(--sap-background-primary)' : 'transparent',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                      }}>
                        {selectedFormat === option.value && (
                          <div style={{
                            width: '8px',
                            height: '8px',
                            borderRadius: '50%',
                            backgroundColor: 'white',
                          }} />
                        )}
                      </div>
                    </div>
                  );
                })}
              </div>
            </div>

            {/* Template Selection */}
            {templates.length > 0 && (
              <div>
                <SAPSelect
                  label="Export Template (Optional)"
                  value={selectedTemplate?.toString() || ''}
                  onChange={(value) => setSelectedTemplate(value ? parseInt(value) : null)}
                  options={[
                    { value: '', label: 'Use default columns' },
                    ...templates.map(template => ({
                      value: template.id.toString(),
                      label: `${template.name}${template.is_default ? ' (Default)' : ''}`,
                    }))
                  ]}
                />
                
                {selectedTemplate && (
                  <div style={{
                    marginTop: 'var(--sap-space-sm)',
                    padding: 'var(--sap-space-sm)',
                    backgroundColor: 'var(--sap-background-level-1)',
                    borderRadius: 'var(--sap-border-radius-sm)',
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-600)',
                  }}>
                    {templates.find(t => t.id === selectedTemplate)?.description || 'Custom column configuration'}
                  </div>
                )}
              </div>
            )}

            {/* Advanced Options */}
            <div>
              <h4 style={{ 
                margin: '0 0 var(--sap-space-sm) 0', 
                fontSize: 'var(--sap-font-body)',
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
              }}>
                <Settings size={16} />
                Advanced Options
              </h4>
              
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <SAPCheckbox
                  label="Include custom column configuration"
                  checked={useCustomColumns}
                  onChange={setUseCustomColumns}
                />
              </div>
            </div>
          </div>

          {/* Action Buttons */}
          <div style={{
            display: 'flex',
            justifyContent: 'flex-end',
            gap: 'var(--sap-space-sm)',
            marginTop: 'var(--sap-space-xl)',
            paddingTop: 'var(--sap-space-lg)',
            borderTop: '1px solid var(--sap-border-color)',
          }}>
            <SAPButton variant="ghost" onClick={() => setShowModal(false)}>
              Cancel
            </SAPButton>
            <SAPButton
              variant="primary"
              onClick={handleExport}
              disabled={isLoading}
              icon={isLoading ? <Clock size={16} /> : <Download size={16} />}
            >
              {isLoading ? 'Starting Export...' : 'Start Export'}
            </SAPButton>
          </div>
        </div>
      </SAPModal>

      {/* Export Progress Modal */}
      {showProgress && currentExportId && (
        <ExportProgressModal
          isOpen={showProgress}
          onClose={() => setShowProgress(false)}
          exportId={currentExportId}
          onComplete={(result) => {
            setShowProgress(false);
            onExportComplete?.(result);
          }}
        />
      )}
    </>
  );
}