<?php

declare(strict_types=1);

use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Policies\StandingsPolicy;
use App\Features\Standings\Tests\Support\FakeActor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

dataset('standings actors', fn (): array => [
    'admin' => [new ActorData(ActorKind::User, 1, Role::Admin, 'JPG'), true, false, false],
    'organizer' => [new ActorData(ActorKind::User, 2, Role::Organizer, 'SSG'), true, false, false],
    'tabulator' => [new ActorData(ActorKind::User, 3, Role::Tabulator, 'COA'), true, true, true],
    'publication' => [new ActorData(ActorKind::User, 4, Role::Publication, 'TVP'), true, false, false],
    'volunteer' => [new ActorData(ActorKind::User, 5, Role::Volunteer, 'Volunteer'), false, false, false],
    'judge' => [new ActorData(ActorKind::Judge, 6, null, 'HYS-J03'), false, false, false],
    'system' => [ActorData::system(), false, true, false],
]);

it('lets the four staff roles view, COA and the system recompute, and COA alone decide a tie', function (ActorData $actor, bool $view, bool $recompute, bool $decide): void {
    $access = new StandingsAccess;

    expect($access->canView($actor))->toBe($view);
    expect($access->canRecompute($actor))->toBe($recompute);
    expect($access->canDecideTie($actor))->toBe($decide);
})->with('standings actors');

it('lets COA alone record and remove additions', function (ActorData $actor, bool $view, bool $recompute, bool $decide): void {
    $access = new StandingsAccess;
    $policy = new StandingsPolicy($access);

    expect($access->canAward($actor))->toBe($decide)
        ->and($policy->award($actor))->toBe($decide)
        ->and($policy->award(new FakeActor($actor)))->toBe($decide)
        ->and(StandingsAccess::AWARD_ABILITY)->toBe('standings.award');
})->with('standings actors');

it('answers the policy the same way for the actor data and for the user behind it', function (ActorData $actor, bool $view, bool $recompute, bool $decide): void {
    $policy = new StandingsPolicy(new StandingsAccess);
    $user = new FakeActor($actor);

    foreach ([$actor, $user] as $subject) {
        expect($policy->viewAny($subject))->toBe($view);
        expect($policy->view($subject))->toBe($view);
        expect($policy->recompute($subject))->toBe($recompute);
        expect($policy->recordTieDecision($subject))->toBe($decide);
    }
})->with('standings actors');

it('names the abilities the access matrix lists', function (): void {
    expect(StandingsAccess::RECOMPUTE_ABILITY)->toBe('standings.recompute');
    expect(StandingsAccess::DECIDE_TIE_ABILITY)->toBe('standings.decide_tie');
});
