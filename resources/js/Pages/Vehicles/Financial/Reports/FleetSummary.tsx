import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function FleetSummary() {
  return (
    <DashboardLayout title="Fleet Summary Report">
      <Head title="Fleet Summary Report" />
      {/* Fleet Summary content goes here */}
      <h1 className="text-2xl font-bold">Fleet Summary Report</h1>
      <p>This is the fleet summary report page.</p>
    </DashboardLayout>
  );
}