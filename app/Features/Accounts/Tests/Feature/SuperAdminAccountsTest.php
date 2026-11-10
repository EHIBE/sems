<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\Actions\DeactivateAccountAction;
use App\Features\Accounts\Actions\ResetStaffPasswordAction;
use App\Features\Accounts\Actions\UpdateStaffUserAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\DTOs\UpdateStaffUserData;
use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

function superAdminDenials(): int
{
    return DB::table('audit_log')->where('action', 'auth.denied')->count();
}

it('lets the super administrator into the admin panel and only there', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    expect($superAdmin->canAccessPanel(Filament::getPanel('admin')))->toBeTrue()
        ->and($superAdmin->canAccessPanel(Filament::getPanel('organizer')))->toBeFalse()
        ->and($superAdmin->canAccessPanel(Filament::getPanel('tabulator')))->toBeFalse()
        ->and($superAdmin->canAccessPanel(Filament::getPanel('publication')))->toBeFalse();
});

it('gives the super administrator every admin ability and the admin no super administrator ability', function (): void {
    $superAdmin = User::factory()->superAdmin()->create()->toActorData();
    $admin = User::factory()->admin()->create()->toActorData();

    expect($superAdmin->hasRole(Role::Admin))->toBeTrue()
        ->and($superAdmin->hasRole(Role::SuperAdmin))->toBeTrue()
        ->and($superAdmin->hasRole(Role::Organizer, Role::Tabulator))->toBeFalse()
        ->and($admin->hasRole(Role::SuperAdmin))->toBeFalse();
});

it('lets only a super administrator create a super administrator and audits the refusal', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    $before = superAdminDenials();

    expect(fn () => app(CreateStaffUserAction::class)->execute($admin->toActorData(), Support::newStaff(Role::SuperAdmin)))
        ->toThrow(AuthorizationException::class);

    expect(User::query()->where('role', Role::SuperAdmin)->count())->toBe(0)
        ->and(superAdminDenials())->toBe($before + 1);

    $superAdmin = User::factory()->superAdmin()->create();
    $created = app(CreateStaffUserAction::class)->execute($superAdmin->toActorData(), Support::newStaff(Role::SuperAdmin, 'second.root', 'second.root@example.test'));

    expect(User::query()->findOrFail($created->userId)->role)->toBe(Role::SuperAdmin);
});

it('refuses an admin who raises a staff account or demotes a super administrator', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    $tabulator = Support::userWithRole(Role::Tabulator);
    $superAdmin = User::factory()->superAdmin()->create();
    User::factory()->superAdmin()->create();

    expect(fn () => app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($tabulator->id, $tabulator->name, 'tabulator@example.test', Role::SuperAdmin)))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($superAdmin->id, $superAdmin->name, 'superAdmin@example.test', Role::Admin)))
        ->toThrow(AuthorizationException::class);

    expect($tabulator->refresh()->role)->toBe(Role::Tabulator)
        ->and($superAdmin->refresh()->role)->toBe(Role::SuperAdmin);
});

it('refuses an admin who deactivates or resets a super administrator', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    $superAdmin = User::factory()->superAdmin()->create();
    User::factory()->superAdmin()->create();

    expect(fn () => app(DeactivateAccountAction::class)->execute($admin->toActorData(), new AccountTargetData($superAdmin->id)))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(ResetStaffPasswordAction::class)->execute($admin->toActorData(), new AccountTargetData($superAdmin->id)))
        ->toThrow(AuthorizationException::class);

    expect($superAdmin->refresh()->active)->toBeTrue();
});

it('refuses to deactivate or demote the last active super administrator and audits it', function (): void {
    $last = User::factory()->superAdmin()->create();
    $actor = User::factory()->superAdmin()->inactive()->create()->toActorData();
    $before = superAdminDenials();

    expect(fn () => app(DeactivateAccountAction::class)->execute($actor, new AccountTargetData($last->id)))
        ->toThrow(ForbiddenAccountOperationException::class, 'last active super administrator')
        ->and(fn () => app(UpdateStaffUserAction::class)->execute($actor, new UpdateStaffUserData($last->id, $last->name, 'last@example.test', Role::Admin)))
        ->toThrow(ForbiddenAccountOperationException::class, 'last active super administrator');

    expect($last->refresh()->active)->toBeTrue()
        ->and($last->role)->toBe(Role::SuperAdmin)
        ->and(superAdminDenials())->toBe($before + 2);
});

it('lets a super administrator demote another while one stays active', function (): void {
    $actor = User::factory()->superAdmin()->create();
    $target = User::factory()->superAdmin()->create();

    app(UpdateStaffUserAction::class)->execute($actor->toActorData(), new UpdateStaffUserData($target->id, $target->name, 'target@example.test', Role::Admin));

    expect($target->refresh()->role)->toBe(Role::Admin);
});
