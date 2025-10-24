import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { AlertTriangle, ArrowLeft } from 'lucide-react';
import { toast } from 'sonner';

interface Vehicle {
    id: number;
    registration_number: string;
    make_model: string;
}

interface Assignment {
    id: number;
    vehicle: Vehicle;
    driver: {
        name: string;
    };
}

interface Props {
    vehicles: Vehicle[];
    assignments: Assignment[];
    categories: Record<string, string>;
    priorities: Record<string, string>;
    impactLevels: Record<string, string>;
}

export default function CreateIssueReport({ vehicles, assignments, categories, priorities, impactLevels }: Props) {
    const [formData, setFormData] = useState({
        vehicle_id: '',
        assignment_id: '',
        category: '',
        description: '',
        location: '',
        priority: '',
        impact_level: '',
    });
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setIsSubmitting(true);
        setErrors({});

        try {
            await router.post('/issues', formData, {
                onSuccess: () => {
                    toast.success('Issue reported successfully');
                    router.visit('/issues');
                },
                onError: (errors) => {
                    setErrors(errors);
                    toast.error('Failed to report issue');
                },
                onFinish: () => {
                    setIsSubmitting(false);
                }
            });
        } catch (error) {
            setIsSubmitting(false);
            toast.error('An unexpected error occurred');
        }
    };

    const handleInputChange = (field: string, value: string) => {
        setFormData(prev => ({
            ...prev,
            [field]: value
        }));
        
        // Clear error when user starts typing
        if (errors[field]) {
            setErrors(prev => ({
                ...prev,
                [field]: ''
            }));
        }
    };

    const getCategoryDescription = (category: string) => {
        const descriptions = {
            mechanical: 'Engine problems, brake issues, transmission failures, etc.',
            fuel: 'Fuel leaks, consumption issues, fuel card problems, etc.',
            accident: 'Vehicle accidents, collisions, damage reports, etc.',
            administrative: 'Documentation issues, permit problems, etc.',
            logistical: 'Route problems, scheduling conflicts, etc.',
            safety: 'Safety equipment failures, security concerns, etc.',
            other: 'Any other issues not covered above'
        };
        return descriptions[category as keyof typeof descriptions] || '';
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-4">
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => router.visit('/issues')}
                    >
                        <ArrowLeft className="w-4 h-4 mr-2" />
                        Back to Issues
                    </Button>
                    <h2 className="font-semibold text-xl text-gray-800 leading-tight">
                        Report New Issue
                    </h2>
                </div>
            }
        >
            <Head title="Report Issue" />

            <div className="py-6">
                <div className="max-w-4xl mx-auto sm:px-6 lg:px-8">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <AlertTriangle className="w-5 h-5 text-orange-500" />
                                Issue Report Form
                            </CardTitle>
                            <p className="text-sm text-gray-600">
                                Please provide detailed information about the issue you're reporting. 
                                This will help our transport officers respond quickly and effectively.
                            </p>
                        </CardHeader>
                        
                        <CardContent>
                            <form onSubmit={handleSubmit} className="space-y-6">
                                
                                {/* Vehicle Selection */}
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label htmlFor="vehicle_id">Vehicle (Optional)</Label>
                                        <Select 
                                            value={formData.vehicle_id} 
                                            onValueChange={(value) => handleInputChange('vehicle_id', value)}
                                        >
                                            <SelectTrigger className={errors.vehicle_id ? 'border-red-500' : ''}>
                                                <SelectValue placeholder="Select a vehicle" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="">No specific vehicle</SelectItem>
                                                {vehicles.map((vehicle) => (
                                                    <SelectItem key={vehicle.id} value={vehicle.id.toString()}>
                                                        {vehicle.registration_number} - {vehicle.make_model}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {errors.vehicle_id && (
                                            <p className="text-sm text-red-600 mt-1">{errors.vehicle_id}</p>
                                        )}
                                    </div>

                                    <div>
                                        <Label htmlFor="assignment_id">Related Assignment (Optional)</Label>
                                        <Select 
                                            value={formData.assignment_id} 
                                            onValueChange={(value) => handleInputChange('assignment_id', value)}
                                        >
                                            <SelectTrigger className={errors.assignment_id ? 'border-red-500' : ''}>
                                                <SelectValue placeholder="Select an assignment" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="">No related assignment</SelectItem>
                                                {assignments.map((assignment) => (
                                                    <SelectItem key={assignment.id} value={assignment.id.toString()}>
                                                        {assignment.vehicle.registration_number} - {assignment.driver.name}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {errors.assignment_id && (
                                            <p className="text-sm text-red-600 mt-1">{errors.assignment_id}</p>
                                        )}
                                    </div>
                                </div>

                                {/* Issue Category */}
                                <div>
                                    <Label htmlFor="category">Issue Category *</Label>
                                    <Select 
                                        value={formData.category} 
                                        onValueChange={(value) => handleInputChange('category', value)}
                                    >
                                        <SelectTrigger className={errors.category ? 'border-red-500' : ''}>
                                            <SelectValue placeholder="Select issue category" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {Object.entries(categories).map(([key, label]) => (
                                                <SelectItem key={key} value={key}>
                                                    {label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {formData.category && (
                                        <p className="text-sm text-gray-600 mt-1">
                                            {getCategoryDescription(formData.category)}
                                        </p>
                                    )}
                                    {errors.category && (
                                        <p className="text-sm text-red-600 mt-1">{errors.category}</p>
                                    )}
                                </div>

                                {/* Priority and Impact */}
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <Label htmlFor="priority">Priority Level *</Label>
                                        <Select 
                                            value={formData.priority} 
                                            onValueChange={(value) => handleInputChange('priority', value)}
                                        >
                                            <SelectTrigger className={errors.priority ? 'border-red-500' : ''}>
                                                <SelectValue placeholder="Select priority" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {Object.entries(priorities).map(([key, label]) => (
                                                    <SelectItem key={key} value={key}>
                                                        {label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {errors.priority && (
                                            <p className="text-sm text-red-600 mt-1">{errors.priority}</p>
                                        )}
                                    </div>

                                    <div>
                                        <Label htmlFor="impact_level">Impact Level *</Label>
                                        <Select 
                                            value={formData.impact_level} 
                                            onValueChange={(value) => handleInputChange('impact_level', value)}
                                        >
                                            <SelectTrigger className={errors.impact_level ? 'border-red-500' : ''}>
                                                <SelectValue placeholder="Select impact level" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {Object.entries(impactLevels).map(([key, label]) => (
                                                    <SelectItem key={key} value={key}>
                                                        {label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {errors.impact_level && (
                                            <p className="text-sm text-red-600 mt-1">{errors.impact_level}</p>
                                        )}
                                    </div>
                                </div>

                                {/* Description */}
                                <div>
                                    <Label htmlFor="description">Issue Description *</Label>
                                    <Textarea
                                        id="description"
                                        placeholder="Provide a detailed description of the issue..."
                                        value={formData.description}
                                        onChange={(e) => handleInputChange('description', e.target.value)}
                                        className={errors.description ? 'border-red-500' : ''}
                                        rows={4}
                                    />
                                    <p className="text-sm text-gray-600 mt-1">
                                        Include as much detail as possible: what happened, when it occurred, 
                                        any error messages, symptoms, etc.
                                    </p>
                                    {errors.description && (
                                        <p className="text-sm text-red-600 mt-1">{errors.description}</p>
                                    )}
                                </div>

                                {/* Location */}
                                <div>
                                    <Label htmlFor="location">Location (Optional)</Label>
                                    <Input
                                        id="location"
                                        type="text"
                                        placeholder="Where did this issue occur?"
                                        value={formData.location}
                                        onChange={(e) => handleInputChange('location', e.target.value)}
                                        className={errors.location ? 'border-red-500' : ''}
                                    />
                                    {errors.location && (
                                        <p className="text-sm text-red-600 mt-1">{errors.location}</p>
                                    )}
                                </div>

                                {/* Submit Buttons */}
                                <div className="flex gap-4 pt-4">
                                    <Button 
                                        type="submit" 
                                        disabled={isSubmitting}
                                        className="flex-1 md:flex-none"
                                    >
                                        {isSubmitting ? 'Submitting...' : 'Report Issue'}
                                    </Button>
                                    
                                    <Button 
                                        type="button" 
                                        variant="outline"
                                        onClick={() => router.visit('/issues')}
                                        disabled={isSubmitting}
                                    >
                                        Cancel
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}