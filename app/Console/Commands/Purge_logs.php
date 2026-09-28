<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class Purge_logs extends Command
{
    protected $signature = 'command:Purge_logs {--retention-days=30 : Días de backups a conservar}';

    protected $description = 'Rota laravel.log y elimina backups antiguos';

    public function handle()
    {
        $date = now()->format('d-m-Y');
        $logsPath = storage_path('logs');
        $backupPath = $logsPath . '/backup_logs';

        if (!is_dir($backupPath)) {
            mkdir($backupPath, 0755, true);
        }

        Storage::disk('logs')->copy('laravel.log', "backup_logs/laravel{$date}.log");
        exec('truncate -s 0 ' . storage_path('logs/laravel.log'));

        $retentionDays = (int) $this->option('retention-days');
        $cutoff = Carbon::now()->subDays($retentionDays);
        $deleted = 0;

        foreach (File::glob($backupPath . '/laravel*.log') ?: [] as $file) {
            if (File::lastModified($file) < $cutoff->timestamp) {
                File::delete($file);
                $deleted++;
            }
        }

        $this->info("Log rotado. Backups eliminados (>{$retentionDays} días): {$deleted}");

        return 0;
    }
}
