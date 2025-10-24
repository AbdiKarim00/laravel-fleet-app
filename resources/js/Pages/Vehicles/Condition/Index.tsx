import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Index() {
  return (
    <DashboardLayout title="Vehicle Conditions">
      <Head title="Vehicle Conditions" />
      {/* Index content goes here */}
      <h1 className="text-2xl font-bold">Vehicle Conditions</h1>
      <p>This is the index page for vehicle conditions.</p>
    </DashboardLayout>
  );
}