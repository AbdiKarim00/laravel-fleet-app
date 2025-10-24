import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { 
  AlertTriangle, 
  CheckCircle, 
  Clock, 
  Users, 
  FileText, 
  Calendar,
  TrendingUp,
  Wrench
} from 'lucide-react';

interface ComplianceDashboardProps {
  onNavigateToCompliance: () => void;
  onNavigateToMaintenance: () => void;
}

const ComplianceDashboard: React.FC<ComplianceDashboardProps> = ({
  onNavigateToCompliance,
  onNavigateToMaintenance
}) => {
  // Mock data - replace with actual API calls
  const complianceData = {
    drivers: {
      total: 24,
      compliant: 18,
      expiring_soon: 4,
      expired: 2,
      average_score: 82
    },
    vehicles: {
      total: 45,
      up_to_date: 38,
      service_due: 5,
      overdue: 2,
      average_score: 88
    },
    alerts: [
      {
        id: 1,
        type: 'driver_license',
        severity: 'high',
        message: 'John Smith - License expires in 5 days',
        due_date: '2024-10-26'
      },
      {
        id: 2,
        type: 'vehicle_service',
        severity: 'medium',
        message: 'ABC-123 - Service overdue by 1000 miles',
        due_date: '2024-10-15'
      },
      {
        id: 3,
        type: 'training',
        severity: 'medium',
        message: 'Safety training due for 8 drivers',
        due_date: '2024-11-01'
      }
    ],
    upcoming_events: [
      {
        id: 1,
        type: 'training',
        title: 'Defensive Driving Course',
        date: '2024-11-15',
        attendees: 12
      },
      {
        id: 2,
        type: 'inspection',
        title: 'Fleet Safety Inspection',
        date: '2024-11-20',
        vehicles: 8
      },
      {
        id: 3,
        type: 'maintenance',
        title: 'Scheduled Maintenance Block',
        date: '2024-11-25',
        vehicles: 15
      }
    ]
  };

  const getSeverityColor = (severity: string) => {
    switch (severity) {
      case 'high': return 'bg-red-100 text-red-800 border-red-200';
      case 'medium': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
      case 'low': return 'bg-blue-100 text-blue-800 border-blue-200';
      default: return 'bg-gray-100 text-gray-800 border-gray-200';
    }
  };

  const getComplianceColor = (percentage: number) => {
    if (percentage >= 90) return 'text-green-600';
    if (percentage >= 80) return 'text-blue-600';
    if (percentage >= 70) return 'text-yellow-600';
    return 'text-red-600';
  };

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex justify-between items-center">
        <h3 className="text-lg font-semibold text-gray-900">Compliance & Maintenance Overview</h3>
        <div className="flex gap-2">
          <Button variant="outline" size="sm" onClick={onNavigateToCompliance}>
            <Users className="h-4 w-4 mr-2" />
            Driver Compliance
          </Button>
          <Button variant="outline" size="sm" onClick={onNavigateToMaintenance}>
            <Wrench className="h-4 w-4 mr-2" />
            Maintenance
          </Button>
        </div>
      </div>

      {/* Summary Cards */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
        <Card>
          <CardContent className="p-4">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Driver Compliance</p>
                <p className={`text-2xl font-bold ${getComplianceColor((complianceData.drivers.compliant / complianceData.drivers.total) * 100)}`}>
                  {Math.round((complianceData.drivers.compliant / complianceData.drivers.total) * 100)}%
                </p>
                <p className="text-xs text-gray-500">
                  {complianceData.drivers.compliant}/{complianceData.drivers.total} compliant
                </p>
              </div>
              <Users className="h-8 w-8 text-blue-500" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="p-4">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Vehicle Maintenance</p>
                <p className={`text-2xl font-bold ${getComplianceColor((complianceData.vehicles.up_to_date / complianceData.vehicles.total) * 100)}`}>
                  {Math.round((complianceData.vehicles.up_to_date / complianceData.vehicles.total) * 100)}%
                </p>
                <p className="text-xs text-gray-500">
                  {complianceData.vehicles.up_to_date}/{complianceData.vehicles.total} up to date
                </p>
              </div>
              <Wrench className="h-8 w-8 text-green-500" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="p-4">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Active Alerts</p>
                <p className="text-2xl font-bold text-amber-600">
                  {complianceData.alerts.length}
                </p>
                <p className="text-xs text-gray-500">
                  {complianceData.alerts.filter(a => a.severity === 'high').length} high priority
                </p>
              </div>
              <AlertTriangle className="h-8 w-8 text-amber-500" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="p-4">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Upcoming Events</p>
                <p className="text-2xl font-bold text-purple-600">
                  {complianceData.upcoming_events.length}
                </p>
                <p className="text-xs text-gray-500">Next 30 days</p>
              </div>
              <Calendar className="h-8 w-8 text-purple-500" />
            </div>
          </CardContent>
        </Card>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Compliance Alerts */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <AlertTriangle className="h-5 w-5 text-amber-500" />
              Priority Alerts
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-3">
              {complianceData.alerts.slice(0, 5).map((alert) => (
                <div key={alert.id} className="flex items-center justify-between p-3 border rounded-lg">
                  <div className="flex items-center gap-3">
                    <Badge className={getSeverityColor(alert.severity)}>
                      {alert.severity.toUpperCase()}
                    </Badge>
                    <div>
                      <p className="text-sm font-medium">{alert.message}</p>
                      <p className="text-xs text-gray-500">Due: {alert.due_date}</p>
                    </div>
                  </div>
                  <Button variant="outline" size="sm">
                    Action
                  </Button>
                </div>
              ))}
              {complianceData.alerts.length === 0 && (
                <div className="text-center py-4">
                  <CheckCircle className="h-8 w-8 text-green-500 mx-auto mb-2" />
                  <p className="text-sm text-gray-600">No active alerts</p>
                </div>
              )}
            </div>
          </CardContent>
        </Card>

        {/* Upcoming Events */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Calendar className="h-5 w-5 text-purple-500" />
              Upcoming Events
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-3">
              {complianceData.upcoming_events.map((event) => (
                <div key={event.id} className="flex items-center justify-between p-3 border rounded-lg">
                  <div className="flex items-center gap-3">
                    <div className="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                      {event.type === 'training' && <Users className="h-5 w-5 text-purple-600" />}
                      {event.type === 'inspection' && <FileText className="h-5 w-5 text-purple-600" />}
                      {event.type === 'maintenance' && <Wrench className="h-5 w-5 text-purple-600" />}
                    </div>
                    <div>
                      <p className="text-sm font-medium">{event.title}</p>
                      <p className="text-xs text-gray-500">
                        {event.date} • {event.attendees ? `${event.attendees} attendees` : `${event.vehicles} vehicles`}
                      </p>
                    </div>
                  </div>
                  <Button variant="outline" size="sm">
                    View
                  </Button>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      </div>

      {/* Performance Metrics */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <TrendingUp className="h-5 w-5 text-blue-500" />
              Driver Performance Trends
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              <div>
                <div className="flex justify-between items-center mb-2">
                  <span className="text-sm">Average Compliance Score</span>
                  <span className="text-sm font-medium">{complianceData.drivers.average_score}%</span>
                </div>
                <Progress value={complianceData.drivers.average_score} />
              </div>
              
              <div className="grid grid-cols-3 gap-4 text-center">
                <div>
                  <p className="text-lg font-bold text-green-600">{complianceData.drivers.compliant}</p>
                  <p className="text-xs text-gray-600">Compliant</p>
                </div>
                <div>
                  <p className="text-lg font-bold text-yellow-600">{complianceData.drivers.expiring_soon}</p>
                  <p className="text-xs text-gray-600">Expiring Soon</p>
                </div>
                <div>
                  <p className="text-lg font-bold text-red-600">{complianceData.drivers.expired}</p>
                  <p className="text-xs text-gray-600">Expired</p>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Wrench className="h-5 w-5 text-green-500" />
              Maintenance Performance
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              <div>
                <div className="flex justify-between items-center mb-2">
                  <span className="text-sm">Average Maintenance Score</span>
                  <span className="text-sm font-medium">{complianceData.vehicles.average_score}%</span>
                </div>
                <Progress value={complianceData.vehicles.average_score} />
              </div>
              
              <div className="grid grid-cols-3 gap-4 text-center">
                <div>
                  <p className="text-lg font-bold text-green-600">{complianceData.vehicles.up_to_date}</p>
                  <p className="text-xs text-gray-600">Up to Date</p>
                </div>
                <div>
                  <p className="text-lg font-bold text-yellow-600">{complianceData.vehicles.service_due}</p>
                  <p className="text-xs text-gray-600">Service Due</p>
                </div>
                <div>
                  <p className="text-lg font-bold text-red-600">{complianceData.vehicles.overdue}</p>
                  <p className="text-xs text-gray-600">Overdue</p>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  );
};

export default ComplianceDashboard;