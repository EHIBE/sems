<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\ChangePasswordAction;
use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

it('lets any account change its own password and keeps its sessions', function (Role $role): void {
    $user = Support::userWithRole($role);
    $user->forceFill(['must_change_password' => true])->save();
    Support::startSession($user);

    app(ChangePasswordAction::class)->execute($user->toActorData(), new ChangePasswordData('password', Support::STRONG_PASSWORD));

    expect(Support::passwordMatches($user, Support::STRONG_PASSWORD))->toBeTrue()
        ->and($user->refresh()->must_change_password)->toBeFalse()
        ->and(Support::sessionCount($user))->toBe(1);
})->with([
    'jpg administrator' => [Role::JpgAdmin],
    'ssg officer' => [Role::SsgOfficer],
    'coa member' => [Role::CoaMember],
    'tvp staff' => [Role::TvpStaff],
    'volunteer' => [Role::Volunteer],
]);

it('revokes all tokens when no token is kept and all but the kept one otherwise', function (): void {
    $user = Support::userWithRole(Role::Volunteer);
    Support::token($user);
    Support::token($user);
    $keptId = Support::tokenIds($user)[0];
    $action = app(ChangePasswordAction::class);

    $action->execute($user->toActorData(), new ChangePasswordData('password', Support::STRONG_PASSWORD, $keptId));

    expect(Support::tokenIds($user))->toBe([$keptId]);

    $action->execute($user->toActorData(), new ChangePasswordData(Support::STRONG_PASSWORD, 'An0ther#Strong-One'));

    expect($user->tokens()->count())->toBe(0);
});

it('refuses an actor that is not a signed-in user', function (ActorData $actor): void {
    expect(fn () => app(ChangePasswordAction::class)->execute($actor, new ChangePasswordData('password', Support::STRONG_PASSWORD)))
        ->toThrow(AuthorizationException::class);
})->with([
    'system' => [ActorData::system()],
    'judge' => [new ActorData(ActorKind::Judge, 1, null, 'Judge Reyes')],
]);

it('changes nothing when the current password is wrong', function (): void {
    $user = Support::userWithRole(Role::Volunteer);

    expect(fn () => app(ChangePasswordAction::class)->execute($user->toActorData(), new ChangePasswordData('wrong', Support::STRONG_PASSWORD)))
        ->toThrow(ValidationException::class);

    expect(Support::passwordMatches($user, 'password'))->toBeTrue()
        ->and(Support::audit('account.updated'))->toBe([]);
});
