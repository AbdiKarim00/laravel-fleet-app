<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BackupLog;

class BackupLogSeeder extends Seeder
{
    public function run(): void
    {
        $backups = [
            [
                'type' => 'full',
                'status' => 'completed',
                'size_bytes' => 131072000, // ~125 MB
                'duration_seconds' => 154, // 2m 34s
                'file_path' => storage_path('app/backups/backup_full_2025-08-27_05-30-00.tar.gz'),
                'started_at' => now()->subHours(2),
                'completed_at' => now()->subHours(2)->addSeconds(154),
                'metadata' => [
                    'backup_method' => 'full',
                    'compression' => 'gzip',
                    'created_by' => 'system'
                ]
            ],
            [
                'type' => 'database',
                'status' => 'completed',
                'size_bytes' => 47185920, // ~45 MB
                'duration_seconds' => 72, // 1m 12s
                'file_path' => storage_path('app/backups/backup_database_2025-08-26_02-00-00.tar.gz'),
                'started_at' => now()->subDay(),
                'completed_at' => now()->subDay()->addSeconds(72),
                'metadata' => [
                    'backup_method' => 'database',
                    'compression' => 'gzip',
                    'created_by' => 'scheduler'
                ]
            ],
            [
                'type' => 'database',
                'status' => 'completed',
                'size_bytes' => 46137344, // ~44 MB
                'duration_seconds' => 68,
                'file_path' => storage_path('app/backups/backup_database_2025-08-25_02-00-00.tar.gz'),
                'started_at' => now()->subDays(2),
                'completed_at' => now()->subDays(2)->addSeconds(68),
                'metadata' => [
                    'backup_method' => 'database',
                    'compression' => 'gzip',
                    'created_by' => 'scheduler'
                ]
            ],
            [
                'type' => 'database',
                'status' => 'failed',
                'size_bytes' => 0,
                'duration_seconds' => 15,
                'file_path' => null,
                'error_message' => 'Database connection timeout',
                'started_at' => now()->subDays(3),
                'completed_at' => now()->subDays(3)->addSeconds(15),
                'metadata' => [
                    'backup_method' => 'database',
                    'created_by' => 'scheduler'
                ]
            ],
            [
                'type' => 'files',
                'status' => 'completed',
                'size_bytes' => 89128960, // ~85 MB
                'duration_seconds' => 95,
                'file_path' => storage_path('app/backups/backup_files_2025-08-24_02-00-00.tar.gz'),
                'started_at' => now()->subDays(4),
                'completed_at' => now()->subDays(4)->addSeconds(95),
                'metadata' => [
                    'backup_method' => 'files',
                    'compression' => 'gzip',
                    'created_by' => 'scheduler'
                ]
            ]
        ];

        foreach ($backups as $backup) {
            BackupLog::create($backup);
        }
    }
}