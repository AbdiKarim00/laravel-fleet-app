<?php

namespace App\Http\Controllers;

use App\Models\SystemConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class ContactAdminController extends Controller
{
    /**
     * Display the contact admin page
     */
    public function index(): Response
    {
        // Get system configuration for contact information
        $contactEmail = SystemConfiguration::where('key', 'admin_contact_email')
            ->where('category', 'general')
            ->value('value') ?? 'admin@transportation.gov';

        $supportPhone = SystemConfiguration::where('key', 'support_phone')
            ->where('category', 'general')
            ->value('value') ?? '+254-XXX-XXXX';

        $officeHours = SystemConfiguration::where('key', 'support_hours')
            ->where('category', 'general')
            ->value('value') ?? 'Monday - Friday, 8:00 AM - 5:00 PM EAT';

        return Inertia::render('ContactAdmin', [
            'contactInfo' => [
                'email' => $contactEmail,
                'phone' => $supportPhone,
                'office_hours' => $officeHours,
            ],
            'systemInfo' => [
                'name' => 'Fleet Management System',
                'organization' => 'Government of Kenya',
                'department' => 'Ministry of Transportation',
            ],
        ]);
    }

    /**
     * Handle contact form submission
     */
    public function submit(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'personal_number' => 'sometimes|string|max:20',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:2000|min:10',
            'urgency' => 'required|string|in:low,medium,high,critical',
            'category' => 'required|string|in:account_access,password_reset,technical_support,general_inquiry',
        ], [
            'name.required' => 'Please enter your full name.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'subject.required' => 'Please enter a subject for your message.',
            'message.required' => 'Please enter your message.',
            'message.min' => 'Your message must be at least 10 characters long.',
            'message.max' => 'Your message cannot exceed 2000 characters.',
            'urgency.required' => 'Please select the urgency level.',
            'category.required' => 'Please select a category for your request.',
        ]);

        try {
            // Get admin contact email
            $adminEmail = SystemConfiguration::where('key', 'admin_contact_email')
                ->where('category', 'general')
                ->value('value') ?? 'admin@transportation.gov';

            // Prepare email data
            $emailData = [
                'name' => $request->name,
                'email' => $request->email,
                'personal_number' => $request->personal_number,
                'subject' => $request->subject,
                'message' => $request->message,
                'urgency' => $request->urgency,
                'category' => $request->category,
                'submitted_at' => now()->format('Y-m-d H:i:s T'),
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip(),
            ];

            // Send email to admin
            Mail::send('emails.contact-admin', $emailData, function ($mail) use ($adminEmail, $request) {
                $mail->to($adminEmail)
                     ->subject('[Fleet Management System] Contact Request: ' . $request->subject)
                     ->replyTo($request->email, $request->name);
            });

            // Log the contact request
            Log::info('Contact admin request submitted', [
                'name' => $request->name,
                'email' => $request->email,
                'subject' => $request->subject,
                'urgency' => $request->urgency,
                'category' => $request->category,
            ]);

            // Determine response time based on urgency
            $responseTime = match($request->urgency) {
                'critical' => '2-4 hours',
                'high' => '4-8 hours', 
                'medium' => '24-48 hours',
                'low' => '2-3 business days',
                default => '24-48 hours'
            };

            // Clear form data on success
            $request->session()->forget(['_old_input']);

            return redirect()->back()->with('success', 
                "✅ Message sent successfully! We've received your {$request->urgency} priority request and will respond within {$responseTime}. Check your email ({$request->email}) for updates."
            );

        } catch (\Exception $e) {
            Log::error('Failed to send contact admin email', [
                'error' => $e->getMessage(),
                'email' => $request->email,
                'subject' => $request->subject,
            ]);

            return redirect()->back()
                ->with('error', 
                    '❌ Unable to send your message at this time. Please try again in a few minutes or contact support directly at ' . ($adminEmail ?? 'admin@transportation.gov') . '.'
                )
                ->withInput();
        }
    }
}