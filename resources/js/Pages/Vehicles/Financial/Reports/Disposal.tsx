import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Disposal() {
  return (
    <DashboardLayout title="Disposal Report">
      <Head title="Disposal Report" />
      {/* Disposal content goes here */}
      <h1 className="text-2xl font-bold">Disposal Report</h1>
      <p>This is the disposal report page.</p>
    </DashboardLayout>
  );
}