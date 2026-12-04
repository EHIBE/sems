<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Scoring\Actions\DeleteRoundAction;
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
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

it('deletes an unused round and audits its previous values with the edition of its event', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(3), 7, [11, 12], editionId: 3);
    $round = Round::factory()->forEvent(7)->inSequence(2)->judged()->withEntryOrder(12, 11)->createOne(['name' => 'Final']);

    app(DeleteRoundAction::class)->execute($user->toActorData(), $round->id);

    assertModelMissing($round);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('round.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['edition_id'])->toBe(3)
        ->and($audit[0]['subject_type'])->toBe('round')
        ->and($audit[0]['subject_id'])->toBe($round->id)
        ->and($audit[0]['after'])->toBeNull()
        ->and($audit[0]['before'])->toEqual(['event_id' => 7, 'name' => 'Final', 'sequence' => 2, 'kind' => 'judged', 'entry_order' => [12, 11], 'format' => 'ranked', 'weight' => null, 'venue_id' => null, 'starts_at' => null, 'ends_at' => null, 'day_number' => null]);
});

it('refuses a JPG admin, keeps the round and audits the denied deletion', function (): void {
    $admin = User::factory()->admin()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    $attempt = function () use ($admin, $round): void {
        app(DeleteRoundAction::class)->execute($admin->toActorData(), $round->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class, 'You are not allowed to delete rounds.');
    assertModelExists($round);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $admin->id,
        'edition_id' => null,
        'subject_type' => 'round',
        'subject_id' => $round->id,
        'before' => null,
        'after' => null,
        'reason' => 'scoring.delete_rounds',
    ]]);
});

it('refuses to delete a round that a result version still references and keeps it', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();
    ScoringWorld::resultVersion(7, $round->id);

    $attempt = function () use ($user, $round): void {
        app(DeleteRoundAction::class)->execute($user->toActorData(), $round->id);
    };

    $exception = Thrown::by($attempt, RecordInUseException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This round is still used by other records and cannot be deleted.')
        ->and($exception->problemExtensions())->toBe(['record' => 'round']);
    assertModelExists($round);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses to delete a round whose event is not in the current edition and keeps it', function (): void {
    $user = User::factory()->organizer()->create();
    $catalog = ScoringWorld::catalog(1);
    ScoringWorld::event($catalog, 8, editionId: 2);
    $round = Round::factory()->forEvent(8)->createOne();

    $attempt = function () use ($user, $round): void {
        app(DeleteRoundAction::class)->execute($user->toActorData(), $round->id);
    };

    $exception = Thrown::by($attempt, InvalidRoundException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions())->toBe(['field' => 'event_id', 'event_id' => 8]);
    assertModelExists($round);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses to delete any round while no edition is current', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(null), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    $attempt = function () use ($user, $round): void {
        app(DeleteRoundAction::class)->execute($user->toActorData(), $round->id);
    };

    expect($attempt)->toThrow(InvalidRoundException::class);
    assertModelExists($round);
});

it('refuses every actor but an SSG officer, keeps the round and audits the attempt', function (User $user): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    $attempt = function () use ($user, $round): void {
        app(DeleteRoundAction::class)->execute($user->toActorData(), $round->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    assertModelExists($round);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'edition_id' => null,
        'subject_type' => 'round',
        'subject_id' => $round->id,
        'before' => null,
        'after' => null,
        'reason' => 'scoring.delete_rounds',
    ]]);
})->with([
    'admin' => fn (): User => User::factory()->admin()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('refuses the system and a judge', function (ActorData $actor): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    $attempt = function () use ($actor, $round): void {
        app(DeleteRoundAction::class)->execute($actor, $round->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    assertModelExists($round);
})->with([
    'system' => [ActorData::system()],
    'judge' => [FakeActor::judge()->toActorData()],
]);

it('refuses a forbidden actor before it looks anything up', function (): void {
    $admin = User::factory()->admin()->create();
    $catalog = ScoringWorld::catalog();

    $attempt = function () use ($admin): void {
        app(DeleteRoundAction::class)->execute($admin->toActorData(), 999);
    };

    expect($attempt)->toThrow(ForbiddenException::class)
        ->and($catalog->currentEditionCalls)->toBe(0);
});

it('keeps the round when the audit row cannot be written', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = function () use ($user, $round): void {
        app(DeleteRoundAction::class)->execute($user->toActorData(), $round->id);
    };

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertModelExists($round);
});

it('reports an unknown round as not found without auditing', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    $attempt = function () use ($user): void {
        app(DeleteRoundAction::class)->execute($user->toActorData(), 999);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
    assertDatabaseCount('audit_log', 0);
});

it('declares the ability the access matrix lists for it', function (): void {
    $attributes = new ReflectionClass(DeleteRoundAction::class)->getAttributes(RequiresAbility::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->ability)->toBe('scoring.delete_rounds');
});
