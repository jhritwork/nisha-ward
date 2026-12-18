<?php

return [
    'enabled' => (bool) env('BACKUPS_ENABLED', false),
    'password' => env('BACKUP_PASSWORD'),
    'max_bytes' => 10 * 1024 * 1024 * 1024,
    'max_files' => 100000,
    'timeout' => 3600,
];
