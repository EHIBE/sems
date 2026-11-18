<?php

declare(strict_types=1);

$trustedProxies = env('TRUSTED_PROXIES');

return [
    'proxies' => is_string($trustedProxies)
        ? array_values(array_filter(
            array_map(trim(...), explode(',', $trustedProxies)),
            static fn (string $proxy): bool => $proxy !== '',
        ))
        : [],
];
