<?php

namespace Database\Factories;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SecurityEvent>
 */
class SecurityEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $eventTypes = array_keys(SecurityEvent::EVENT_TYPES);
        $severities = array_keys(SecurityEvent::SEVERITIES);
        
        return [
            'event_type' => $this->faker->randomElement($eventTypes),
            'severity' => $this->faker->randomElement($severities),
            'user_id' => $this->faker->boolean(70) ? User::factory() : null, // 70% chance of having a user
            'ip_address' => $this->faker->ipv4,
            'user_agent' => $this->faker->userAgent,
            'details' => [
                'timestamp' => $this->faker->dateTimeThisMonth->format('c'),
                'additional_info' => $this->faker->sentence,
                'request_url' => $this->faker->url,
            ],
            'resolved' => $this->faker->boolean(60), // 60% chance of being resolved
            'resolved_at' => $this->faker->boolean(60) ? $this->faker->dateTimeThisMonth : null,
            'resolved_by' => $this->faker->boolean(60) ? User::factory() : null,
            'resolution_notes' => $this->faker->boolean(60) ? $this->faker->paragraph : null,
        ];
    }

    /**
     * Indicate that the security event is unresolved.
     */
    public function unresolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'resolved' => false,
            'resolved_at' => null,
            'resolved_by' => null,
            'resolution_notes' => null,
        ]);
    }

    /**
     * Indicate that the security event is resolved.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'resolved' => true,
            'resolved_at' => $this->faker->dateTimeThisMonth,
            'resolved_by' => User::factory(),
            'resolution_notes' => $this->faker->paragraph,
        ]);
    }

    /**
     * Create a critical security event.
     */
    public function critical(): static
    {
        return $this->state(fn (array $attributes) => [
            'severity' => SecurityEvent::SEVERITY_CRITICAL,
            'event_type' => $this->faker->randomElement([
                SecurityEvent::EVENT_DATA_BREACH,
                SecurityEvent::EVENT_PRIVILEGE_ESCALATION,
                SecurityEvent::EVENT_UNAUTHORIZED_ACCESS,
            ]),
        ]);
    }

    /**
     * Create a failed login event.
     */
    public function failedLogin(): static
    {
        return $this->state(fn (array $attributes) => [
            'event_type' => SecurityEvent::EVENT_FAILED_LOGIN,
            'severity' => SecurityEvent::SEVERITY_MEDIUM,
            'details' => [
                'attempted_email' => $this->faker->email,
                'timestamp' => $this->faker->dateTimeThisMonth->format('c'),
                'login_attempts' => $this->faker->numberBetween(1, 5),
            ],
        ]);
    }

    /**
     * Create a suspicious activity event.
     */
    public function suspiciousActivity(): static
    {
        return $this->state(fn (array $attributes) => [
            'event_type' => SecurityEvent::EVENT_SUSPICIOUS_ACTIVITY,
            'severity' => SecurityEvent::SEVERITY_HIGH,
            'details' => [
                'activity_type' => $this->faker->randomElement(['unusual_access_pattern', 'multiple_failed_attempts', 'suspicious_requests']),
                'timestamp' => $this->faker->dateTimeThisMonth->format('c'),
                'request_count' => $this->faker->numberBetween(10, 100),
            ],
        ]);
    }
}