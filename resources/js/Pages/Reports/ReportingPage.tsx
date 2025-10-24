import React, { useState, useEffect, Suspense } from 'react';
import SAPDashboardLayout from '@/layouts/SAPDashboardLayout';
import { Head } from '@inertiajs/react';
import { SAPCard } from '@/components/sap/SAPCard';
import { SAPButton } from '@/components/sap/SAPButton';
import { SAPTable } from '@/components/sap/SAPTable';
import { SAPLoading } from '@/components/sap';
import { reportsApiService } from '@/services/reportsApiService';
import { Report } from '@/types';
import { FileText, PlusCircle, Download } from 'lucide-react';

// Lazy load the ReportGenerationModal
const ReportGenerationModal = React.lazy(() => import('@/components/sap/lazy').then(module => ({ default: module.LazyReportGenerationModal })));

export default function ReportingPage() {
  const [isModalOpen, setIsModalOpen] = useState<boolean>(false);
  const [generatedReports, setGeneratedReports] = useState<Report[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  const fetchGeneratedReports = async () => {
    setLoading(true);
    setError(null);
    try {
      const response = await reportsApiService.getGeneratedReports();
      setGeneratedReports(response.data);
    } catch (err: any) {
      setError(err.message || 'Failed to fetch generated reports.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchGeneratedReports();
  }, []);

  const handleReportGenerated = (reportPath: string) => {
    console.log('Report generated at:', reportPath);
    fetchGeneratedReports(); // Refresh the list of reports
  };

  const handleDownloadReport = (report: Report) => {
    if (report.file_path) {
      window.open(report.file_path, '_blank');
    } else {
      alert('Report file not available.');
    }
  };

  const columns = [
    { key: 'title', label: 'Report Title' },
    { key: 'type', label: 'Type', render: (value: string) => value.replace(/_/g, ' ').toUpperCase() },
    { key: 'generated_at', label: 'Generated At', render: (value: string) => new Date(value).toLocaleString() },
    { key: 'status', label: 'Status', render: (value: string) => (
      <span className={`px-2 py-1 rounded-full text-xs font-medium
        ${value === 'completed' ? 'bg-green-100 text-green-800' :
          value === 'failed' ? 'bg-red-100 text-red-800' :
          'bg-yellow-100 text-yellow-800'}
      `}>
        {value.toUpperCase()}
      </span>
    ) },
    { key: 'actions', label: 'Actions', render: (value: any, row: Report) => (
      <SAPButton size="sm" variant="secondary" onClick={() => handleDownloadReport(row)} disabled={!row.file_path}>
        <Download className="h-4 w-4 mr-2" /> Download
      </SAPButton>
    ) },
  ];

  if (loading) {
    return (
      <SAPDashboardLayout
        title="Reporting & Analytics"
        subtitle="Generate and manage various fleet reports"
        breadcrumbs={[{ label: 'Reporting & Analytics'}]}
      >
        <Head title="Reporting & Analytics" />
        <div className="p-6 text-center">Loading reports...</div>
      </SAPDashboardLayout>
    );
  }

  if (error) {
    return (
      <SAPDashboardLayout
        title="Reporting & Analytics"
        subtitle="Generate and manage various fleet reports"
        breadcrumbs={[{ label: 'Reporting & Analytics'}]}
      >
        <Head title="Reporting & Analytics" />
        <div className="p-6 text-red-500 text-center">Error: {error}</div>
      </SAPDashboardLayout>
    );
  }

  return (
    <SAPDashboardLayout
      title="Reporting & Analytics"
      subtitle="Generate and manage various fleet reports"
      breadcrumbs={[{ label: 'Reporting & Analytics'}]}
    >
      <Head title="Reporting & Analytics" />
      <div className="p-6">
        <SAPCard
          title="Generated Reports History"
          subtitle="View and download past reports"
          icon={<FileText className="h-5 w-5" />}
          actions={
            <SAPButton onClick={() => setIsModalOpen(true)} icon={<PlusCircle className="h-4 w-4 mr-2" />}>
              Generate New Report
            </SAPButton>
          }
        >
          <SAPTable
            columns={columns}
            data={generatedReports}
            loading={loading}
            emptyMessage="No reports generated yet."
          />
        </SAPCard>
      </div>

      <Suspense fallback={<SAPLoading />}>
        <ReportGenerationModal
          isOpen={isModalOpen}
          onClose={() => setIsModalOpen(false)}
          onReportGenerated={handleReportGenerated}
        />
      </Suspense>
    </SAPDashboardLayout>
  );
}