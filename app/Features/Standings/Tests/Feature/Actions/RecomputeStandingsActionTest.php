<?php

declare(strict_types=1);

use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Events\StandingsRecomputed;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidStandingsInputException;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FailingAuditRecorder;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Features\Standings\Tests\Support\WorkedExamples;
use App\Features\Submissions\Enums\ResultView;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\StandingSnapshotFactory;
use Database\Factories\TieDecisionFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;

it('stores an official and a projected snapshot of the worked example', function (): void {
    FrozenClock::at('2026-12-14 04:00:00');
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $computed = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);

    expect($computed)->toHaveCount(2);
    expect(array_map(static fn (StandingsData $standings): StandingView => $standings->view, $computed))->toBe([StandingView::Official, StandingView::Projected]);

    foreach ($computed as $standings) {
        expect(Scene::summaryOf($standings->rows))->toBe(WorkedExamples::exampleDSummary());
        expect($standings->editionId)->toBe($world->editionId);
        expect($standings->computedAt->equalTo(CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC')))->toBeTrue();
        expect($standings->inputsHash)->toMatch('/^[0-9a-f]{64}$/');
        expect($standings->hasTie())->toBeFalse();
    }

    assertDatabaseCount('standing_snapshots', 2);
});

it('gives the official and the projected snapshot different hashes because the view is part of the input', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    [$official, $projected] = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);

    expect($official->inputsHash)->not->toBe($projected->inputsHash);
});

it('lists the counted rankings of the edition, newest version first, with their category and ranks', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $official = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(array_map(static fn (StandingEventData $event): string => $event->eventName.'/'.$event->categoryName.'/v'.$event->versionNumber, $official->events))->toBe([
        'Chess/Academics/v1',
        'Volleyball/Sports/v1',
        'Basketball/Sports/v1',
    ]);

    expect(array_map(static fn (EventRankData $rank): string => $rank->rank.$rank->teamCode, $official->events[1]->ranks))->toBe(['1CEAT', '2BC', '2CEAS', '4SHS', '5CHS']);
});

it('feeds each view with its own results: official counts approved, projected adds submitted, released only what was published', function (): void {
    $world = StandingsWorld::standard();
    $world->release(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'));
    $world->approve(StandingsWorld::BASKETBALL, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], versionNumber: 2, corrected: true);
    $world->approve(StandingsWorld::VOLLEYBALL, [Scene::CEAS => 1, Scene::CEAT => 2, Scene::BC => 3, Scene::SHS => 4, Scene::CHS => 5]);
    $world->submit(StandingsWorld::CHESS, [Scene::SHS => 1, Scene::CHS => 2, Scene::BC => 3, Scene::CEAT => 4, Scene::CEAS => 5]);

    [$official, $projected, $released] = app(RecomputeStandingsAction::class)->execute(
        ActorData::system(),
        $world->editionId,
        StandingView::Official,
        StandingView::Projected,
        StandingView::Released,
    );

    expect(Scene::summaryOf($official->rows))->toBe([
        'CEAT' => Scene::expect(1, 180, gold: 1, silver: 1, events: 2),
        'CEAS' => Scene::expect(2, 160, gold: 1, bronze: 1, events: 2),
        'BC' => Scene::expect(3, 140, silver: 1, bronze: 1, events: 2),
        'SHS' => Scene::expect(4, 80, events: 2),
        'CHS' => Scene::expect(5, 40, events: 2),
    ]);
    expect(Scene::summaryOf($projected->rows))->toBe([
        'CEAT' => Scene::expect(1, 220, gold: 1, silver: 1, events: 3),
        'BC' => Scene::expect(2, 200, silver: 1, bronze: 2, events: 3),
        'CEAS' => Scene::expect(3, 180, gold: 1, bronze: 1, events: 3, tied: true),
        'SHS' => Scene::expect(3, 180, gold: 1, events: 3, tied: true),
        'CHS' => Scene::expect(5, 120, silver: 1, events: 3),
    ]);
    expect(Scene::summaryOf($released->rows))->toBe([
        'BC' => Scene::expect(1, 100, gold: 1, events: 1),
        'CEAT' => Scene::expect(2, 80, silver: 1, events: 1),
        'CEAS' => Scene::expect(3, 60, bronze: 1, events: 1),
        'SHS' => Scene::expect(4, 40, events: 1),
        'CHS' => Scene::expect(5, 20, events: 1),
    ]);

    $officialEvents = [];

    foreach ($official->events as $event) {
        $officialEvents[$event->eventName] = $event;
    }

    $releasedEvent = $released->events[0];

    expect($officialEvents['Basketball']->versionNumber)->toBe(2);
    expect($officialEvents['Basketball']->corrected)->toBeTrue();
    expect($officialEvents['Basketball']->releasedAt)->toBeNull();
    expect($releasedEvent->versionNumber)->toBe(1);
    expect($releasedEvent->corrected)->toBeFalse();
    expect($releasedEvent->releasedAt?->equalTo(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')))->toBeTrue();
});

it('carries the ranks of the version published before a correction', function (): void {
    $world = StandingsWorld::standard();
    $world->release(
        StandingsWorld::BASKETBALL,
        [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5],
        CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'),
        versionNumber: 2,
        corrected: true,
        previous: [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5],
    );

    $released = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Released)[0];

    expect(array_map(static fn (EventRankData $rank): string => $rank->rank.$rank->teamCode, $released->events[0]->ranks))->toBe(['1CEAT', '2BC', '3CEAS', '4SHS', '5CHS']);
    expect(array_map(static fn (EventRankData $rank): string => $rank->rank.$rank->teamCode, $released->events[0]->previousRanks))->toBe(['1BC', '2CEAT', '3CEAS', '4SHS', '5CHS']);
});

it('recomputes official and projected when no view is named and honours the order and the repeats of the views named', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $none = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    $named = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Projected, StandingView::Official, StandingView::Projected);

    expect(array_map(static fn (StandingsData $standings): StandingView => $standings->view, $none))->toBe([StandingView::Official, StandingView::Projected]);
    expect(array_map(static fn (StandingsData $standings): StandingView => $standings->view, $named))->toBe([StandingView::Projected, StandingView::Official]);
    assertDatabaseCount('standing_snapshots', 2);
});

it('asks the official results for the view it computes', function (): void {
    $world = StandingsWorld::standard();

    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Released, StandingView::Official);

    expect($world->results->askedViews)->toBe([ResultView::Released, ResultView::Official]);
});

it('lists a team that only has entries without a result, with zero points after the others and tied among themselves', function (): void {
    $world = StandingsWorld::build();
    $world->scoredEvent(StandingsWorld::BASKETBALL, 'Basketball', teamIds: [Scene::BC, Scene::CEAT]);
    $world->scoredEvent(StandingsWorld::VOLLEYBALL, 'Volleyball');
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2]);

    $official = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(Scene::summaryOf($official->rows))->toBe([
        'BC' => Scene::expect(1, 100, gold: 1, events: 1),
        'CEAT' => Scene::expect(2, 80, silver: 1, events: 1),
        'CEAS' => Scene::expect(3, 0, tied: true),
        'CHS' => Scene::expect(3, 0, tied: true),
        'SHS' => Scene::expect(3, 0, tied: true),
    ]);
});

it('stores an empty snapshot when the edition has no scored event', function (): void {
    $world = StandingsWorld::build();
    $world->scoredEvent(StandingsWorld::BASKETBALL, 'Friendly', scored: false);

    $official = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect($official->rows)->toBe([]);
    expect($official->events)->toBe([]);
    assertDatabaseCount('standing_snapshots', 1);
});

it('leaves out events that are not scored and events of another edition', function (): void {
    $world = StandingsWorld::standard();
    $other = EditionFactory::new()->real()->createOne();
    $world->scoredEvent(201, 'Exhibition', scored: false);
    $world->scoredEvent(301, 'Other basketball', editionId: $other->id);
    $world->approve(201, [Scene::SHS => 1]);
    $world->approve(301, [Scene::SHS => 1]);
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    $official = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(Scene::summaryOf($official->rows)['SHS']['points'])->toBe(40);
    expect(array_map(static fn (StandingEventData $event): string => $event->eventName, $official->events))->toBe(['Basketball']);
});

it('leaves out a segment, whose score counts toward its pageant only', function (): void {
    $world = StandingsWorld::standard();
    $world->scoredEvent(401, 'Hiyas ng NDDU: Binibini', categoryId: 3, categoryName: 'Socio-Cultural');
    $world->scoredEvent(402, 'Hiyas ng NDDU: Binibini, Talent', categoryId: 3, categoryName: 'Socio-Cultural', parentEventId: 401);
    $world->approve(402, [Scene::SHS => 1]);
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    $official = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(Scene::summaryOf($official->rows)['SHS']['points'])->toBe(40)
        ->and(array_map(static fn (StandingEventData $event): string => $event->eventName, $official->events))->not->toContain('Hiyas ng NDDU: Binibini, Talent');

    $world->approve(401, [Scene::SHS => 1]);
    $official = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(Scene::summaryOf($official->rows)['SHS']['points'])->toBe(140);
});

it('orders by the tie-break rules of the edition as the contract returns them', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExampleE();

    $world->rules->set($world->editionId, Scene::rules(TieRuleType::TotalPoints, TieRuleType::GoldCount));

    $byGold = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    $world->rules->set($world->editionId, Scene::rules(TieRuleType::TotalPoints, TieRuleType::SilverCount));
    $bySilver = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(array_keys(Scene::summaryOf($byGold->rows)))->toBe(['CEAS', 'BC', 'CEAT', 'SHS', 'CHS']);
    expect(array_keys(Scene::summaryOf($bySilver->rows)))->toBe(['CEAS', 'CEAT', 'BC', 'SHS', 'CHS']);
    expect($bySilver->inputsHash)->not->toBe($byGold->inputsHash);
});

it('is idempotent: the same input stores nothing new and announces an unchanged recompute', function (): void {
    FrozenClock::at('2026-12-14 04:00:00');
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $first = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);
    Event::fake([StandingsRecomputed::class]);
    $second = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);

    expect($second[0]->inputsHash)->toBe($first[0]->inputsHash);
    expect(Scene::summaryOf($second[0]->rows))->toBe(Scene::summaryOf($first[0]->rows));
    assertDatabaseCount('standing_snapshots', 1);
    expect(AuditLogReader::all('standings.recomputed'))->toHaveCount(1);
    Event::assertDispatched(StandingsRecomputed::class, static fn (StandingsRecomputed $event): bool => ! $event->changed && $event->view === StandingView::Official);
});

it('stores a new snapshot when an input changes and announces it as changed', function (): void {
    $clock = FrozenClock::at('2026-12-14 04:00:00');
    $world = StandingsWorld::standard();
    $world->approveExamples();

    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);

    $clock->advanceSeconds(60);
    $world->approve(StandingsWorld::CHESS, [Scene::CHS => 1, Scene::SHS => 2, Scene::CEAS => 3, Scene::CEAT => 4, Scene::BC => 5], versionNumber: 2, corrected: true);
    Event::fake([StandingsRecomputed::class]);
    $second = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    assertDatabaseCount('standing_snapshots', 2);
    expect(Scene::summaryOf($second->rows)['CHS']['points'])->toBe(140);
    expect($second->computedAt->equalTo(CarbonImmutable::parse('2026-12-14 04:01:00', 'UTC')))->toBeTrue();
    Event::assertDispatched(StandingsRecomputed::class, static fn (StandingsRecomputed $event): bool => $event->changed && $event->snapshotId === StandingSnapshot::latestFor($event->editionId, StandingView::Official)?->id);
});

it('stores a new snapshot when only the points table changes', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $first = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    $world->scoredEvent(StandingsWorld::BASKETBALL, 'Basketball', Scene::points(12, 8, 6, 4, 2));
    $second = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect($second->inputsHash)->not->toBe($first->inputsHash);
    expect(Scene::summaryOf($second->rows)['BC']['points'])->toBe(290);
});

it('writes one standings.recomputed audit row for each snapshot it stores and none for a repeat', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $actor = Users::actor(Role::Tabulator);

    app(RecomputeStandingsAction::class)->execute($actor, $world->editionId);
    app(RecomputeStandingsAction::class)->execute($actor, $world->editionId);

    $audit = AuditLogReader::all();
    $snapshot = StandingSnapshot::latestFor($world->editionId, StandingView::Official);

    expect($audit)->toHaveCount(2);
    expect($audit[0]['action'])->toBe('standings.recomputed');
    expect($audit[0]['actor_type'])->toBe('user');
    expect($audit[0]['actor_id'])->toBe($actor->id);
    expect($audit[0]['subject_type'])->toBe('standing');
    expect($audit[0]['edition_id'])->toBe($world->editionId);
    expect($audit[0]['before'])->toBeNull();
    expect($audit[0]['subject_id'])->toBe($snapshot?->id);
    expect(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of([
        'view' => 'official',
        'snapshot_id' => $snapshot?->id,
        'inputs_hash' => $snapshot?->inputs_hash,
        'teams' => 5,
        'events_counted' => 3,
    ]));
    expect($audit[1]['after']['view'] ?? null)->toBe('projected');
});

it('names the snapshot it replaces in the audit row of the next one', function (): void {
    FrozenClock::at('2026-12-14 04:00:00');
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $action = app(RecomputeStandingsAction::class);
    $action->execute(ActorData::system(), $world->editionId, StandingView::Official);

    $earlier = StandingSnapshot::latestFor($world->editionId, StandingView::Official);

    $world->approve(StandingsWorld::CHESS, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], versionNumber: 2, corrected: true);
    $action->execute(ActorData::system(), $world->editionId, StandingView::Official);

    $audit = AuditLogReader::all('standings.recomputed');

    expect($audit)->toHaveCount(2);
    expect(CanonicalJson::of($audit[1]['before']))->toBe(CanonicalJson::of(['snapshot_id' => $earlier?->id, 'inputs_hash' => $earlier?->inputs_hash]));
});

it('computes a rehearsal edition through the same path', function (): void {
    $world = StandingsWorld::standard(rehearsal: true);
    $world->approveExamples();

    $official = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(Scene::summaryOf($official->rows))->toBe(WorkedExamples::exampleDSummary());
});

it('keeps the snapshots of two editions apart', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $other = EditionFactory::new()->rehearsal()->active()->createOne();
    StandingSnapshotFactory::new()->forEdition($other->id)->create();

    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);

    expect(StandingSnapshot::query()->where('edition_id', $world->editionId)->count())->toBe(1);
    expect(StandingSnapshot::query()->where('edition_id', $other->id)->count())->toBe(1);
});

it('allows only COA and the system to recompute', function (string $actorName, bool $allowed): void {
    $actor = Users::named($actorName);
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $attempt = static function () use ($actor, $world): void {
        app(RecomputeStandingsAction::class)->execute($actor, $world->editionId);
    };

    if ($allowed) {
        $attempt();
        assertDatabaseCount('standing_snapshots', 2);

        return;
    }

    Thrown::by($attempt, ForbiddenException::class);

    assertDatabaseCount('standing_snapshots', 0);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1);
    expect($audit[0]['action'])->toBe('auth.denied');
    expect($audit[0]['subject_type'])->toBe('standing');
    expect($audit[0]['edition_id'])->toBe($world->editionId);
    expect($audit[0]['reason'])->toBe('standings.recompute');
})->with([
    'system' => ['system', true],
    'tabulator' => ['tabulator', true],
    'admin' => ['admin', false],
    'organizer' => ['organizer', false],
    'publication' => ['publication', false],
    'volunteer' => ['volunteer', false],
    'judge' => ['judge', false],
]);

it('refuses an unauthorised actor before it looks at the edition and audits the denial without the unknown edition', function (): void {
    $attempt = static function (): void {
        app(RecomputeStandingsAction::class)->execute(Users::actor(Role::Publication), 999_999);
    };

    Thrown::by($attempt, ForbiddenException::class);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1);
    expect($audit[0]['action'])->toBe('auth.denied');
    expect($audit[0]['edition_id'])->toBeNull();
});

it('reports an unknown edition and stores nothing', function (): void {
    StandingsWorld::standard();

    $attempt = static function (): void {
        app(RecomputeStandingsAction::class)->execute(ActorData::system(), 999_999);
    };

    Thrown::by($attempt, EditionNotFoundException::class);

    assertDatabaseCount('standing_snapshots', 0);
});

it('rolls every snapshot back when the audit log is unavailable', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = static function () use ($world): void {
        app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    };

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('standing_snapshots', 0);
});

it('rolls the official snapshot back when the projected view cannot be computed', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();
    $world->submit(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, 99 => 3]);

    $attempt = static function () use ($world): void {
        app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    };

    Thrown::by($attempt, InvalidStandingsInputException::class);

    assertDatabaseCount('standing_snapshots', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('fails on an entry that belongs to no team instead of leaving it out', function (): void {
    $world = StandingsWorld::build();
    $world->scoredEvent(StandingsWorld::BASKETBALL, 'Basketball', teamIds: [Scene::BC, Scene::CEAT]);
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3]);

    $attempt = static function () use ($world): void {
        app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);
    };

    $exception = Thrown::by($attempt, InvalidStandingsInputException::class);

    expect($exception->problemExtensions()['rule'] ?? null)->toBe('unknown_entry');
    assertDatabaseCount('standing_snapshots', 0);
});

it('counts the forfeit, disqualification and no show of an entry and pays no points for them', function (): void {
    $world = StandingsWorld::standard();
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => EntryStatus::Forfeit, Scene::SHS => EntryStatus::Disqualified, Scene::CHS => EntryStatus::NoShow]);

    $summary = Scene::summaryOf(app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0]->rows);

    expect($summary['CEAS']['forfeits'])->toBe(1);
    expect($summary['SHS']['forfeits'])->toBe(1);
    expect($summary['CHS']['forfeits'])->toBe(1);
    expect($summary['BC']['forfeits'])->toBe(0);
    expect($summary['CEAS']['points'])->toBe(0);
});

it('reads the entries of the edition once per recompute, not once per view', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official, StandingView::Projected, StandingView::Released);

    expect($world->events->entryCalls)->toBe(3);
});

it('applies a tie decision stored for the edition and ignores one stored for another edition', function (): void {
    $world = StandingsWorld::standard();
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    $other = EditionFactory::new()->rehearsal()->createOne();
    TieDecisionFactory::new()->forEdition($other->id)->covering([Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC])->create();

    $tied = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(Scene::summaryOf($tied->rows)['BC']['tied'])->toBeTrue();
    expect($tied->hasTie())->toBeTrue();

    TieDecisionFactory::new()->forEdition($world->editionId)->covering([Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC])->create();

    $decided = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];
    $summary = Scene::summaryOf($decided->rows);

    expect(array_slice(array_keys($summary), 0, 2))->toBe(['CEAT', 'BC']);
    expect($summary['CEAT']['rank'])->toBe(1);
    expect($summary['BC']['rank'])->toBe(2);
    expect($decided->hasTie())->toBeFalse();
    expect($decided->inputsHash)->not->toBe($tied->inputsHash);
});
