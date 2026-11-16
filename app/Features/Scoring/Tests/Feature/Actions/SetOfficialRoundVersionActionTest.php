<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Scoring\Actions\SetOfficialRoundVersionAction;
use App\Features\Scoring\Exceptions\ForbiddenException;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Tests\Support\AuditLogReader;
use App\Features\Scoring\Tests\Support\FailingAuditRecorder;
use App\Features\Scoring\Tests\Support\FakeActor;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseHas;

it('lets a COA member point a round at its official version and audits the change', function (): void {
    $tabulator = User::factory()->tabulator()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7, editionId: 3);
    $round = Round::factory()->forEvent(7)->createOne();
    $versionId = ScoringWorld::resultVersion(7, $round->id);

    app(SetOfficialRoundVersionAction::class)->execute($tabulator->toActorData(), $round->id, $versionId);

    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => $versionId]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('round.updated')
        ->and($audit[0]['actor_id'])->toBe($tabulator->id)
        ->and($audit[0]['edition_id'])->toBe(3)
        ->and($audit[0]['subject_type'])->toBe('round')
        ->and($audit[0]['subject_id'])->toBe($round->id)
        ->and($audit[0]['before'])->toEqual(['official_version_id' => null])
        ->and($audit[0]['after'])->toEqual(['official_version_id' => $versionId]);
});

it('lets the system point a round at its official version', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();
    $versionId = ScoringWorld::resultVersion(7, $round->id);

    app(SetOfficialRoundVersionAction::class)->execute(ActorData::system(), $round->id, $versionId);

    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => $versionId]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_type'])->toBe('system')
        ->and($audit[0]['actor_id'])->toBeNull();
});

it('moves the pointer to a newer version and records the previous one', function (): void {
    $tabulator = User::factory()->tabulator()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $first = ScoringWorld::resultVersion(7, null, 1);
    $round = Round::factory()->forEvent(7)->withOfficialVersion($first)->createOne();
    $second = ScoringWorld::resultVersion(7, $round->id, 1);

    app(SetOfficialRoundVersionAction::class)->execute($tabulator->toActorData(), $round->id, $second);

    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => $second]);

    $audit = AuditLogReader::all();

    expect($audit[0]['before'])->toEqual(['official_version_id' => $first])
        ->and($audit[0]['after'])->toEqual(['official_version_id' => $second]);
});

it('clears the pointer when no version is given', function (): void {
    $tabulator = User::factory()->tabulator()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $versionId = ScoringWorld::resultVersion(7);
    $round = Round::factory()->forEvent(7)->withOfficialVersion($versionId)->createOne();

    app(SetOfficialRoundVersionAction::class)->execute($tabulator->toActorData(), $round->id, null);

    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => null]);

    $audit = AuditLogReader::all();

    expect($audit[0]['before'])->toEqual(['official_version_id' => $versionId])
        ->and($audit[0]['after'])->toEqual(['official_version_id' => null]);
});

it('audits nothing when the pointer already has that version', function (): void {
    $tabulator = User::factory()->tabulator()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $versionId = ScoringWorld::resultVersion(7);
    $round = Round::factory()->forEvent(7)->withOfficialVersion($versionId)->createOne();

    app(SetOfficialRoundVersionAction::class)->execute($tabulator->toActorData(), $round->id, $versionId);

    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => $versionId]);
    expect(AuditLogReader::all())->toBe([]);
});

it('audits nothing when a pointer that is already clear is cleared again', function (): void {
    $tabulator = User::factory()->tabulator()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    app(SetOfficialRoundVersionAction::class)->execute($tabulator->toActorData(), $round->id, null);

    expect(AuditLogReader::all())->toBe([]);
});

it('refuses every other actor, leaves the pointer alone and audits the denied attempt', function (ActorData $actor): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();
    $versionId = ScoringWorld::resultVersion(7, $round->id);

    $attempt = function () use ($actor, $round, $versionId): void {
        app(SetOfficialRoundVersionAction::class)->execute($actor, $round->id, $versionId);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => null]);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => $actor->kind->value,
        'actor_id' => $actor->id,
        'edition_id' => null,
        'subject_type' => 'round',
        'subject_id' => $round->id,
        'before' => null,
        'after' => null,
        'reason' => 'scoring.set_official_round_version',
    ]]);
})->with([
    'admin' => fn (): ActorData => User::factory()->admin()->createOne()->toActorData(),
    'organizer' => fn (): ActorData => User::factory()->organizer()->createOne()->toActorData(),
    'publication' => fn (): ActorData => User::factory()->publication()->createOne()->toActorData(),
    'volunteer' => fn (): ActorData => User::factory()->volunteer()->createOne()->toActorData(),
    'judge' => fn (): ActorData => FakeActor::judge()->toActorData(),
]);

it('refuses an unauthorised actor before it reveals whether the round exists', function (): void {
    $organizer = User::factory()->organizer()->create();

    $attempt = function () use ($organizer): void {
        app(SetOfficialRoundVersionAction::class)->execute($organizer->toActorData(), 999, null);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
});

it('reports an unknown round as not found to an authorised actor without auditing', function (): void {
    $tabulator = User::factory()->tabulator()->create();

    $attempt = function () use ($tabulator): void {
        app(SetOfficialRoundVersionAction::class)->execute($tabulator->toActorData(), 999, null);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
    expect(AuditLogReader::all())->toBe([]);
});

it('rejects a version that does not exist and keeps the pointer', function (): void {
    $tabulator = User::factory()->tabulator()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    $attempt = function () use ($tabulator, $round): void {
        app(SetOfficialRoundVersionAction::class)->execute($tabulator->toActorData(), $round->id, 4040);
    };

    $exception = Thrown::by($attempt, InvalidRoundException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions())->toBe(['field' => 'official_version_id', 'version_id' => 4040]);
    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => null]);
    expect(AuditLogReader::all())->toBe([]);
});

it('keeps the old pointer when the audit row cannot be written', function (): void {
    $tabulator = User::factory()->tabulator()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();
    $versionId = ScoringWorld::resultVersion(7, $round->id);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = function () use ($tabulator, $round, $versionId): void {
        app(SetOfficialRoundVersionAction::class)->execute($tabulator->toActorData(), $round->id, $versionId);
    };

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => null]);
});

it('declares the ability the access matrix lists for it', function (): void {
    $attributes = new ReflectionClass(SetOfficialRoundVersionAction::class)->getAttributes(RequiresAbility::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->ability)->toBe('scoring.set_official_round_version');
});
