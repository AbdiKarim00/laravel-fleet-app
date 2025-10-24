import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, DataTableColumn } from '@/components/ui/DataTable';
import { FilterSearchBar } from '@/components/ui/FilterSearchBar';
import { format, parseISO } from 'date-fns';
import { Badge } from '@/components/ui/badge';
import { Wrench, CarFront, Users } from 'lucide-react';
import { PageProps } from '@/types';
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';

interface MaintenanceSchedule {
  id: number;
  vehicle_id: number;
  maintenance_type: string;
  scheduled_date: string;
  estimated_cost: number;
  priority: 'low' | 'medium' | 'high' | 'critical';
  status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled';
  make_model: string;
  registration_number: string;
  current_location: string;
  assigned_mechanic: string;
  notes: string;
}

interface VehicleListItem {
  id: number;
  make_model: string;
  registration_number: string;
}

interface Props extends PageProps {
  maintenanceSchedules: {
    data: MaintenanceSchedule[];
    links: any;
    meta: any;
  };
  filters: Record<string, string>;
  sort: string;
  direction: 'asc' | 'desc';
  vehiclesList: VehicleListItem[];
}

export default function MaintenanceSchedulePage({
  maintenanceSchedules,
  filters,
  sort,
  direction,
  vehiclesList,
}: Props) {
  const handleFilterChange = (newFilters: Record<string, string | number | boolean>) => {
    router.get(route('maintenance.schedule'), newFilters as Record<string, string>, {
      preserveState: true,
      replace: true,
    });
  };

  const handleSort = (column: string) => {
    const newDirection = column === sort && direction === 'asc' ? 'desc' : 'asc';
    router.get(
      route('maintenance.schedule'),
      { ...filters, sort: column, direction: newDirection },
      {
        preserveState: true,
        replace: true,
      }
    );
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'scheduled':
        return 'default';
      case 'in_progress':
        return 'secondary';
      case 'completed':
        return 'success'; // Assuming success variant exists
      case 'cancelled':
        return 'destructive';
      default:
        return 'outline';
    }
  };

  const getPriorityBadgeClass = (priority: string) => {
    switch (priority) {
      case 'critical':
        return 'bg-red-100 text-red-800';
      case 'high':
        return 'bg-orange-100 text-orange-800';
      case 'medium':
        return 'bg-yellow-100 text-yellow-800';
      case 'low':
        return 'bg-blue-100 text-blue-800';
      default:
        return 'bg-gray-100 text-gray-800';
    }
  };

  const columns: DataTableColumn<MaintenanceSchedule>[] = [
    {
      key: 'vehicle',
      label: 'Vehicle',
      sortable: true,
      render: item => (
        <div className='flex flex-col'>
          <span>{item.make_model}</span>
          <span className='text-muted-foreground text-sm'>({item.registration_number})</span>
        </div>
      ),
    },
    {
      key: 'maintenance_type',
      label: 'Type',
      sortable: true,
    },
    {
      key: 'scheduled_date',
      label: 'Scheduled Date',
      sortable: true,
      render: item => format(parseISO(item.scheduled_date), 'MMM dd, yyyy HH:mm'),
    },
    {
      key: 'estimated_cost',
      label: 'Est. Cost',
      sortable: true,
      render: item => `KES ${item.estimated_cost.toLocaleString()}`,
    },
    {
      key: 'priority',
      label: 'Priority',
      sortable: true,
      render: item => (
        <Badge className={getPriorityBadgeClass(item.priority)}>
          {item.priority.toUpperCase()}
        </Badge>
      ),
    },
    {
      key: 'status',
      label: 'Status',
      sortable: true,
      render: item => (
        <Badge variant={getStatusBadgeVariant(item.status)}>{item.status.toUpperCase()}</Badge>
      ),
    },
    {
      key: 'assigned_mechanic',
      label: 'Mechanic',
      sortable: true,
    },
    {
      key: 'actions',
      label: 'Actions',
      render: item => (
        <div className='flex gap-2'>
          {/* Add action buttons like View Details, Update, Complete */}
          <Button variant='outline' size='sm' asChild>
            <Link href={route('maintenance.update', item.id)}>View/Edit</Link>
          </Button>
        </div>
      ),
    },
  ];

  const filterOptions = [
    {
      key: 'search',
      label: 'Search',
      type: 'text',
      placeholder: 'Search by vehicle, type or mechanic',
    },
    {
      key: 'status',
      label: 'Status',
      type: 'select',
      options: [
        { value: '', label: 'All' },
        { value: 'scheduled', label: 'Scheduled' },
        { value: 'in_progress', label: 'In Progress' },
        { value: 'completed', label: 'Completed' },
        { value: 'cancelled', label: 'Cancelled' },
      ],
    },
    {
      key: 'priority',
      label: 'Priority',
      type: 'select',
      options: [
        { value: '', label: 'All' },
        { value: 'low', label: 'Low' },
        { value: 'medium', label: 'Medium' },
        { value: 'high', label: 'High' },
        { value: 'critical', label: 'Critical' },
      ],
    },
    {
      key: 'vehicle_id',
      label: 'Vehicle',
      type: 'select',
      options: [
        { value: '', label: 'All Vehicles' },
        ...vehiclesList.map(vehicle => ({
          value: vehicle.id.toString(),
          label: `${vehicle.make_model} (${vehicle.registration_number})`,
        })),
      ],
    },
    {
      key: 'date_from',
      label: 'From Date',
      type: 'date',
    },
    {
      key: 'date_to',
      label: 'To Date',
      type: 'date',
    },
  ];

  return (
    <DashboardLayout>
      <Head title='Maintenance Schedule' />
      <div className='space-y-6'>
        <PageHeader
          title='Maintenance Schedule'
          description='View and manage scheduled vehicle maintenance tasks.'
        />

        <Card>
          <CardHeader>
            <CardTitle className='flex items-center gap-2'>
              <Wrench className='h-5 w-5' />
              Upcoming Maintenance
            </CardTitle>
            <CardDescription>
              List of all scheduled, in-progress, and completed maintenance tasks.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <FilterSearchBar
              options={filterOptions}
              filters={filters}
              onFilterChange={handleFilterChange}
              onSearch={handleFilterChange}
              className='mb-4'
            />
            <DataTable
              data={maintenanceSchedules}
              columns={columns}
              filters={filters}
              onSort={handleSort}
              onPageChange={url => router.get(url, filters, { preserveState: true, replace: true })}
              currentPage={
                maintenanceSchedules.meta &&
                typeof maintenanceSchedules.meta.current_page === 'number'
                  ? maintenanceSchedules.meta.current_page
                  : 1
              }
              sortColumn={sort}
              sortDirection={direction}
            />
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}
