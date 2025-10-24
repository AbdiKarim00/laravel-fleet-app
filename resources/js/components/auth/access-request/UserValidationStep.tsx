import React from 'react';
import { Button } from '@/components/ui/button';
import { CheckCircle, XCircle, AlertTriangle, Search, User } from 'lucide-react';

interface UserValidationStepProps {
    data: any;
    validationResult: any;
    isLoading: boolean;
    onValidate: () => void;
}

export const UserValidationStep: React.FC<UserValidationStepProps> = ({
    data,
    validationResult,
    isLoading,
    onValidate,
}) => {
    return (
        <div className="space-y-6">
            <div className="text-center mb-6">
                <div className="inline-flex items-center justify-center w-12 h-12 bg-green-100 rounded-full mb-4">
                    <Search className="w-6 h-6 text-green-600" />
                </div>
                <h3 className="text-lg font-semibold text-gray-900 mb-2">User Validation</h3>
                <p className="text-gray-600">
                    We'll check if you already have an account in our system.
                </p>
            </div>

            {/* User Information Summary */}
            <div className="bg-gray-50 border border-gray-200 rounded-md p-4">
                <h4 className="text-sm font-medium text-gray-900 mb-3">Information to Validate:</h4>
                <div className="space-y-2 text-sm">
                    <div className="flex justify-between">
                        <span className="text-gray-600">Name:</span>
                        <span className="font-medium">{data.name}</span>
                    </div>
                    <div className="flex justify-between">
                        <span className="text-gray-600">Email:</span>
                        <span className="font-medium">{data.email}</span>
                    </div>
                    <div className="flex justify-between">
                        <span className="text-gray-600">Personal Number:</span>
                        <span className="font-medium">{data.personal_number}</span>
                    </div>
                </div>
            </div>

            {/* Validation Button */}
            {!validationResult && (
                <div className="text-center">
                    <Button
                        type="button"
                        onClick={onValidate}
                        disabled={isLoading}
                        className="px-8 py-3"
                    >
                        {isLoading ? (
                            <>
                                <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>
                                Validating...
                            </>
                        ) : (
                            <>
                                <Search className="w-4 h-4 mr-2" />
                                Validate User Information
                            </>
                        )}
                    </Button>
                </div>
            )}

            {/* Validation Results */}
            {validationResult && (
                <div className={`border rounded-md p-4 ${
                    validationResult.exists 
                        ? 'bg-yellow-50 border-yellow-200' 
                        : 'bg-green-50 border-green-200'
                }`}>
                    <div className="flex">
                        <div className="flex-shrink-0">
                            {validationResult.exists ? (
                                <AlertTriangle className="h-5 w-5 text-yellow-400" />
                            ) : (
                                <CheckCircle className="h-5 w-5 text-green-400" />
                            )}
                        </div>
                        <div className="ml-3">
                            <h3 className={`text-sm font-medium ${
                                validationResult.exists ? 'text-yellow-800' : 'text-green-800'
                            }`}>
                                {validationResult.exists ? 'User Already Exists' : 'Validation Successful'}
                            </h3>
                            <div className={`mt-2 text-sm ${
                                validationResult.exists ? 'text-yellow-700' : 'text-green-700'
                            }`}>
                                <p>{validationResult.message}</p>
                                
                                {validationResult.exists && validationResult.user && (
                                    <div className="mt-3 p-3 bg-white rounded border">
                                        <h4 className="font-medium text-gray-900 mb-2">Existing User Details:</h4>
                                        <div className="space-y-1 text-sm">
                                            <div><strong>Name:</strong> {validationResult.user.name}</div>
                                            <div><strong>Email:</strong> {validationResult.user.email}</div>
                                            <div><strong>Department:</strong> {validationResult.user.department}</div>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* Next Steps Information */}
            {validationResult && !validationResult.exists && (
                <div className="bg-blue-50 border border-blue-200 rounded-md p-4">
                    <div className="flex">
                        <div className="flex-shrink-0">
                            <User className="h-5 w-5 text-blue-400" />
                        </div>
                        <div className="ml-3">
                            <h3 className="text-sm font-medium text-blue-800">
                                Ready to Proceed
                            </h3>
                            <div className="mt-2 text-sm text-blue-700">
                                <p>
                                    Great! You can proceed with your access request. 
                                    Click "Next" to continue with the access details.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* Contact Information for Existing Users */}
            {validationResult && validationResult.exists && (
                <div className="bg-gray-50 border border-gray-200 rounded-md p-4">
                    <div className="flex">
                        <div className="flex-shrink-0">
                            <AlertTriangle className="h-5 w-5 text-gray-400" />
                        </div>
                        <div className="ml-3">
                            <h3 className="text-sm font-medium text-gray-800">
                                Need Help?
                            </h3>
                            <div className="mt-2 text-sm text-gray-700">
                                <p>
                                    If you believe this is an error or need to modify your existing access, 
                                    please contact your system administrator or IT support team.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
};