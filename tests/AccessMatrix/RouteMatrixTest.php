<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\Route;
use Tests\AccessMatrix\AccessMatrix;
use Tests\AccessMatrix\MatrixRow;

use function Pest\Laravel\json;

it('admits or refuses each role on each authenticated route exactly as the matrix says', function (MatrixRow $row, Role $role): void {
    $actor = User::factory()->state(['role' => $role, 'email' => $role->isStaff() ? $role->value.'@example.test' : null])->create();

    expect(($row->probe)($actor))->toBe(in_array($role->value, $row->allowed, true));
})->with(function (): array {
    $cases = [];

    foreach (AccessMatrix::rows() as $row) {
        if ($row->kind !== 'route') {
            continue;
        }

        foreach (Role::cases() as $role) {
            $cases[$row->key.' / '.$role->value] = [$row, $role];
        }
    }

    return $cases;
});

it('answers a guest with 401 on every authenticated route', function (string $routeName): void {
    $route = Route::getRoutes()->getByName($routeName);

    expect($route)->not->toBeNull();

    json($route?->methods()[0] ?? 'GET', AccessMatrix::routeUrl($routeName))->assertUnauthorized();
})->with(fn (): array => array_combine(AccessMatrix::routes(), array_map(fn (string $name): array => [$name], AccessMatrix::routes())));
