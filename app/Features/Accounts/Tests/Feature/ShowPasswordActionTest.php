<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\ChangePasswordAction;
use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\Actions\ResetStaffPasswordAction;
use App\Features\Accounts\Actions\ResetVolunteerPasswordAction;
use App\Features\Accounts\Actions\ShowPasswordAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\DTOs\VaultedCredentialData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    Support::freezeClock('2026-12-01 08:00:00');
});

function resetVolunteerBy(ActorData $actor, User $volunteer): CreatedAccountData
{
    return resolve(ResetVolunteerPasswordAction::class)->execute($actor, new AccountTargetData($volunteer->id));
}

function passwordOpener(string $who, ActorData $issuer): ActorData
{
    return match ($who) {
        'issuer' => $issuer,
        'issuer viewed as' => $issuer->impersonatedBy(Support::userWithRole(Role::SuperAdmin)->id),
        'another tabulator' => Support::userWithRole(Role::Tabulator)->toActorData(),
        'admin' => Support::userWithRole(Role::Admin)->toActorData(),
        'organizer' => Support::userWithRole(Role::Organizer)->toActorData(),
        default => Support::userWithRole(Role::Publication)->toActorData(),
    };
}

function showPassword(ActorData $actor, User $target, string $panelId): ?VaultedCredentialData
{
    return resolve(ShowPasswordAction::class)->execute($actor, $target->id, $panelId);
}

it('lets the issuer reopen the password in the same panel and records the view without the value', function (): void {
    $issuer = Support::userWithRole(Role::Tabulator)->toActorData();
    $volunteer = User::factory()->volunteer()->create();
    $created = resetVolunteerBy($issuer, $volunteer);

    Support::freezeClock('2026-12-01 08:29:59');
    $shown = showPassword($issuer, $volunteer, 'tabulator');

    expect($shown?->value)->toBe($created->initialPassword)
        ->and($shown?->label)->toBe($volunteer->username)
        ->and(Support::audit('credential.viewed'))->toBe([[
            'actor_type' => 'user',
            'actor_id' => $issuer->id,
            'impersonator_id' => null,
            'subject_type' => 'user',
            'subject_id' => $volunteer->id,
            'before' => null,
            'after' => ['kind' => 'password', 'username' => $volunteer->username, 'issued_at' => '2026-12-01T08:00:00+00:00'],
            'reason' => null,
        ]])
        ->and(Support::everythingAudited())->not->toContain($created->initialPassword);
});

it('stores the password of a new account for its creator', function (): void {
    $admin = Support::userWithRole(Role::Admin)->toActorData();

    $created = resolve(CreateStaffUserAction::class)->execute($admin, Support::newStaff());

    expect(showPassword($admin, User::query()->findOrFail($created->userId), 'admin')?->value)->toBe($created->initialPassword);
});

it('answers nothing and records nothing once the 30 minutes are over', function (): void {
    $issuer = Support::userWithRole(Role::Tabulator)->toActorData();
    $volunteer = User::factory()->volunteer()->create();
    resetVolunteerBy($issuer, $volunteer);

    Support::freezeClock('2026-12-01 08:30:00');

    expect(showPassword($issuer, $volunteer, 'tabulator'))->toBeNull()
        ->and(Support::audit('credential.viewed'))->toBe([]);
});

it('refuses every opener who is not the issuer in its panel or an administrator in the Admin panel', function (string $opener, string $panelId): void {
    $issuer = Support::userWithRole(Role::Tabulator)->toActorData();
    $volunteer = User::factory()->volunteer()->create();
    $created = resetVolunteerBy($issuer, $volunteer);
    $actor = passwordOpener($opener, $issuer);

    expect(fn (): ?VaultedCredentialData => showPassword($actor, $volunteer, $panelId))->toThrow(AuthorizationException::class);

    $denied = Support::audit('auth.denied');

    expect($denied)->toHaveCount(1)
        ->and($denied[0]['actor_id'])->toBe($actor->id)
        ->and($denied[0]['subject_id'])->toBe($volunteer->id)
        ->and($denied[0]['reason'])->toBe('Denied accounts ability: resetPassword')
        ->and(Support::audit('credential.viewed'))->toBe([])
        ->and(Support::everythingAudited())->not->toContain($created->initialPassword);
})->with([
    'another tabulator' => ['another tabulator', 'tabulator'],
    'the issuer from another panel' => ['issuer', 'admin'],
    'the issuer in a View as session' => ['issuer viewed as', 'tabulator'],
    'an administrator outside the Admin panel' => ['admin', 'tabulator'],
    'an organizer' => ['organizer', 'organizer'],
    'publication staff' => ['publication', 'publication'],
]);

it('refuses a View as session even before looking for a value', function (): void {
    $superAdmin = Support::userWithRole(Role::SuperAdmin);
    $admin = Support::userWithRole(Role::Admin)->toActorData()->impersonatedBy($superAdmin->id);
    $volunteer = User::factory()->volunteer()->create();

    expect(fn (): ?VaultedCredentialData => showPassword($admin, $volunteer, 'admin'))->toThrow(AuthorizationException::class)
        ->and(Support::audit('auth.denied')[0]['impersonator_id'] ?? null)->toBe($superAdmin->id);
});

it('lets any administrator and super administrator open it from the Admin panel for support', function (Role $role): void {
    $volunteer = User::factory()->volunteer()->create();
    $created = resetVolunteerBy(Support::userWithRole(Role::Tabulator)->toActorData(), $volunteer);
    $support = Support::userWithRole($role)->toActorData();

    expect(showPassword($support, $volunteer, 'admin')?->value)->toBe($created->initialPassword)
        ->and(Support::audit('credential.viewed')[0]['actor_id'] ?? null)->toBe($support->id);
})->with([
    'admin' => [Role::Admin],
    'super administrator' => [Role::SuperAdmin],
]);

it('keeps the password of a super administrator from an administrator', function (): void {
    $superAdmin = Support::userWithRole(Role::SuperAdmin)->toActorData();
    $target = User::factory()->superAdmin()->create();
    resolve(ResetStaffPasswordAction::class)->execute($superAdmin, new AccountTargetData($target->id));

    expect(fn (): ?VaultedCredentialData => showPassword(Support::userWithRole(Role::Admin)->toActorData(), $target, 'admin'))->toThrow(AuthorizationException::class)
        ->and(showPassword($superAdmin, $target, 'admin'))->toBeInstanceOf(VaultedCredentialData::class);
});

it('clears the password once its owner changes it', function (): void {
    $issuer = Support::userWithRole(Role::Tabulator)->toActorData();
    $volunteer = User::factory()->volunteer()->create();
    $created = resetVolunteerBy($issuer, $volunteer);

    resolve(ChangePasswordAction::class)->execute($volunteer->refresh()->toActorData(), new ChangePasswordData($created->initialPassword, Support::STRONG_PASSWORD));

    expect(showPassword($issuer, $volunteer, 'tabulator'))->toBeNull();
});

it('replaces the password on a new reset', function (): void {
    $issuer = Support::userWithRole(Role::Tabulator)->toActorData();
    $volunteer = User::factory()->volunteer()->create();
    $first = resetVolunteerBy($issuer, $volunteer);
    $second = resetVolunteerBy($issuer, $volunteer);

    expect(showPassword($issuer, $volunteer, 'tabulator')?->value)->toBe($second->initialPassword)
        ->and($second->initialPassword)->not->toBe($first->initialPassword);
});

it('never logs the password while issuing or showing it', function (): void {
    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $message) use (&$logged): void {
        $logged[] = $message->message.json_encode($message->context);
    });
    $issuer = Support::userWithRole(Role::Tabulator)->toActorData();
    $volunteer = User::factory()->volunteer()->create();

    $created = resetVolunteerBy($issuer, $volunteer);
    showPassword($issuer, $volunteer, 'tabulator');

    expect(implode("\n", $logged))->not->toContain($created->initialPassword);
});
