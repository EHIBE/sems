<?php

declare(strict_types=1);

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Accounts\Contracts\RecipientsForRole;
use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Accounts\DTOs\VolunteerData;
use App\Features\Accounts\Models\Queries\EloquentActorLookup;
use App\Features\Accounts\Models\Queries\EloquentRecipientsForRole;
use App\Features\Accounts\Models\Queries\EloquentVolunteerList;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\DB;

it('binds the three query contracts to their eloquent implementations', function (): void {
    expect(app(RecipientsForRole::class))->toBeInstanceOf(EloquentRecipientsForRole::class)
        ->and(app(VolunteerList::class))->toBeInstanceOf(EloquentVolunteerList::class)
        ->and(app(ActorLookup::class))->toBeInstanceOf(EloquentActorLookup::class);
});

it('lists the active users of a role by id and leaves out inactive, deleted and other roles', function (): void {
    $first = User::factory()->tabulator()->create();
    $second = User::factory()->tabulator()->create();
    User::factory()->tabulator()->inactive()->create();
    User::factory()->tabulator()->create()->delete();
    User::factory()->publication()->create();
    User::factory()->volunteer()->create();

    $recipients = app(RecipientsForRole::class);

    expect($recipients->userIds(Role::Tabulator))->toBe([$first->id, $second->id])
        ->and($recipients->userIds(Role::Admin))->toBe([]);
});

it('lists the active volunteers by name without staff, inactive or deleted accounts', function (): void {
    $departmentId = Support::department();
    $zed = User::factory()->volunteer()->inDepartment($departmentId)->create(['name' => 'Zed', 'username' => 'zed']);
    $amy = User::factory()->volunteer()->create(['name' => 'Amy', 'username' => 'amy']);
    User::factory()->volunteer()->inactive()->create();
    User::factory()->volunteer()->create()->delete();
    User::factory()->organizer()->create();

    $volunteers = app(VolunteerList::class)->active();

    expect($volunteers)->toEqual([
        new VolunteerData($amy->id, 'Amy', 'amy', null, true),
        new VolunteerData($zed->id, 'Zed', 'zed', $departmentId, true),
    ]);
});

it('finds one volunteer, including an inactive one, and nobody else', function (): void {
    $inactive = User::factory()->volunteer()->inactive()->create(['name' => 'Ina', 'username' => 'ina']);
    $staff = User::factory()->tabulator()->create();
    $gone = User::factory()->volunteer()->create();
    $gone->delete();

    $list = app(VolunteerList::class);

    expect($list->find($inactive->id))->toEqual(new VolunteerData($inactive->id, 'Ina', 'ina', null, false))
        ->and($list->find($staff->id))->toBeNull()
        ->and($list->find($gone->id))->toBeNull()
        ->and($list->find(9999))->toBeNull();
});

it('looks volunteers up by id keyed by id in one query', function (): void {
    $one = User::factory()->volunteer()->create();
    $two = User::factory()->volunteer()->create();
    $staff = User::factory()->tabulator()->create();

    DB::enableQueryLog();
    $found = app(VolunteerList::class)->byIds([$two->id, $one->id, $staff->id, 9999]);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect(array_keys($found))->toEqualCanonicalizing([$one->id, $two->id])
        ->and($found[$one->id])->toBeInstanceOf(VolunteerData::class)
        ->and($queries)->toBe(1)
        ->and(app(VolunteerList::class)->byIds([]))->toBe([]);
});

it('returns the actor data of an account, including a deactivated or deleted one', function (): void {
    $active = User::factory()->tabulator()->create(['name' => 'Cora']);
    $inactive = User::factory()->volunteer()->inactive()->create(['name' => 'Ina']);
    $gone = User::factory()->publication()->create(['name' => 'Tomas']);
    $gone->delete();

    $lookup = app(ActorLookup::class);

    expect($lookup->find($active->id))->toEqual(new ActorData(ActorKind::User, $active->id, Role::Tabulator, 'Cora'))
        ->and($lookup->find($inactive->id))->toEqual(new ActorData(ActorKind::User, $inactive->id, Role::Volunteer, 'Ina'))
        ->and($lookup->find($gone->id))->toEqual(new ActorData(ActorKind::User, $gone->id, Role::Publication, 'Tomas'))
        ->and($lookup->find(9999))->toBeNull();
});

it('looks actors up by id keyed by id in one query and skips unknown ids', function (): void {
    $one = User::factory()->tabulator()->create();
    $two = User::factory()->volunteer()->create();
    $two->delete();

    DB::enableQueryLog();
    $found = app(ActorLookup::class)->byIds([$one->id, $two->id, 9999]);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect(array_keys($found))->toEqualCanonicalizing([$one->id, $two->id])
        ->and($found[$one->id]->name)->toBe($one->name)
        ->and($queries)->toBe(1)
        ->and(app(ActorLookup::class)->byIds([]))->toBe([]);
});
