<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\ForbiddenException;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Tests\Support\AuditLogReader;
use App\Features\Scoring\Tests\Support\FailingAuditRecorder;
use App\Features\Scoring\Tests\Support\FakeActor;
use App\Features\Scoring\Tests\Support\RoundInputs;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

dataset('scoring invalid round inputs', fn (): array => [
    'an event that does not exist' => [RoundInputs::make(eventId: 404), 'event_id'],
    'a blank name' => [RoundInputs::make(name: ''), 'name'],
    'a name over 255 characters' => [RoundInputs::make(name: str_repeat('a', 256)), 'name'],
    'sequence zero' => [RoundInputs::make(sequence: 0), 'sequence'],
    'a negative sequence' => [RoundInputs::make(sequence: -1), 'sequence'],
    'a sequence beyond the storage limit' => [RoundInputs::make(sequence: 65536), 'sequence'],
    'an entry of another event' => [RoundInputs::make(entryOrder: [11, 99]), 'entry_order'],
    'an entry listed twice' => [RoundInputs::make(entryOrder: [11, 12, 11]), 'entry_order'],
    'a weight of zero' => [RoundInputs::make(weight: 0), 'weight'],
    'a weight above 100' => [RoundInputs::make(weight: 101), 'weight'],
]);

it('creates a round and audits the new values with the edition of its event', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(3), 7, [11, 12, 13], editionId: 3);

    $saved = app(SaveRoundAction::class)->execute(
        $user->toActorData(),
        RoundInputs::make(name: 'Heat 1', sequence: 1, kind: RoundKind::Judged, entryOrder: [13, 11]),
    );

    expect($saved->eventId)->toBe(7)
        ->and($saved->name)->toBe('Heat 1')
        ->and($saved->kind)->toBe(RoundKind::Judged)
        ->and($saved->entryOrder)->toBe([13, 11])
        ->and($saved->officialVersionId)->toBeNull();

    assertDatabaseHas('rounds', ['id' => $saved->id, 'event_id' => 7, 'sequence' => 1, 'kind' => 'judged', 'official_version_id' => null]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('round.updated')
        ->and($audit[0]['actor_type'])->toBe('user')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['edition_id'])->toBe(3)
        ->and($audit[0]['subject_type'])->toBe('round')
        ->and($audit[0]['subject_id'])->toBe($saved->id)
        ->and($audit[0]['before'])->toBeNull()
        ->and($audit[0]['after'])->toEqual(['event_id' => 7, 'name' => 'Heat 1', 'sequence' => 1, 'kind' => 'judged', 'entry_order' => [13, 11], 'format' => 'ranked', 'weight' => null, 'venue_id' => null, 'starts_at' => null, 'ends_at' => null, 'day_number' => null, 'sides' => []]);
});

it('stores and audits the weight of a judged round', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(3), 7, [11, 12, 13], editionId: 3);

    $saved = app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(kind: RoundKind::Judged, weight: 40));

    expect($saved->weight)->toBe(40);
    assertDatabaseHas('rounds', ['id' => $saved->id, 'weight' => 40]);
    expect(AuditLogReader::all()[0]['after'])->toHaveKey('weight', 40);
});

it('lets an SSG officer and a JPG admin save a round', function (User $user): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    $saved = app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make());

    assertDatabaseHas('rounds', ['id' => $saved->id, 'name' => 'Heat 1']);
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'admin' => fn (): User => User::factory()->admin()->create(),
]);

it('stores a round without a performance order as a null column', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11]);

    $saved = app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make());

    expect($saved->entryOrder)->toBe([])
        ->and(DB::table('rounds')->where('id', $saved->id)->value('entry_order'))->toBeNull();
});

it('updates a round and audits only the changed fields with their previous values', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12]);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);

    $saved = app(SaveRoundAction::class)->execute(
        $user->toActorData(),
        RoundInputs::make(name: 'Final', sequence: 1, id: $round->id),
    );

    expect($saved->name)->toBe('Final');

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($round->id)
        ->and($audit[0]['before'])->toEqual(['name' => 'Heat 1'])
        ->and($audit[0]['after'])->toEqual(['name' => 'Final']);
});

it('audits a changed performance order as a list before and after', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12, 13]);
    $round = Round::factory()->forEvent(7)->inSequence(1)->withEntryOrder(11, 12)->createOne(['name' => 'Heat 1']);

    app(SaveRoundAction::class)->execute(
        $user->toActorData(),
        RoundInputs::make(entryOrder: [13, 12, 11], id: $round->id),
    );

    $audit = AuditLogReader::all();

    expect($audit[0]['before'])->toEqual(['entry_order' => [11, 12]])
        ->and($audit[0]['after'])->toEqual(['entry_order' => [13, 12, 11]]);
});

it('clears the performance order when an empty list is saved', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12]);
    $round = Round::factory()->forEvent(7)->inSequence(1)->withEntryOrder(11, 12)->createOne(['name' => 'Heat 1']);

    $saved = app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(id: $round->id));

    expect($saved->entryOrder)->toBe([])
        ->and(DB::table('rounds')->where('id', $round->id)->value('entry_order'))->toBeNull();
});

it('writes nothing and audits nothing when the input equals the stored values', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12]);
    $round = Round::factory()->forEvent(7)->inSequence(1)->withEntryOrder(11, 12)->createOne(['name' => 'Heat 1']);

    $saved = app(SaveRoundAction::class)->execute(
        $user->toActorData(),
        RoundInputs::make(entryOrder: [11, 12], id: $round->id),
    );

    expect($saved->id)->toBe($round->id)
        ->and(AuditLogReader::all())->toBe([]);
});

it('never touches the official version pointer when it saves a round', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $versionId = ScoringWorld::resultVersion(7);
    $round = Round::factory()->forEvent(7)->inSequence(1)->withOfficialVersion($versionId)->createOne(['name' => 'Heat 1']);

    app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(name: 'Renamed', id: $round->id));

    assertDatabaseHas('rounds', ['id' => $round->id, 'name' => 'Renamed', 'official_version_id' => $versionId]);
});

it('refuses roles that may not manage rounds and audits the denied attempt', function (User $user): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    $attempt = fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make());

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('rounds', 0);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'edition_id' => null,
        'subject_type' => 'round',
        'subject_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'scoring.manage_rounds',
    ]]);
})->with([
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('refuses the system and a judge, and names the round in the denial of an update', function (ActorData $actor, string $actorType): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);

    $attempt = fn (): mixed => app(SaveRoundAction::class)->execute($actor, RoundInputs::make(name: 'Renamed', id: $round->id));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseHas('rounds', ['id' => $round->id, 'name' => 'Heat 1']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['actor_type'])->toBe($actorType)
        ->and($audit[0]['subject_id'])->toBe($round->id);
})->with([
    'system' => [ActorData::system(), 'system'],
    'judge' => [FakeActor::judge()->toActorData(), 'judge'],
]);

it('refuses a forbidden actor before it looks anything up', function (): void {
    $user = User::factory()->tabulator()->create();
    $catalog = ScoringWorld::catalog();

    $attempt = fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(eventId: 404));

    expect($attempt)->toThrow(ForbiddenException::class)
        ->and($catalog->findCalls)->toBe(0)
        ->and($catalog->currentEditionCalls)->toBe(0);
});

it('refuses an event of another edition with a validation problem on the event field and stores nothing', function (): void {
    $user = User::factory()->organizer()->create();
    $catalog = ScoringWorld::catalog(1);
    ScoringWorld::event($catalog, 7, [11], editionId: 1);
    ScoringWorld::event($catalog, 8, [21], editionId: 2);

    $exception = Thrown::by(
        fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(eventId: 8)),
        InvalidRoundException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('The event of this round is not part of the current edition.')
        ->and($exception->problemExtensions())->toBe(['field' => 'event_id', 'event_id' => 8]);
    assertDatabaseCount('rounds', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses every event while no edition is current', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(null), 7);

    $attempt = fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make());

    expect($attempt)->toThrow(InvalidRoundException::class);
    assertDatabaseCount('rounds', 0);
});

it('refuses to update a round whose event is not in the current edition and leaves it alone', function (): void {
    $user = User::factory()->organizer()->create();
    $catalog = ScoringWorld::catalog(1);
    ScoringWorld::event($catalog, 8, editionId: 2);
    $round = Round::factory()->forEvent(8)->inSequence(1)->createOne(['name' => 'Heat 1']);

    $exception = Thrown::by(
        fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(eventId: 8, name: 'Renamed', id: $round->id)),
        InvalidRoundException::class,
    );

    expect($exception->problemExtensions()['field'])->toBe('event_id');
    assertDatabaseHas('rounds', ['id' => $round->id, 'name' => 'Heat 1']);
    expect(AuditLogReader::all())->toBe([]);
});

it('asks the catalog for the current edition once per save', function (): void {
    $user = User::factory()->organizer()->create();
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);

    app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make());

    expect($catalog->currentEditionCalls)->toBe(1);
});

it('rejects invalid input with a validation problem that names the field and stores nothing', function (SaveRoundData $input, string $field): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12]);

    $exception = Thrown::by(fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), $input), InvalidRoundException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemType()->status())->toBe(422)
        ->and($exception->problemExtensions()['field'])->toBe($field);
    assertDatabaseCount('rounds', 0);
    expect(AuditLogReader::all())->toBe([]);
})->with('scoring invalid round inputs');

it('rejects a sequence another round of the event already uses and leaves that round alone', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $existing = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);

    $exception = Thrown::by(
        fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(name: 'Heat 2', sequence: 1)),
        InvalidRoundException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('Another round of this event already has sequence 1.')
        ->and($exception->problemExtensions())->toBe(['field' => 'sequence', 'sequence' => 1]);
    assertDatabaseCount('rounds', 1);
    assertDatabaseHas('rounds', ['id' => $existing->id, 'name' => 'Heat 1']);
    expect(AuditLogReader::all())->toBe([]);
});

it('lets two events use the same sequence', function (): void {
    $user = User::factory()->organizer()->create();
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);

    app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(eventId: 7, sequence: 1));
    app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(eventId: 8, sequence: 1));

    assertDatabaseCount('rounds', 2);
});

it('tells the caller when another save takes the sequence between the check and the insert', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    Round::creating(function (): void {
        DB::table('rounds')->insert(['event_id' => 7, 'name' => 'Rival', 'sequence' => 1, 'kind' => 'informational', 'created_at' => now(), 'updated_at' => now()]);
    });

    $attempt = fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make());

    expect($attempt)->toThrow(InvalidRoundException::class);
    assertDatabaseCount('rounds', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses to move a round to another event', function (): void {
    $user = User::factory()->organizer()->create();
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);

    $exception = Thrown::by(
        fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(eventId: 8, id: $round->id)),
        InvalidRoundException::class,
    );

    expect($exception->problemExtensions())->toBe(['field' => 'event_id']);
    assertDatabaseHas('rounds', ['id' => $round->id, 'event_id' => 7]);
    expect(AuditLogReader::all())->toBe([]);
});

it('rolls the new round back when the audit row cannot be written', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make());

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('rounds', 0);
});

it('reports an unknown round as not found without auditing', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    $attempt = fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(id: 999));

    expect($attempt)->toThrow(ModelNotFoundException::class);
    expect(AuditLogReader::all())->toBe([]);
});

it('declares the ability the access matrix lists for it', function (): void {
    $attributes = new ReflectionClass(SaveRoundAction::class)->getAttributes(RequiresAbility::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->ability)->toBe('scoring.manage_rounds');
});

it('refuses to change the kind of a round once its event has a result version and keeps the round', function (RoundKind $stored, RoundKind $requested): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1', 'kind' => $stored]);
    ScoringWorld::resultVersion(7);

    $exception = Thrown::by(
        fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(kind: $requested, id: $round->id)),
        InvalidRoundException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('The kind of a round cannot change once its event has results.')
        ->and($exception->problemExtensions())->toBe(['field' => 'kind', 'round_id' => $round->id]);
    assertDatabaseHas('rounds', ['id' => $round->id, 'kind' => $stored->value]);
    expect(AuditLogReader::all())->toBe([]);
})->with([
    'judged to informational' => [RoundKind::Judged, RoundKind::Informational],
    'informational to judged' => [RoundKind::Informational, RoundKind::Judged],
]);

it('refuses the kind change when the result guard reports a result for the event', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);
    app()->instance(EventResultGuard::class, new class implements EventResultGuard
    {
        public function hasResults(int $eventId): bool
        {
            return true;
        }
    });

    $attempt = fn (): mixed => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(kind: RoundKind::Judged, id: $round->id));

    expect($attempt)->toThrow(InvalidRoundException::class);
});

it('lets a round change its kind while its event has no result', function (): void {
    $user = User::factory()->organizer()->create();
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);
    ScoringWorld::resultVersion(8);

    $saved = app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(kind: RoundKind::Judged, id: $round->id));

    expect($saved->kind)->toBe(RoundKind::Judged);
    assertDatabaseHas('rounds', ['id' => $round->id, 'kind' => 'judged']);
});

it('still lets a round with results rename and reorder while its kind stays', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12]);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);
    ScoringWorld::resultVersion(7, $round->id);

    $saved = app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(name: 'Semifinal', entryOrder: [12, 11], id: $round->id));

    expect($saved->name)->toBe('Semifinal')
        ->and($saved->entryOrder)->toBe([12, 11])
        ->and($saved->kind)->toBe(RoundKind::Informational);
});

it('creates a round with any kind even when the event already has results', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    ScoringWorld::resultVersion(7);

    $saved = app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(name: 'Extra', sequence: 2, kind: RoundKind::Judged));

    expect($saved->kind)->toBe(RoundKind::Judged);
});

it('refuses a round on a pageant, whose rounds belong to its segments', function (): void {
    $user = User::factory()->organizer()->create();
    ScoringWorld::event(ScoringWorld::catalog(3), 7, [11, 12], editionId: 3, isPageant: true);

    expect(fn () => app(SaveRoundAction::class)->execute($user->toActorData(), RoundInputs::make(name: 'Talent', sequence: 1)))
        ->toThrow(InvalidRoundException::class, 'A pageant has no rounds of its own. Add the rounds to its segments.');

    expect(AuditLogReader::all())->toBe([]);
});
