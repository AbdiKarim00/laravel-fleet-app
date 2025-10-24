import React, { useState } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Calendar } from '@/components/ui/calendar';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { 
  Calendar as CalendarIcon,
  Clock,
  Plus,
  Wrench,
  AlertTriangle,
  CheckCircle,
  Car,
  User,
  DollarSign,
  FileText
} from 'lucide-react';
import { format } from 'date-fns';

interface MaintenanceSchedule {
  id: number;
  vehicle_id: number;
  type: 'routine' | 'repair' | 'inspection' | 'emergency';
  title: string;
  description: string;
  scheduled_date: string;
  estimated_duration: number; // in hours
  estimated_cost: number;
  technician_id?: number;
  priority: 'low' | 'medium' | 'high' | 'critical';
  status: 'scheduled' | 'confirmed' | 'in_progress' | 'completed' | 'cancelled';
  parts_needed: string[];
  recurring?: {
    frequency: 'weekly' | 'monthly' | 'quarterly' | 'annually';
    interval: number;
    end_date?: string;
  };
}

interface Vehicle {
  id: number;
  registration: string;
  make_model: string;
  mileage: number;
  last_service: string;
  next_service_due: string;
}

interface Technician {
  id: number;
  name: string;
  specialization: string[];
  availability: string[];
}

const MaintenanceScheduler: React.FC = () => {
  const [selectedDate, setSelectedDate] = useState<Date | undefined>(new Date());
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [selectedSchedule, setSelectedSchedule] = useState<MaintenanceSchedule | null>(null);
  const [viewMode, setViewMode] = useState<'calendar' | 'list'>('calendar');

  // Mock data - replace with actual API calls
  const vehicles: Vehicle[] = [
    {
      id: 1,
      registration: 'ABC-123',
      make_model: 'Toyota Camry 2020',
      mileage: 45000,
      last_service: '2024-09-15',
      next_service_due: '2024-12-15'
    },
    {
      id: 2,
      registration: 'XYZ-789',
      make_model: 'Honda Accord 2019',
      mileage: 62000,
      last_service: '2024-08-20',
      next_service_due: '2024-11-20'
    }
  ];

  const technicians: Technician[] = [
    {
      id: 1,
      name: 'Mike Johnson',
      specialization: ['Engine', 'Transmission', 'Electrical'],
      availability: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']
    },
    {
      id: 2,
      name: 'Sarah Wilson',
      specialization: ['Brakes', 'Suspension', 'Tires'],
      availability: ['Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
    }
  ];

  const schedules: MaintenanceSchedule[] = [
    {
      id: 1,
      vehicle_id: 1,
      type: 'routine',
      title: 'Oil Change & Filter Replacement',
      description: 'Regular oil change and filter replacement service',
      scheduled_date: '2024-11-15',
      estimated_duration: 2,
      estimated_cost: 85.50,
      technician_id: 1,
      priority: 'medium',
      status: 'scheduled',
      parts_needed: ['Oil Filter', 'Engine Oil'],
      recurring: {
        frequency: 'quarterly',
        interval: 1
      }
    },
    {
      id: 2,
      vehicle_id: 2,
      type: 'repair',
      title: 'Brake Pad Replacement',
      description: 'Replace worn brake pads and check brake system',
      scheduled_date: '2024-11-18',
      estimated_duration: 4,
      estimated_cost: 245.00,
      technician_id: 2,
      priority: 'high',
      status: 'confirmed',
      parts_needed: ['Brake Pads', 'Brake Fluid']
    },
    {
      id: 3,
      vehicle_id: 1,
      type: 'inspection',
      title: 'Annual Safety Inspection',
      description: 'Comprehensive safety and emissions inspection',
      scheduled_date: '2024-11-22',
      estimated_duration: 3,
      estimated_cost: 75.00,
      priority: 'medium',
      status: 'scheduled',
      parts_needed: []
    }
  ];

  const [newSchedule, setNewSchedule] = useState<Partial<MaintenanceSchedule>>({
    type: 'routine',
    priority: 'medium',
    status: 'scheduled',
    parts_needed: []
  });

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case 'critical': return 'bg-red-100 text-red-800 border-red-200';
      case 'high': return 'bg-orange-100 text-orange-800 border-orange-200';
      case 'medium': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
      case 'low': return 'bg-blue-100 text-blue-800 border-blue-200';
      default: return 'bg-gray-100 text-gray-800 border-gray-200';
    }
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'completed': return 'bg-green-100 text-green-800';
      case 'in_progress': return 'bg-blue-100 text-blue-800';
      case 'confirmed': return 'bg-purple-100 text-purple-800';
      case 'scheduled': return 'bg-yellow-100 text-yellow-800';
      case 'cancelled': return 'bg-red-100 text-red-800';
      default: return 'bg-gray-100 text-gray-800';
    }
  };

  const getSchedulesForDate = (date: Date) => {
    const dateStr = format(date, 'yyyy-MM-dd');
    return schedules.filter(schedule => schedule.scheduled_date === dateStr);
  };

  const handleCreateSchedule = () => {
    // Implementation for creating new schedule
    console.log('Creating schedule:', newSchedule);
    setShowCreateModal(false);
    setNewSchedule({
      type: 'routine',
      priority: 'medium',
      status: 'scheduled',
      parts_needed: []
    });
  };

  const handleUpdateSchedule = (scheduleId: number, updates: Partial<MaintenanceSchedule>) => {
    // Implementation for updating schedule
    console.log('Updating schedule:', scheduleId, updates);
  };

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex justify-between items-center">
        <div>
          <h2 className="text-2xl font-bold text-gray-900">Maintenance Scheduler</h2>
          <p className="text-gray-600">Schedule and manage vehicle maintenance activities</p>
        </div>
        <div className="flex gap-2">
          <Select value={viewMode} onValueChange={(value: 'calendar' | 'list') => setViewMode(value)}>
            <SelectTrigger className="w-32">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="calendar">Calendar</SelectItem>
              <SelectItem value="list">List</SelectItem>
            </SelectContent>
          </Select>
          <Button onClick={() => setShowCreateModal(true)}>
            <Plus className="h-4 w-4 mr-2" />
            Schedule Maintenance
          </Button>
        </div>
      </div>

      {/* Summary Cards */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
        <Card>
          <CardContent className="p-4">
            <div className="flex items-center gap-2">
              <Clock className="h-5 w-5 text-blue-500" />
              <div>
                <p className="text-sm text-gray-600">Scheduled Today</p>
                <p className="text-2xl font-bold">
                  {getSchedulesForDate(new Date()).length}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
        
        <Card>
          <CardContent className="p-4">
            <div className="flex items-center gap-2">
              <AlertTriangle className="h-5 w-5 text-amber-500" />
              <div>
                <p className="text-sm text-gray-600">High Priority</p>
                <p className="text-2xl font-bold">
                  {schedules.filter(s => s.priority === 'high' || s.priority === 'critical').length}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
        
        <Card>
          <CardContent className="p-4">
            <div className="flex items-center gap-2">
              <Wrench className="h-5 w-5 text-green-500" />
              <div>
                <p className="text-sm text-gray-600">In Progress</p>
                <p className="text-2xl font-bold">
                  {schedules.filter(s => s.status === 'in_progress').length}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
        
        <Card>
          <CardContent className="p-4">
            <div className="flex items-center gap-2">
              <DollarSign className="h-5 w-5 text-purple-500" />
              <div>
                <p className="text-sm text-gray-600">Est. Weekly Cost</p>
                <p className="text-2xl font-bold">
                  ${schedules.reduce((sum, s) => sum + s.estimated_cost, 0).toFixed(0)}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      {viewMode === 'calendar' ? (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Calendar */}
          <Card className="lg:col-span-2">
            <CardHeader>
              <CardTitle className="flex items-center gap-2">
                <CalendarIcon className="h-5 w-5" />
                Maintenance Calendar
              </CardTitle>
            </CardHeader>
            <CardContent>
              <Calendar
                mode="single"
                selected={selectedDate}
                onSelect={setSelectedDate}
                className="rounded-md border"
              />
            </CardContent>
          </Card>

          {/* Selected Date Details */}
          <Card>
            <CardHeader>
              <CardTitle>
                {selectedDate ? format(selectedDate, 'MMMM d, yyyy') : 'Select a date'}
              </CardTitle>
            </CardHeader>
            <CardContent>
              {selectedDate && (
                <div className="space-y-3">
                  {getSchedulesForDate(selectedDate).map((schedule) => {
                    const vehicle = vehicles.find(v => v.id === schedule.vehicle_id);
                    const technician = technicians.find(t => t.id === schedule.technician_id);
                    
                    return (
                      <div key={schedule.id} className="p-3 border rounded-lg">
                        <div className="flex items-center justify-between mb-2">
                          <h4 className="font-medium text-sm">{schedule.title}</h4>
                          <Badge className={getPriorityColor(schedule.priority)}>
                            {schedule.priority}
                          </Badge>
                        </div>
                        <div className="space-y-1 text-xs text-gray-600">
                          <p className="flex items-center gap-1">
                            <Car className="h-3 w-3" />
                            {vehicle?.registration} - {vehicle?.make_model}
                          </p>
                          {technician && (
                            <p className="flex items-center gap-1">
                              <User className="h-3 w-3" />
                              {technician.name}
                            </p>
                          )}
                          <p className="flex items-center gap-1">
                            <Clock className="h-3 w-3" />
                            {schedule.estimated_duration}h - ${schedule.estimated_cost}
                          </p>
                        </div>
                        <div className="mt-2">
                          <Badge className={getStatusColor(schedule.status)}>
                            {schedule.status.replace('_', ' ')}
                          </Badge>
                        </div>
                      </div>
                    );
                  })}
                  
                  {getSchedulesForDate(selectedDate).length === 0 && (
                    <div className="text-center py-4">
                      <CheckCircle className="h-8 w-8 text-green-500 mx-auto mb-2" />
                      <p className="text-sm text-gray-600">No maintenance scheduled</p>
                    </div>
                  )}
                </div>
              )}
            </CardContent>
          </Card>
        </div>
      ) : (
        /* List View */
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <FileText className="h-5 w-5" />
              Scheduled Maintenance
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              {schedules.map((schedule) => {
                const vehicle = vehicles.find(v => v.id === schedule.vehicle_id);
                const technician = technicians.find(t => t.id === schedule.technician_id);
                
                return (
                  <div key={schedule.id} className="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50">
                    <div className="flex items-center gap-4">
                      <div className="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center">
                        <Wrench className="h-5 w-5 text-gray-600" />
                      </div>
                      <div>
                        <h4 className="font-medium">{schedule.title}</h4>
                        <p className="text-sm text-gray-600">
                          {vehicle?.registration} • {schedule.scheduled_date} • {schedule.estimated_duration}h
                        </p>
                        <p className="text-xs text-gray-500">
                          {technician ? `Assigned to: ${technician.name}` : 'Unassigned'}
                        </p>
                      </div>
                    </div>
                    
                    <div className="flex items-center gap-4">
                      <div className="text-right">
                        <p className="font-medium">${schedule.estimated_cost}</p>
                        <p className="text-sm text-gray-600 capitalize">{schedule.type}</p>
                      </div>
                      
                      <Badge className={getPriorityColor(schedule.priority)}>
                        {schedule.priority}
                      </Badge>
                      
                      <Badge className={getStatusColor(schedule.status)}>
                        {schedule.status.replace('_', ' ')}
                      </Badge>
                      
                      <Button 
                        variant="outline" 
                        size="sm"
                        onClick={() => setSelectedSchedule(schedule)}
                      >
                        Edit
                      </Button>
                    </div>
                  </div>
                );
              })}
            </div>
          </CardContent>
        </Card>
      )}

      {/* Create Schedule Modal */}
      {showCreateModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
          <Card className="w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <CardHeader>
              <CardTitle>Schedule Maintenance</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="text-sm font-medium">Vehicle</label>
                  <Select 
                    value={newSchedule.vehicle_id?.toString()} 
                    onValueChange={(value) => setNewSchedule({...newSchedule, vehicle_id: parseInt(value)})}
                  >
                    <SelectTrigger>
                      <SelectValue placeholder="Select vehicle" />
                    </SelectTrigger>
                    <SelectContent>
                      {vehicles.map((vehicle) => (
                        <SelectItem key={vehicle.id} value={vehicle.id.toString()}>
                          {vehicle.registration} - {vehicle.make_model}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                </div>
                
                <div>
                  <label className="text-sm font-medium">Type</label>
                  <Select 
                    value={newSchedule.type} 
                    onValueChange={(value: 'routine' | 'repair' | 'inspection' | 'emergency') => 
                      setNewSchedule({...newSchedule, type: value})}
                  >
                    <SelectTrigger>
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="routine">Routine</SelectItem>
                      <SelectItem value="repair">Repair</SelectItem>
                      <SelectItem value="inspection">Inspection</SelectItem>
                      <SelectItem value="emergency">Emergency</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
              </div>

              <div>
                <label className="text-sm font-medium">Title</label>
                <Input
                  value={newSchedule.title || ''}
                  onChange={(e) => setNewSchedule({...newSchedule, title: e.target.value})}
                  placeholder="Enter maintenance title"
                />
              </div>

              <div>
                <label className="text-sm font-medium">Description</label>
                <Textarea
                  value={newSchedule.description || ''}
                  onChange={(e) => setNewSchedule({...newSchedule, description: e.target.value})}
                  placeholder="Enter detailed description"
                />
              </div>

              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="text-sm font-medium">Scheduled Date</label>
                  <Popover>
                    <PopoverTrigger asChild>
                      <Button variant="outline" className="w-full justify-start text-left">
                        <CalendarIcon className="mr-2 h-4 w-4" />
                        {newSchedule.scheduled_date ? format(new Date(newSchedule.scheduled_date), 'PPP') : 'Pick a date'}
                      </Button>
                    </PopoverTrigger>
                    <PopoverContent className="w-auto p-0">
                      <Calendar
                        mode="single"
                        selected={newSchedule.scheduled_date ? new Date(newSchedule.scheduled_date) : undefined}
                        onSelect={(date) => setNewSchedule({...newSchedule, scheduled_date: date ? format(date, 'yyyy-MM-dd') : ''})}
                        initialFocus
                      />
                    </PopoverContent>
                  </Popover>
                </div>
                
                <div>
                  <label className="text-sm font-medium">Priority</label>
                  <Select 
                    value={newSchedule.priority} 
                    onValueChange={(value: 'low' | 'medium' | 'high' | 'critical') => 
                      setNewSchedule({...newSchedule, priority: value})}
                  >
                    <SelectTrigger>
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="low">Low</SelectItem>
                      <SelectItem value="medium">Medium</SelectItem>
                      <SelectItem value="high">High</SelectItem>
                      <SelectItem value="critical">Critical</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
              </div>

              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="text-sm font-medium">Estimated Duration (hours)</label>
                  <Input
                    type="number"
                    value={newSchedule.estimated_duration || ''}
                    onChange={(e) => setNewSchedule({...newSchedule, estimated_duration: parseFloat(e.target.value)})}
                    placeholder="0"
                  />
                </div>
                
                <div>
                  <label className="text-sm font-medium">Estimated Cost</label>
                  <Input
                    type="number"
                    value={newSchedule.estimated_cost || ''}
                    onChange={(e) => setNewSchedule({...newSchedule, estimated_cost: parseFloat(e.target.value)})}
                    placeholder="0.00"
                  />
                </div>
              </div>

              <div>
                <label className="text-sm font-medium">Technician</label>
                <Select 
                  value={newSchedule.technician_id?.toString()} 
                  onValueChange={(value) => setNewSchedule({...newSchedule, technician_id: parseInt(value)})}
                >
                  <SelectTrigger>
                    <SelectValue placeholder="Select technician (optional)" />
                  </SelectTrigger>
                  <SelectContent>
                    {technicians.map((technician) => (
                      <SelectItem key={technician.id} value={technician.id.toString()}>
                        {technician.name} - {technician.specialization.join(', ')}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>

              <div className="flex justify-end gap-2 pt-4">
                <Button variant="outline" onClick={() => setShowCreateModal(false)}>
                  Cancel
                </Button>
                <Button onClick={handleCreateSchedule}>
                  Schedule Maintenance
                </Button>
              </div>
            </CardContent>
          </Card>
        </div>
      )}
    </div>
  );
};

export default MaintenanceScheduler;