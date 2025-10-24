import React from 'react';
import { Badge } from '@/components/ui/badge';
import { CheckCircle, User, Shield, Calendar, FileText, Mail } from 'lucide-react';

interface ReviewStepProps {
    data: any;
    systemInfo: any;
    requestTypes: Record<string, string>;
    priorities: Record<string, string>;
    securityClearances: Record<string, string>;
}

export const ReviewStep: React.FC<ReviewStepProps> = ({
    data,
    systemInfo,
    requestTypes,
    priorities,
    securityClearances,
}) => {
    const getPriorityColor = (priority: string) => {
        switch (priority) {
            case 'urgent': return 'bg-red-100 text-red-800 border-red-200';
            case 'high': return 'bg-orange-100 text-orange-800 border-orange-200';
            case 'medium': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
            case 'low': return 'bg-green-100 text-green-800 border-green-200';
            default: return 'bg-gray-100 text-gray-800 border-gray-200';
        }
    };

    const formatDate = (dateString: string) => {
        if (!dateString) return 'Not specified';
        return new Date(dateString).toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    };

    return (
        <div className="space-y-6">
            <div className="text-center mb-6">
                <div className="inline-flex items-center justify-center w-12 h-12 bg-green-100 rounded-full mb-4">
                    <CheckCircle className="w-6 h-6 text-green-600" />
                </div>
                <h3 className="text-lg font-semibold text-gray-900 mb-2">Review & Submit</h3>
                <p className="text-gray-600">
                    Please review your access request details before submitting.
                </p>
            </div>

            <div className="space-y-6">
                {/* Personal Information */}
                <div className="bg-white border border-gray-200 rounded-lg p-4">
                    <h4 className="text-md font-semibold text-gray-900 mb-3 flex items-center">
                        <User className="w-4 h-4 mr-2" />
                        Personal Information
                    </h4>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <span className="text-gray-600">Name:</span>
                            <span className="ml-2 font-medium">{data.name}</span>
                        </div>
                        <div>
                            <span className="text-gray-600">Email:</span>
                            <span className="ml-2 font-medium">{data.email}</span>
                        </div>
                        <div>
                            <span className="text-gray-600">Personal Number:</span>
                            <span className="ml-2 font-medium">{data.personal_number}</span>
                        </div>
                        <div>
                            <span className="text-gray-600">Phone:</span>
                            <span className="ml-2 font-medium">{data.phone}</span>
                        </div>
                        <div>
                            <span className="text-gray-600">Job Group:</span>
                            <span className="ml-2 font-medium">{data.job_group}</span>
                        </div>
                        <div>
                            <span className="text-gray-600">Position:</span>
                            <span className="ml-2 font-medium">{data.position}</span>
                        </div>
                        <div className="md:col-span-2">
                            <span className="text-gray-600">Department:</span>
                            <span className="ml-2 font-medium">{data.department}</span>
                        </div>
                    </div>
                </div>

                {/* Access Details */}
                <div className="bg-white border border-gray-200 rounded-lg p-4">
                    <h4 className="text-md font-semibold text-gray-900 mb-3 flex items-center">
                        <Shield className="w-4 h-4 mr-2" />
                        Access Details
                    </h4>
                    <div className="space-y-3 text-sm">
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <span className="text-gray-600">Request Type:</span>
                                <span className="ml-2 font-medium">{requestTypes[data.request_type]}</span>
                            </div>
                            <div>
                                <span className="text-gray-600">Priority:</span>
                                <Badge className={`ml-2 ${getPriorityColor(data.priority)}`}>
                                    {priorities[data.priority]}
                                </Badge>
                            </div>
                        </div>
                        <div>
                            <span className="text-gray-600">Requested Role:</span>
                            <span className="ml-2 font-medium">{data.requested_role}</span>
                        </div>
                        <div>
                            <span className="text-gray-600 block mb-1">Business Justification:</span>
                            <div className="bg-gray-50 p-3 rounded border text-gray-800">
                                {data.business_justification}
                            </div>
                        </div>
                        {data.technical_requirements && (
                            <div>
                                <span className="text-gray-600 block mb-1">Technical Requirements:</span>
                                <div className="bg-gray-50 p-3 rounded border text-gray-800">
                                    {data.technical_requirements}
                                </div>
                            </div>
                        )}
                    </div>
                </div>

                {/* Timeline & Security */}
                <div className="bg-white border border-gray-200 rounded-lg p-4">
                    <h4 className="text-md font-semibold text-gray-900 mb-3 flex items-center">
                        <Calendar className="w-4 h-4 mr-2" />
                        Timeline & Security
                    </h4>
                    <div className="space-y-3 text-sm">
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <span className="text-gray-600">Start Date:</span>
                                <span className="ml-2 font-medium">{formatDate(data.requested_start_date)}</span>
                            </div>
                            <div>
                                <span className="text-gray-600">End Date:</span>
                                <span className="ml-2 font-medium">
                                    {data.is_temporary ? formatDate(data.requested_end_date) : 'Permanent'}
                                </span>
                            </div>
                        </div>
                        <div>
                            <span className="text-gray-600">Security Clearance:</span>
                            <span className="ml-2 font-medium">{securityClearances[data.security_clearance_required]}</span>
                        </div>
                        <div>
                            <span className="text-gray-600">Approvals Required:</span>
                            <div className="ml-2 space-y-1">
                                {data.manager_approval_required && (
                                    <div className="flex items-center">
                                        <CheckCircle className="w-3 h-3 text-green-500 mr-1" />
                                        <span className="text-sm">Manager approval</span>
                                    </div>
                                )}
                                {data.security_team_approval_required && (
                                    <div className="flex items-center">
                                        <CheckCircle className="w-3 h-3 text-green-500 mr-1" />
                                        <span className="text-sm">Security team approval</span>
                                    </div>
                                )}
                                {!data.manager_approval_required && !data.security_team_approval_required && (
                                    <span className="text-sm text-gray-500">No additional approvals required</span>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* Submission Notice */}
            <div className="bg-blue-50 border border-blue-200 rounded-md p-4">
                <div className="flex">
                    <div className="flex-shrink-0">
                        <Mail className="h-5 w-5 text-blue-400" />
                    </div>
                    <div className="ml-3">
                        <h3 className="text-sm font-medium text-blue-800">
                            What happens next?
                        </h3>
                        <div className="mt-2 text-sm text-blue-700">
                            <ul className="list-disc list-inside space-y-1">
                                <li>Your request will be submitted to the system administrators</li>
                                <li>You'll receive an email confirmation with your request ID</li>
                                <li>The approval process will begin based on your specified requirements</li>
                                <li>You'll be notified via email about the status of your request</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            {/* Terms and Conditions */}
            <div className="bg-gray-50 border border-gray-200 rounded-md p-4">
                <div className="flex">
                    <div className="flex-shrink-0">
                        <FileText className="h-5 w-5 text-gray-400" />
                    </div>
                    <div className="ml-3">
                        <h3 className="text-sm font-medium text-gray-800">
                            Terms and Conditions
                        </h3>
                        <div className="mt-2 text-sm text-gray-700">
                            <p>
                                By submitting this request, you acknowledge that:
                            </p>
                            <ul className="list-disc list-inside mt-2 space-y-1">
                                <li>All information provided is accurate and complete</li>
                                <li>You will use system access only for authorized purposes</li>
                                <li>You agree to comply with all security policies and procedures</li>
                                <li>Access may be revoked if terms are violated</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};