<?php

declare(strict_types=1);

return [
    'redirect_to' => env('FILAMENT_IMPERSONATE_REDIRECT', '/admin/staff-users'),

    'leave_middleware' => env('FILAMENT_IMPERSONATE_LEAVE_MIDDLEWARE', 'web'),

    'route_prefix' => env('FILAMENT_IMPERSONATE_ROUTE_PREFIX'),

    'allow_soft_deleted' => false,

    'banner' => [
        'render_hook' => env('FILAMENT_IMPERSONATE_BANNER_RENDER_HOOK', 'panels::body.start'),
    ],
];
