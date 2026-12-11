<?php

return [
    'enabled' => (bool) env('BACKUP_ENABLED', false),
    'timezone' => env('BACKUP_TIMEZONE', 'America/Fortaleza'),
    'path' => env('BACKUP_PATH', storage_path('app/private/backups')),
    'mysqldump' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
    'timeout' => (int) env('BACKUP_TIMEOUT', 3600),
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 28),

    'rclone' => [
        'binary' => env('BACKUP_RCLONE_PATH', 'rclone'),
        'config' => env('BACKUP_RCLONE_CONFIG'),
        'remote' => env('BACKUP_RCLONE_REMOTE'),
        'drive_folder_id' => env('BACKUP_DRIVE_FOLDER_ID', '1yWugUqdrQT6ilylQ7SYXy8i_8msQHV14'),
        'keep_days' => (int) env('BACKUP_RCLONE_KEEP_DAYS', 0),
    ],
];
