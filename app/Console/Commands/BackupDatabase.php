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
        $dir = config('backup.path');
        File::ensureDirectoryExists($dir);
        $file = $dir.'/workout-'.now()->utc()->format('Ymd-His').'.sqlite';

        try {
            // A consistent copy even while the app is writing; a plain file copy of a WAL database is not.
            DB::statement('VACUUM INTO ?', [$file]);
        } catch (Throwable $e) {
            $this->error("Backup failed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Backup written to {$file}");
        $this->prune($dir);

        return self::SUCCESS;
    }

    private function prune(string $dir): void
    {
        $cutoff = now()->utc()->subDays(config('backup.keep_days'));

        foreach (File::glob("{$dir}/workout-*.sqlite") as $path) {
            if (! preg_match('/workout-(\d{8}-\d{6})\.sqlite$/', $path, $match)) {
                continue;
            }
            if (Carbon::createFromFormat('Ymd-His', $match[1], 'UTC')->lessThan($cutoff)) {
                File::delete($path);
                $this->line('Deleted old backup '.basename($path));
            }
        }
    }
}
