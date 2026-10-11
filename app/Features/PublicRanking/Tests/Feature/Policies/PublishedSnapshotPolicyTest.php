<?php

declare(strict_types=1);

use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Gate;

it('lets only the system release', function (): void {
    expect(Gate::forUser(ActorData::system())->allows('release', PublishedSnapshot::class))->toBeTrue();
    expect(PublicRankingAccess::RELEASE_ABILITY)->toBe('publicranking.release');
});

it('refuses every person and every judge', function (string $who): void {
    $actor = $who === 'judge' ? new ActorData(ActorKind::Judge, 4, null, 'Judge') : Releases::staff($who);

    expect(Gate::forUser($actor)->allows('release', PublishedSnapshot::class))->toBeFalse();
})->with(['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge']);

it('refuses to create, change or delete a snapshot for anyone', function (string $ability, string $who): void {
    $actor = $who === 'system' ? ActorData::system() : Releases::staff($who);

    expect(Gate::forUser($actor)->allows($ability, PublishedSnapshot::class))->toBeFalse();
})->with([
    ['create', 'system'],
    ['update', 'system'],
    ['delete', 'system'],
    ['create', 'jpg_admin'],
    ['update', 'coa_member'],
    ['delete', 'ssg_officer'],
]);

it('refuses a signed in user model as well as the data object', function (): void {
    $user = UserFactory::new()->jpgAdmin()->createOne();

    expect(Gate::forUser($user)->allows('release', PublishedSnapshot::class))->toBeFalse();
});
