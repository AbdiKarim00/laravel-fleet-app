import React, { useState, useEffect } from 'react';
import { SAPModal } from './SAPModal';
import { SAPButton } from './SAPButton';
import SAPInput from './SAPInput';
import SAPSelect from './SAPSelect';
import { SAPAlert } from './SAPAlert';
import { ReportsApiService, ReportTemplate } from '@/services/reportsApiService';
import { Loader2 } from 'lucide-react';

interface ReportGenerationModalProps {
  isOpen: boolean;
  onClose: () => void;
  onReportGenerated: (reportPath: string) => void;
}

export function ReportGenerationModal({
  isOpen,
  onClose,
  onReportGenerated,
}: ReportGenerationModalProps) {
  const [reportTemplates, setReportTemplates] = useState<ReportTemplate[]>([]);
  const [selectedReportType, setSelectedReportType] = useState<string>('');
  const [selectedFormat, setSelectedFormat] = useState<'pdf' | 'excel' | 'csv'>('pdf');
  const [selectedPeriod, setSelectedPeriod] = useState<string>('30d');
  const [filters, setFilters] = useState<{ [key: string]: any }>({});
  const [loading, setLoading] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);
  const [successMessage, setSuccessMessage] = useState<string | null>(null);

  useEffect(() => {
    if (isOpen) {
      fetchReportTemplates();
    }
  }, [isOpen]);

  const fetchReportTemplates = async () => {
    setLoading(true);
    setError(null);
    try {
      const templates = await ReportsApiService.getInstance().getReportTemplates();
      setReportTemplates(templates);
      if (templates.length > 0 && !selectedReportType) {
        setSelectedReportType(templates[0].id); // Select first template by default
      }
    } catch (err: any) {
      setError(err.message || 'Failed to fetch report templates.');
    } finally {
      setLoading(false);
    }
  };

  const handleGenerateReport = async () => {
    setLoading(true);
    setError(null);
    setSuccessMessage(null);
    try {
      const response = await ReportsApiService.getInstance().generateReport({
        type: selectedReportType,
        format: selectedFormat,
        period: selectedPeriod,
        filters: filters,
      });
      setSuccessMessage('Report generated successfully!');
      onReportGenerated(response.file_path);
      onClose();
    } catch (err: any) {
      setError(err.message || 'Failed to generate report.');
    } finally {
      setLoading(false);
    }
  };

  const currentTemplate = reportTemplates.find(t => t.id === selectedReportType);

  const periodOptions = [
    { value: '7d', label: 'Last 7 Days' },
    { value: '30d', label: 'Last 30 Days' },
    { value: '3m', label: 'Last 3 Months' },
    { value: '6m', label: 'Last 6 Months' },
    { value: '12m', label: 'Last 12 Months' },
    { value: '1y', label: 'Last 1 Year' },
  ];

  const formatOptions = [
    { value: 'pdf', label: 'PDF' },
    { value: 'excel', label: 'Excel' },
    { value: 'csv', label: 'CSV' },
  ];

  const handleFilterChange = (key: string, value: any) => {
    setFilters(prev => ({ ...prev, [key]: value }));
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Generate Report"
      subtitle="Select report type, format, and filters"
      actions={(
        <div className="flex justify-end gap-3 mt-4">
          <SAPButton variant="secondary" onClick={onClose} disabled={loading}>
            Cancel
          </SAPButton>
          <SAPButton onClick={handleGenerateReport} loading={loading} disabled={!selectedReportType || !selectedFormat}>
            {loading ? <Loader2 className="mr-2 h-4 w-4 animate-spin" /> : null}
            Generate
          </SAPButton>
        </div>
      )}
    >
      {loading && !error && !successMessage && (
        <div className="absolute inset-0 flex items-center justify-center bg-white bg-opacity-75 dark:bg-gray-900 dark:bg-opacity-75 z-10">
          <Loader2 className="h-8 w-8 animate-spin text-primary" />
        </div>
      )}
      {error && <SAPAlert variant="error" title="Error" className="mb-4">{error}</SAPAlert>}
      {successMessage && <SAPAlert variant="success" title="Success" className="mb-4">{successMessage}</SAPAlert>}

      <div className="space-y-4">
        <SAPSelect
          label="Report Type"
          value={selectedReportType}
          onChange={(value) => {
            setSelectedReportType(value);
            setFilters({}); // Reset filters when report type changes
          }}
          options={reportTemplates.map(template => ({ value: template.id, label: template.name }))}
          placeholder="Select a report type"
          disabled={loading}
        />

        {currentTemplate && (
          <p className="text-sm text-gray-500 italic">{currentTemplate.description}</p>
        )}

        <SAPSelect
          label="Format"
          value={selectedFormat}
          onChange={(value) => setSelectedFormat(value as 'pdf' | 'excel' | 'csv')}
          options={formatOptions}
          disabled={loading}
        />

        <SAPSelect
          label="Period"
          value={selectedPeriod}
          onChange={(value) => setSelectedPeriod(value)}
          options={periodOptions}
          disabled={loading}
        />

        {currentTemplate?.parameters.length > 0 && (
          <div className="border-t pt-4 mt-4">
            <h4 className="font-semibold mb-2">Report Filters</h4>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {currentTemplate.parameters.map(param => (
                // Render input fields based on parameter type (simplified for now)
                <SAPInput
                  key={param}
                  label={param.replace(/_/g, ' ').toUpperCase()}
                  value={filters[param] || ''}
                  onChange={(e) => handleFilterChange(param, e.target.value)}
                  disabled={loading}
                />
              ))}
            </div>
          </div>
        )}
      </div>
    </SAPModal>
  );
}

export default ReportGenerationModal;