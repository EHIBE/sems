<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\get;

it('renders the public page without a session, cookies or a user', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertHeaderMissing('Set-Cookie')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Welcome')
            ->where('name', config('app.name'))
            ->missing('auth'));
});
