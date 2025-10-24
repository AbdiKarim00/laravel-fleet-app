import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Show() {
  return (
    <DashboardLayout title="Vehicle Financial Details">
      <Head title="Vehicle Financial Details" />
      {/* Show content goes here */}
      <h1 className="text-2xl font-bold">Vehicle Financial Details</h1>
      <p>This is the page to view specific vehicle financial details.</p>
    </DashboardLayout>
  );
}