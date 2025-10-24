import React from 'react';
import { InputField } from '@/components/auth';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Calendar, Clock } from 'lucide-react';

interface TimelineStepProps {
    data: any;
    errors: Record<string, string>;
    onChange: (updates: any) => void;
}

export const TimelineStep: React.FC<TimelineStepProps> = ({
    data,
    errors,
    onChange,
}) => {
    const today = new Date().toISOString().split('T')[0];

    return (
        <div className="space-y-6">
            <div className="text-center mb-6">
                <div className="inline-flex items-center justify-center w-12 h-12 bg-indigo-100 rounded-full mb-4">
                    <Calendar className="w-6 h-6 text-indigo-600" />
                </div>
                <h3 className="text-lg font-semibold text-gray-900 mb-2">Access Timeline</h3>
                <p className="text-gray-600">
                    When do you need access to the system?
                </p>
            </div>

            <div className="space-y-6">
                {/* Access Timeline */}
                <div className="space-y-4">
                    <h4 className="text-md font-medium text-gray-900 flex items-center">
                        <Clock className="w-4 h-4 mr-2" />
                        Access Timeline
                    </h4>
                    
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <Label htmlFor="requested_start_date">Start Date *</Label>
                            <input
                                id="requested_start_date"
                                type="date"
                                value={data.requested_start_date}
                                onChange={(e) => onChange({ requested_start_date: e.target.value })}
                                className={`w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 ${
                                    errors.requested_start_date ? 'border-red-300' : 'border-gray-300'
                                }`}
                                min={today}
                            />
                            {errors.requested_start_date && (
                                <p className="text-sm text-red-600 mt-1">{errors.requested_start_date}</p>
                            )}
                        </div>

                        <div>
                            <Label htmlFor="requested_end_date">End Date (if temporary)</Label>
                            <input
                                id="requested_end_date"
                                type="date"
                                value={data.requested_end_date}
                                onChange={(e) => onChange({ requested_end_date: e.target.value })}
                                className={`w-full px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 ${
                                    errors.requested_end_date ? 'border-red-300' : 'border-gray-300'
                                } ${!data.is_temporary ? 'opacity-50' : ''}`}
                                disabled={!data.is_temporary}
                                min={data.requested_start_date || today}
                            />
                            {errors.requested_end_date && (
                                <p className="text-sm text-red-600 mt-1">{errors.requested_end_date}</p>
                            )}
                        </div>
                    </div>

                    <div className="flex items-center space-x-2">
                        <Checkbox
                            id="is_temporary"
                            checked={data.is_temporary}
                            onCheckedChange={(checked) => {
                                onChange({ 
                                    is_temporary: checked,
                                    requested_end_date: checked ? data.requested_end_date : ''
                                });
                            }}
                        />
                        <Label htmlFor="is_temporary">This is a temporary access request</Label>
                    </div>
                </div>


            </div>

            {/* Information Box */}
            <div className="bg-blue-50 border border-blue-200 rounded-md p-4">
                <div className="flex">
                    <div className="flex-shrink-0">
                        <Calendar className="h-5 w-5 text-blue-400" />
                    </div>
                    <div className="ml-3">
                        <h3 className="text-sm font-medium text-blue-800">
                            Processing Timeline
                        </h3>
                        <div className="mt-2 text-sm text-blue-700">
                            <ul className="list-disc list-inside space-y-1">
                                <li>Standard requests: 3-5 business days</li>
                                <li>High priority requests: 1-2 business days</li>
                                <li>Urgent requests: Same day (with proper justification)</li>
                                <li>Security clearance verification may add 2-3 additional days</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>


        </div>
    );
};