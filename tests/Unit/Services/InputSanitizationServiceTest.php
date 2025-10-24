<?php

namespace Tests\Unit\Services;

use App\Services\InputSanitizationService;
use Tests\TestCase;
use Illuminate\Support\Facades\Log;

class InputSanitizationServiceTest extends TestCase
{
    private InputSanitizationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new InputSanitizationService();
    }

    public function test_sanitize_string_removes_null_bytes()
    {
        $input = "Hello\0World";
        $result = $this->service->sanitizeString($input);
        
        $this->assertEquals('HelloWorld', $result);
    }

    public function test_sanitize_string_normalizes_line_endings()
    {
        $input = "Line1\r\nLine2\rLine3\nLine4";
        $result = $this->service->sanitizeString($input);
        
        $this->assertEquals("Line1\nLine2\nLine3\nLine4", $result);
    }

    public function test_sanitize_string_removes_control_characters()
    {
        $input = "Hello\x01\x02World\x7F";
        $result = $this->service->sanitizeString($input);
        
        $this->assertEquals('HelloWorld', $result);
    }

    public function test_sanitize_string_preserves_tabs_and_newlines()
    {
        $input = "Hello\tWorld\nNext Line";
        $result = $this->service->sanitizeString($input);
        
        $this->assertEquals("Hello\tWorld\nNext Line", $result);
    }

    public function test_sanitize_email_validates_format()
    {
        $validEmail = 'test@example.com';
        $result = $this->service->sanitizeEmail($validEmail);
        
        $this->assertEquals('test@example.com', $result);
    }

    public function test_sanitize_email_throws_exception_for_invalid_format()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email address format');
        
        $this->service->sanitizeEmail('invalid-email');
    }

    public function test_sanitize_email_converts_to_lowercase()
    {
        $email = 'TEST@EXAMPLE.COM';
        $result = $this->service->sanitizeEmail($email);
        
        $this->assertEquals('test@example.com', $result);
    }

    public function test_sanitize_phone_removes_invalid_characters()
    {
        $phone = '+1 (555) 123-4567 ext. 890';
        $result = $this->service->sanitizePhone($phone);
        
        $this->assertEquals('+1 (555) 123-4567', $result);
    }

    public function test_sanitize_personal_number_formats_correctly()
    {
        $personalNumber = '19901231-1234';
        $result = $this->service->sanitizePersonalNumber($personalNumber);
        
        $this->assertEquals('19901231-1234', $result);
    }

    public function test_sanitize_personal_number_adds_hyphen()
    {
        $personalNumber = '199012311234';
        $result = $this->service->sanitizePersonalNumber($personalNumber);
        
        $this->assertEquals('19901231-1234', $result);
    }

    public function test_sanitize_email_content_removes_javascript()
    {
        $content = 'Hello <script>alert("xss")</script> World';
        $result = $this->service->sanitizeEmailContent($content);
        
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringNotContainsString('alert', $result);
    }

    public function test_sanitize_email_content_allows_safe_html()
    {
        $content = 'Hello <strong>World</strong> and <em>Universe</em>';
        $result = $this->service->sanitizeEmailContent($content);
        
        $this->assertStringContainsString('<strong>World</strong>', $result);
        $this->assertStringContainsString('<em>Universe</em>', $result);
    }

    public function test_sanitize_html_removes_dangerous_tags()
    {
        $html = '<p>Safe content</p><script>alert("xss")</script><iframe src="evil.com"></iframe>';
        $result = $this->service->sanitizeHtml($html);
        
        $this->assertStringContainsString('<p>Safe content</p>', $result);
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringNotContainsString('<iframe>', $result);
    }

    public function test_detect_xss_attempt_identifies_script_tags()
    {
        Log::shouldReceive('warning')->once();
        
        $input = '<script>alert("xss")</script>';
        $result = $this->service->detectXssAttempt($input, 'test_field');
        
        $this->assertTrue($result);
    }

    public function test_detect_xss_attempt_identifies_javascript_urls()
    {
        Log::shouldReceive('warning')->once();
        
        $input = '<a href="javascript:alert(1)">Click me</a>';
        $result = $this->service->detectXssAttempt($input, 'test_field');
        
        $this->assertTrue($result);
    }

    public function test_detect_xss_attempt_identifies_event_handlers()
    {
        Log::shouldReceive('warning')->once();
        
        $input = '<img src="x" onerror="alert(1)">';
        $result = $this->service->detectXssAttempt($input, 'test_field');
        
        $this->assertTrue($result);
    }

    public function test_detect_xss_attempt_returns_false_for_safe_content()
    {
        $input = '<p>This is safe content with <strong>bold text</strong></p>';
        $result = $this->service->detectXssAttempt($input, 'test_field');
        
        $this->assertFalse($result);
    }



    public function test_prepare_email_variables_sanitizes_all_values()
    {
        $variables = [
            'user_name' => 'John <script>alert("xss")</script> Doe',
            'request_id' => 123,
            'message' => 'Hello <strong>World</strong>',
        ];
        
        $result = $this->service->prepareEmailVariables($variables);
        
        $this->assertStringNotContainsString('<script>', $result['user_name']);
        $this->assertEquals(123, $result['request_id']);
        $this->assertStringContainsString('<strong>World</strong>', $result['message']);
    }

    public function test_sanitize_input_handles_arrays()
    {
        $input = [
            'field1' => 'value1 <script>alert("xss")</script>',
            'field2' => 'value2',
            'nested' => [
                'field3' => 'value3 <script>alert("xss")</script>',
            ],
        ];
        
        $result = $this->service->sanitizeInput($input);
        
        $this->assertStringNotContainsString('<script>', $result['field1']);
        $this->assertEquals('value2', $result['field2']);
        $this->assertStringNotContainsString('<script>', $result['nested']['field3']);
    }

    public function test_sanitize_input_preserves_non_string_values()
    {
        $input = [
            'string' => 'test string',
            'integer' => 123,
            'boolean' => true,
            'null' => null,
            'float' => 12.34,
        ];
        
        $result = $this->service->sanitizeInput($input);
        
        $this->assertEquals('test string', $result['string']);
        $this->assertEquals(123, $result['integer']);
        $this->assertTrue($result['boolean']);
        $this->assertNull($result['null']);
        $this->assertEquals(12.34, $result['float']);
    }
}