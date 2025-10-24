import React from 'react';
import { InputField } from '@/components/auth';
import { User, Mail, Phone, Building } from 'lucide-react';

interface PersonalInfoStepProps {
    data: any;
    errors: Record<string, string>;
    onChange: (updates: any) => void;
}

export const PersonalInfoStep: React.FC<PersonalInfoStepProps> = ({
    data,
    errors,
    onChange,
}) => {
    return (
        <div className="space-y-6">
            <div className="text-center mb-6">
                <div className="inline-flex items-center justify-center w-12 h-12 bg-blue-100 rounded-full mb-4">
                    <User className="w-6 h-6 text-blue-600" />
                </div>
                <h3 className="text-lg font-semibold text-gray-900 mb-2">Personal Information</h3>
                <p className="text-gray-600">
                    Please provide your personal and employment details for verification.
                </p>
            </div>

            <div className="space-y-4">
                <InputField
                    type="text"
                    name="name"
                    label="Full Name"
                    value={data.name}
                    onChange={(value) => onChange({ name: value })}
                    error={errors.name}
                    required
                    placeholder="Enter your full name"
                    icon={<User className="w-4 h-4" />}
                />

                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <InputField
                        type="email"
                        name="email"
                        label="Email Address"
                        value={data.email}
                        onChange={(value) => onChange({ email: value })}
                        error={errors.email}
                        required
                        placeholder="your.email@transportation.gov"
                        icon={<Mail className="w-4 h-4" />}
                    />

                    <InputField
                        type="text"
                        name="personal_number"
                        label="Personal Number"
                        value={data.personal_number}
                        onChange={(value) => onChange({ personal_number: value })}
                        error={errors.personal_number}
                        required
                        placeholder="Enter your personal number"
                        icon={<User className="w-4 h-4" />}
                    />
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <InputField
                        type="tel"
                        name="phone"
                        label="Phone Number"
                        value={data.phone}
                        onChange={(value) => onChange({ phone: value })}
                        error={errors.phone}
                        required
                        placeholder="+254-XXX-XXXX"
                        icon={<Phone className="w-4 h-4" />}
                    />

                    <InputField
                        type="text"
                        name="job_group"
                        label="Job Group"
                        value={data.job_group}
                        onChange={(value) => onChange({ job_group: value })}
                        error={errors.job_group}
                        required
                        placeholder="e.g., P4, S3, T7"
                        icon={<Building className="w-4 h-4" />}
                    />
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <InputField
                        type="text"
                        name="position"
                        label="Position/Title"
                        value={data.position}
                        onChange={(value) => onChange({ position: value })}
                        error={errors.position}
                        required
                        placeholder="Your job title"
                        icon={<Building className="w-4 h-4" />}
                    />

                    <InputField
                        type="text"
                        name="department"
                        label="Department"
                        value={data.department}
                        onChange={(value) => onChange({ department: value })}
                        error={errors.department}
                        required
                        placeholder="Your department or division"
                        icon={<Building className="w-4 h-4" />}
                    />
                </div>
            </div>

            <div className="bg-blue-50 border border-blue-200 rounded-md p-4">
                <div className="flex">
                    <div className="flex-shrink-0">
                        <User className="h-5 w-5 text-blue-400" />
                    </div>
                    <div className="ml-3">
                        <h3 className="text-sm font-medium text-blue-800">
                            Information Verification
                        </h3>
                        <div className="mt-2 text-sm text-blue-700">
                            <p>
                                Your personal information will be verified against government records. 
                                Please ensure all details are accurate and match your official documents.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};