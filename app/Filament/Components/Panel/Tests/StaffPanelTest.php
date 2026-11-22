<?php

declare(strict_types=1);

use App\Filament\Components\Panel\StaffPanel;
use App\Shared\Authorization\Role;

it('maps every role to the panel it signs in to', function (Role $role, ?StaffPanel $panel): void {
    expect(StaffPanel::forRole($role))->toBe($panel);
})->with([
    'super admin' => [Role::SuperAdmin, StaffPanel::Admin],
    'admin' => [Role::Admin, StaffPanel::Admin],
    'organizer' => [Role::Organizer, StaffPanel::Organizer],
    'tabulator' => [Role::Tabulator, StaffPanel::Tabulator],
    'publication' => [Role::Publication, StaffPanel::Publication],
    'volunteer' => [Role::Volunteer, null],
]);

it('points the home of a panel at its path', function (): void {
    expect(StaffPanel::Tabulator->homeUrl())->toBe(url('/tabulator'));
});
