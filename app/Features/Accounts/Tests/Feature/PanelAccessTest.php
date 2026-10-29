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
    foreach (['jpg', 'ssg', 'coa', 'tvp'] as $panelId) {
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
})->with(['/jpg', '/ssg', '/coa', '/tvp']);

it('closes the panels of the other roles to a staff user', function (Role $role, string $path): void {
    actingAs(Support::userWithRole($role));

    get($path)->assertForbidden();
})->with([
    'ssg officer on coa' => [Role::SsgOfficer, '/coa'],
    'coa member on ssg' => [Role::CoaMember, '/ssg'],
    'tvp staff on jpg' => [Role::TvpStaff, '/jpg'],
    'jpg administrator on coa' => [Role::JpgAdmin, '/coa'],
]);

it('closes a panel to a deactivated staff user', function (): void {
    $coa = User::factory()->coaMember()->inactive()->create();

    actingAs($coa);

    get('/coa')->assertForbidden();
});

it('lets an active staff user open the panel of their role', function (Role $role, string $path): void {
    actingAs(Support::userWithRole($role));

    followingRedirects()->get($path)->assertOk();
})->with([
    'jpg administrator' => [Role::JpgAdmin, '/jpg'],
    'ssg officer' => [Role::SsgOfficer, '/ssg'],
    'coa member' => [Role::CoaMember, '/coa'],
    'tvp staff' => [Role::TvpStaff, '/tvp'],
]);
