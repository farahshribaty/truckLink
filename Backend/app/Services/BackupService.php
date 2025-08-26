<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class BackupService
{
    public function backupDatabase(): string
    {
        $backupDir = storage_path('app/backups');

        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0755, true); 
        }
    
        $fileName = 'backup_' . now()->format('Y_m_d_H_i_s') . '.sql';
        $filePath = storage_path('app/backups/' . $fileName);

        $dbHost = env('DB_HOST');
        $dbName = env('DB_DATABASE');
        $dbUser = env('DB_USERNAME');
        $dbPass = env('DB_PASSWORD');

        $command = "mysqldump -h {$dbHost} -u {$dbUser} -p'{$dbPass}' {$dbName} > {$filePath}";
        exec($command);

        $zipFileName = str_replace('.sql', '.zip', $fileName);
        $zipFilePath = storage_path('app/backups/' . $zipFileName);
        exec("zip -j {$zipFilePath} {$filePath}");

        unlink($filePath);

        return $zipFilePath; 
    }

    public function cleanupOldBackups(int $days = 30)
    {
        $backupDir = 'backups';

        if (!Storage::exists($backupDir)) {
            Storage::makeDirectory($backupDir);
        }

        $files = Storage::files($backupDir);

        foreach ($files as $file) {
            if (now()->diffInDays(Storage::lastModified($file)) > $days) {
                Storage::delete($file);
            }
        }
    }
}
