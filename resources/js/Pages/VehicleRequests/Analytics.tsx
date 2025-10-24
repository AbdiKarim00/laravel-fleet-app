import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Analytics() {
  return (
    <DashboardLayout title="Vehicle Request Analytics">
      <Head title="Vehicle Request Analytics" />
      {/* Analytics content goes here */}
      <h1 className="text-2xl font-bold">Vehicle Request Analytics</h1>
      <p>This is the analytics page for vehicle requests.</p>
    </DashboardLayout>
  );
}