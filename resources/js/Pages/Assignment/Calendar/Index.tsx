import { Head, router } from '@inertiajs/react';
import { useState, useMemo } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import { SAPCard, SAPButton, SAPBadge, SAPSelect } from '@/components/sap';
import { Calendar, ChevronLeft, ChevronRight, Plus, Filter, Download } from 'lucide-react';
import { format, parseISO, startOfMonth, endOfMonth, startOfWeek, endOfWeek, addMonths, subMonths, isSameMonth, isSameDay } from 'date-fns';

interface Assignment {
  id: number;
  vehicle_id: number | null;
  driver_id: number | null;
  status: string;
  priority: string;
  start_date: string | null;
  end_date: string | null;
  scheduled_start_time: string | null;
  scheduled_end_time: string | null;
  purpose: string | null;
  pickup_location: string | null;
  destination: string | null;
  vehicle?: {
    id: number;
    registration_number: string;
    make_model: string;
  };
  driver?: {
    id: number;
    name: string;
    personal_number: string;
  };
}

interface Props extends PageProps {
  assignments: Assignment[];
  currentMonth: string;
}

export default function AssignmentCalendar({ assignments, currentMonth }: Props) {
  // Fixed TypeScript errors with SAPBadge variants and sizes
  const [currentDate, setCurrentDate] = useState(new Date(currentMonth));
  
  const monthStart = startOfMonth(currentDate);
  const monthEnd = endOfMonth(monthStart);
  const startDate = startOfWeek(monthStart);
  const endDate = endOfWeek(monthEnd);

  const dateFormat = "d";
  const weekdays = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
  const months = [
    "January",
    "February",
    "March",
    "April",
    "May",
    "June",
    "July",
    "August",
    "September",
    "October",
    "November",
    "December",
  ];

  const rows = useMemo(() => {
    const rows = [];
    let days = [];
    let day = startDate;
    
    while (day <= endDate) {
      for (let i = 0; i < 7; i++) {
        days.push(day);
        day = new Date(day);
        day.setDate(day.getDate() + 1);
      }
      rows.push(days);
      days = [];
    }
    
    return rows;
  }, [startDate, endDate]);

  const getAssignmentsForDay = (day: Date) => {
    return assignments.filter(assignment => {
      if (!assignment.start_date) return false;
      const assignmentDate = parseISO(assignment.start_date);
      return isSameDay(assignmentDate, day);
    });
  };

  const nextMonth = () => {
    setCurrentDate(addMonths(currentDate, 1));
  };

  const prevMonth = () => {
    setCurrentDate(subMonths(currentDate, 1));
  };

  const getStatusVariant = (status: string) => {
    switch (status) {
      case 'completed': return 'success';
      case 'in_progress': return 'info';
      case 'scheduled': return 'info';
      case 'cancelled': return 'neutral';
      default: return 'warning';
    }
  };

  const getPriorityVariant = (priority: string) => {
    switch (priority) {
      case 'high': return 'warning';
      case 'urgent': return 'error';
      case 'emergency': return 'error';
      default: return 'neutral';
    }
  };

  return (
    <DashboardLayout
      title="Assignment Calendar"
      subtitle="View and manage assignments by date"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Calendar' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/transport/assignments/create')}
            icon={<Plus size={16} />}
          >
            Create Assignment
          </SAPButton>
        </>
      }
    >
      <Head title="Assignment Calendar - Transport" />

      <SAPCard>
        <div className="flex justify-between items-center mb-6">
          <h2 className="text-xl font-semibold">
            {months[currentDate.getMonth()]} {currentDate.getFullYear()}
          </h2>
          <div className="flex space-x-2">
            <SAPButton
              variant="secondary"
              onClick={prevMonth}
              icon={<ChevronLeft size={16} />}
            />
            <SAPButton
              variant="secondary"
              onClick={nextMonth}
              icon={<ChevronRight size={16} />}
            />
          </div>
        </div>

        <div className="grid grid-cols-7 gap-1 mb-2">
          {weekdays.map((weekday) => (
            <div key={weekday} className="text-center py-2 font-medium text-gray-600">
              {weekday}
            </div>
          ))}
        </div>

        <div className="grid grid-cols-7 gap-1">
          {rows.map((week, weekIdx) => (
            week.map((day, dayIdx) => {
              const dayAssignments = getAssignmentsForDay(day);
              const isCurrentMonth = isSameMonth(day, monthStart);
              
              return (
                <div
                  key={`${weekIdx}-${dayIdx}`}
                  className={`min-h-24 p-2 border rounded ${
                    !isCurrentMonth ? 'bg-gray-50 text-gray-400' : 'bg-white'
                  }`}
                >
                  <div className="text-right">
                    <span className={`inline-block w-6 h-6 text-center rounded-full ${
                      isSameDay(day, new Date()) ? 'bg-blue-500 text-white' : ''
                    }`}>
                      {format(day, dateFormat)}
                    </span>
                  </div>
                  <div className="mt-1 space-y-1 max-h-20 overflow-y-auto">
                    {dayAssignments.slice(0, 3).map((assignment) => (
                      <div
                        key={assignment.id}
                        className="text-xs p-1 rounded cursor-pointer hover:bg-gray-100"
                        onClick={() => router.visit(`/transport/assignments/${assignment.id}`)}
                      >
                        <div className="font-medium truncate">{assignment.purpose || 'Assignment'}</div>
                        <div className="flex justify-between">
                          <SAPBadge variant={getStatusVariant(assignment.status)} size="sm">
                            {assignment.status}
                          </SAPBadge>
                          <SAPBadge variant={getPriorityVariant(assignment.priority)} size="sm">
                            {assignment.priority}
                          </SAPBadge>
                        </div>
                      </div>
                    ))}
                    {dayAssignments.length > 3 && (
                      <div className="text-xs text-gray-500">
                        +{dayAssignments.length - 3} more
                      </div>
                    )}
                  </div>
                </div>
              );
            })
          ))}
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}