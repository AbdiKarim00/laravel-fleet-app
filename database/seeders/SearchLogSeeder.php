<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SearchLog;
use App\Models\User;

class SearchLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::take(5)->get();
        
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Please run UserSeeder first.');
            return;
        }

        $this->command->info('Creating search logs...');

        $searchTerms = [
            'City Auto',
            'brake service',
            'Nairobi',
            'oil change',
            'emergency repair',
            'Karen',
            'transmission',
            'John Kamau',
            'Quick Fix',
            'electrical repair'
        ];

        $searchCriteria = [
            ['searchTerm' => 'City Auto', 'status' => 'active'],
            ['searchTerm' => 'brake service', 'servicesOffered' => ['brake_service']],
            ['location' => 'Nairobi', 'status' => 'active'],
            ['searchTerm' => 'oil change', 'servicesOffered' => ['oil_change']],
            ['servicesOffered' => ['emergency_repair'], 'location' => 'Nairobi'],
            ['searchTerm' => 'Karen', 'minRating' => 4.0],
            ['searchTerm' => 'transmission', 'servicesOffered' => ['transmission_service']],
            ['searchTerm' => 'John Kamau'],
            ['searchTerm' => 'Quick Fix', 'hasActiveWorkOrders' => true],
            ['servicesOffered' => ['electrical_repair'], 'status' => 'active']
        ];

        // Create search logs for the past 30 days
        for ($i = 0; $i < 100; $i++) {
            $searchTerm = $searchTerms[array_rand($searchTerms)];
            $resultsCount = rand(0, 15);
            
            SearchLog::create([
                'user_id' => $users->random()->id,
                'query' => $searchTerm,
                'results_count' => $resultsCount,
                'created_at' => now()->subDays(rand(0, 30))->subHours(rand(0, 23))->subMinutes(rand(0, 59)),
            ]);
        }

        $this->command->info('Search logs created successfully!');
    }

    /**
     * Get random IP address
     */
    private function getRandomIpAddress(): string
    {
        return rand(192, 203) . '.' . rand(168, 255) . '.' . rand(1, 254) . '.' . rand(1, 254);
    }

    /**
     * Get random user agent
     */
    private function getRandomUserAgent(): string
    {
        $userAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:89.0) Gecko/20100101 Firefox/89.0',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.1.1 Safari/605.1.15',
        ];

        return $userAgents[array_rand($userAgents)];
    }
}