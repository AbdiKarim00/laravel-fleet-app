<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class TestCredentials extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:credentials {personal_number} {password}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test user credentials without session';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $personalNumber = $this->argument('personal_number');
        $password = $this->argument('password');

        $this->info("Testing credentials for: {$personalNumber}");

        // Find user
        $user = User::where('personal_number', $personalNumber)->where('is_active', true)->first();

        if (!$user) {
            $this->error("❌ User not found or inactive");
            return 1;
        }

        $this->info("✅ User found: {$user->name} (ID: {$user->id})");
        $this->info("   Email: {$user->email}");
        $this->info("   Role: " . ($user->role?->name ?? 'No role assigned'));
        $this->info("   Active: " . ($user->is_active ? 'Yes' : 'No'));

        // Test password
        $passwordMatches = Hash::check($password, $user->password);

        if ($passwordMatches) {
            $this->info("✅ Password matches!");
            $this->info("");
            $this->info("🎉 Credentials are valid! You should be able to login with:");
            $this->info("   Personal Number: {$personalNumber}");
            $this->info("   Password: {$password}");
        } else {
            $this->error("❌ Password does not match");
        }

        return 0;
    }
}
