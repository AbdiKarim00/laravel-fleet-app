import React, { useState } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { 
  Wrench, 
  AlertTriangle, 
  CheckCircle, 
  Clock, 
  Calendar,
  Car,
  DollarSign,
  TrendingUp,
  FileText,
  Plus,
  Filter,
  Download
} from 'lucide-react';
import MaintenanceScheduler from './MaintenanceScheduler';

interface Vehicle {
  id: number;
  registration: string;
  make: string;
  model: string;
  year: number;
  mileage: number;
  last_service: string;
  next_service_due: string;
  service_interval: number;
  maintenance_score: number;
  status: 'active' | 'maintenance' | 'out_of_service';
}

interface MaintenanceRecord {
  id: number;
  vehicle_id: number;
  type: 'routine' | 'repair' | 'inspection' | 'emergency';
  description: string;
  date: string;
  cost: number;
  mileage: number;
  technician: string;
  status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled';
  parts_used: string[];
  next_due?: string;
}

interface MaintenanceAlert {
  id: number;
  vehicle_id: number;
  type: 'service_due' | 'inspection_due' | 'repair_needed' | 'recall';
  severity: 'high' | 'medium' | 'low';
  message: string;
  due_date: string;
  estimated_cost?: number;
}

const MaintenanceTracker: React.FC = () => {
  const [selectedVehicle, setSelectedVehicle] = useState<Vehicle | null>(null);
  const [activeTab, setActiveTab] = useState('overview');
  const [filterStatus, setFilterStatus] = useState<string>('all');
  const [searchTerm, setSearchTerm] = useState('');

  // Mock data - replace with actual API calls
  const vehicles: Vehicle[] = [
    {
      id: 1,
      registration: 'ABC-123',
      make: 'Toyota',
      model: 'Camry',
      year: 2020,
      mileage: 45000,
      last_service: '2024-09-15',
      next_service_due: '2024-12-15',
      service_interval: 10000,
      maintenance_score: 92,
      status: 'active'
    },
    {
      id: 2,
      registration: 'XYZ-789',
      make: 'Honda',
      model: 'Accord',
      year: 2019,
      mileage: 62000,
      last_service: '2024-08-20',
      next_service_due: '2024-11-20',
      service_interval: 8000,
      maintenance_score: 78,
      status: 'maintenance'
    },
    {
      id: 3,
      registration: 'DEF-456',
      make: 'Ford',
      model: 'Focus',
      year: 2021,
      mileage: 28000,
      last_service: '2024-10-01',
      next_service_due: '2025-01-01',
      service_interval: 12000,
      maintenance_score: 95,
      status: 'active'
    }
  ];

  const maintenanceRecords: MaintenanceRecord[] = [
    {
      id: 1,
      vehicle_id: 1,
      type: 'routine',
      description: 'Oil change and filter replacement',
      date: '2024-09-15',
      cost: 85.50,
      mileage: 45000,
      technician: 'Mike Johnson',
      status: 'completed',
      parts_used: ['Oil Filter', 'Engine Oil'],
      next_due: '2024-12-15'
    },
    {
      id: 2,
      vehicle_id: 2,
      type: 'repair',
      description: 'Brake pad replacement',
      date: '2024-10-10',
      cost: 245.00,
      mileage: 61500,
      technician: 'Sarah Wilson',
      status: 'in_progress',
      parts_used: ['Brake Pads', 'Brake Fluid']
    },
    {
      id: 3,
      vehicle_id: 1,
      type: 'inspection',
      description: 'Annual safety inspection',
      date: '2024-11-01',
      cost: 50.00,
      mileage: 45200,
      technician: 'David Brown',
      status: 'scheduled',
      parts_used: []
    }
  ];

  const maintenanceAlerts: MaintenanceAlert[] = [
    {
      id: 1,
      vehicle_id: 2,
      type: 'service_due',
      severity: 'high',
      message: 'Service overdue by 2000 miles',
      due_date: '2024-11-20',
      estimated_cost: 150
    },
    {
      id: 2,
      vehicle_id: 1,
      type: 'inspection_due',
      severity: 'medium',
      message: 'Annual inspection due in 10 days',
      due_date: '2024-11-01',
      estimated_cost: 50
    }
  ];

  const getMaintenanceStatus = (score: number) => {
    if (score >= 90) return { status: 'excellent', color: 'bg-green-500', text: 'Excellent' };
    if (score >= 80) return { status: 'good', color: 'bg-blue-500', text: 'Good' };
    if (score >= 70) return { status: 'fair', color: 'bg-yellow-500', text: 'Fair' };
    return { status: 'poor', color: 'bg-red-500', text: 'Poor' };
  };

  const getSeverityColor = (severity: string) => {
    switch (severity) {
      case 'high': return 'bg-red-100 text-red-800 border-red-200';
      case 'medium': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
      case 'low': return 'bg-blue-100 text-blue-800 border-blue-200';
      default: return 'bg-gray-100 text-gray-800 border-gray-200';
    }
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'completed': return 'bg-green-100 text-green-800';
      case 'in_progress': return 'bg-blue-100 text-blue-800';
      case 'scheduled': return 'bg-yellow-100 text-yellow-800';
      case 'cancelled': return 'bg-red-100 text-red-800';
      default: return 'bg-gray-100 text-gray-800';
    }
  };

  const isServiceDue = (vehicle: Vehicle) => {
    const dueDate = new Date(vehicle.next_service_due);
    const today = new Date();
    const daysUntilDue = Math.ceil((dueDate.getTime() - today.getTime()) / (1000 * 3600 * 24));
    return daysUntilDue <= 30;
  };

  const filteredVehicles = vehicles.filter(vehicle => {
    const matchesSearch = vehicle.registration.toLowerCase().includes(searchTerm.toLowerCase()) ||
                         `${vehicle.make} ${vehicle.model}`.toLowerCase().includes(searchTerm.toLowerCase());
    const matchesFilter = filterStatus === 'all' || vehicle.status === filterStatus;
    return matchesSearch && matchesFilter;
  });

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex justify-between items-center">
        <div>
          <h2 className="text-2xl font-bold text-gray-900">Maintenance Tracker</h2>
          <p className="text-gray-600">Monitor vehicle maintenance schedules and service history</p>
        </div>
        <div className="flex gap-2">
          <Button variant="outline" size="sm">
            <Download className="h-4 w-4 mr-2" />
            Export Report
          </Button>
          <Button size="sm">
            <Plus className="h-4 w-4 mr-2" />
            Schedule Service
          </Button>
        </div>
      </div>

      {/* Maintenance Alerts */}
      {maintenanceAlerts.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <AlertTriangle className="h-5 w-5 text-amber-500" />
              Maintenance Alerts ({maintenanceAlerts.length})
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-3">
              {maintenanceAlerts.map((alert) => {
                const vehicle = vehicles.find(v => v.id === alert.vehicle_id);
                return (
                  <div key={alert.id} className="flex items-center justify-between p-3 border rounded-lg">
                    <div className="flex items-center gap-3">
                      <Badge className={getSeverityColor(alert.severity)}>
                        {alert.severity.toUpperCase()}
                      </Badge>
                      <div>
                        <p className="font-medium">{vehicle?.registration} - {vehicle?.make} {vehicle?.model}</p>
                        <p className="text-sm text-gray-600">{alert.message}</p>
                      </div>
                    </div>
                    <div className="flex items-center gap-2">
                      <div className="text-right">
                        <p className="text-sm text-gray-500">Due: {alert.due_date}</p>
                        {alert.estimated_cost && (
                          <p className="text-sm font-medium">${alert.estimated_cost}</p>
                        )}
                      </div>
                      <Button variant="outline" size="sm">
                        Schedule
                      </Button>
                    </div>
                  </div>
                );
              })}
            </div>
          </CardContent>
        </Card>
      )}

      <Tabs value={activeTab} onValueChange={setActiveTab}>
        <TabsList>
          <TabsTrigger value="overview">Overview</TabsTrigger>
          <TabsTrigger value="vehicles">Vehicle Details</TabsTrigger>
          <TabsTrigger value="records">Service Records</TabsTrigger>
          <TabsTrigger value="scheduler">Scheduler</TabsTrigger>
          <TabsTrigger value="analytics">Analytics</TabsTrigger>
        </TabsList>

        <TabsContent value="overview" className="space-y-6">
          {/* Summary Cards */}
          <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
            <Card>
              <CardContent className="p-4">
                <div className="flex items-center gap-2">
                  <Car className="h-5 w-5 text-blue-500" />
                  <div>
                    <p className="text-sm text-gray-600">Total Vehicles</p>
                    <p className="text-2xl font-bold">{vehicles.length}</p>
                  </div>
                </div>
              </CardContent>
            </Card>
            
            <Card>
              <CardContent className="p-4">
                <div className="flex items-center gap-2">
                  <CheckCircle className="h-5 w-5 text-green-500" />
                  <div>
                    <p className="text-sm text-gray-600">Up to Date</p>
                    <p className="text-2xl font-bold">
                      {vehicles.filter(v => !isServiceDue(v)).length}
                    </p>
                  </div>
                </div>
              </CardContent>
            </Card>
            
            <Card>
              <CardContent className="p-4">
                <div className="flex items-center gap-2">
                  <Clock className="h-5 w-5 text-amber-500" />
                  <div>
                    <p className="text-sm text-gray-600">Service Due</p>
                    <p className="text-2xl font-bold">
                      {vehicles.filter(v => isServiceDue(v)).length}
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
                    <p className="text-sm text-gray-600">Monthly Cost</p>
                    <p className="text-2xl font-bold">
                      ${maintenanceRecords
                        .filter(r => r.status === 'completed')
                        .reduce((sum, r) => sum + r.cost, 0)
                        .toFixed(0)}
                    </p>
                  </div>
                </div>
              </CardContent>
            </Card>
          </div>

          {/* Filters */}
          <Card>
            <CardContent className="p-4">
              <div className="flex gap-4 items-center">
                <div className="flex-1">
                  <Input
                    placeholder="Search vehicles..."
                    value={searchTerm}
                    onChange={(e) => setSearchTerm(e.target.value)}
                    className="max-w-sm"
                  />
                </div>
                <Select value={filterStatus} onValueChange={setFilterStatus}>
                  <SelectTrigger className="w-40">
                    <SelectValue placeholder="Filter by status" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="all">All Status</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="maintenance">In Maintenance</SelectItem>
                    <SelectItem value="out_of_service">Out of Service</SelectItem>
                  </SelectContent>
                </Select>
              </div>
            </CardContent>
          </Card>

          {/* Vehicles List */}
          <Card>
            <CardHeader>
              <CardTitle>Vehicle Maintenance Status</CardTitle>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {filteredVehicles.map((vehicle) => {
                  const maintenance = getMaintenanceStatus(vehicle.maintenance_score);
                  const serviceDue = isServiceDue(vehicle);
                  return (
                    <div key={vehicle.id} className="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50">
                      <div className="flex items-center gap-4">
                        <div className="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center">
                          <Car className="h-6 w-6 text-gray-600" />
                        </div>
                        <div>
                          <h3 className="font-medium">{vehicle.registration}</h3>
                          <p className="text-sm text-gray-600">
                            {vehicle.make} {vehicle.model} ({vehicle.year})
                          </p>
                          <p className="text-xs text-gray-500">
                            {vehicle.mileage.toLocaleString()} miles
                          </p>
                        </div>
                      </div>
                      
                      <div className="flex items-center gap-4">
                        <div className="text-right">
                          <p className="text-sm font-medium">Next Service</p>
                          <p className={`text-sm ${serviceDue ? 'text-red-600' : 'text-gray-600'}`}>
                            {vehicle.next_service_due}
                          </p>
                        </div>
                        
                        <div className="text-right">
                          <p className="text-sm font-medium">Maintenance Score</p>
                          <div className="flex items-center gap-2">
                            <Progress value={vehicle.maintenance_score} className="w-20" />
                            <span className="text-sm">{vehicle.maintenance_score}%</span>
                          </div>
                        </div>
                        
                        <Badge className={`${maintenance.color} text-white`}>
                          {maintenance.text}
                        </Badge>
                        
                        {serviceDue && (
                          <AlertTriangle className="h-5 w-5 text-amber-500" />
                        )}
                        
                        <Button 
                          variant="outline" 
                          size="sm"
                          onClick={() => setSelectedVehicle(vehicle)}
                        >
                          View Details
                        </Button>
                      </div>
                    </div>
                  );
                })}
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="vehicles" className="space-y-6">
          {selectedVehicle ? (
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center gap-2">
                  <Car className="h-5 w-5" />
                  {selectedVehicle.registration} - Maintenance Details
                </CardTitle>
              </CardHeader>
              <CardContent className="space-y-6">
                {/* Vehicle Info */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div>
                    <h4 className="font-medium mb-3">Vehicle Information</h4>
                    <div className="space-y-2">
                      <div className="flex justify-between">
                        <span className="text-gray-600">Make/Model:</span>
                        <span>{selectedVehicle.make} {selectedVehicle.model}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Year:</span>
                        <span>{selectedVehicle.year}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Current Mileage:</span>
                        <span>{selectedVehicle.mileage.toLocaleString()} miles</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Service Interval:</span>
                        <span>{selectedVehicle.service_interval.toLocaleString()} miles</span>
                      </div>
                    </div>
                  </div>
                  
                  <div>
                    <h4 className="font-medium mb-3">Maintenance Status</h4>
                    <div className="space-y-2">
                      <div className="flex justify-between">
                        <span className="text-gray-600">Last Service:</span>
                        <span>{selectedVehicle.last_service}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Next Service Due:</span>
                        <span className={isServiceDue(selectedVehicle) ? 'text-red-600' : ''}>
                          {selectedVehicle.next_service_due}
                        </span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Status:</span>
                        <Badge variant={selectedVehicle.status === 'active' ? 'default' : 'secondary'}>
                          {selectedVehicle.status.replace('_', ' ').toUpperCase()}
                        </Badge>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Recent Service History */}
                <div>
                  <h4 className="font-medium mb-3">Recent Service History</h4>
                  <div className="space-y-3">
                    {maintenanceRecords
                      .filter(record => record.vehicle_id === selectedVehicle.id)
                      .slice(0, 5)
                      .map((record) => (
                        <div key={record.id} className="flex items-center justify-between p-3 border rounded-lg">
                          <div>
                            <h5 className="font-medium">{record.description}</h5>
                            <p className="text-sm text-gray-600">
                              {record.date} • {record.mileage.toLocaleString()} miles • {record.technician}
                            </p>
                          </div>
                          <div className="flex items-center gap-2">
                            <span className="font-medium">${record.cost}</span>
                            <Badge className={getStatusColor(record.status)}>
                              {record.status.replace('_', ' ')}
                            </Badge>
                          </div>
                        </div>
                      ))}
                  </div>
                </div>
              </CardContent>
            </Card>
          ) : (
            <Card>
              <CardContent className="p-8 text-center">
                <Car className="h-12 w-12 text-gray-400 mx-auto mb-4" />
                <p className="text-gray-600">Select a vehicle from the overview to view detailed maintenance information</p>
              </CardContent>
            </Card>
          )}
        </TabsContent>

        <TabsContent value="records" className="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center gap-2">
                <FileText className="h-5 w-5" />
                Service Records
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {maintenanceRecords.map((record) => {
                  const vehicle = vehicles.find(v => v.id === record.vehicle_id);
                  return (
                    <div key={record.id} className="flex items-center justify-between p-4 border rounded-lg">
                      <div className="flex items-center gap-4">
                        <div className="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center">
                          <Wrench className="h-5 w-5 text-gray-600" />
                        </div>
                        <div>
                          <h4 className="font-medium">{record.description}</h4>
                          <p className="text-sm text-gray-600">
                            {vehicle?.registration} • {record.date} • {record.mileage.toLocaleString()} miles
                          </p>
                          <p className="text-xs text-gray-500">Technician: {record.technician}</p>
                        </div>
                      </div>
                      
                      <div className="flex items-center gap-4">
                        <div className="text-right">
                          <p className="font-medium">${record.cost}</p>
                          <p className="text-sm text-gray-600 capitalize">{record.type}</p>
                        </div>
                        
                        <Badge className={getStatusColor(record.status)}>
                          {record.status.replace('_', ' ')}
                        </Badge>
                        
                        <Button variant="outline" size="sm">
                          View Details
                        </Button>
                      </div>
                    </div>
                  );
                })}
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="scheduler" className="space-y-6">
          <MaintenanceScheduler />
        </TabsContent>

        <TabsContent value="analytics" className="space-y-6">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            {/* Cost Analysis */}
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center gap-2">
                  <DollarSign className="h-5 w-5" />
                  Cost Analysis
                </CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  <div className="flex justify-between items-center">
                    <span>Total Maintenance Cost</span>
                    <span className="font-bold text-lg">
                      ${maintenanceRecords.reduce((sum, r) => sum + r.cost, 0).toFixed(2)}
                    </span>
                  </div>
                  
                  <div className="space-y-2">
                    {['routine', 'repair', 'inspection', 'emergency'].map((type) => {
                      const records = maintenanceRecords.filter(r => r.type === type);
                      const cost = records.reduce((sum, r) => sum + r.cost, 0);
                      const percentage = maintenanceRecords.length > 0 ? 
                        (cost / maintenanceRecords.reduce((sum, r) => sum + r.cost, 0)) * 100 : 0;
                      
                      return (
                        <div key={type} className="flex items-center justify-between">
                          <span className="text-sm capitalize">{type}</span>
                          <div className="flex items-center gap-2">
                            <Progress value={percentage} className="w-20" />
                            <span className="text-sm font-medium w-16">${cost.toFixed(0)}</span>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>
              </CardContent>
            </Card>

            {/* Performance Metrics */}
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center gap-2">
                  <TrendingUp className="h-5 w-5" />
                  Performance Metrics
                </CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  <div>
                    <div className="flex justify-between items-center mb-2">
                      <span>Average Maintenance Score</span>
                      <span className="font-bold">
                        {Math.round(vehicles.reduce((sum, v) => sum + v.maintenance_score, 0) / vehicles.length)}%
                      </span>
                    </div>
                    <Progress 
                      value={vehicles.reduce((sum, v) => sum + v.maintenance_score, 0) / vehicles.length} 
                    />
                  </div>
                  
                  <div className="space-y-2">
                    <div className="flex justify-between">
                      <span className="text-sm">Vehicles with Excellent Score (90%+)</span>
                      <span className="text-sm font-medium">
                        {vehicles.filter(v => v.maintenance_score >= 90).length}
                      </span>
                    </div>
                    <div className="flex justify-between">
                      <span className="text-sm">Vehicles Needing Attention (&lt;70%)</span>
                      <span className="text-sm font-medium">
                        {vehicles.filter(v => v.maintenance_score < 70).length}
                      </span>
                    </div>
                    <div className="flex justify-between">
                      <span className="text-sm">Average Service Interval</span>
                      <span className="text-sm font-medium">
                        {Math.round(vehicles.reduce((sum, v) => sum + v.service_interval, 0) / vehicles.length).toLocaleString()} miles
                      </span>
                    </div>
                  </div>
                </div>
              </CardContent>
            </Card>
          </div>
        </TabsContent>
      </Tabs>
    </div>
  );
};

export default MaintenanceTracker;