<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class MailTemplateController extends Controller
{
    /**
     * Display a listing of mail templates
     */
    public function index()
    {
        $templates = MailTemplate::orderBy('category')
            ->orderBy('display_name')
            ->get()
            ->groupBy('category');

        return Inertia::render('Admin/Config/Email/MailTemplates', [
            'templates' => $templates,
        ]);
    }

    /**
     * Show the form for creating a new template
     */
    public function create()
    {
        return Inertia::render('Admin/Config/Email/MailTemplateForm', [
            'template' => null,
            'categories' => $this->getCategories(),
        ]);
    }

    /**
     * Store a newly created template
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:mail_templates,name',
            'display_name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'variables' => 'nullable|array',
            'variables.*.name' => 'required|string',
            'variables.*.description' => 'nullable|string',
            'variables.*.required' => 'boolean',
            'description' => 'nullable|string',
            'category' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Validate template syntax
        $template = new MailTemplate($request->all());
        $syntaxErrors = $template->validateTemplateSyntax();
        
        if (!empty($syntaxErrors)) {
            return back()->withErrors([
                'content' => 'Template syntax errors: ' . implode(', ', $syntaxErrors)
            ])->withInput();
        }

        $template = MailTemplate::create($request->all());

        return redirect()->route('admin.mail-templates.index')
            ->with('success', 'Mail template created successfully.');
    }

    /**
     * Display the specified template
     */
    public function show(MailTemplate $mailTemplate)
    {
        return Inertia::render('Admin/Config/Email/MailTemplateShow', [
            'template' => $mailTemplate,
        ]);
    }

    /**
     * Show the form for editing the specified template
     */
    public function edit(MailTemplate $mailTemplate)
    {
        return Inertia::render('Admin/Config/Email/MailTemplateForm', [
            'template' => $mailTemplate,
            'categories' => $this->getCategories(),
        ]);
    }

    /**
     * Update the specified template
     */
    public function update(Request $request, MailTemplate $mailTemplate)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:mail_templates,name,' . $mailTemplate->id,
            'display_name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'variables' => 'nullable|array',
            'variables.*.name' => 'required|string',
            'variables.*.description' => 'nullable|string',
            'variables.*.required' => 'boolean',
            'description' => 'nullable|string',
            'category' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Validate template syntax
        $tempTemplate = new MailTemplate($request->all());
        $syntaxErrors = $tempTemplate->validateTemplateSyntax();
        
        if (!empty($syntaxErrors)) {
            return back()->withErrors([
                'content' => 'Template syntax errors: ' . implode(', ', $syntaxErrors)
            ])->withInput();
        }

        $mailTemplate->update($request->all());

        return redirect()->route('admin.mail-templates.index')
            ->with('success', 'Mail template updated successfully.');
    }

    /**
     * Remove the specified template
     */
    public function destroy(MailTemplate $mailTemplate)
    {
        $mailTemplate->delete();

        return redirect()->route('admin.mail-templates.index')
            ->with('success', 'Mail template deleted successfully.');
    }

    /**
     * Preview template with sample data
     */
    public function preview(Request $request, MailTemplate $mailTemplate)
    {
        $sampleData = $this->getSampleData($mailTemplate->category);
        
        return response()->json([
            'subject' => $mailTemplate->renderSubject($sampleData),
            'content' => $mailTemplate->renderContent($sampleData),
        ]);
    }

    /**
     * Validate template variables
     */
    public function validateTemplate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'content' => 'required|string',
            'subject' => 'required|string',
            'variables' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Create temporary template for validation
        $tempTemplate = new MailTemplate([
            'content' => $request->input('content'),
            'subject' => $request->input('subject'),
            'variables' => $request->input('variables', []),
        ]);

        // Validate syntax
        $syntaxErrors = $tempTemplate->validateTemplateSyntax();
        
        // Get used variables
        $usedVariables = $tempTemplate->getUsedVariables();
        
        // Check for missing variable definitions
        $definedVariables = collect($request->input('variables', []))->pluck('name')->toArray();
        $undefinedVariables = array_diff($usedVariables, $definedVariables);

        return response()->json([
            'valid' => empty($syntaxErrors) && empty($undefinedVariables),
            'syntax_errors' => $syntaxErrors,
            'used_variables' => $usedVariables,
            'undefined_variables' => $undefinedVariables,
        ]);
    }

    /**
     * Get available template categories
     */
    private function getCategories(): array
    {
        return [
            'access_request' => 'Access Request',
            'user_management' => 'User Management',
            'system' => 'System Notifications',
            'vehicle' => 'Vehicle Management',
        ];
    }

    /**
     * Get sample data for template preview
     */
    private function getSampleData(string $category): array
    {
        switch ($category) {
            case 'access_request':
                return [
                    'request_id' => '12345',
                    'user_name' => 'John Doe',
                    'user_email' => 'john.doe@example.com',
                    'department' => 'IT Department',
                    'position' => 'Software Developer',
                    'requested_role' => 'Fleet Manager',
                    'request_type' => 'New User Access',
                    'priority' => 'Medium',
                    'business_justification' => 'Need access to manage fleet operations for the IT department.',
                    'submitted_at' => now()->format('M j, Y g:i A'),
                    'processed_at' => now()->addDays(1)->format('M j, Y g:i A'),
                    'processed_by' => 'Admin User',
                    'admin_notes' => 'Approved after verification of department requirements.',
                    'rejection_reason' => 'Additional documentation required for security clearance.',
                    'system_name' => config('app.name', 'Fleet Management System'),
                    'support_email' => 'support@transport.go.ke',
                    'contact_email' => 'support@transport.go.ke',
                    'login_url' => route('login'),
                    'tracking_url' => '#',
                    'approval_url' => route('admin.access-requests.index'),
                    'resubmit_url' => '#',
                ];
            default:
                return [
                    'user_name' => 'Sample User',
                    'system_name' => config('app.name', 'Fleet Management System'),
                ];
        }
    }
}