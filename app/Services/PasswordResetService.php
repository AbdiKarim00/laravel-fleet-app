<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PasswordResetService
{
    /**
     * Generate and store password reset token
     */
    public function generateResetToken(string $email): string
    {
        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'email' => $email,
                'token' => Hash::make($token),
                'created_at' => Carbon::now()
            ]
        );

        return $token;
    }

    /**
     * Validate password reset token
     */
    public function validateResetToken(string $email, string $token): array
    {
        $passwordReset = DB::table('password_reset_tokens')
                          ->where('email', $email)
                          ->first();

        if (!$passwordReset) {
            return ['valid' => false, 'message' => 'Invalid password reset token.'];
        }

        if (!Hash::check($token, $passwordReset->token)) {
            return ['valid' => false, 'message' => 'Invalid password reset token.'];
        }

        if (Carbon::parse($passwordReset->created_at)->addHours(24)->isPast()) {
            $this->deleteResetToken($email);
            return ['valid' => false, 'message' => 'Password reset token has expired.'];
        }

        return ['valid' => true, 'message' => 'Token is valid.'];
    }

    /**
     * Reset user password
     */
    public function resetPassword(string $email, string $password): bool
    {
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            return false;
        }

        $user->update([
            'password' => Hash::make($password),
        ]);

        $this->deleteResetToken($email);

        return true;
    }

    /**
     * Delete password reset token
     */
    public function deleteResetToken(string $email): void
    {
        DB::table('password_reset_tokens')
          ->where('email', $email)
          ->delete();
    }

    /**
     * Clean expired tokens
     */
    public function cleanExpiredTokens(): int
    {
        return DB::table('password_reset_tokens')
                 ->where('created_at', '<', Carbon::now()->subHours(24))
                 ->delete();
    }

    /**
     * Send password reset email
     */
    public function sendResetEmail(User $user, string $token): bool
    {
        try {
            $resetUrl = route('password.reset', [
                'token' => $token, 
                'email' => $user->email
            ]);

            Mail::send('emails.password-reset', [
                'user' => $user,
                'token' => $token,
                'resetUrl' => $resetUrl
            ], function ($message) use ($user) {
                $message->to($user->email)
                       ->subject('Reset Your Password - Fleet Management System');
            });

            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send password reset email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get reset token statistics
     */
    public function getResetTokenStats(): array
    {
        $total = DB::table('password_reset_tokens')->count();
        $expired = DB::table('password_reset_tokens')
                    ->where('created_at', '<', Carbon::now()->subHours(24))
                    ->count();
        $active = $total - $expired;

        return [
            'total' => $total,
            'active' => $active,
            'expired' => $expired,
        ];
    }
}