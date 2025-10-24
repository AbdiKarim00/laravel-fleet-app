import React, { useState } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { 
  AlertTriangle, 
  CheckCircle, 
  Clock, 
  FileText, 
  User, 
  Calendar,
  Award,
  TrendingUp,
  Download
} from 'lucide-react';

interface Driver {
  id: number;
  name: string;
  employee_id: string;
  license_number: string;
  license_expiry: string;
  medical_expiry: string;
  training_status: 'current' | 'expired' | 'due_soon';
  compliance_score: number;
  violations: number;
  last_assessment: string;
  certifications: string[];
  performance_metrics: {
    safety_score: number;
    punctuality: number;
    vehicle_care: number;
    fuel_efficiency: number;
  };
}

interface ComplianceAlert {
  id: number;
  driver_id: number;
  type: 'license_expiry' | 'medical_expiry' | 'training_due' | 'violation';
  severity: 'high' | 'medium' | 'low';
  message: string;
  due_date: string;
  status: 'pending' | 'acknowledged' | 'resolved';
}

const DriverCompliance: React.FC = () => {
  const [selectedDriver, setSelectedDriver] = useState<Driver | null>(null);
  const [activeTab, setActiveTab] = useState('overview');

  // Mock data - replace with actual API calls
  const drivers: Driver[] = [
    {
      id: 1,
      name: 'John Smith',
      employee_id: 'EMP001',
      license_number: 'DL123456789',
      license_expiry: '2024-12-15',
      medical_expiry: '2024-11-30',
      training_status: 'due_soon',
      compliance_score: 85,
      violations: 2,
      last_assessment: '2024-09-15',
      certifications: ['Defensive Driving', 'First Aid', 'Heavy Vehicle'],
      performance_metrics: {
        safety_score: 92,
        punctuality: 88,
        vehicle_care: 85,
        fuel_efficiency: 78
      }
    },
    {
      id: 2,
      name: 'Sarah Johnson',
      employee_id: 'EMP002',
      license_number: 'DL987654321',
      license_expiry: '2025-06-20',
      medical_expiry: '2024-10-25',
      training_status: 'expired',
      compliance_score: 72,
      violations: 4,
      last_assessment: '2024-08-10',
      certifications: ['Defensive Driving', 'Emergency Response'],
      performance_metrics: {
        safety_score: 76,
        punctuality: 82,
        vehicle_care: 79,
        fuel_efficiency: 85
      }
    }
  ];

  const complianceAlerts: ComplianceAlert[] = [
    {
      id: 1,
      driver_id: 1,
      type: 'medical_expiry',
      severity: 'high',
      message: 'Medical certificate expires in 10 days',
      due_date: '2024-11-30',
      status: 'pending'
    },
    {
      id: 2,
      driver_id: 2,
      type: 'training_due',
      severity: 'medium',
      message: 'Annual safety training overdue',
      due_date: '2024-10-01',
      status: 'acknowledged'
    }
  ];

  const getComplianceStatus = (score: number) => {
    if (score >= 90) return { status: 'excellent', color: 'bg-green-500', text: 'Excellent' };
    if (score >= 80) return { status: 'good', color: 'bg-blue-500', text: 'Good' };
    if (score >= 70) return { status: 'fair', color: 'bg-yellow-500', text: 'Fair' };
    return { status: 'poor', color: 'bg-red-500', text: 'Needs Attention' };
  };

  const getSeverityColor = (severity: string) => {
    switch (severity) {
      case 'high': return 'bg-red-100 text-red-800 border-red-200';
      case 'medium': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
      case 'low': return 'bg-blue-100 text-blue-800 border-blue-200';
      default: return 'bg-gray-100 text-gray-800 border-gray-200';
    }
  };

  const isExpiringSoon = (date: string) => {
    const expiryDate = new Date(date);
    const today = new Date();
    const daysUntilExpiry = Math.ceil((expiryDate.getTime() - today.getTime()) / (1000 * 3600 * 24));
    return daysUntilExpiry <= 30;
  };

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex justify-between items-center">
        <div>
          <h2 className="text-2xl font-bold text-gray-900">Driver Compliance</h2>
          <p className="text-gray-600">Monitor driver certifications, training, and performance</p>
        </div>
        <div className="flex gap-2">
          <Button variant="outline" size="sm">
            <Download className="h-4 w-4 mr-2" />
            Export Report
          </Button>
          <Button size="sm">
            Schedule Assessment
          </Button>
        </div>
      </div>

      {/* Compliance Alerts */}
      {complianceAlerts.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <AlertTriangle className="h-5 w-5 text-amber-500" />
              Compliance Alerts ({complianceAlerts.length})
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-3">
              {complianceAlerts.map((alert) => {
                const driver = drivers.find(d => d.id === alert.driver_id);
                return (
                  <div key={alert.id} className="flex items-center justify-between p-3 border rounded-lg">
                    <div className="flex items-center gap-3">
                      <Badge className={getSeverityColor(alert.severity)}>
                        {alert.severity.toUpperCase()}
                      </Badge>
                      <div>
                        <p className="font-medium">{driver?.name}</p>
                        <p className="text-sm text-gray-600">{alert.message}</p>
                      </div>
                    </div>
                    <div className="flex items-center gap-2">
                      <span className="text-sm text-gray-500">Due: {alert.due_date}</span>
                      <Button variant="outline" size="sm">
                        {alert.status === 'pending' ? 'Acknowledge' : 'View'}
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
          <TabsTrigger value="drivers">Driver Details</TabsTrigger>
          <TabsTrigger value="performance">Performance</TabsTrigger>
          <TabsTrigger value="training">Training</TabsTrigger>
        </TabsList>

        <TabsContent value="overview" className="space-y-6">
          {/* Summary Cards */}
          <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
            <Card>
              <CardContent className="p-4">
                <div className="flex items-center gap-2">
                  <User className="h-5 w-5 text-blue-500" />
                  <div>
                    <p className="text-sm text-gray-600">Total Drivers</p>
                    <p className="text-2xl font-bold">{drivers.length}</p>
                  </div>
                </div>
              </CardContent>
            </Card>
            
            <Card>
              <CardContent className="p-4">
                <div className="flex items-center gap-2">
                  <CheckCircle className="h-5 w-5 text-green-500" />
                  <div>
                    <p className="text-sm text-gray-600">Compliant</p>
                    <p className="text-2xl font-bold">
                      {drivers.filter(d => d.compliance_score >= 80).length}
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
                    <p className="text-sm text-gray-600">Alerts</p>
                    <p className="text-2xl font-bold">{complianceAlerts.length}</p>
                  </div>
                </div>
              </CardContent>
            </Card>
            
            <Card>
              <CardContent className="p-4">
                <div className="flex items-center gap-2">
                  <Clock className="h-5 w-5 text-red-500" />
                  <div>
                    <p className="text-sm text-gray-600">Expiring Soon</p>
                    <p className="text-2xl font-bold">
                      {drivers.filter(d => 
                        isExpiringSoon(d.license_expiry) || isExpiringSoon(d.medical_expiry)
                      ).length}
                    </p>
                  </div>
                </div>
              </CardContent>
            </Card>
          </div>

          {/* Drivers List */}
          <Card>
            <CardHeader>
              <CardTitle>Driver Compliance Status</CardTitle>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {drivers.map((driver) => {
                  const compliance = getComplianceStatus(driver.compliance_score);
                  return (
                    <div key={driver.id} className="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50">
                      <div className="flex items-center gap-4">
                        <div className="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center">
                          <User className="h-6 w-6 text-gray-600" />
                        </div>
                        <div>
                          <h3 className="font-medium">{driver.name}</h3>
                          <p className="text-sm text-gray-600">{driver.employee_id}</p>
                        </div>
                      </div>
                      
                      <div className="flex items-center gap-4">
                        <div className="text-right">
                          <p className="text-sm font-medium">Compliance Score</p>
                          <div className="flex items-center gap-2">
                            <Progress value={driver.compliance_score} className="w-20" />
                            <span className="text-sm">{driver.compliance_score}%</span>
                          </div>
                        </div>
                        
                        <Badge className={`${compliance.color} text-white`}>
                          {compliance.text}
                        </Badge>
                        
                        <Button 
                          variant="outline" 
                          size="sm"
                          onClick={() => setSelectedDriver(driver)}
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

        <TabsContent value="drivers" className="space-y-6">
          {selectedDriver ? (
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center gap-2">
                  <User className="h-5 w-5" />
                  {selectedDriver.name} - Detailed Profile
                </CardTitle>
              </CardHeader>
              <CardContent className="space-y-6">
                {/* Basic Info */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div>
                    <h4 className="font-medium mb-3">Personal Information</h4>
                    <div className="space-y-2">
                      <div className="flex justify-between">
                        <span className="text-gray-600">Employee ID:</span>
                        <span>{selectedDriver.employee_id}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">License Number:</span>
                        <span>{selectedDriver.license_number}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Violations:</span>
                        <span>{selectedDriver.violations}</span>
                      </div>
                    </div>
                  </div>
                  
                  <div>
                    <h4 className="font-medium mb-3">Compliance Status</h4>
                    <div className="space-y-2">
                      <div className="flex justify-between items-center">
                        <span className="text-gray-600">License Expiry:</span>
                        <div className="flex items-center gap-2">
                          <span>{selectedDriver.license_expiry}</span>
                          {isExpiringSoon(selectedDriver.license_expiry) && (
                            <AlertTriangle className="h-4 w-4 text-amber-500" />
                          )}
                        </div>
                      </div>
                      <div className="flex justify-between items-center">
                        <span className="text-gray-600">Medical Expiry:</span>
                        <div className="flex items-center gap-2">
                          <span>{selectedDriver.medical_expiry}</span>
                          {isExpiringSoon(selectedDriver.medical_expiry) && (
                            <AlertTriangle className="h-4 w-4 text-amber-500" />
                          )}
                        </div>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Training Status:</span>
                        <Badge variant={selectedDriver.training_status === 'current' ? 'default' : 'destructive'}>
                          {selectedDriver.training_status.replace('_', ' ').toUpperCase()}
                        </Badge>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Performance Metrics */}
                <div>
                  <h4 className="font-medium mb-3">Performance Metrics</h4>
                  <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                    {Object.entries(selectedDriver.performance_metrics).map(([key, value]) => (
                      <div key={key} className="text-center">
                        <p className="text-sm text-gray-600 mb-1">
                          {key.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}
                        </p>
                        <div className="relative">
                          <Progress value={value} className="mb-1" />
                          <span className="text-sm font-medium">{value}%</span>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Certifications */}
                <div>
                  <h4 className="font-medium mb-3">Certifications</h4>
                  <div className="flex flex-wrap gap-2">
                    {selectedDriver.certifications.map((cert, index) => (
                      <Badge key={index} variant="outline" className="flex items-center gap-1">
                        <Award className="h-3 w-3" />
                        {cert}
                      </Badge>
                    ))}
                  </div>
                </div>
              </CardContent>
            </Card>
          ) : (
            <Card>
              <CardContent className="p-8 text-center">
                <User className="h-12 w-12 text-gray-400 mx-auto mb-4" />
                <p className="text-gray-600">Select a driver from the overview to view detailed information</p>
              </CardContent>
            </Card>
          )}
        </TabsContent>

        <TabsContent value="performance" className="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center gap-2">
                <TrendingUp className="h-5 w-5" />
                Performance Analytics
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {/* Average Scores */}
                <div>
                  <h4 className="font-medium mb-4">Average Performance Scores</h4>
                  <div className="space-y-3">
                    {['safety_score', 'punctuality', 'vehicle_care', 'fuel_efficiency'].map((metric) => {
                      const avg = Math.round(
                        drivers.reduce((sum, driver) => sum + driver.performance_metrics[metric as keyof typeof driver.performance_metrics], 0) / drivers.length
                      );
                      return (
                        <div key={metric} className="flex items-center justify-between">
                          <span className="text-sm capitalize">
                            {metric.replace('_', ' ')}
                          </span>
                          <div className="flex items-center gap-2">
                            <Progress value={avg} className="w-24" />
                            <span className="text-sm font-medium w-10">{avg}%</span>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>

                {/* Compliance Distribution */}
                <div>
                  <h4 className="font-medium mb-4">Compliance Distribution</h4>
                  <div className="space-y-3">
                    {[
                      { range: '90-100%', count: drivers.filter(d => d.compliance_score >= 90).length, color: 'bg-green-500' },
                      { range: '80-89%', count: drivers.filter(d => d.compliance_score >= 80 && d.compliance_score < 90).length, color: 'bg-blue-500' },
                      { range: '70-79%', count: drivers.filter(d => d.compliance_score >= 70 && d.compliance_score < 80).length, color: 'bg-yellow-500' },
                      { range: 'Below 70%', count: drivers.filter(d => d.compliance_score < 70).length, color: 'bg-red-500' }
                    ].map((item) => (
                      <div key={item.range} className="flex items-center justify-between">
                        <span className="text-sm">{item.range}</span>
                        <div className="flex items-center gap-2">
                          <div className={`w-16 h-2 ${item.color} rounded`} 
                               style={{ width: `${(item.count / drivers.length) * 100}%` }} />
                          <span className="text-sm font-medium w-8">{item.count}</span>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </TabsContent>

        <TabsContent value="training" className="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center gap-2">
                <FileText className="h-5 w-5" />
                Training Management
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                <div className="flex justify-between items-center">
                  <h4 className="font-medium">Upcoming Training Sessions</h4>
                  <Button size="sm">Schedule Training</Button>
                </div>
                
                <div className="space-y-3">
                  {[
                    { title: 'Defensive Driving Refresher', date: '2024-11-15', attendees: 8, status: 'scheduled' },
                    { title: 'Emergency Response Training', date: '2024-11-22', attendees: 12, status: 'open' },
                    { title: 'Vehicle Maintenance Workshop', date: '2024-12-05', attendees: 6, status: 'planning' }
                  ].map((session, index) => (
                    <div key={index} className="flex items-center justify-between p-3 border rounded-lg">
                      <div>
                        <h5 className="font-medium">{session.title}</h5>
                        <p className="text-sm text-gray-600">
                          {session.date} • {session.attendees} attendees
                        </p>
                      </div>
                      <Badge variant={session.status === 'scheduled' ? 'default' : 'outline'}>
                        {session.status}
                      </Badge>
                    </div>
                  ))}
                </div>
              </div>
            </CardContent>
          </Card>
        </TabsContent>
      </Tabs>
    </div>
  );
};

export default DriverCompliance;