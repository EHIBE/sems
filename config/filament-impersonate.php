<?php

declare(strict_types=1);

use App\Shared\Http\Middleware\EndFailedImpersonation;

return [
    'redirect_to' => env('FILAMENT_IMPERSONATE_REDIRECT', '/admin/staff-users'),

    'leave_middleware' => ['web', EndFailedImpersonation::class],

    'route_prefix' => env('FILAMENT_IMPERSONATE_ROUTE_PREFIX'),

    'allow_soft_deleted' => false,

    'banner' => [
        'render_hook' => env('FILAMENT_IMPERSONATE_BANNER_RENDER_HOOK', 'panels::body.start'),
    ],
];
