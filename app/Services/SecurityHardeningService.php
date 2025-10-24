<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SecurityHardeningService
{
    // Security constants
    const MAX_LOGIN_ATTEMPTS = 5;
    const LOCKOUT_DURATION = 900; // 15 minutes
    const PASSWORD_MIN_LENGTH = 12;
    const SESSION_TIMEOUT = 3600; // 1 hour for government systems
    const MFA_CODE_EXPIRY = 300; // 5 minutes
    
    /**
     * Check if IP address is blocked due to too many failed attempts
     */
    public function isIpBlocked(string $ip): bool
    {
        $key = "blocked_ip:{$ip}";
        return Cache::has($key);
    }

    /**
     * Record failed login attempt
     */
    public function recordFailedLogin(string $ip, ?string $email = null): void
    {
        $key = "login_attempts:{$ip}";
        $attempts = Cache::get($key, 0) + 1;
        
        // Store attempts for 1 hour
        Cache::put($key, $attempts, 3600);
        
        // Block IP if too many attempts
        if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
            $this->blockIp($ip, $email);
        }
        
        // Log security event
        Log::warning('Failed login attempt', [
            'ip' => $ip,
            'email' => $email,
            'attempts' => $attempts,
            'user_agent' => request()->userAgent(),
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Block IP address
     */
    private function blockIp(string $ip, ?string $email = null): void
    {
        $blockKey = "blocked_ip:{$ip}";
        Cache::put($blockKey, true, self::LOCKOUT_DURATION);
        
        // Log security incident
        Log::critical('IP address blocked due to multiple failed login attempts', [
            'ip' => $ip,
            'email' => $email,
            'blocked_until' => now()->addSeconds(self::LOCKOUT_DURATION)->toISOString(),
            'user_agent' => request()->userAgent(),
        ]);
        
        // Store in database for permanent record
        DB::table('security_incidents')->insert([
            'type' => 'ip_blocked',
            'ip_address' => $ip,
            'email' => $email,
            'details' => json_encode([
                'reason' => 'Multiple failed login attempts',
                'attempts' => self::MAX_LOGIN_ATTEMPTS,
                'user_agent' => request()->userAgent(),
            ]),
            'created_at' => now(),
        ]);
    }

    /**
     * Clear failed login attempts on successful login
     */
    public function clearFailedAttempts(string $ip): void
    {
        Cache::forget("login_attempts:{$ip}");
    }

    /**
     * Validate password strength for government standards
     */
    public function validatePasswordStrength(string $password): array
    {
        $errors = [];
        
        // Minimum length
        if (strlen($password) < self::PASSWORD_MIN_LENGTH) {
            $errors[] = "Password must be at least " . self::PASSWORD_MIN_LENGTH . " characters long";
        }
        
        // Must contain uppercase letter
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        }
        
        // Must contain lowercase letter
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        }
        
        // Must contain number
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        }
        
        // Must contain special character
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = "Password must contain at least one special character";
        }
        
        // Check against common passwords
        if ($this->isCommonPassword($password)) {
            $errors[] = "Password is too common. Please choose a more secure password";
        }
        
        // Check for sequential characters
        if ($this->hasSequentialCharacters($password)) {
            $errors[] = "Password should not contain sequential characters (e.g., 123, abc)";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'strength_score' => $this->calculatePasswordStrength($password),
        ];
    }

    /**
     * Check if password is in common passwords list
     */
    private function isCommonPassword(string $password): bool
    {
        $commonPasswords = [
            'password', 'password123', '123456', '123456789', 'qwerty',
            'abc123', 'password1', 'admin', 'administrator', 'root',
            'user', 'guest', 'test', 'demo', 'welcome', 'login',
            'pass', 'secret', 'master', 'super', 'government',
            'kenya', 'nairobi', 'fleet', 'vehicle', 'driver',
        ];
        
        return in_array(strtolower($password), $commonPasswords);
    }

    /**
     * Check for sequential characters
     */
    private function hasSequentialCharacters(string $password): bool
    {
        $sequences = ['123', '234', '345', '456', '567', '678', '789', '890',
                     'abc', 'bcd', 'cde', 'def', 'efg', 'fgh', 'ghi', 'hij'];
        
        $lowerPassword = strtolower($password);
        foreach ($sequences as $sequence) {
            if (strpos($lowerPassword, $sequence) !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Calculate password strength score (0-100)
     */
    private function calculatePasswordStrength(string $password): int
    {
        $score = 0;
        
        // Length bonus
        $score += min(25, strlen($password) * 2);
        
        // Character variety bonus
        if (preg_match('/[a-z]/', $password)) $score += 10;
        if (preg_match('/[A-Z]/', $password)) $score += 10;
        if (preg_match('/[0-9]/', $password)) $score += 10;
        if (preg_match('/[^A-Za-z0-9]/', $password)) $score += 15;
        
        // Complexity bonus
        if (preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) $score += 10;
        
        // Deduct for common patterns
        if ($this->isCommonPassword($password)) $score -= 30;
        if ($this->hasSequentialCharacters($password)) $score -= 20;
        
        return max(0, min(100, $score));
    }

    /**
     * Generate secure session token
     */
    public function generateSecureToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * Encrypt sensitive data
     */
    public function encryptSensitiveData(string $data): string
    {
        return encrypt($data);
    }

    /**
     * Decrypt sensitive data
     */
    public function decryptSensitiveData(string $encryptedData): string
    {
        return decrypt($encryptedData);
    }

    /**
     * Sanitize input to prevent XSS
     */
    public function sanitizeInput(string $input): string
    {
        // Remove HTML tags and encode special characters
        $sanitized = htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8');
        
        // Additional sanitization for common XSS patterns
        $sanitized = preg_replace('/javascript:/i', '', $sanitized);
        $sanitized = preg_replace('/on\w+\s*=/i', '', $sanitized);
        
        return $sanitized;
    }

    /**
     * Generate Content Security Policy header
     */
    public function generateCSPHeader(): string
    {
        $isDevelopment = config('app.env') === 'local' || config('app.debug');
        
        if ($isDevelopment) {
            return ''; // Disable CSP in development
        }

        // Strict CSP for production
        $csp = [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'", // Needed for Inertia.js
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com", // Needed for Tailwind CSS and fonts
                "img-src 'self' data: https:",
                "font-src 'self' https: https://fonts.googleapis.com https://fonts.gstatic.com",
                "connect-src 'self'",
                "media-src 'self'",
                "object-src 'none'",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ];
        
        return implode('; ', $csp);
    }

    /**
     * Check for suspicious activity patterns
     */
    public function detectSuspiciousActivity(Request $request): bool
    {
        $ip = $request->ip();
        $userAgent = $request->userAgent();
        
        // Check for rapid requests from same IP
        $requestKey = "requests:{$ip}";
        $requests = Cache::get($requestKey, 0) + 1;
        Cache::put($requestKey, $requests, 60); // Track for 1 minute
        
        if ($requests > 100) { // More than 100 requests per minute
            $this->logSuspiciousActivity('rapid_requests', $ip, [
                'requests_per_minute' => $requests,
                'user_agent' => $userAgent,
            ]);
            return true;
        }
        
        // Check for suspicious user agents
        $suspiciousAgents = [
            'sqlmap', 'nikto', 'nmap', 'masscan', 'zap', 'burp',
            'wget', 'curl', 'python-requests', 'bot', 'crawler',
        ];
        
        foreach ($suspiciousAgents as $agent) {
            if (stripos($userAgent, $agent) !== false) {
                $this->logSuspiciousActivity('suspicious_user_agent', $ip, [
                    'user_agent' => $userAgent,
                    'matched_pattern' => $agent,
                ]);
                return true;
            }
        }
        
        return false;
    }

    /**
     * Log suspicious activity
     */
    private function logSuspiciousActivity(string $type, string $ip, array $details): void
    {
        Log::warning('Suspicious activity detected', [
            'type' => $type,
            'ip' => $ip,
            'details' => $details,
            'timestamp' => now()->toISOString(),
        ]);
        
        // Store in database
        DB::table('security_incidents')->insert([
            'type' => $type,
            'ip_address' => $ip,
            'details' => json_encode($details),
            'created_at' => now(),
        ]);
    }

    /**
     * Validate file upload security
     */
    public function validateFileUpload($file): array
    {
        $errors = [];
        
        if (!$file) {
            return ['valid' => false, 'errors' => ['No file provided']];
        }
        
        // Check file size (max 10MB for government documents)
        if ($file->getSize() > 10 * 1024 * 1024) {
            $errors[] = 'File size must be less than 10MB';
        }
        
        // Check allowed file types
        $allowedTypes = [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif'
        ];
        
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $allowedTypes)) {
            $errors[] = 'File type not allowed. Allowed types: ' . implode(', ', $allowedTypes);
        }
        
        // Check MIME type
        $mimeType = $file->getMimeType();
        $allowedMimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'image/jpeg',
            'image/png',
            'image/gif',
        ];
        
        if (!in_array($mimeType, $allowedMimes)) {
            $errors[] = 'Invalid file type detected';
        }
        
        // Scan for malicious content (basic check)
        $content = file_get_contents($file->getPathname());
        $maliciousPatterns = [
            '<?php', '<%', '<script', 'javascript:', 'vbscript:',
            'onload=', 'onerror=', 'onclick=', 'eval(', 'exec(',
        ];
        
        foreach ($maliciousPatterns as $pattern) {
            if (stripos($content, $pattern) !== false) {
                $errors[] = 'File contains potentially malicious content';
                break;
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
}