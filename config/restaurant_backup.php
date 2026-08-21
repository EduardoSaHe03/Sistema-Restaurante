<?php

return [
    'enabled' => (bool) env('BACKUP_ENABLED', true),
    'directory' => env('BACKUP_DIRECTORY') ?: storage_path('backups'),
    'retention_days' => max(1, (int) env('BACKUP_RETENTION_DAYS', 30)),
    'daily_at' => env('BACKUP_DAILY_AT', '03:00'),
    'task_name' => env('BACKUP_TASK_NAME', 'Respaldo automatico'),
    'include_files' => (bool) env('BACKUP_INCLUDE_FILES', true),
    'verify_restore' => (bool) env('BACKUP_VERIFY_RESTORE', true),
    'minimum_free_mb' => max(128, (int) env('BACKUP_MIN_FREE_MB', 2048)),
    'max_age_hours' => max(24, (int) env('HEALTH_BACKUP_MAX_AGE_HOURS', 36)),
    'process_timeout_seconds' => max(60, (int) env('BACKUP_PROCESS_TIMEOUT', 900)),
    'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH'),
    'mysql_path' => env('BACKUP_MYSQL_PATH'),
    'files_source' => storage_path('app/private'),
];
