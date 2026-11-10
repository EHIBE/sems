<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\followingRedirects;
use function Pest\Laravel\get;

$panelCases = [];

foreach (Role::cases() as $role) {
    foreach (['admin', 'organizer', 'tabulator', 'publication'] as $panelId) {
        foreach ([true, false] as $active) {
            $panelCases[$role->value.' on '.$panelId.($active ? ' while active' : ' while inactive')] = [
                $role,
                $panelId,
                $active,
                $active && $role->panelId() === $panelId,
            ];
        }
    }
}

it('lets a user into the panel of their role only, and only while active', function (Role $role, string $panelId, bool $active, bool $expected): void {
    $user = Support::userWithRole($role);
    $user->forceFill(['active' => $active])->save();

    $panel = Filament::getPanel($panelId);

    expect($user->canAccessPanel($panel))->toBe($expected);
})->with($panelCases);

it('shows a volunteer a 403 page on every panel', function (string $path): void {
    actingAs(Support::userWithRole(Role::Volunteer));

    get($path)->assertForbidden();
})->with(['/admin', '/organizer', '/tabulator', '/publication']);

it('closes the panels of the other roles to a staff user', function (Role $role, string $path): void {
    actingAs(Support::userWithRole($role));

    get($path)->assertForbidden();
})->with([
    'organizer on tabulator' => [Role::Organizer, '/tabulator'],
    'tabulator on organizer' => [Role::Tabulator, '/organizer'],
    'publication staff on admin' => [Role::Publication, '/admin'],
    'admin on tabulator' => [Role::Admin, '/tabulator'],
]);

it('closes a panel to a deactivated staff user', function (): void {
    $tabulator = User::factory()->tabulator()->inactive()->create();

    actingAs($tabulator);

    get('/tabulator')->assertForbidden();
});

it('lets an active staff user open the panel of their role', function (Role $role, string $path): void {
    actingAs(Support::userWithRole($role));

    followingRedirects()->get($path)->assertOk();
})->with([
    'admin' => [Role::Admin, '/admin'],
    'organizer' => [Role::Organizer, '/organizer'],
    'tabulator' => [Role::Tabulator, '/tabulator'],
    'publication staff' => [Role::Publication, '/publication'],
]);
