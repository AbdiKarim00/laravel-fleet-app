<?php

namespace App\Services;

use App\Models\BackupLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class BackupService
{
    private string $backupPath;

    public function __construct()
    {
        $this->backupPath = storage_path('app/backups');
        
        // Ensure backup directory exists
        if (!is_dir($this->backupPath)) {
            mkdir($this->backupPath, 0755, true);
        }
    }

    public function createBackup(string $type = 'full'): BackupLog
    {
        $backup = BackupLog::create([
            'type' => $type,
            'status' => 'pending',
            'started_at' => now()
        ]);

        try {
            $backup->update(['status' => 'running']);
            
            $filePath = $this->generateBackupFilePath($type);
            $startTime = microtime(true);
            
            switch ($type) {
                case 'database':
                    $this->createDatabaseBackup($filePath);
                    break;
                case 'files':
                    $this->createFilesBackup($filePath);
                    break;
                case 'full':
                default:
                    $this->createFullBackup($filePath);
                    break;
            }
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime);
            $size = file_exists($filePath) ? filesize($filePath) : 0;
            
            $backup->update([
                'status' => 'completed',
                'file_path' => $filePath,
                'size_bytes' => $size,
                'duration_seconds' => $duration,
                'completed_at' => now(),
                'metadata' => [
                    'backup_method' => $type,
                    'compression' => 'gzip',
                    'created_by' => auth()->user()->name ?? 'system'
                ]
            ]);
            
        } catch (\Exception $e) {
            $backup->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now()
            ]);
            
            Log::error('Backup failed: ' . $e->getMessage());
        }

        return $backup;
    }

    private function createDatabaseBackup(string $filePath): void
    {
        $databaseConfig = config('database.connections.' . config('database.default'));
        
        if ($databaseConfig['driver'] === 'pgsql') {
            $this->createPostgresBackup($filePath, $databaseConfig);
        } elseif ($databaseConfig['driver'] === 'mysql') {
            $this->createMysqlBackup($filePath, $databaseConfig);
        } else {
            throw new \Exception('Unsupported database driver: ' . $databaseConfig['driver']);
        }
    }

    private function createPostgresBackup(string $filePath, array $config): void
    {
        $command = sprintf(
            'PGPASSWORD=%s pg_dump -h %s -p %s -U %s -d %s | gzip > %s',
            escapeshellarg($config['password']),
            escapeshellarg($config['host']),
            escapeshellarg($config['port']),
            escapeshellarg($config['username']),
            escapeshellarg($config['database']),
            escapeshellarg($filePath)
        );
        
        $result = shell_exec($command);
        
        if (!file_exists($filePath) || filesize($filePath) === 0) {
            throw new \Exception('PostgreSQL backup failed');
        }
    }

    private function createMysqlBackup(string $filePath, array $config): void
    {
        $command = sprintf(
            'mysqldump -h %s -P %s -u %s -p%s %s | gzip > %s',
            escapeshellarg($config['host']),
            escapeshellarg($config['port']),
            escapeshellarg($config['username']),
            escapeshellarg($config['password']),
            escapeshellarg($config['database']),
            escapeshellarg($filePath)
        );
        
        $result = shell_exec($command);
        
        if (!file_exists($filePath) || filesize($filePath) === 0) {
            throw new \Exception('MySQL backup failed');
        }
    }

    private function createFilesBackup(string $filePath): void
    {
        $sourcePaths = [
            storage_path('app'),
            public_path('uploads'),
            base_path('.env'),
        ];
        
        $command = sprintf(
            'tar -czf %s %s',
            escapeshellarg($filePath),
            implode(' ', array_map('escapeshellarg', $sourcePaths))
        );
        
        $result = shell_exec($command);
        
        if (!file_exists($filePath)) {
            throw new \Exception('Files backup failed');
        }
    }

    private function createFullBackup(string $filePath): void
    {
        // Create temporary files for database and files
        $dbBackupPath = $this->generateBackupFilePath('database');
        $filesBackupPath = $this->generateBackupFilePath('files');
        
        try {
            $this->createDatabaseBackup($dbBackupPath);
            $this->createFilesBackup($filesBackupPath);
            
            // Combine into full backup
            $command = sprintf(
                'tar -czf %s %s %s',
                escapeshellarg($filePath),
                escapeshellarg($dbBackupPath),
                escapeshellarg($filesBackupPath)
            );
            
            shell_exec($command);
            
            // Clean up temporary files
            if (file_exists($dbBackupPath)) {
                unlink($dbBackupPath);
            }
            if (file_exists($filesBackupPath)) {
                unlink($filesBackupPath);
            }
            
        } catch (\Exception $e) {
            // Clean up on failure
            if (file_exists($dbBackupPath)) {
                unlink($dbBackupPath);
            }
            if (file_exists($filesBackupPath)) {
                unlink($filesBackupPath);
            }
            throw $e;
        }
    }

    private function generateBackupFilePath(string $type): string
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $filename = "backup_{$type}_{$timestamp}.tar.gz";
        return $this->backupPath . '/' . $filename;
    }

    public function getStorageInfo(): array
    {
        try {
            $totalSpace = disk_total_space($this->backupPath);
            $freeSpace = disk_free_space($this->backupPath);
            $usedSpace = $totalSpace - $freeSpace;
            
            // Get backup-specific usage
            $backupUsage = BackupLog::getTotalBackupSize();
            
            return [
                'path' => $this->backupPath,
                'total_space' => $this->formatBytes($totalSpace),
                'used_space' => $this->formatBytes($usedSpace),
                'available_space' => $this->formatBytes($freeSpace),
                'backup_usage' => $this->formatBytes($backupUsage),
                'usage_percentage' => round(($usedSpace / $totalSpace) * 100, 2),
            ];
        } catch (\Exception $e) {
            return [
                'path' => $this->backupPath,
                'total_space' => 'Unknown',
                'used_space' => 'Unknown',
                'available_space' => 'Unknown',
                'backup_usage' => 'Unknown',
                'usage_percentage' => 0,
                'error' => $e->getMessage()
            ];
        }
    }

    public function testBackupStorage(): array
    {
        try {
            $testFile = $this->backupPath . '/test_' . time() . '.txt';
            $testContent = 'Backup storage test - ' . now()->toISOString();
            
            if (!file_put_contents($testFile, $testContent)) {
                throw new \Exception('Cannot write to backup directory');
            }
            
            if (!file_exists($testFile)) {
                throw new \Exception('Test file was not created');
            }
            
            if (file_get_contents($testFile) !== $testContent) {
                throw new \Exception('Test file content mismatch');
            }
            
            unlink($testFile);
            
            return [
                'success' => true,
                'message' => 'Backup storage test successful',
                'timestamp' => now()->toISOString()
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Backup storage test failed: ' . $e->getMessage(),
                'timestamp' => now()->toISOString()
            ];
        }
    }

    public function cleanupOldBackups(int $daysToKeep = 30): int
    {
        $cutoffDate = now()->subDays($daysToKeep);
        
        $oldBackups = BackupLog::where('created_at', '<', $cutoffDate)->get();
        $deletedCount = 0;
        
        foreach ($oldBackups as $backup) {
            try {
                // Delete physical file if it exists
                if ($backup->file_path && file_exists($backup->file_path)) {
                    unlink($backup->file_path);
                }
                
                // Delete database record
                $backup->delete();
                $deletedCount++;
            } catch (\Exception $e) {
                Log::warning('Failed to cleanup backup: ' . $e->getMessage());
            }
        }
        
        return $deletedCount;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 1) . ' ' . $units[$i];
    }
}