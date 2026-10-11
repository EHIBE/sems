<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Shared\Authorization\Role;
use Tests\AccessMatrix\AccessMatrix;
use Tests\AccessMatrix\MatrixRow;

it('grants or denies each ability exactly as the matrix says', function (MatrixRow $row, Role $role): void {
    $actor = User::factory()->state(['role' => $role, 'email' => $role->isStaff() ? $role->value.'@example.test' : null])->create();

    expect(($row->probe)($actor))->toBe(in_array($role->value, $row->allowed, true));
})->with(function (): array {
    $cases = [];

    foreach (AccessMatrix::rows() as $row) {
        if ($row->kind !== 'ability') {
            continue;
        }

        foreach (Role::cases() as $role) {
            $cases[$row->key.' / '.$role->value] = [$row, $role];
        }
    }

    return $cases;
});
