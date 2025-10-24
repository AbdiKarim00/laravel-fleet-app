<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PasswordResetController extends Controller
{
    public function __construct(
        private PasswordResetService $passwordResetService
    ) {}


    /**
     * Send password reset link
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        // Check if user exists and is active
        $user = User::where('email', $request->email)
                   ->where('is_active', true)
                   ->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'No active account found with this email address.'
            ]);
        }

        // Generate and store token
        $token = $this->passwordResetService->generateResetToken($request->email);

        // Send email notification
        if ($this->passwordResetService->sendResetEmail($user, $token)) {
            return back()->with('status', 'Password reset link sent to your email address.');
        } else {
            return back()->withErrors([
                'email' => 'Failed to send password reset email. Please try again later.'
            ]);
        }
    }

    /**
     * Show the password reset form
     */
    public function showResetForm(Request $request, $token = null)
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Reset the password
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email|exists:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Validate token
        $validation = $this->passwordResetService->validateResetToken($request->email, $request->token);
        
        if (!$validation['valid']) {
            return back()->withErrors([
                'token' => $validation['message']
            ]);
        }

        // Reset password
        if (!$this->passwordResetService->resetPassword($request->email, $request->password)) {
            return back()->withErrors([
                'email' => 'User not found.'
            ]);
        }

        // Find user and log them in
        $user = User::where('email', $request->email)->first();
        auth('personal_number')->login($user);

        return redirect()->route('dashboard')->with('success', 'Password has been reset successfully.');
    }

    /**
     * Check token validity (AJAX endpoint)
     */
    public function checkToken(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
        ]);

        $validation = $this->passwordResetService->validateResetToken($request->email, $request->token);

        return response()->json([
            'valid' => $validation['valid'],
            'message' => $validation['message']
        ]);
    }
}