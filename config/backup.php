<?php

return [
    // Where nightly snapshots are written. In the production container this is in the /data volume.
    'path' => env('BACKUP_PATH', storage_path('app/backups')),

    // Snapshots older than this many days are deleted after a successful backup.
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
];
