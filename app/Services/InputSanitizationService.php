<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use HTMLPurifier;
use HTMLPurifier_Config;

class InputSanitizationService
{
    private HTMLPurifier $purifier;
    private HTMLPurifier $emailPurifier;
    
    public function __construct()
    {
        $this->initializePurifiers();
    }
    
    /**
     * Initialize HTML purifiers with different configurations
     */
    private function initializePurifiers(): void
    {
        // General purpose purifier
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,br,strong,em,u,a[href],ul,ol,li');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('AutoFormat.RemoveEmpty', true);
        $this->purifier = new HTMLPurifier($config);
        
        // Email-specific purifier (more restrictive)
        $emailConfig = HTMLPurifier_Config::createDefault();
        $emailConfig->set('HTML.Allowed', 'p,br,strong,em,a[href]');
        $emailConfig->set('URI.AllowedSchemes', ['https' => true, 'mailto' => true]);
        $emailConfig->set('AutoFormat.RemoveEmpty', true);
        $emailConfig->set('HTML.Nofollow', true);
        $this->emailPurifier = new HTMLPurifier($emailConfig);
    }
    
    /**
     * Sanitize input for general use
     */
    public function sanitizeInput(mixed $input): mixed
    {
        if (is_string($input)) {
            // For general input, also remove HTML
            $sanitized = $this->sanitizeString($input);
            return $this->sanitizeHtml($sanitized);
        }
        
        if (is_array($input)) {
            return array_map([$this, 'sanitizeInput'], $input);
        }
        
        return $input;
    }
    
    /**
     * Sanitize string input
     */
    public function sanitizeString(string $input): string
    {
        // Remove null bytes
        $input = str_replace("\0", '', $input);
        
        // Normalize line endings
        $input = str_replace(["\r\n", "\r"], "\n", $input);
        
        // Remove control characters except tabs and newlines
        $input = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $input);
        
        // Trim whitespace
        $input = trim($input);
        
        return $input;
    }
    
    /**
     * Sanitize HTML content for email templates
     */
    public function sanitizeEmailContent(string $content): string
    {
        // First apply general sanitization
        $content = $this->sanitizeString($content);
        
        // Then apply HTML purification for emails
        $content = $this->emailPurifier->purify($content);
        
        // Additional email-specific sanitization
        $content = $this->removeEmailThreats($content);
        
        return $content;
    }
    
    /**
     * Sanitize HTML content for general display
     */
    public function sanitizeHtml(string $html): string
    {
        return $this->purifier->purify($html);
    }
    
    /**
     * Remove potential email-specific threats
     */
    private function removeEmailThreats(string $content): string
    {
        // Remove javascript: URLs
        $content = preg_replace('/javascript:/i', '', $content);
        
        // Remove data: URLs (except safe image types)
        $content = preg_replace('/data:(?!image\/(png|jpg|jpeg|gif|svg\+xml))/i', '', $content);
        
        // Remove vbscript: URLs
        $content = preg_replace('/vbscript:/i', '', $content);
        
        // Remove on* event handlers
        $content = preg_replace('/\s*on\w+\s*=/i', '', $content);
        
        return $content;
    }
    
    /**
     * Validate and sanitize email address
     */
    public function sanitizeEmail(string $email): string
    {
        $email = $this->sanitizeString($email);
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email address format');
        }
        
        return strtolower($email);
    }
    
    /**
     * Sanitize phone number
     */
    public function sanitizePhone(string $phone): string
    {
        // Remove all non-digit characters except + and spaces, hyphens, parentheses
        $phone = preg_replace('/[^\d\+\s\-\(\)]/', '', $phone);
        
        // Remove extra spaces and normalize
        $phone = preg_replace('/\s+/', ' ', trim($phone));
        
        // Remove trailing numbers that might be extensions
        $phone = preg_replace('/\s+\d{1,4}$/', '', $phone);
        
        return $phone;
    }
    
    /**
     * Sanitize personal number (Swedish personnummer)
     */
    public function sanitizePersonalNumber(string $personalNumber): string
    {
        // Remove all non-digit characters except hyphens
        $personalNumber = preg_replace('/[^\d\-]/', '', $personalNumber);
        
        // Normalize format (YYYYMMDD-XXXX or YYMMDD-XXXX)
        if (preg_match('/^(\d{6,8})(\d{4})$/', $personalNumber, $matches)) {
            $personalNumber = $matches[1] . '-' . $matches[2];
        }
        
        return $personalNumber;
    }
    
    /**
     * Detect and log potential XSS attempts
     */
    public function detectXssAttempt(string $input, string $field = 'unknown'): bool
    {
        $xssPatterns = [
            '/<script[^>]*>.*?<\/script>/is',
            '/javascript:/i',
            '/vbscript:/i',
            '/on\w+\s*=/i',
            '/<iframe[^>]*>/i',
            '/<object[^>]*>/i',
            '/<embed[^>]*>/i',
            '/<form[^>]*>/i',
            '/expression\s*\(/i',
            '/url\s*\(/i',
        ];
        
        foreach ($xssPatterns as $pattern) {
            if (preg_match($pattern, $input)) {
                Log::warning('Potential XSS attempt detected', [
                    'field' => $field,
                    'pattern' => $pattern,
                    'input_length' => strlen($input),
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'user_id' => auth()->id(),
                ]);
                
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Sanitize access request data
     */
    public function sanitizeAccessRequestData(array $data): array
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            switch ($key) {
                case 'email':
                    $sanitized[$key] = $this->sanitizeEmail($value);
                    break;
                    
                case 'phone':
                    $sanitized[$key] = $this->sanitizePhone($value);
                    break;
                    
                case 'personal_number':
                    $sanitized[$key] = $this->sanitizePersonalNumber($value);
                    break;
                    
                case 'reason':
                case 'comments':
                    // Check for XSS attempts in text fields
                    $this->detectXssAttempt($value, $key);
                    $sanitized[$key] = $this->sanitizeHtml($this->sanitizeString($value));
                    break;
                    
                default:
                    $sanitized[$key] = $this->sanitizeInput($value);
                    break;
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Prepare email template variables with sanitization
     */
    public function prepareEmailVariables(array $variables): array
    {
        $sanitized = [];
        
        foreach ($variables as $key => $value) {
            if (is_string($value)) {
                // Sanitize for email context
                $sanitized[$key] = $this->sanitizeEmailContent($value);
            } else {
                $sanitized[$key] = $this->sanitizeInput($value);
            }
        }
        
        return $sanitized;
    }
}