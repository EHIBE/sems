<?php

declare(strict_types=1);

use function Pest\Laravel\get;

test('returns a successful response', function (): void {
    $response = get(route('home'));

    $response->assertOk();
});
