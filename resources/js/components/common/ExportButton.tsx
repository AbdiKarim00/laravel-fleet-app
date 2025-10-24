import React, { useState } from 'react';
import { Download } from 'lucide-react';
import { SAPButton } from '@/components/sap/SAPButton';
import ExportModal from '@/components/reports/ExportModal';
import { ExportService } from '@/services/ExportService';

interface ExportButtonProps {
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
  variant?: 'primary' | 'secondary' | 'ghost';
  size?: 'sm' | 'md' | 'lg';
  className?: string;
  children?: React.ReactNode;
}

export default function ExportButton({
  reportType,
  exportEndpoint,
  availableSections,
  availableDateRanges = ExportService.getDefaultDateRanges(),
  availableFilters,
  variant = 'secondary',
  size = 'md',
  className = '',
  children,
}: ExportButtonProps) {
  const [showExportModal, setShowExportModal] = useState(false);

  return (
    <>
      <SAPButton
        variant={variant}
        size={size}
        onClick={() => setShowExportModal(true)}
        icon={<Download size={16} />}
        className={className}
      >
        {children || 'Export'}
      </SAPButton>

      <ExportModal
        isOpen={showExportModal}
        onClose={() => setShowExportModal(false)}
        reportType={reportType}
        exportEndpoint={exportEndpoint}
        availableSections={availableSections}
        availableDateRanges={availableDateRanges}
        availableFilters={availableFilters}
      />
    </>
  );
}