<?php

declare(strict_types=1);

use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('answers a guest on a protected api route with 401 even when the client does not ask for json', function (): void {
    get('/api/v1/volunteer/assignments')->assertUnauthorized();
});

it('answers a guest on a protected api route with 401 for a form post as well', function (): void {
    post('/api/v1/auth/logout')->assertUnauthorized();
});
