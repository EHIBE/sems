<?php

declare(strict_types=1);

use App\Filament\Components\Labels\AuditLogLabels;
use App\Shared\Authorization\Role;
use App\Shared\Settings\BrandingLabel;

it('reads a stored role value written before or after the rename as the same role', function (string $stored, Role $role): void {
    expect(Role::fromStored($stored))->toBe($role);
})->with([
    'old admin value' => ['jpg_admin', Role::Admin],
    'old organizer value' => ['ssg_officer', Role::Organizer],
    'old tabulator value' => ['coa_member', Role::Tabulator],
    'old publication value' => ['tvp_staff', Role::Publication],
    'new admin value' => ['admin', Role::Admin],
    'volunteer' => ['volunteer', Role::Volunteer],
]);

it('reads an unknown stored role as no role', function (): void {
    expect(Role::fromStored('root'))->toBeNull()
        ->and(Role::fromStored(''))->toBeNull();
});

it('shows the role label for old and new role values in an audit row', function (): void {
    expect(AuditLogLabels::pairs(['username' => 'old.one', 'role' => 'coa_member']))->toBe(['username' => 'old.one', 'role' => BrandingLabel::role(Role::Tabulator)])
        ->and(AuditLogLabels::pairs(['role' => 'tabulator']))->toBe(['role' => BrandingLabel::role(Role::Tabulator)])
        ->and(AuditLogLabels::pairs(['role' => 'root']))->toBe(['role' => 'root']);
});
