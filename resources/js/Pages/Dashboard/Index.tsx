import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';
import { PageProps } from '@/types';

interface DashboardProps extends PageProps {
  dashboardData: any;
  refreshInterval: number;
  preferences: any;
  helpContent: any;
  canCustomize: boolean;
  availableWidgets: any[];
}

export default function Dashboard({
  auth,
  dashboardData,
  refreshInterval,
  preferences,
  helpContent,
  canCustomize,
  availableWidgets,
}: DashboardProps) {
  // Get user role from relationship data
  const userRole = auth.user.role || 'employee';

  const renderDashboard = () => {
    switch (userRole) {
      case 'transport_officer':
        return <TransportOfficerDashboard dashboardData={dashboardData} />;
      case 'operational_admin':
        return <OperationalAdminDashboard dashboardData={dashboardData} />;
      case 'driver':
        return <DriverDashboard dashboardData={dashboardData} />;
      case 'employee':
        return <EmployeeDashboard dashboardData={dashboardData} />;
      default:
        return <BasicDashboard dashboardData={dashboardData} />;
    }
  };

  return (
    <DashboardLayout>
      <Head title='Dashboard - SDATIMS' />

      <div className='py-12'>
        <div className='max-w-7xl mx-auto sm:px-6 lg:px-8'>
          <div className='bg-white overflow-hidden shadow-sm sm:rounded-lg'>
            <div className='p-6 text-gray-900'>
              <div className='flex items-center justify-between mb-6'>
                <div>
                  <h1 className='text-3xl font-bold text-gray-900'>{helpContent.title}</h1>
                  <p className='text-gray-600 mt-2'>{helpContent.description}</p>
                </div>
                <div className='flex items-center space-x-4'>
                  <div className='text-right'>
                    <p className='text-sm text-gray-500'>Welcome back,</p>
                    <p className='font-semibold text-gray-900'>{auth.user.name}</p>
                    <p className='text-xs text-gray-500'>
                      {auth.user.role_display_name || userRole.replace('_', ' ')}
                    </p>
                  </div>
                  <div className='w-12 h-12 bg-brand-light-emerald rounded-full flex items-center justify-center'>
                    <span className='text-brand-dark-emerald font-semibold text-lg'>
                      {auth.user.name.charAt(0).toUpperCase()}
                    </span>
                  </div>
                </div>
              </div>

              {renderDashboard()}
            </div>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}

// Transport Officer Dashboard - Fleet Management Focus
function TransportOfficerDashboard({ dashboardData }: { dashboardData: any }) {
  const data = dashboardData || {};
  
  return (
    <div className='space-y-6'>
      {/* Fleet Overview Cards */}
      <div className='grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6'>
        <DashboardCard
          title='Total Vehicles'
          value={data.fleet_overview?.total_vehicles || 0}
          icon='🚗'
          color='blue'
        />
        <DashboardCard
          title='Available Vehicles'
          value={data.fleet_overview?.available_vehicles || 0}
          icon='✅'
          color='green'
        />
        <DashboardCard
          title='Active Assignments'
          value={data.active_assignments?.length || 0}
          icon='📋'
          color='yellow'
        />
        <DashboardCard
          title='Pending Approvals'
          value={data.pending_approvals?.length || 0}
          icon='⏳'
          color='red'
        />
      </div>

      {/* Main Content Grid */}
      <div className='grid grid-cols-1 lg:grid-cols-2 gap-6'>
        {/* Vehicle Status */}
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Vehicle Status</h3>
          {data.vehicle_status ? (
            <div className='space-y-2'>
              <div className='flex justify-between'>
                <span>Serviceable:</span>
                <span className='font-medium text-green-600'>{data.vehicle_status.serviceable || 0}</span>
              </div>
              <div className='flex justify-between'>
                <span>In Maintenance:</span>
                <span className='font-medium text-yellow-600'>{data.vehicle_status.maintenance || 0}</span>
              </div>
              <div className='flex justify-between'>
                <span>Unserviceable:</span>
                <span className='font-medium text-red-600'>{data.vehicle_status.unserviceable || 0}</span>
              </div>
            </div>
          ) : (
            <p className='text-gray-500'>Loading vehicle status...</p>
          )}
        </div>

        {/* Driver Status */}
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Driver Status</h3>
          {data.driver_status ? (
            <div className='space-y-2'>
              <div className='flex justify-between'>
                <span>Available:</span>
                <span className='font-medium text-green-600'>{data.driver_status.available || 0}</span>
              </div>
              <div className='flex justify-between'>
                <span>Assigned:</span>
                <span className='font-medium text-blue-600'>{data.driver_status.assigned || 0}</span>
              </div>
              <div className='flex justify-between'>
                <span>License Issues:</span>
                <span className='font-medium text-red-600'>{data.driver_status.license_issues || 0}</span>
              </div>
            </div>
          ) : (
            <p className='text-gray-500'>Loading driver status...</p>
          )}
        </div>
      </div>

      {/* Recent Requests */}
      <div className='bg-white p-6 rounded-lg shadow'>
        <h3 className='text-lg font-semibold mb-4'>Recent Requests</h3>
        {data.recent_requests && data.recent_requests.length > 0 ? (
          <div className='space-y-3'>
            {data.recent_requests.slice(0, 5).map((request: any, index: number) => (
              <div key={index} className='flex justify-between items-center p-3 bg-gray-50 rounded'>
                <div>
                  <p className='font-medium'>{request.title || `Request #${request.id}`}</p>
                  <p className='text-sm text-gray-600'>{request.user_name || 'Unknown User'}</p>
                </div>
                <span className={`px-2 py-1 rounded text-xs font-medium ${
                  request.status === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                  request.status === 'approved' ? 'bg-green-100 text-green-800' :
                  'bg-gray-100 text-gray-800'
                }`}>
                  {request.status || 'pending'}
                </span>
              </div>
            ))}
          </div>
        ) : (
          <p className='text-gray-500'>No recent requests</p>
        )}
      </div>
    </div>
  );
}

// Operational Admin Dashboard - Daily Operations Focus
function OperationalAdminDashboard({ dashboardData }: { dashboardData: any }) {
  const data = dashboardData || {};
  
  return (
    <div className='space-y-6'>
      {/* Operations Overview Cards */}
      <div className='grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6'>
        <DashboardCard
          title="Today's Assignments"
          value={data.today_schedule?.length || 0}
          icon='📅'
          color='blue'
        />
        <DashboardCard
          title='Urgent Requests'
          value={data.urgent_requests?.length || 0}
          icon='🚨'
          color='red'
        />
        <DashboardCard
          title='Available Vehicles'
          value={data.vehicle_availability?.available || 0}
          icon='🚗'
          color='green'
        />
        <DashboardCard
          title='Available Drivers'
          value={data.driver_availability?.available || 0}
          icon='👤'
          color='green'
        />
      </div>

      {/* Main Content */}
      <div className='grid grid-cols-1 lg:grid-cols-2 gap-6'>
        {/* Today's Schedule */}
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Today\'s Schedule</h3>
          {data.today_schedule && data.today_schedule.length > 0 ? (
            <div className='space-y-3'>
              {data.today_schedule.slice(0, 5).map((assignment: any, index: number) => (
                <div key={index} className='flex justify-between items-center p-3 bg-gray-50 rounded'>
                  <div>
                    <p className='font-medium'>{assignment.vehicle_registration || 'Vehicle TBD'}</p>
                    <p className='text-sm text-gray-600'>{assignment.driver_name || 'Driver TBD'}</p>
                  </div>
                  <div className='text-right'>
                    <p className='text-sm font-medium'>{assignment.start_time || 'TBD'}</p>
                    <p className='text-xs text-gray-500'>{assignment.destination || 'Destination TBD'}</p>
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <p className='text-gray-500'>No assignments scheduled for today</p>
          )}
        </div>

        {/* Urgent Requests */}
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Urgent Requests</h3>
          {data.urgent_requests && data.urgent_requests.length > 0 ? (
            <div className='space-y-3'>
              {data.urgent_requests.slice(0, 5).map((request: any, index: number) => (
                <div key={index} className='flex justify-between items-center p-3 bg-red-50 rounded'>
                  <div>
                    <p className='font-medium text-red-800'>{request.title || `Urgent Request #${request.id}`}</p>
                    <p className='text-sm text-red-600'>{request.user_name || 'Unknown User'}</p>
                  </div>
                  <div className='text-right'>
                    <p className='text-xs text-red-500'>{request.created_at || 'Recently'}</p>
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <p className='text-gray-500'>No urgent requests</p>
          )}
        </div>
      </div>
    </div>
  );
}

// Driver Dashboard - Personal Assignments Focus
function DriverDashboard({ dashboardData }: { dashboardData: any }) {
  const data = dashboardData || {};
  
  return (
    <div className='space-y-6'>
      {/* Driver Status Cards */}
      <div className='grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6'>
        <DashboardCard
          title='Current Assignment'
          value={data.current_assignment ? '1' : '0'}
          icon='🚗'
          color={data.current_assignment ? 'green' : 'gray'}
        />
        <DashboardCard
          title='Upcoming Trips'
          value={data.upcoming_assignments?.length || 0}
          icon='📅'
          color='blue'
        />
        <DashboardCard
          title='License Status'
          value={data.license_status?.status || 'Unknown'}
          icon='📄'
          color={data.license_status?.status === 'valid' ? 'green' : 'red'}
        />
        <DashboardCard
          title='Performance Score'
          value={data.performance_summary?.overall_score || 'N/A'}
          icon='⭐'
          color='yellow'
        />
      </div>

      {/* Main Content */}
      <div className='grid grid-cols-1 lg:grid-cols-2 gap-6'>
        {/* Current Assignment */}
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Current Assignment</h3>
          {data.current_assignment ? (
            <div className='space-y-3'>
              <div className='p-4 bg-green-50 rounded-lg'>
                <p className='font-medium text-green-800'>
                  {data.current_assignment.vehicle_registration || 'Vehicle Assignment'}
                </p>
                <p className='text-sm text-green-600'>
                  Destination: {data.current_assignment.destination || 'TBD'}
                </p>
                <p className='text-sm text-green-600'>
                  Start Time: {data.current_assignment.start_time || 'TBD'}
                </p>
                <p className='text-sm text-green-600'>
                  Status: {data.current_assignment.status || 'Active'}
                </p>
              </div>
            </div>
          ) : (
            <p className='text-gray-500'>No current assignment</p>
          )}
        </div>

        {/* Upcoming Assignments */}
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Upcoming Assignments</h3>
          {data.upcoming_assignments && data.upcoming_assignments.length > 0 ? (
            <div className='space-y-3'>
              {data.upcoming_assignments.slice(0, 3).map((assignment: any, index: number) => (
                <div key={index} className='p-3 bg-blue-50 rounded'>
                  <p className='font-medium text-blue-800'>
                    {assignment.vehicle_registration || 'Vehicle TBD'}
                  </p>
                  <p className='text-sm text-blue-600'>
                    {assignment.start_date || 'Date TBD'} - {assignment.destination || 'Destination TBD'}
                  </p>
                </div>
              ))}
            </div>
          ) : (
            <p className='text-gray-500'>No upcoming assignments</p>
          )}
        </div>
      </div>

      {/* Vehicle Status */}
      {data.vehicle_status && (
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Assigned Vehicle Status</h3>
          <div className='grid grid-cols-2 md:grid-cols-4 gap-4'>
            <div className='text-center'>
              <p className='text-2xl font-bold text-green-600'>{data.vehicle_status.fuel_level || 'N/A'}</p>
              <p className='text-sm text-gray-600'>Fuel Level</p>
            </div>
            <div className='text-center'>
              <p className='text-2xl font-bold text-blue-600'>{data.vehicle_status.mileage || 'N/A'}</p>
              <p className='text-sm text-gray-600'>Mileage</p>
            </div>
            <div className='text-center'>
              <p className='text-2xl font-bold text-yellow-600'>{data.vehicle_status.condition || 'Good'}</p>
              <p className='text-sm text-gray-600'>Condition</p>
            </div>
            <div className='text-center'>
              <p className='text-2xl font-bold text-purple-600'>{data.vehicle_status.last_service || 'N/A'}</p>
              <p className='text-sm text-gray-600'>Last Service</p>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

// Employee Dashboard - Request Management Focus
function EmployeeDashboard({ dashboardData }: { dashboardData: any }) {
  const data = dashboardData || {};
  
  return (
    <div className='space-y-6'>
      {/* Employee Overview Cards */}
      <div className='grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6'>
        <DashboardCard
          title='My Requests'
          value={data.my_requests?.length || 0}
          icon='📝'
          color='blue'
        />
        <DashboardCard
          title='Pending Requests'
          value={data.my_requests?.filter((r: any) => r.status === 'pending').length || 0}
          icon='⏳'
          color='yellow'
        />
        <DashboardCard
          title='Approved Requests'
          value={data.my_requests?.filter((r: any) => r.status === 'approved').length || 0}
          icon='✅'
          color='green'
        />
        <DashboardCard
          title='Available Vehicles'
          value={data.available_vehicles?.length || 0}
          icon='🚗'
          color='green'
        />
      </div>

      {/* Main Content */}
      <div className='grid grid-cols-1 lg:grid-cols-2 gap-6'>
        {/* My Recent Requests */}
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>My Recent Requests</h3>
          {data.my_requests && data.my_requests.length > 0 ? (
            <div className='space-y-3'>
              {data.my_requests.slice(0, 5).map((request: any, index: number) => (
                <div key={index} className='flex justify-between items-center p-3 bg-gray-50 rounded'>
                  <div>
                    <p className='font-medium'>{request.title || `Request #${request.id}`}</p>
                    <p className='text-sm text-gray-600'>
                      {request.destination || 'Destination TBD'} - {request.date || 'Date TBD'}
                    </p>
                  </div>
                  <span className={`px-2 py-1 rounded text-xs font-medium ${
                    request.status === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                    request.status === 'approved' ? 'bg-green-100 text-green-800' :
                    request.status === 'rejected' ? 'bg-red-100 text-red-800' :
                    'bg-gray-100 text-gray-800'
                  }`}>
                    {request.status || 'pending'}
                  </span>
                </div>
              ))}
            </div>
          ) : (
            <p className='text-gray-500'>No requests submitted yet</p>
          )}
        </div>

        {/* Quick Actions */}
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Quick Actions</h3>
          <div className='space-y-3'>
            <button className='w-full p-3 bg-blue-50 hover:bg-blue-100 rounded-lg text-left transition-colors'>
              <div className='flex items-center'>
                <span className='text-2xl mr-3'>🚗</span>
                <div>
                  <p className='font-medium text-blue-800'>Request Vehicle</p>
                  <p className='text-sm text-blue-600'>Submit a new vehicle request</p>
                </div>
              </div>
            </button>
            <button className='w-full p-3 bg-green-50 hover:bg-green-100 rounded-lg text-left transition-colors'>
              <div className='flex items-center'>
                <span className='text-2xl mr-3'>📋</span>
                <div>
                  <p className='font-medium text-green-800'>View My Requests</p>
                  <p className='text-sm text-green-600'>Check status of submitted requests</p>
                </div>
              </div>
            </button>
            <button className='w-full p-3 bg-purple-50 hover:bg-purple-100 rounded-lg text-left transition-colors'>
              <div className='flex items-center'>
                <span className='text-2xl mr-3'>📞</span>
                <div>
                  <p className='font-medium text-purple-800'>Contact Support</p>
                  <p className='text-sm text-purple-600'>Get help with your requests</p>
                </div>
              </div>
            </button>
          </div>
        </div>
      </div>

      {/* Announcements */}
      {data.announcements && data.announcements.length > 0 && (
        <div className='bg-white p-6 rounded-lg shadow'>
          <h3 className='text-lg font-semibold mb-4'>Announcements</h3>
          <div className='space-y-3'>
            {data.announcements.slice(0, 3).map((announcement: any, index: number) => (
              <div key={index} className='p-4 bg-yellow-50 rounded-lg border-l-4 border-yellow-400'>
                <p className='font-medium text-yellow-800'>{announcement.title}</p>
                <p className='text-sm text-yellow-700 mt-1'>{announcement.content}</p>
                <p className='text-xs text-yellow-600 mt-2'>{announcement.date}</p>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}

// Basic Dashboard - Fallback for undefined roles
function BasicDashboard({ dashboardData }: { dashboardData: any }) {
  const data = dashboardData || {};
  
  return (
    <div className='space-y-6'>
      <div className='bg-white p-8 rounded-lg shadow text-center'>
        <div className='text-6xl mb-4'>🚗</div>
        <h2 className='text-2xl font-bold text-gray-800 mb-2'>Welcome to Fleet Management System</h2>
        <p className='text-gray-600 mb-6'>
          {data.welcome_message || 'Your role is being configured. Please contact your administrator.'}
        </p>
        
        {/* Quick Links */}
        <div className='grid grid-cols-1 md:grid-cols-2 gap-4 max-w-md mx-auto'>
          <a href='/profile' className='p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors'>
            <div className='text-2xl mb-2'>👤</div>
            <p className='font-medium text-blue-800'>Profile</p>
          </a>
          <a href='/help' className='p-4 bg-green-50 hover:bg-green-100 rounded-lg transition-colors'>
            <div className='text-2xl mb-2'>❓</div>
            <p className='font-medium text-green-800'>Help</p>
          </a>
        </div>
      </div>
    </div>
  );
}

// Reusable Dashboard Card Component
function DashboardCard({ 
  title, 
  value, 
  icon, 
  color = 'blue' 
}: { 
  title: string; 
  value: string | number; 
  icon: string; 
  color?: 'blue' | 'green' | 'yellow' | 'red' | 'purple' | 'gray';
}) {
  const colorClasses = {
    blue: 'bg-blue-50 text-blue-800',
    green: 'bg-green-50 text-green-800',
    yellow: 'bg-yellow-50 text-yellow-800',
    red: 'bg-red-50 text-red-800',
    purple: 'bg-purple-50 text-purple-800',
    gray: 'bg-gray-50 text-gray-800',
  };

  return (
    <div className={`p-6 rounded-lg shadow ${colorClasses[color]}`}>
      <div className='flex items-center justify-between'>
        <div>
          <p className='text-sm font-medium opacity-75'>{title}</p>
          <p className='text-2xl font-bold'>{value}</p>
        </div>
        <div className='text-3xl opacity-75'>{icon}</div>
      </div>
    </div>
  );
}
