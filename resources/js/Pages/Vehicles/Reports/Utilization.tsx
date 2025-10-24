import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Utilization() {
  return (
    <DashboardLayout title="Vehicle Utilization Report">
      <Head title="Vehicle Utilization Report" />
      {/* Utilization content goes here */}
      <h1 className="text-2xl font-bold">Vehicle Utilization Report</h1>
      <p>This is the vehicle utilization report page.</p>
    </DashboardLayout>
  );
}