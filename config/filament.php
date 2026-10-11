<?php

declare(strict_types=1);

$reverbKey = env('REVERB_APP_KEY');
$reverbScheme = env('REVERB_SCHEME', 'https');

return [
    'broadcasting' => [
        'echo' => is_string($reverbKey) && $reverbKey !== ''
            ? [
                'broadcaster' => 'reverb',
                'key' => $reverbKey,
                'wsHost' => env('REVERB_HOST'),
                'wsPort' => (int) env('REVERB_PORT', 80),
                'wssPort' => (int) env('REVERB_PORT', 443),
                'authEndpoint' => '/broadcasting/auth',
                'disableStats' => true,
                'forceTLS' => $reverbScheme === 'https',
                'enabledTransports' => ['ws', 'wss'],
            ]
            : null,
    ],
];
