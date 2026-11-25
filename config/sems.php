<?php

declare(strict_types=1);

return [
    'problem_base_url' => env('SEMS_PROBLEM_BASE_URL', 'https://sems.example/problems'),

    'display_timezone' => 'Asia/Manila',

    'photos' => [
        'disk' => 'local',
    ],

    'public_snapshot' => [
        'path' => storage_path('app/board/standings.json'),
        'recent_limit' => 20,
        'correction_note_hours' => 24,
    ],

    'security' => [
        'csp_report_only' => true,
        'hsts_max_age' => 15552000,
    ],

    'rate_limits' => [
        'login_per_minute' => 5,
        'write_per_minute' => 60,
        'read_per_minute' => 240,
    ],

    'backup' => [
        'offsite_disk' => env('SEMS_BACKUP_OFFSITE_DISK'),
        'archive_password' => env('SEMS_BACKUP_ARCHIVE_PASSWORD'),
    ],

    'local_accounts' => [
        'password' => env('SEMS_LOCAL_ACCOUNTS_PASSWORD'),
        'superadmin_password' => env('SEMS_SUPERADMIN_PASSWORD'),
    ],

    'stress' => [
        'volunteer' => env('SEMS_STRESS_VOLUNTEER'),
        'volunteer_password' => env('SEMS_STRESS_VOLUNTEER_PASSWORD'),
        'judge' => env('SEMS_STRESS_JUDGE'),
        'judge_pin' => env('SEMS_STRESS_JUDGE_PIN'),
    ],
];
