import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Report() {
  return (
    <DashboardLayout title="Vehicle Condition Report">
      <Head title="Vehicle Condition Report" />
      {/* Report content goes here */}
      <h1 className="text-2xl font-bold">Vehicle Condition Report</h1>
      <p>This is the report page for vehicle conditions.</p>
    </DashboardLayout>
  );
}