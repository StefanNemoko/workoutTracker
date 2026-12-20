<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Write a consistent snapshot of the database and delete snapshots past the retention period';

    public function handle(): int
    {
        $backupDirectory = config('backup.path');
        File::ensureDirectoryExists($backupDirectory);
        $backupFile = $backupDirectory.'/workout-'.now()->utc()->format('Ymd-His').'.sqlite';

        try {
            // A consistent copy even while the app is writing; a plain file copy of a WAL database is not.
            DB::statement('VACUUM INTO ?', [$backupFile]);
        } catch (Throwable $exception) {
            $this->error("Backup failed: {$exception->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Backup written to {$backupFile}");
        $this->prune($backupDirectory);

        return self::SUCCESS;
    }

    private function prune(string $backupDirectory): void
    {
        $cutoff = now()->utc()->subDays(config('backup.keep_days'));

        foreach (File::glob("{$backupDirectory}/workout-*.sqlite") as $backupPath) {
            if (! preg_match('/workout-(\d{8}-\d{6})\.sqlite$/', $backupPath, $timestampMatch)) {
                continue;
            }
            if (Carbon::createFromFormat('Ymd-His', $timestampMatch[1], 'UTC')->lessThan($cutoff)) {
                File::delete($backupPath);
                $this->line('Deleted old backup '.basename($backupPath));
            }
        }
    }
}
