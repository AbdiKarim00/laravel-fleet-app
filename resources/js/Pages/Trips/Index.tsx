import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
  SAPPagination,
  SAPAlert
} from '@/components/sap';
import {
  Plus,
  Download,
  AlertTriangle,
  CheckCircle,
  Clock,
  RefreshCw,
  Loader2,
  Eye,
  Play,
  Square,
  MapPin,
  Calendar,
  Users,
  Car
} from 'lucide-react';
import { useState } from 'react';
import { format, parseISO } from 'date-fns';

interface Trip {
  id: number;
  trip_number: string;
  status: string;
  departure_location: string;
  destinations: string[];
  scheduled_departure: string;
  scheduled_return: string;
  actual_departure?: string;
  actual_return?: string;
  passenger_count: number;
  estimated_distance_km?: number;
  assignment: {
    id: number;
    purpose: string;
    vehicle: {
      id: number;
      make_model: string;
      registration_number: string;
    };
    driver: {
      id: number;
      name: string;
      phone: string;
    };
    request?: {
      requestedBy?: {
        id: number;
        name: string;
      };
    };
  };
  dispatched_by?: {
    id: number;
    name: string;
  };
  dispatched_at?: string;
}

interface TripIndexProps extends PageProps {
  trips: {
    data: Trip[];
    links?: any[];
    meta?: any;
  };
  statistics: {
    total_trips: number;
    active_trips: number;
    completed_today: number;
    overdue_trips: number;
  };
  filters: {
    search?: string;
    status?: string;
    date_range?: string;
  };
  statuses: Record<string, string>;
}

export default function TripIndex({ 
  trips, 
  statistics, 
  filters, 
  statuses 
}: TripIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || 'all');
  const [selectedDateRange, setSelectedDateRange] = useState(filters.date_range || 'all');
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      },
    });
  };

  const handleFilter = () => {
    const params: any = {};
    if (searchTerm) params.search = searchTerm;
    if (selectedStatus !== 'all') params.status = selectedStatus;
    if (selectedDateRange !== 'all') params.date_range = selectedDateRange;

    router.get('/transport/trips', params, {
      preserveState: true,
      replace: true,
    });
  };

  const clearFilters = () => {
    setSearchTerm('');
    setSelectedStatus('all');
    setSelectedDateRange('all');

    router.get('/transport/trips', {}, {
      preserveState: true,
      replace: true,
    });
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'scheduled': return 'info';
      case 'dispatched': return 'warning';
      case 'in_transit': return 'primary';
      case 'completed': return 'success';
      case 'cancelled': return 'error';
      case 'delayed': return 'warning';
      case 'incident': return 'error';
      default: return 'neutral';
    }
  };

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'scheduled': return <Calendar size={14} />;
      case 'dispatched': return <Clock size={14} />;
      case 'in_transit': return <Play size={14} />;
      case 'completed': return <CheckCircle size={14} />;
      case 'cancelled': return <Square size={14} />;
      case 'delayed': return <AlertTriangle size={14} />;
      case 'incident': return <AlertTriangle size={14} />;
      default: return <Clock size={14} />;
    }
  };

  const tableColumns = [
    {
      key: 'trip_info',
      label: 'Trip Information',
      render: (trip: Trip) => (
        <div>
          <div className="font-semibold text-blue-600">
            {trip.trip_number}
          </div>
          <div className="text-sm text-gray-600 mt-1">
            {trip.assignment.purpose}
          </div>
          <div className="text-xs text-gray-500 mt-1">
            Requested by: {trip.assignment.request?.requestedBy?.name || 'Unknown'}
          </div>
        </div>
      ),
    },
    {
      key: 'route',
      label: 'Route',
      render: (trip: Trip) => (
        <div className="text-sm">
          <div className="flex items-center gap-1 mb-1">
            <MapPin size={12} className="text-green-600" />
            <span className="font-medium">From:</span> {trip.departure_location}
          </div>
          <div className="flex items-center gap-1">
            <MapPin size={12} className="text-red-600" />
            <span className="font-medium">To:</span> {trip.destinations[0]}
            {trip.destinations.length > 1 && (
              <span className="text-xs text-gray-500">
                +{trip.destinations.length - 1} more
              </span>
            )}
          </div>
          {trip.estimated_distance_km && (
            <div className="text-xs text-gray-500 mt-1">
              ~{trip.estimated_distance_km} km
            </div>
          )}
        </div>
      ),
    },
    {
      key: 'schedule',
      label: 'Schedule',
      render: (trip: Trip) => (
        <div className="text-sm">
          <div className="mb-1">
            <span className="font-medium">Departure:</span>
            <br />
            {format(parseISO(trip.scheduled_departure), 'MMM dd, HH:mm')}
          </div>
          <div>
            <span className="font-medium">Return:</span>
            <br />
            {format(parseISO(trip.scheduled_return), 'MMM dd, HH:mm')}
          </div>
          {trip.actual_departure && (
            <div className="text-xs text-green-600 mt-1">
              Started: {format(parseISO(trip.actual_departure), 'MMM dd, HH:mm')}
            </div>
          )}
        </div>
      ),
    },
    {
      key: 'resources',
      label: 'Resources',
      render: (trip: Trip) => (
        <div className="text-sm">
          <div className="flex items-center gap-1 mb-1">
            <Car size={12} />
            <span>{trip.assignment.vehicle.make_model}</span>
          </div>
          <div className="text-xs text-gray-500 mb-2">
            {trip.assignment.vehicle.registration_number}
          </div>
          <div className="flex items-center gap-1 mb-1">
            <Users size={12} />
            <span>{trip.assignment.driver.name}</span>
          </div>
          <div className="text-xs text-gray-500">
            {trip.assignment.driver.phone}
          </div>
          {trip.passenger_count > 0 && (
            <div className="text-xs text-blue-600 mt-1">
              {trip.passenger_count} passenger{trip.passenger_count > 1 ? 's' : ''}
            </div>
          )}
        </div>
      ),
    },
    {
      key: 'status',
      label: 'Status',
      render: (trip: Trip) => (
        <div>
          <SAPBadge variant={getStatusColor(trip.status)}>
            <div className="flex items-center gap-1">
              {getStatusIcon(trip.status)}
              {statuses[trip.status] || trip.status}
            </div>
          </SAPBadge>
          {trip.dispatched_by && (
            <div className="text-xs text-gray-500 mt-1">
              Dispatched by: {trip.dispatched_by.name}
            </div>
          )}
          {trip.dispatched_at && (
            <div className="text-xs text-gray-500">
              {format(parseISO(trip.dispatched_at), 'MMM dd, HH:mm')}
            </div>
          )}
        </div>
      ),
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (trip: Trip) => (
        <div className="flex gap-2">
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={() => router.visit(`/transport/trips/${trip.id}`)}
            icon={<Eye size={16} />}
            title="View Details"
          />
          {trip.status === 'scheduled' && (
            <SAPButton
              variant="primary"
              size="sm"
              onClick={() => router.post(`/transport/trips/${trip.id}/dispatch`)}
              title="Dispatch Trip"
            >
              Dispatch
            </SAPButton>
          )}
          {trip.status === 'dispatched' && (
            <SAPButton
              variant="success"
              size="sm"
              onClick={() => router.post(`/transport/trips/${trip.id}/start`)}
              title="Start Trip"
            >
              Start
            </SAPButton>
          )}
        </div>
      ),
    },
  ];

  return (
    <DashboardLayout
      title="Trip Management"
      subtitle="Schedule, dispatch, and monitor vehicle trips"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Trip Management' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
        </>
      }
    >
      <Head title="Trip Management - Transport" />

      <div className="space-y-6">
        {/* Statistics Cards */}
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <SAPMetricTile
            title="Total Trips"
            value={statistics.total_trips}
            icon={<MapPin />}
            trend={{ value: 0, isPositive: true }}
          />
          <SAPMetricTile
            title="Active Trips"
            value={statistics.active_trips}
            icon={<Play />}
            trend={{ value: 0, isPositive: true }}
          />
          <SAPMetricTile
            title="Completed Today"
            value={statistics.completed_today}
            icon={<CheckCircle />}
            trend={{ value: 0, isPositive: true }}
          />
          <SAPMetricTile
            title="Overdue Trips"
            value={statistics.overdue_trips}
            icon={<AlertTriangle />}
            trend={{ value: 0, isPositive: false }}
          />
        </div>

        {/* Filters */}
        <SAPFilterCard
          searchValue={searchTerm}
          onSearchChange={setSearchTerm}
          searchPlaceholder="Search trips by number, location, or purpose..."
          fields={[
            {
              name: 'status',
              type: 'select',
              label: 'Status',
              value: selectedStatus,
              onChange: setSelectedStatus,
              options: [
                { value: 'all', label: 'All Statuses' },
                ...Object.entries(statuses).map(([value, label]) => ({ value, label }))
              ]
            },
            {
              name: 'date_range',
              type: 'select',
              label: 'Date Range',
              value: selectedDateRange,
              onChange: setSelectedDateRange,
              options: [
                { value: 'all', label: 'All Dates' },
                { value: 'today', label: 'Today' },
                { value: 'week', label: 'This Week' },
                { value: 'month', label: 'This Month' }
              ]
            }
          ]}
          onApply={handleFilter}
          onClear={clearFilters}
        />

        {/* Trips Table */}
        <SAPCard 
          title="Trips" 
          subtitle={`${trips.data.length} trips found`}
        >
          <SAPTable
            columns={tableColumns}
            data={trips.data}
            loading={isRefreshing}
            emptyMessage="No trips found"
          />

          {/* Pagination */}
          {trips.meta && trips.meta.last_page > 1 && (
            <div className="mt-4">
              <SAPPagination
                currentPage={trips.meta.current_page}
                totalPages={trips.meta.last_page}
                total={trips.meta.total}
                onPageChange={(page: number) => {
                  router.get('/transport/trips', { ...filters, page }, { preserveState: true });
                }}
              />
            </div>
          )}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}