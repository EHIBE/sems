<?php

declare(strict_types=1);

use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Database\Factories\JudgeFactory;
use Illuminate\Support\Facades\Gate;

const JUDGING_ACTORS = ['admin', 'organizer', 'tabulator', 'publication', 'volunteer', 'judge', 'system'];

function judgingActorNamed(string $name): ActorData
{
    return match ($name) {
        'judge' => new ActorData(ActorKind::Judge, 7, null, 'HYS-J07'),
        'system' => ActorData::system(),
        default => JudgingWorld::user(Role::from($name)),
    };
}

dataset('judging abilities', [
    'view progress' => [JudgingSetup::class, 'viewAny', 'admin,organizer,tabulator,publication'],
    'view one setup' => [JudgingSetup::class, 'view', 'admin,organizer,tabulator,publication'],
    'update a setup' => [JudgingSetup::class, 'update', 'admin,organizer'],
    'manage the setup' => [JudgingSetup::class, 'manageSetup', 'admin,organizer'],
    'use the judge reset tools' => [JudgingSetup::class, 'resetTools', 'admin'],
    'request an unlock' => [JudgingSetup::class, 'requestUnlock', 'organizer'],
    'unlock a judge' => [JudgingSetup::class, 'unlock', 'tabulator'],
    'enter scores for a judge' => [JudgingSetup::class, 'enterScores', 'tabulator'],
    'answer an unlock request' => [JudgingSetup::class, 'answerRequest', 'tabulator'],
    'score a round' => [JudgingSetup::class, 'score', 'judge'],
    'tabulate a round' => [JudgingSetup::class, 'tabulate', 'system'],
    'create a setup' => [JudgingSetup::class, 'createSetup', 'system'],
    'create a setup in the panel' => [JudgingSetup::class, 'create', ''],
    'delete a setup' => [JudgingSetup::class, 'delete', ''],
    'list judge assignments' => [JudgeAssignment::class, 'viewAny', 'admin,organizer,tabulator'],
    'create a judge assignment' => [JudgeAssignment::class, 'create', 'admin,organizer'],
    'update a judge assignment' => [JudgeAssignment::class, 'update', 'admin,organizer'],
    'delete a judge assignment' => [JudgeAssignment::class, 'delete', 'admin,organizer'],
    'list judges' => [Judge::class, 'viewAny', 'admin,organizer,tabulator'],
    'create a judge' => [Judge::class, 'create', 'admin,organizer'],
    'update a judge' => [Judge::class, 'update', 'admin,organizer'],
    'delete a judge' => [Judge::class, 'delete', ''],
    'list judge scores' => [JudgeScore::class, 'viewAny', 'admin,organizer,tabulator,publication'],
    'change a judge score in the panel' => [JudgeScore::class, 'update', ''],
    'delete a judge score' => [JudgeScore::class, 'delete', ''],
    'list unlock requests' => [UnlockRequest::class, 'viewAny', 'organizer,tabulator'],
    'file an unlock request' => [UnlockRequest::class, 'create', 'organizer'],
    'answer an unlock request in the panel' => [UnlockRequest::class, 'update', 'tabulator'],
    'delete an unlock request' => [UnlockRequest::class, 'delete', ''],
]);

it('allows exactly the actors the access matrix names', function (string $model, string $ability, string $allowed): void {
    $expected = $allowed === '' ? [] : explode(',', $allowed);

    foreach (JUDGING_ACTORS as $name) {
        expect(Gate::forUser(judgingActorNamed($name))->allows($ability, $model))->toBe(in_array($name, $expected, true));
    }
})->with('judging abilities');

it('lets a judge view only the own judge record', function (): void {
    $own = JudgeFactory::new()->createOne();
    $other = JudgeFactory::new()->createOne();
    $judge = new ActorData(ActorKind::Judge, $own->id, null, $own->handle);

    expect(Gate::forUser($judge)->allows('view', $own))->toBeTrue();
    expect(Gate::forUser($judge)->allows('view', $other))->toBeFalse();
    expect(Gate::forUser(JudgingWorld::user(Role::Publication))->allows('view', $own))->toBeFalse();
    expect(Gate::forUser(JudgingWorld::user(Role::Tabulator))->allows('view', $own))->toBeTrue();
});

it('denies a guest every ability', function (string $model, string $ability): void {
    expect(Gate::forUser(null)->allows($ability, $model))->toBeFalse();
})->with([
    'progress' => [JudgingSetup::class, 'viewAny'],
    'scoring' => [JudgingSetup::class, 'score'],
    'reset tools' => [JudgingSetup::class, 'resetTools'],
    'scores' => [JudgeScore::class, 'viewAny'],
    'requests' => [UnlockRequest::class, 'viewAny'],
]);
