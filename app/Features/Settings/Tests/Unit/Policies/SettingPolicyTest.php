<?php

declare(strict_types=1);

use App\Features\Settings\Enums\SettingGroup;
use App\Features\Settings\Policies\SettingPolicy;
use App\Features\Settings\Tests\Support\Actors;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

it('grants each actor exactly the groups it may edit', function (ActorData $actor, array $allowed): void {
    $policy = new SettingPolicy;

    foreach (SettingGroup::cases() as $group) {
        $expected = $allowed[$group->value] ?? in_array($group, SettingGroup::branding(), true) && $actor->hasRole(Role::SuperAdmin);

        expect($policy->update($actor, $group))->toBe($expected, $group->value)
            ->and($policy->view($actor, $group))->toBe($expected, $group->value);
    }
})->with([
    'super admin' => [Actors::user(Role::SuperAdmin), ['thresholds' => true, 'flags' => true, 'privacy' => true, 'telegram' => true]],
    'admin' => [Actors::user(Role::Admin), ['thresholds' => true, 'flags' => true, 'privacy' => true, 'telegram' => true]],
    'organizer' => [Actors::user(Role::Organizer), ['thresholds' => false, 'flags' => false, 'privacy' => true, 'public_standings' => true]],
    'tabulator' => [Actors::user(Role::Tabulator), ['thresholds' => false, 'flags' => false, 'privacy' => false]],
    'publication' => [Actors::user(Role::Publication), ['thresholds' => false, 'flags' => false, 'privacy' => false]],
    'volunteer' => [Actors::user(Role::Volunteer), ['thresholds' => false, 'flags' => false, 'privacy' => false]],
    'judge' => [Actors::judge(), ['thresholds' => false, 'flags' => false, 'privacy' => false]],
    'system' => [ActorData::system(), ['thresholds' => false, 'flags' => false, 'privacy' => false]],
]);

it('reads the role from an object that can describe itself as an actor', function (): void {
    $officer = new class implements Actor
    {
        public function toActorData(): ActorData
        {
            return new ActorData(ActorKind::User, 4, Role::Organizer, 'Sam');
        }
    };
    $policy = new SettingPolicy;

    expect($policy->update($officer, SettingGroup::Privacy))->toBeTrue()
        ->and($policy->update($officer, SettingGroup::Flags))->toBeFalse();
});

it('refuses a judge handle even when it claims an editing role', function (): void {
    $judge = new ActorData(ActorKind::Judge, 9, Role::Admin, 'HYS-J03');

    expect((new SettingPolicy)->update($judge, SettingGroup::Privacy))->toBeFalse();
});
