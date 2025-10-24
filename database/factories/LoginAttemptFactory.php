<?php

namespace Database\Factories;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LoginAttempt>
 */
class LoginAttemptFactory extends Factory
{
    protected $model = LoginAttempt::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = $this->faker->randomElement(['success', 'failed', 'blocked']);
        $user = $status === 'success' ? User::inRandomOrder()->first() : null;
        
        return [
            'user_id' => $user?->id,
            'email' => $user?->email ?? $this->faker->email,
            'ip_address' => $this->faker->ipv4,
            'user_agent' => $this->faker->userAgent,
            'status' => $status,
            'failure_reason' => $status === 'failed' ? $this->getFailureReason() : null,
            'session_id' => $status === 'success' ? $this->faker->uuid : null,
            'metadata' => $this->getMetadata($status),
            'created_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }

    /**
     * Indicate that the login attempt was successful.
     */
    public function successful(): static
    {
        return $this->state(function (array $attributes) {
            $user = User::inRandomOrder()->first();
            return [
                'user_id' => $user->id,
                'email' => $user->email,
                'status' => 'success',
                'failure_reason' => null,
                'session_id' => $this->faker->uuid,
                'metadata' => [
                    'login_method' => $this->faker->randomElement(['password', '2fa', 'sso']),
                    'device_type' => $this->faker->randomElement(['desktop', 'mobile', 'tablet']),
                    'browser' => $this->faker->randomElement(['Chrome', 'Firefox', 'Safari', 'Edge']),
                    'location' => $this->faker->city . ', ' . $this->faker->country,
                ],
            ];
        });
    }

    /**
     * Indicate that the login attempt failed.
     */
    public function failed(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'user_id' => null,
                'status' => 'failed',
                'failure_reason' => $this->getFailureReason(),
                'session_id' => null,
                'metadata' => [
                    'attempt_count' => $this->faker->numberBetween(1, 5),
                    'device_type' => $this->faker->randomElement(['desktop', 'mobile', 'tablet']),
                    'browser' => $this->faker->randomElement(['Chrome', 'Firefox', 'Safari', 'Edge']),
                    'suspected_bot' => $this->faker->boolean(20),
                ],
            ];
        });
    }

    /**
     * Indicate that the login attempt was blocked.
     */
    public function blocked(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'user_id' => null,
                'status' => 'blocked',
                'failure_reason' => 'IP blocked due to suspicious activity',
                'session_id' => null,
                'metadata' => [
                    'block_reason' => $this->faker->randomElement([
                        'too_many_failed_attempts',
                        'suspicious_ip',
                        'rate_limit_exceeded',
                        'geo_blocked'
                    ]),
                    'previous_attempts' => $this->faker->numberBetween(5, 20),
                    'blocked_until' => Carbon::now()->addHours($this->faker->numberBetween(1, 24))->toISOString(),
                ],
            ];
        });
    }

    /**
     * Create login attempts during business hours.
     */
    public function businessHours(): static
    {
        return $this->state(function (array $attributes) {
            $businessHour = $this->faker->numberBetween(8, 18);
            $date = $this->faker->dateTimeBetween('-30 days', 'now');
            $date->setTime($businessHour, $this->faker->numberBetween(0, 59));
            
            return [
                'created_at' => $date,
            ];
        });
    }

    /**
     * Create login attempts outside business hours.
     */
    public function afterHours(): static
    {
        return $this->state(function (array $attributes) {
            $afterHour = $this->faker->randomElement([0, 1, 2, 3, 4, 5, 19, 20, 21, 22, 23]);
            $date = $this->faker->dateTimeBetween('-30 days', 'now');
            $date->setTime($afterHour, $this->faker->numberBetween(0, 59));
            
            return [
                'created_at' => $date,
                'metadata' => array_merge($this->getMetadata($attributes['status'] ?? 'failed'), [
                    'after_hours' => true,
                    'risk_score' => $this->faker->numberBetween(6, 10),
                ]),
            ];
        });
    }

    /**
     * Create suspicious login attempts from same IP.
     */
    public function suspicious(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'ip_address' => '192.168.1.' . $this->faker->numberBetween(100, 200),
                'status' => 'failed',
                'failure_reason' => $this->faker->randomElement([
                    'Invalid credentials',
                    'Account locked',
                    'Too many attempts'
                ]),
                'metadata' => [
                    'suspicious_activity' => true,
                    'risk_score' => $this->faker->numberBetween(7, 10),
                    'pattern_detected' => $this->faker->randomElement([
                        'brute_force',
                        'credential_stuffing',
                        'dictionary_attack'
                    ]),
                    'attempt_frequency' => 'high',
                ],
            ];
        });
    }

    /**
     * Get realistic failure reasons.
     */
    private function getFailureReason(): string
    {
        return $this->faker->randomElement([
            'Invalid credentials',
            'Account locked',
            'Account disabled',
            'Password expired',
            'Too many failed attempts',
            'Invalid email format',
            'Account not found',
            '2FA verification failed',
            'Session expired',
            'IP not whitelisted',
        ]);
    }

    /**
     * Get metadata based on status.
     */
    private function getMetadata(string $status): array
    {
        $baseMetadata = [
            'device_type' => $this->faker->randomElement(['desktop', 'mobile', 'tablet']),
            'browser' => $this->faker->randomElement(['Chrome', 'Firefox', 'Safari', 'Edge', 'Opera']),
            'os' => $this->faker->randomElement(['Windows', 'macOS', 'Linux', 'iOS', 'Android']),
            'screen_resolution' => $this->faker->randomElement(['1920x1080', '1366x768', '1440x900', '375x667']),
        ];

        switch ($status) {
            case 'success':
                return array_merge($baseMetadata, [
                    'login_method' => $this->faker->randomElement(['password', '2fa', 'sso', 'remember_token']),
                    'session_duration' => $this->faker->numberBetween(300, 28800), // 5 minutes to 8 hours
                    'location' => $this->faker->city . ', ' . $this->faker->country,
                ]);
                
            case 'failed':
                return array_merge($baseMetadata, [
                    'attempt_count' => $this->faker->numberBetween(1, 5),
                    'time_since_last_attempt' => $this->faker->numberBetween(1, 300),
                    'suspected_bot' => $this->faker->boolean(15),
                ]);
                
            case 'blocked':
                return array_merge($baseMetadata, [
                    'block_reason' => $this->faker->randomElement([
                        'too_many_failed_attempts',
                        'suspicious_ip',
                        'rate_limit_exceeded',
                        'geo_blocked',
                        'security_policy_violation'
                    ]),
                    'previous_attempts' => $this->faker->numberBetween(5, 50),
                    'blocked_duration' => $this->faker->numberBetween(3600, 86400), // 1 hour to 1 day
                ]);
                
            default:
                return $baseMetadata;
        }
    }
}