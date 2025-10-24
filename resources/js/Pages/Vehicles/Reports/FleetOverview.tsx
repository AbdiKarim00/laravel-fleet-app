import { Head } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Construction } from 'lucide-react';
import { PageProps } from '@/types';

interface Props extends PageProps {
  report?: any; // Optional report data
}

export default function FleetOverview({ report }: Props) {
  // Handle undefined report data
  const fleetData = report || {
    fleet_size: { total: 0, active: 0, disposed: 0 },
    condition_breakdown: {},
    age_distribution: {},
    financial_summary: {
      total_value: 'N/A',
      current_value: 'N/A',
      total_depreciation: 'N/A',
      depreciation_rate: 0,
    },
  };
  return (
    <DashboardLayout title='Fleet Overview Report'>
      <Head title='Fleet Overview Report' />

      <div className='space-y-6'>
        <PageHeader
          title='Fleet Overview Report'
          description='Comprehensive overview of your vehicle fleet.'
        />

        <Card>
          <CardHeader>
            <CardTitle>Fleet Size Summary</CardTitle>
          </CardHeader>
          <CardContent>
            <p>Total Vehicles: {fleetData.fleet_size?.total || 0}</p>
            <p>Active Vehicles: {fleetData.fleet_size?.active || 0}</p>
            <p>Disposed Vehicles: {fleetData.fleet_size?.disposed || 0}</p>
          </CardContent>
        </Card>

        {/* Add more sections for Condition Breakdown, Age Distribution, Financial Summary */}

        <Card>
          <CardHeader>
            <CardTitle>Condition Breakdown</CardTitle>
          </CardHeader>
          <CardContent>
            {fleetData.condition_breakdown &&
            Object.keys(fleetData.condition_breakdown).length > 0 ? (
              Object.entries(fleetData.condition_breakdown).map(
                ([condition, data]: [string, any]) => (
                  <p key={condition}>
                    {data.label}: {data.count} ({data.percentage}%)
                  </p>
                )
              )
            ) : (
              <p>No condition data available</p>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Age Distribution</CardTitle>
          </CardHeader>
          <CardContent>
            {fleetData.age_distribution && Object.keys(fleetData.age_distribution).length > 0 ? (
              Object.entries(fleetData.age_distribution).map(([ageGroup, count]) => (
                <p key={ageGroup}>
                  {String(ageGroup)}: {String(count)}
                </p>
              ))
            ) : (
              <p>No age distribution data available</p>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Financial Summary</CardTitle>
          </CardHeader>
          <CardContent>
            <p>Total Value: {fleetData.financial_summary?.total_value || 'N/A'}</p>
            <p>Current Value: {fleetData.financial_summary?.current_value || 'N/A'}</p>
            <p>Total Depreciation: {fleetData.financial_summary?.total_depreciation || 'N/A'}</p>
            <p>Depreciation Rate: {fleetData.financial_summary?.depreciation_rate || 0}%</p>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}
