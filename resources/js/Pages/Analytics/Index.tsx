import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';
import { PageProps } from '@/types';

interface AnalyticsProps extends PageProps {
  initialData: {
    fleet_utilization: any;
    cost_analysis: any;
    request_trends: any;
    real_time: any;
  };
  period: string;
}

export default function Analytics({ auth, initialData, period }: AnalyticsProps) {
  return (
    <DashboardLayout title="Analytics Dashboard">
      <Head title="Analytics Dashboard" />
      
      <div className="py-12">
        <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
          <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div className="p-6 text-gray-900">
              <div className="flex items-center justify-between mb-6">
                <div>
                  <h1 className="text-3xl font-bold text-gray-900">Analytics Dashboard</h1>
                  <p className="text-gray-600 mt-2">Fleet performance insights and trends</p>
                </div>
                <div className="flex items-center space-x-4">
                  <select className="border border-gray-300 rounded-md px-3 py-2 text-sm">
                    <option value="7d">Last 7 days</option>
                    <option value="30d" selected={period === '30d'}>Last 30 days</option>
                    <option value="90d">Last 90 days</option>
                    <option value="12m">Last 12 months</option>
                  </select>
                </div>
              </div>

              <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div className="bg-white border border-gray-200 rounded-lg p-6">
                  <h3 className="text-lg font-semibold text-gray-900 mb-4">Fleet Utilization</h3>
                  <div className="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
                    <p className="text-gray-500">Fleet utilization chart will be displayed here</p>
                  </div>
                </div>

                <div className="bg-white border border-gray-200 rounded-lg p-6">
                  <h3 className="text-lg font-semibold text-gray-900 mb-4">Cost Analysis</h3>
                  <div className="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
                    <p className="text-gray-500">Cost analysis chart will be displayed here</p>
                  </div>
                </div>
              </div>

              <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div className="bg-white border border-gray-200 rounded-lg p-6">
                  <h3 className="text-lg font-semibold text-gray-900 mb-4">Request Trends</h3>
                  <div className="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
                    <p className="text-gray-500">Request trends chart will be displayed here</p>
                  </div>
                </div>

                <div className="bg-white border border-gray-200 rounded-lg p-6">
                  <h3 className="text-lg font-semibold text-gray-900 mb-4">Real-time Metrics</h3>
                  <div className="space-y-4">
                    <div className="flex justify-between items-center">
                      <span className="text-sm text-gray-600">Active Vehicles</span>
                      <span className="font-semibold">{initialData?.real_time?.active_vehicles || '0'}</span>
                    </div>
                    <div className="flex justify-between items-center">
                      <span className="text-sm text-gray-600">Available Drivers</span>
                      <span className="font-semibold">{initialData?.real_time?.available_drivers || '0'}</span>
                    </div>
                    <div className="flex justify-between items-center">
                      <span className="text-sm text-gray-600">Pending Requests</span>
                      <span className="font-semibold">{initialData?.real_time?.pending_requests || '0'}</span>
                    </div>
                    <div className="flex justify-between items-center">
                      <span className="text-sm text-gray-600">Fuel Efficiency</span>
                      <span className="font-semibold">{initialData?.real_time?.fuel_efficiency || '0'} L/100km</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}