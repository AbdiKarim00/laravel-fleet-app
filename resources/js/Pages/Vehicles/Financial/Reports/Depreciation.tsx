import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Depreciation() {
  return (
    <DashboardLayout title="Depreciation Report">
      <Head title="Depreciation Report" />
      {/* Depreciation content goes here */}
      <h1 className="text-2xl font-bold">Depreciation Report</h1>
      <p>This is the depreciation report page.</p>
    </DashboardLayout>
  );
}