import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Edit() {
  return (
    <DashboardLayout title="Edit Vehicle Request">
      <Head title="Edit Vehicle Request" />
      {/* Edit form content goes here */}
      <h1 className="text-2xl font-bold">Edit Vehicle Request</h1>
      <p>This is the page to edit vehicle requests.</p>
    </DashboardLayout>
  );
}