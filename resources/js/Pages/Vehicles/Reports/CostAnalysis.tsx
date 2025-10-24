import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function CostAnalysis() {
  return (
    <DashboardLayout title="Vehicle Cost Analysis Report">
      <Head title="Vehicle Cost Analysis Report" />
      {/* Cost Analysis content goes here */}
      <h1 className="text-2xl font-bold">Vehicle Cost Analysis Report</h1>
      <p>This is the vehicle cost analysis report page.</p>
    </DashboardLayout>
  );
}