<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('serves the attachment route only to an active staff account that has changed its issued password', function (): void {
    $user = User::factory()->tabulator()->createOne();

    actingAs($user)->get(route('staff.attachments.show', ['attachment' => 999999]))->assertNotFound();
});

it('refuses a deactivated staff account that still holds a session', function (): void {
    $user = User::factory()->tabulator()->inactive()->createOne();

    actingAs($user)->get(route('staff.attachments.show', ['attachment' => 1]))->assertForbidden();
});

it('refuses a staff account that must still change its issued password', function (): void {
    $user = User::factory()->tabulator()->mustChangePassword()->createOne();

    actingAs($user)->get(route('staff.attachments.show', ['attachment' => 1]))->assertForbidden();
});

it('answers a guest with 401', function (): void {
    get(route('staff.attachments.show', ['attachment' => 1]))->assertUnauthorized();
});
