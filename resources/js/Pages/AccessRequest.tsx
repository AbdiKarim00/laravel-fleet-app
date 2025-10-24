import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Checkbox } from '@/components/ui/checkbox';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Calendar, Clock, Shield, User, Building, Phone, Mail, FileText, AlertTriangle } from 'lucide-react';

interface AccessRequestProps {
    contactInfo: {
        email: string;
    };
    systemInfo: {
        name: string;
        organization: string;
        department: string;
    };
    requestTypes: Record<string, string>;
    priorities: Record<string, string>;

    availableRoles: Record<string, string>;
    flash?: {
        success?: string;
        error?: string;
    };
}

export default function AccessRequest({
    contactInfo,
    systemInfo,
    requestTypes,
    priorities,
    availableRoles,
    flash
}: AccessRequestProps) {
    const [characterCount, setCharacterCount] = useState(0);
    const [techCharacterCount, setTechCharacterCount] = useState(0);

    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        personal_number: '',
        phone: '',
        job_group: '',
        position: '',
        department: '',
        request_type: '',
        priority: 'medium' as string,
        requested_role: '',
        business_justification: '',
        technical_requirements: '',
        requested_start_date: '',
        requested_end_date: '',
        is_temporary: false as boolean,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/access-request');
    };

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
        <>
            <Head title="System Access Request" />

            <div className="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 py-8">
                <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="text-center mb-8">
                        <div className="flex items-center justify-center mb-4">
                            <Shield className="h-12 w-12 text-blue-600 mr-3" />
                            <div>
                                <h1 className="text-3xl font-bold text-gray-900">System Access Request</h1>
                                <p className="text-lg text-gray-600">{systemInfo.name}</p>
                            </div>
                        </div>
                        <p className="text-gray-600 max-w-2xl mx-auto">
                            Request access to the {systemInfo.name} for {systemInfo.organization}.
                            All requests require approval and personal number verification.
                        </p>
                    </div>

                    {/* Flash Messages */}
                    {flash?.success && (
                        <Alert className="mb-6 border-green-200 bg-green-50">
                            <AlertDescription className="text-green-800">
                                {flash.success}
                            </AlertDescription>
                        </Alert>
                    )}

                    {flash?.error && (
                        <Alert className="mb-6 border-red-200 bg-red-50">
                            <AlertTriangle className="h-4 w-4" />
                            <AlertDescription className="text-red-800">
                                {flash.error}
                            </AlertDescription>
                        </Alert>
                    )}

                    <form onSubmit={handleSubmit} className="space-y-8">
                        {/* Personal Information */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center">
                                    <User className="h-5 w-5 mr-2" />
                                    Personal Information
                                </CardTitle>
                                <CardDescription>
                                    Provide your personal and employment details
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label htmlFor="name">Full Name *</Label>
                                        <Input
                                            id="name"
                                            type="text"
                                            value={data.name}
                                            onChange={(e) => setData('name', e.target.value)}
                                            className={errors.name ? 'border-red-300' : ''}
                                            placeholder="Enter your full name"
                                        />
                                        {errors.name && <p className="text-sm text-red-600 mt-1">{errors.name}</p>}
                                    </div>

                                    <div>
                                        <Label htmlFor="email">Email Address *</Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            value={data.email}
                                            onChange={(e) => setData('email', e.target.value)}
                                            className={errors.email ? 'border-red-300' : ''}
                                            placeholder="your.email@transportation.gov"
                                        />
                                        {errors.email && <p className="text-sm text-red-600 mt-1">{errors.email}</p>}
                                    </div>

                                    <div>
                                        <Label htmlFor="personal_number">Personal Number *</Label>
                                        <Input
                                            id="personal_number"
                                            type="text"
                                            value={data.personal_number}
                                            onChange={(e) => setData('personal_number', e.target.value)}
                                            className={errors.personal_number ? 'border-red-300' : ''}
                                            placeholder="Enter your personal number"
                                        />
                                        {errors.personal_number && <p className="text-sm text-red-600 mt-1">{errors.personal_number}</p>}
                                    </div>

                                    <div>
                                        <Label htmlFor="phone">Phone Number *</Label>
                                        <Input
                                            id="phone"
                                            type="tel"
                                            value={data.phone}
                                            onChange={(e) => setData('phone', e.target.value)}
                                            className={errors.phone ? 'border-red-300' : ''}
                                            placeholder="+254-XXX-XXXX"
                                        />
                                        {errors.phone && <p className="text-sm text-red-600 mt-1">{errors.phone}</p>}
                                    </div>

                                    <div>
                                        <Label htmlFor="job_group">Job Group *</Label>
                                        <Input
                                            id="job_group"
                                            type="text"
                                            value={data.job_group}
                                            onChange={(e) => setData('job_group', e.target.value)}
                                            className={errors.job_group ? 'border-red-300' : ''}
                                            placeholder="e.g., P4, S3, T7"
                                        />
                                        {errors.job_group && <p className="text-sm text-red-600 mt-1">{errors.job_group}</p>}
                                    </div>

                                    <div>
                                        <Label htmlFor="position">Position/Title *</Label>
                                        <Input
                                            id="position"
                                            type="text"
                                            value={data.position}
                                            onChange={(e) => setData('position', e.target.value)}
                                            className={errors.position ? 'border-red-300' : ''}
                                            placeholder="Your job title"
                                        />
                                        {errors.position && <p className="text-sm text-red-600 mt-1">{errors.position}</p>}
                                    </div>
                                </div>

                                <div>
                                    <Label htmlFor="department">Department *</Label>
                                    <Input
                                        id="department"
                                        type="text"
                                        value={data.department}
                                        onChange={(e) => setData('department', e.target.value)}
                                        className={errors.department ? 'border-red-300' : ''}
                                        placeholder="Your department or division"
                                    />
                                    {errors.department && <p className="text-sm text-red-600 mt-1">{errors.department}</p>}
                                </div>
                            </CardContent>
                        </Card>

                        {/* Access Request Details */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center">
                                    <Shield className="h-5 w-5 mr-2" />
                                    Access Request Details
                                </CardTitle>
                                <CardDescription>
                                    Specify what access you need and why
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label htmlFor="request_type">Request Type *</Label>
                                        <Select value={data.request_type || ''} onValueChange={(value) => setData('request_type', value)}>
                                            <SelectTrigger className={errors.request_type ? 'border-red-300' : ''}>
                                                <SelectValue placeholder="Select request type" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {Object.entries(requestTypes).map(([key, label]) => (
                                                    <SelectItem key={key} value={key}>{label}</SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {errors.request_type && <p className="text-sm text-red-600 mt-1">{errors.request_type}</p>}
                                    </div>

                                    <div>
                                        <Label htmlFor="priority">Priority *</Label>
                                        <Select value={data.priority || 'medium'} onValueChange={(value) => setData('priority', value)}>
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {Object.entries(priorities).map(([key, label]) => (
                                                    <SelectItem key={key} value={key}>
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
                                    <Select value={data.requested_role || ''} onValueChange={(value) => setData('requested_role', value)}>
                                        <SelectTrigger className={errors.requested_role ? 'border-red-300' : ''}>
                                            <SelectValue placeholder="Select the role you are requesting" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {availableRoles && Object.entries(availableRoles).map(([key, label]) => (
                                                <SelectItem key={key} value={key}>{label}</SelectItem>
                                            ))}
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
                                            setData('business_justification', e.target.value);
                                            setCharacterCount(e.target.value.length);
                                        }}
                                        className={errors.business_justification ? 'border-red-300' : ''}
                                        placeholder="Explain why you need this access and how it relates to your job responsibilities..."
                                        rows={4}
                                        maxLength={2000}
                                    />
                                    <div className="flex justify-between items-center mt-1">
                                        {errors.business_justification && <p className="text-sm text-red-600">{errors.business_justification}</p>}
                                        <p className="text-sm text-gray-500 ml-auto">{characterCount}/2000 characters</p>
                                    </div>
                                </div>

                                <div>
                                    <Label htmlFor="technical_requirements">Technical Requirements</Label>
                                    <Textarea
                                        id="technical_requirements"
                                        value={data.technical_requirements}
                                        onChange={(e) => {
                                            setData('technical_requirements', e.target.value);
                                            setTechCharacterCount(e.target.value.length);
                                        }}
                                        placeholder="Any specific technical requirements or system access needs..."
                                        rows={3}
                                        maxLength={1000}
                                    />
                                    <p className="text-sm text-gray-500 mt-1">{techCharacterCount}/1000 characters</p>
                                </div>
                            </CardContent>
                        </Card>

                        {/* Access Timeline */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center">
                                    <Calendar className="h-5 w-5 mr-2" />
                                    Access Timeline
                                </CardTitle>
                                <CardDescription>
                                    When do you need access and for how long?
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label htmlFor="requested_start_date">Start Date *</Label>
                                        <Input
                                            id="requested_start_date"
                                            type="date"
                                            value={data.requested_start_date}
                                            onChange={(e) => setData('requested_start_date', e.target.value)}
                                            className={errors.requested_start_date ? 'border-red-300' : ''}
                                            min={new Date().toISOString().split('T')[0]}
                                        />
                                        {errors.requested_start_date && <p className="text-sm text-red-600 mt-1">{errors.requested_start_date}</p>}
                                    </div>

                                    <div>
                                        <Label htmlFor="requested_end_date">End Date (if temporary)</Label>
                                        <Input
                                            id="requested_end_date"
                                            type="date"
                                            value={data.requested_end_date}
                                            onChange={(e) => setData('requested_end_date', e.target.value)}
                                            className={errors.requested_end_date ? 'border-red-300' : ''}
                                            disabled={!data.is_temporary}
                                        />
                                        {errors.requested_end_date && <p className="text-sm text-red-600 mt-1">{errors.requested_end_date}</p>}
                                    </div>
                                </div>

                                <div className="flex items-center space-x-2">
                                    <Checkbox
                                        id="is_temporary"
                                        checked={data.is_temporary}
                                        onCheckedChange={(checked) => {
                                            const isChecked = Boolean(checked);
                                            setData('is_temporary', isChecked);
                                            if (!isChecked) {
                                                setData('requested_end_date', '');
                                            }
                                        }}
                                    />
                                    <Label htmlFor="is_temporary">This is a temporary access request</Label>
                                </div>
                            </CardContent>
                        </Card>


                        {/* Contact Information */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center">
                                    <Mail className="h-5 w-5 mr-2" />
                                    Need Help?
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-gray-600">
                                    If you have questions about this access request or need assistance,
                                    contact our support team at{' '}
                                    <a href={`mailto:${contactInfo.email}`} className="text-blue-600 hover:underline">
                                        {contactInfo.email}
                                    </a>
                                </p>
                            </CardContent>
                        </Card>

                        {/* Submit Button */}
                        <div className="flex justify-center">
                            <Button
                                type="submit"
                                disabled={processing}
                                className="px-8 py-3 text-lg"
                            >
                                {processing ? (
                                    <>
                                        <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>
                                        Submitting Request...
                                    </>
                                ) : (
                                    'Submit Access Request'
                                )}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </>
    );
}