<?php

namespace Tests\Unit;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_security_event()
    {
        $user = User::factory()->create();
        
        $event = SecurityEvent::create([
            'event_type' => SecurityEvent::EVENT_FAILED_LOGIN,
            'severity' => SecurityEvent::SEVERITY_MEDIUM,
            'user_id' => $user->id,
            'ip_address' => '192.168.1.1',
            'user_agent' => 'Mozilla/5.0',
            'details' => ['attempted_email' => 'test@example.com'],
        ]);

        $this->assertDatabaseHas('security_events', [
            'event_type' => SecurityEvent::EVENT_FAILED_LOGIN,
            'severity' => SecurityEvent::SEVERITY_MEDIUM,
            'user_id' => $user->id,
            'ip_address' => '192.168.1.1',
        ]);
    }

    public function test_can_log_failed_login_event()
    {
        $user = User::factory()->create();
        
        $event = SecurityEvent::logFailedLogin($user->id, ['attempted_email' => 'test@example.com']);
        
        $this->assertEquals(SecurityEvent::EVENT_FAILED_LOGIN, $event->event_type);
        $this->assertEquals(SecurityEvent::SEVERITY_MEDIUM, $event->severity);
        $this->assertEquals($user->id, $event->user_id);
        $this->assertArrayHasKey('attempted_email', $event->details);
    }

    public function test_can_log_suspicious_activity_event()
    {
        $user = User::factory()->create();
        
        $event = SecurityEvent::logSuspiciousActivity($user->id, ['activity_type' => 'unusual_access']);
        
        $this->assertEquals(SecurityEvent::EVENT_SUSPICIOUS_ACTIVITY, $event->event_type);
        $this->assertEquals(SecurityEvent::SEVERITY_HIGH, $event->severity);
        $this->assertEquals($user->id, $event->user_id);
        $this->assertArrayHasKey('activity_type', $event->details);
    }

    public function test_can_resolve_security_event()
    {
        $user = User::factory()->create();
        $resolver = User::factory()->create();
        
        $event = SecurityEvent::create([
            'event_type' => SecurityEvent::EVENT_FAILED_LOGIN,
            'severity' => SecurityEvent::SEVERITY_MEDIUM,
            'user_id' => $user->id,
            'resolved' => false,
        ]);

        $this->actingAs($resolver);
        $result = $event->resolve('Issue resolved by admin');
        
        $this->assertTrue($result);
        $this->assertTrue($event->fresh()->resolved);
        $this->assertEquals($resolver->id, $event->fresh()->resolved_by);
        $this->assertEquals('Issue resolved by admin', $event->fresh()->resolution_notes);
        $this->assertNotNull($event->fresh()->resolved_at);
    }

    public function test_event_type_label_accessor()
    {
        $event = SecurityEvent::factory()->create([
            'event_type' => SecurityEvent::EVENT_FAILED_LOGIN,
        ]);

        $this->assertEquals('Failed Login Attempt', $event->event_type_label);
    }

    public function test_severity_label_accessor()
    {
        $event = SecurityEvent::factory()->create([
            'severity' => SecurityEvent::SEVERITY_CRITICAL,
        ]);

        $this->assertEquals('Critical', $event->severity_label);
    }

    public function test_severity_color_accessor()
    {
        $criticalEvent = SecurityEvent::factory()->create(['severity' => SecurityEvent::SEVERITY_CRITICAL]);
        $highEvent = SecurityEvent::factory()->create(['severity' => SecurityEvent::SEVERITY_HIGH]);
        $mediumEvent = SecurityEvent::factory()->create(['severity' => SecurityEvent::SEVERITY_MEDIUM]);
        $lowEvent = SecurityEvent::factory()->create(['severity' => SecurityEvent::SEVERITY_LOW]);

        $this->assertEquals('red', $criticalEvent->severity_color);
        $this->assertEquals('orange', $highEvent->severity_color);
        $this->assertEquals('yellow', $mediumEvent->severity_color);
        $this->assertEquals('green', $lowEvent->severity_color);
    }

    public function test_scopes_work_correctly()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        SecurityEvent::factory()->create([
            'event_type' => SecurityEvent::EVENT_FAILED_LOGIN,
            'severity' => SecurityEvent::SEVERITY_CRITICAL,
            'user_id' => $user1->id,
            'resolved' => false,
        ]);

        SecurityEvent::factory()->create([
            'event_type' => SecurityEvent::EVENT_SUSPICIOUS_ACTIVITY,
            'severity' => SecurityEvent::SEVERITY_HIGH,
            'user_id' => $user2->id,
            'resolved' => true,
        ]);

        SecurityEvent::factory()->create([
            'event_type' => SecurityEvent::EVENT_FAILED_LOGIN,
            'severity' => SecurityEvent::SEVERITY_MEDIUM,
            'user_id' => $user1->id,
            'resolved' => false,
        ]);

        // Test event type scope
        $failedLogins = SecurityEvent::byEventType(SecurityEvent::EVENT_FAILED_LOGIN)->get();
        $this->assertCount(2, $failedLogins);

        // Test severity scope
        $criticalEvents = SecurityEvent::bySeverity(SecurityEvent::SEVERITY_CRITICAL)->get();
        $this->assertCount(1, $criticalEvents);

        // Test user scope
        $user1Events = SecurityEvent::byUser($user1->id)->get();
        $this->assertCount(2, $user1Events);

        // Test resolved scope
        $resolvedEvents = SecurityEvent::resolved()->get();
        $this->assertCount(1, $resolvedEvents);

        // Test unresolved scope
        $unresolvedEvents = SecurityEvent::unresolved()->get();
        $this->assertCount(2, $unresolvedEvents);

        // Test critical scope
        $criticalEvents = SecurityEvent::critical()->get();
        $this->assertCount(1, $criticalEvents);
    }

    public function test_can_get_statistics()
    {
        $user = User::factory()->create();

        // Create test events
        SecurityEvent::factory()->create([
            'severity' => SecurityEvent::SEVERITY_CRITICAL,
            'resolved' => false,
            'created_at' => now()->subDays(5),
        ]);

        SecurityEvent::factory()->create([
            'severity' => SecurityEvent::SEVERITY_HIGH,
            'resolved' => true,
            'created_at' => now()->subDays(3),
        ]);

        SecurityEvent::factory()->create([
            'severity' => SecurityEvent::SEVERITY_MEDIUM,
            'resolved' => false,
            'created_at' => now()->subDays(1),
        ]);

        $stats = SecurityEvent::getStatistics(30);

        $this->assertEquals(3, $stats['total_events']);
        $this->assertEquals(1, $stats['resolved_events']);
        $this->assertEquals(2, $stats['unresolved_events']);
        $this->assertEquals(1, $stats['critical_events']);
        $this->assertEquals(1, $stats['high_events']);
        $this->assertEquals(33.33, round($stats['resolution_rate'], 2));
        $this->assertArrayHasKey('by_type', $stats);
        $this->assertArrayHasKey('by_severity', $stats);
    }

    public function test_relationships_work_correctly()
    {
        $user = User::factory()->create();
        $resolver = User::factory()->create();

        $event = SecurityEvent::factory()->create([
            'user_id' => $user->id,
            'resolved_by' => $resolver->id,
        ]);

        $this->assertEquals($user->id, $event->user->id);
        $this->assertEquals($resolver->id, $event->resolvedBy->id);
    }
}