import React, { useState } from 'react';
import { InputField } from '@/components/auth';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { Shield, FileText, AlertCircle } from 'lucide-react';

interface AccessDetailsStepProps {
    data: any;
    errors: Record<string, string>;
    requestTypes: Record<string, string>;
    priorities: Record<string, string>;
    onChange: (updates: any) => void;
}

export const AccessDetailsStep: React.FC<AccessDetailsStepProps> = ({
    data,
    errors,
    requestTypes,
    priorities,
    onChange,
}) => {
    const [characterCount, setCharacterCount] = useState(data.business_justification?.length || 0);
    const [techCharacterCount, setTechCharacterCount] = useState(data.technical_requirements?.length || 0);

    const getPriorityColor = (priority: string) => {
        switch (priority) {
            case 'urgent': return 'bg-red-100 text-red-800 border-red-200';
            case 'high': return 'bg-orange-100 text-orange-800 border-orange-200';
            case 'medium': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
            case 'low': return 'bg-green-100 text-green-800 border-green-200';
            default: return 'bg-gray-100 text-gray-800 border-gray-200';
        }
    };

    return (
        <div className="space-y-6">
            <div className="text-center mb-6">
                <div className="inline-flex items-center justify-center w-12 h-12 bg-purple-100 rounded-full mb-4">
                    <Shield className="w-6 h-6 text-purple-600" />
                </div>
                <h3 className="text-lg font-semibold text-gray-900 mb-2">Access Details</h3>
                <p className="text-gray-600">
                    Specify what type of access you need and provide justification.
                </p>
            </div>

            <div className="space-y-4">
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <Label htmlFor="request_type">Request Type *</Label>
                        <Select 
                            value={data.request_type} 
                            onValueChange={(value) => onChange({ request_type: value })}
                        >
                            <SelectTrigger 
                                className={errors.request_type ? 'border-red-300' : ''}
                                style={{ backgroundColor: '#ffffff', opacity: 1, backgroundImage: 'none' }}
                            >
                                <SelectValue placeholder="Select request type" />
                            </SelectTrigger>
                            <SelectContent style={{ backgroundColor: '#ffffff', opacity: 1 }}>
                                {Object.entries(requestTypes).map(([key, label]) => (
                                    <SelectItem key={key} value={key} style={{ backgroundColor: '#ffffff', opacity: 1 }}>
                                        {label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {errors.request_type && <p className="text-sm text-red-600 mt-1">{errors.request_type}</p>}
                    </div>

                    <div>
                        <Label htmlFor="priority">Priority *</Label>
                        <Select 
                            value={data.priority} 
                            onValueChange={(value) => onChange({ priority: value })}
                        >
                            <SelectTrigger style={{ backgroundColor: '#ffffff', opacity: 1, backgroundImage: 'none' }}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent style={{ backgroundColor: '#ffffff', opacity: 1 }}>
                                {Object.entries(priorities).map(([key, label]) => (
                                    <SelectItem key={key} value={key} style={{ backgroundColor: '#ffffff', opacity: 1 }}>
                                        <div className="flex items-center">
                                            <Badge className={`mr-2 ${getPriorityColor(key)}`}>
                                                {label}
                                            </Badge>
                                        </div>
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div>
                    <Label htmlFor="requested_role">Requested Role/Access *</Label>
                    <Select 
                        value={data.requested_role} 
                        onValueChange={(value) => onChange({ requested_role: value })}
                    >
                        <SelectTrigger 
                            className={errors.requested_role ? 'border-red-300' : ''}
                            style={{ backgroundColor: '#ffffff', opacity: 1, backgroundImage: 'none' }}
                        >
                            <SelectValue placeholder="Select a role" />
                        </SelectTrigger>
                        <SelectContent style={{ backgroundColor: '#ffffff', opacity: 1 }}>
                            <SelectItem value="fleet_manager" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Fleet Manager</SelectItem>
                            <SelectItem value="system_administrator" style={{ backgroundColor: '#ffffff', opacity: 1 }}>System Administrator</SelectItem>
                            <SelectItem value="read_only_user" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Read-Only User</SelectItem>
                            <SelectItem value="data_analyst" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Data Analyst</SelectItem>
                            <SelectItem value="maintenance_supervisor" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Maintenance Supervisor</SelectItem>
                            <SelectItem value="dispatcher" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Dispatcher</SelectItem>
                            <SelectItem value="finance_officer" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Finance Officer</SelectItem>
                            <SelectItem value="audit_officer" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Audit Officer</SelectItem>
                            <SelectItem value="department_head" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Department Head</SelectItem>
                            <SelectItem value="guest_user" style={{ backgroundColor: '#ffffff', opacity: 1 }}>Guest User</SelectItem>
                        </SelectContent>
                    </Select>
                    {errors.requested_role && <p className="text-sm text-red-600 mt-1">{errors.requested_role}</p>}
                </div>

                <div>
                    <Label htmlFor="business_justification">Business Justification *</Label>
                    <Textarea
                        id="business_justification"
                        value={data.business_justification}
                        onChange={(e) => {
                            const value = e.target.value;
                            onChange({ business_justification: value });
                            setCharacterCount(value.length);
                        }}
                        className={errors.business_justification ? 'border-red-300' : ''}
                        placeholder="Explain why you need this access and how it relates to your job responsibilities..."
                        rows={4}
                        maxLength={2000}
                    />
                    <div className="flex justify-between items-center mt-1">
                        {errors.business_justification && (
                            <p className="text-sm text-red-600">{errors.business_justification}</p>
                        )}
                        <p className="text-sm text-gray-500 ml-auto">{characterCount}/2000 characters</p>
                    </div>
                </div>

                <div>
                    <Label htmlFor="technical_requirements">Technical Requirements</Label>
                    <Textarea
                        id="technical_requirements"
                        value={data.technical_requirements}
                        onChange={(e) => {
                            const value = e.target.value;
                            onChange({ technical_requirements: value });
                            setTechCharacterCount(value.length);
                        }}
                        placeholder="Any specific technical requirements or system access needs..."
                        rows={3}
                        maxLength={1000}
                    />
                    <p className="text-sm text-gray-500 mt-1">{techCharacterCount}/1000 characters</p>
                </div>
            </div>

            <div className="bg-amber-50 border border-amber-200 rounded-md p-4">
                <div className="flex">
                    <div className="flex-shrink-0">
                        <AlertCircle className="h-5 w-5 text-amber-400" />
                    </div>
                    <div className="ml-3">
                        <h3 className="text-sm font-medium text-amber-800">
                            Important Guidelines
                        </h3>
                        <div className="mt-2 text-sm text-amber-700">
                            <ul className="list-disc list-inside space-y-1">
                                <li>Provide clear business justification for your access request</li>
                                <li>Specify the minimum level of access required for your role</li>
                                <li>Include any specific systems or modules you need access to</li>
                                <li>Higher priority requests require additional approval levels</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};