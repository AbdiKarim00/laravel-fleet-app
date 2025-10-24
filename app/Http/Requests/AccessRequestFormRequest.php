<?php

namespace App\Http\Requests;

use App\Models\AccessRequest;
use App\Services\AccessRequestValidationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccessRequestFormRequest extends FormRequest
{
    protected AccessRequestValidationService $validationService;

    public function __construct(AccessRequestValidationService $validationService)
    {
        parent::__construct();
        $this->validationService = $validationService;
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Public form, no authentication required
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Personal information
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|unique:access_requests,email',
            'phone' => 'nullable|string|max:20',
            'personal_number' => 'required|string|unique:users,personal_number|unique:access_requests,personal_number',
            
            // Employment information
            'job_group' => 'required|string|max:100',
            'position' => 'required|string|max:100',
            'department' => 'required|string|max:100',
            
            // Request details
            'requested_role' => 'required|string|exists:roles,name',
            'request_type' => ['required', Rule::in([
                AccessRequest::TYPE_ROLE_CHANGE,
                AccessRequest::TYPE_PERMISSION_GRANT,
                AccessRequest::TYPE_TEMPORARY_ACCESS,
                AccessRequest::TYPE_SYSTEM_ACCESS,
                AccessRequest::TYPE_RESOURCE_ACCESS,
            ])],
            'priority' => ['required', Rule::in([
                AccessRequest::PRIORITY_LOW,
                AccessRequest::PRIORITY_MEDIUM,
                AccessRequest::PRIORITY_HIGH,
                AccessRequest::PRIORITY_URGENT,
            ])],
            
            // Justification
            'reason' => 'required|string|min:20|max:1000',
            'business_justification' => 'nullable|string|max:1000',
            'technical_requirements' => 'nullable|string|max:1000',
            
            // Temporal access
            'requested_start_date' => 'nullable|date|after_or_equal:today',
            'requested_end_date' => 'nullable|date|after:requested_start_date',
            'is_temporary' => 'boolean',
            
            // Simplified - no complex security requirements
            
            // Permissions and resources
            'requested_permissions' => 'nullable|array',
            'requested_resources' => 'nullable|array',
            'access_scope' => 'nullable|array',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Full name is required.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email address is already associated with an existing user or pending request.',
            'personal_number.required' => 'Personal number is required.',
            'personal_number.unique' => 'This personal number is already in use.',
            'job_group.required' => 'Job group is required.',
            'position.required' => 'Position/title is required.',
            'department.required' => 'Department is required.',
            'requested_role.required' => 'Please select a role.',
            'requested_role.exists' => 'The selected role is not valid.',
            'request_type.required' => 'Please select a request type.',
            'request_type.in' => 'The selected request type is not valid.',
            'priority.required' => 'Please select a priority level.',
            'priority.in' => 'The selected priority level is not valid.',
            'reason.required' => 'Business justification is required.',
            'reason.min' => 'Business justification must be at least 20 characters.',
            'reason.max' => 'Business justification cannot exceed 1000 characters.',
            'requested_start_date.after_or_equal' => 'Start date cannot be in the past.',
            'requested_end_date.after' => 'End date must be after the start date.',

        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'name' => 'full name',
            'email' => 'email address',
            'personal_number' => 'personal number',
            'job_group' => 'job group',
            'position' => 'position',
            'department' => 'department',
            'requested_role' => 'requested role',
            'request_type' => 'request type',
            'priority' => 'priority',
            'reason' => 'business justification',
            'business_justification' => 'business justification',
            'technical_requirements' => 'technical requirements',
            'requested_start_date' => 'start date',
            'requested_end_date' => 'end date',
            'security_clearance_required' => 'security clearance',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Use the existing validation service for business rules
            $validation = $this->validationService->validateNewRequest($this->all());
            
            if (!$validation['valid']) {
                foreach ($validation['errors'] as $field => $messages) {
                    foreach ((array) $messages as $message) {
                        $validator->errors()->add($field, $message);
                    }
                }
            }

            // Check for conflicts
            $conflicts = $this->validationService->checkConflicts($this->all());
            if (!empty($conflicts)) {
                foreach ($conflicts as $conflict) {
                    $validator->errors()->add('general', $conflict['message']);
                }
            }

            // Validate security requirements
            $securityIssues = $this->validationService->validateSecurityRequirements($this->all());
            if (!empty($securityIssues)) {
                foreach ($securityIssues as $issue) {
                    $validator->errors()->add('security', $issue['message']);
                }
            }

            // Validate temporal access
            $temporalIssues = $this->validationService->validateTemporalAccess($this->all());
            if (!empty($temporalIssues)) {
                foreach ($temporalIssues as $issue) {
                    $validator->errors()->add('temporal', $issue['message']);
                }
            }
        });
    }
}