<?php

declare(strict_types=1);

use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Actions\RecordTieDecisionAction;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\DTOs\TieDecisionData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Events\StandingsRecomputed;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidTieDecisionException;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Models\TieDecision;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\DecisionSpec;
use App\Features\Standings\Tests\Support\FailingAuditRecorder;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;

const STANDINGS_REASON = 'COA compared the photographed score sheets.';

function standingsTiedWorld(): StandingsWorld
{
    $world = StandingsWorld::standard();
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    return $world;
}

/**
 * @param  array<int, int>  $departmentIds
 * @param  array<int, int>  $decidedOrder
 */
function standingsDecision(StandingsWorld $world, array $departmentIds, array $decidedOrder, string $reason = STANDINGS_REASON): TieDecisionData
{
    return new TieDecisionData($world->editionId, $departmentIds, $decidedOrder, $reason);
}

/**
 * @return array<string, string>
 */
function standingsOrder(StandingsData $standings): array
{
    $order = [];

    foreach ($standings->rows as $row) {
        $order[$row->departmentCode] = $row->rank.($row->tied ? ' tied' : '');
    }

    return $order;
}

it('records the decision, orders the tied departments and recomputes official and projected', function (): void {
    $world = standingsTiedWorld();
    $tabulator = Users::with(Role::Tabulator);

    $recomputed = app(RecordTieDecisionAction::class)->execute($tabulator->toActorData(), standingsDecision($world, [Scene::CEAT, Scene::BC], [Scene::CEAT, Scene::BC]));

    expect($recomputed)->toHaveCount(2);
    expect(array_map(static fn (StandingsData $standings): StandingView => $standings->view, $recomputed))->toBe([StandingView::Official, StandingView::Projected]);

    foreach ($recomputed as $standings) {
        expect(array_slice(standingsOrder($standings), 0, 3, true))->toBe(['CEAT' => '1', 'BC' => '2', 'CEAS' => '3']);
        expect($standings->hasTie())->toBeFalse();
    }

    $decision = TieDecision::query()->sole();

    expect($decision->edition_id)->toBe($world->editionId);
    expect($decision->department_ids)->toBe([Scene::BC, Scene::CEAT]);
    expect($decision->decided_order)->toBe([Scene::CEAT, Scene::BC]);
    expect($decision->decided_by)->toBe($tabulator->toActorData()->id);
    expect($decision->reason)->toBe(STANDINGS_REASON);
    expect($decision->created_at)->toBeInstanceOf(CarbonImmutable::class);
});

it('writes the tie.decided audit row with the reason and the decided order', function (): void {
    $world = standingsTiedWorld();
    $tabulator = Users::with(Role::Tabulator);

    app(RecordTieDecisionAction::class)->execute($tabulator->toActorData(), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));

    $decision = TieDecision::query()->sole();
    $audit = AuditLogReader::all('tie.decided');

    expect($audit)->toHaveCount(1);
    expect($audit[0]['actor_id'])->toBe($tabulator->toActorData()->id);
    expect($audit[0]['subject_type'])->toBe('standing');
    expect($audit[0]['subject_id'])->toBe($decision->id);
    expect($audit[0]['edition_id'])->toBe($world->editionId);
    expect($audit[0]['reason'])->toBe(STANDINGS_REASON);
    expect(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of([
        'tie_decision_id' => $decision->id,
        'department_ids' => [Scene::BC, Scene::CEAT],
        'decided_order' => [Scene::CEAT, Scene::BC],
    ]));
});

it('stores a new official snapshot for the decision and a first projected one in the same transaction', function (): void {
    $world = standingsTiedWorld();
    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);
    $before = StandingSnapshot::latestFor($world->editionId, StandingView::Official);

    app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::BC, Scene::CEAT]));

    $after = StandingSnapshot::latestFor($world->editionId, StandingView::Official);

    expect($after?->id)->not->toBe($before?->id);
    expect($after?->inputs_hash)->not->toBe($before?->inputs_hash);
    expect(StandingSnapshot::query()->where('view', 'projected')->count())->toBe(1);
    expect(AuditLogReader::all('standings.recomputed'))->toHaveCount(3);
});

it('announces both recomputed views as changed', function (): void {
    $world = standingsTiedWorld();
    Event::fake([StandingsRecomputed::class]);

    app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));

    Event::assertDispatched(StandingsRecomputed::class, static fn (StandingsRecomputed $event): bool => $event->view === StandingView::Projected && $event->changed);
    Event::assertDispatched(StandingsRecomputed::class, static fn (StandingsRecomputed $event): bool => $event->view === StandingView::Official && $event->changed);
});

it('orders a three-way tie and gives the departments the ranks they occupy', function (): void {
    $world = StandingsWorld::standard();
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 1, Scene::SHS => 4, Scene::CHS => 5]);

    $official = app(RecordTieDecisionAction::class)->execute(
        Users::actor(Role::Tabulator),
        standingsDecision($world, [Scene::BC, Scene::CEAT, Scene::CEAS], [Scene::CEAS, Scene::BC, Scene::CEAT]),
    )[0];

    expect(standingsOrder($official))->toBe(['CEAS' => '1', 'BC' => '2', 'CEAT' => '3', 'SHS' => '4', 'CHS' => '5']);
});

it('keeps the decision for the released view too, which the public page is built from', function (): void {
    $world = StandingsWorld::standard();
    $world->release(
        StandingsWorld::BASKETBALL,
        [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5],
        CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'),
    );

    app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));
    $released = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Released)[0];

    expect(array_slice(standingsOrder($released), 0, 2, true))->toBe(['CEAT' => '1', 'BC' => '2']);
});

it('trims the reason before it stores it and accepts the shortest and the longest allowed', function (string $reason): void {
    $world = standingsTiedWorld();

    app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC], "  {$reason}  "));

    expect(TieDecision::query()->sole()->reason)->toBe($reason);
})->with([
    'ten characters' => [str_repeat('a', TieDecisionData::MINIMUM_REASON_LENGTH)],
    'a thousand characters' => [str_repeat('b', TieDecisionData::MAXIMUM_REASON_LENGTH)],
    'text with line breaks' => ["Sheet one says A.\nSheet two says A."],
]);

it('refuses a reason that is too short or too long and stores nothing', function (string $reason, string $rule): void {
    $world = standingsTiedWorld();

    $attempt = static function () use ($world, $reason): void {
        app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC], $reason));
    };

    expect(Thrown::by($attempt, InvalidTieDecisionException::class)->problemExtensions()['rule'] ?? null)->toBe($rule);
    assertDatabaseCount('tie_decisions', 0);
    assertDatabaseCount('standing_snapshots', 0);
})->with([
    'empty' => ['', 'reason_too_short'],
    'nine characters' => [str_repeat('a', TieDecisionData::MINIMUM_REASON_LENGTH - 1), 'reason_too_short'],
    'spaces around a short text' => ['     short     ', 'reason_too_short'],
    'a thousand and one characters' => [str_repeat('b', TieDecisionData::MAXIMUM_REASON_LENGTH + 1), 'reason_too_long'],
]);

it('refuses departments and an order that do not describe one group', function (DecisionSpec $spec, string $rule): void {
    $world = standingsTiedWorld();
    $data = $spec->for($world);

    $attempt = static function () use ($data): void {
        app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), $data);
    };

    expect(Thrown::by($attempt, InvalidTieDecisionException::class)->problemExtensions()['rule'] ?? null)->toBe($rule);
    assertDatabaseCount('tie_decisions', 0);
})->with([
    'one department' => [new DecisionSpec([Scene::BC], [Scene::BC]), 'too_few_departments'],
    'no department' => [new DecisionSpec([], []), 'too_few_departments'],
    'a department named twice' => [new DecisionSpec([Scene::BC, Scene::BC], [Scene::BC, Scene::BC]), 'duplicate_department'],
    'an order with another department' => [new DecisionSpec([Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::CEAS]), 'order_not_a_permutation'],
    'an order that repeats a department' => [new DecisionSpec([Scene::BC, Scene::CEAT], [Scene::BC, Scene::BC]), 'order_not_a_permutation'],
    'an order that leaves one out' => [new DecisionSpec([Scene::BC, Scene::CEAT], [Scene::BC]), 'order_not_a_permutation'],
    'an order with an extra department' => [new DecisionSpec([Scene::BC, Scene::CEAT], [Scene::BC, Scene::CEAT, Scene::CEAS]), 'order_not_a_permutation'],
]);

it('refuses a group that is not tied in the latest official standings and rolls the recompute back', function (DecisionSpec $spec): void {
    $world = standingsTiedWorld();
    $data = $spec->for($world);

    $attempt = static function () use ($data): void {
        app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), $data);
    };

    expect(Thrown::by($attempt, InvalidTieDecisionException::class)->problemExtensions()['rule'] ?? null)->toBe('not_a_tied_group');
    assertDatabaseCount('tie_decisions', 0);
    assertDatabaseCount('standing_snapshots', 0);
    expect(AuditLogReader::all())->toBe([]);
})->with([
    'departments with different ranks' => [new DecisionSpec([Scene::BC, Scene::CHS], [Scene::CHS, Scene::BC])],
    'a tied department with an untied one' => [new DecisionSpec([Scene::BC, Scene::CEAT, Scene::CEAS], [Scene::CEAS, Scene::BC, Scene::CEAT])],
    'a department that does not exist' => [new DecisionSpec([Scene::BC, 999], [999, Scene::BC])],
    'the departments that are tied at zero in another group' => [new DecisionSpec([Scene::SHS, Scene::CHS], [Scene::CHS, Scene::SHS])],
]);

it('refuses a decision when nothing is tied', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $attempt = static function () use ($world): void {
        app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));
    };

    Thrown::by($attempt, InvalidTieDecisionException::class);
    assertDatabaseCount('tie_decisions', 0);
});

it('refuses a second decision for a group the first one already settled', function (): void {
    $world = standingsTiedWorld();
    $tabulator = Users::actor(Role::Tabulator);
    app(RecordTieDecisionAction::class)->execute($tabulator, standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));

    $attempt = static function () use ($tabulator, $world): void {
        app(RecordTieDecisionAction::class)->execute($tabulator, standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::BC, Scene::CEAT]));
    };

    Thrown::by($attempt, InvalidTieDecisionException::class);
    assertDatabaseCount('tie_decisions', 1);
});

it('keeps a stored decision for a group that is no longer tied and uses it again if the same tie returns', function (): void {
    $world = standingsTiedWorld();
    app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));
    $recompute = app(RecomputeStandingsAction::class);

    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], versionNumber: 2, corrected: true);
    $untied = $recompute->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(array_slice(standingsOrder($untied), 0, 2, true))->toBe(['BC' => '1', 'CEAT' => '2']);
    assertDatabaseCount('tie_decisions', 1);

    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], versionNumber: 3, corrected: true);
    $tiedAgain = $recompute->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    expect(array_slice(standingsOrder($tiedAgain), 0, 2, true))->toBe(['CEAT' => '1', 'BC' => '2']);
});

it('allows only COA to record a decision and audits every refusal', function (string $actorName): void {
    $world = standingsTiedWorld();
    $actor = Users::named($actorName);

    $attempt = static function () use ($actor, $world): void {
        app(RecordTieDecisionAction::class)->execute($actor, standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));
    };

    Thrown::by($attempt, ForbiddenException::class);

    assertDatabaseCount('tie_decisions', 0);
    assertDatabaseCount('standing_snapshots', 0);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1);
    expect($audit[0]['action'])->toBe('auth.denied');
    expect($audit[0]['subject_type'])->toBe('standing');
    expect($audit[0]['edition_id'])->toBe($world->editionId);
    expect($audit[0]['reason'])->toBe('standings.decide_tie');
})->with([
    'admin' => ['admin'],
    'organizer' => ['organizer'],
    'publication' => ['publication'],
    'volunteer' => ['volunteer'],
    'judge' => ['judge'],
    'system' => ['system'],
]);

it('refuses a COA actor that has no user id to record as the decider', function (): void {
    $world = standingsTiedWorld();
    $anonymous = new ActorData(ActorKind::User, null, Role::Tabulator, 'Nobody');

    $attempt = static function () use ($anonymous, $world): void {
        app(RecordTieDecisionAction::class)->execute($anonymous, standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));
    };

    Thrown::by($attempt, ForbiddenException::class);
    assertDatabaseCount('tie_decisions', 0);
});

it('reports an unknown edition after the authorisation and stores nothing', function (): void {
    standingsTiedWorld();

    $attempt = static function (): void {
        app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), new TieDecisionData(999_999, [1, 2], [2, 1], STANDINGS_REASON));
    };

    Thrown::by($attempt, EditionNotFoundException::class);
    assertDatabaseCount('tie_decisions', 0);
});

it('stores neither the decision nor any snapshot when the audit log is unavailable', function (): void {
    $world = standingsTiedWorld();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = static function () use ($world): void {
        app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($world, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));
    };

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('tie_decisions', 0);
    assertDatabaseCount('standing_snapshots', 0);
});

it('keeps decisions of one edition out of another', function (): void {
    $world = standingsTiedWorld();
    $other = StandingsWorld::build(rehearsal: true);
    $other->scoredEvent(StandingsWorld::BASKETBALL, 'Basketball');
    $other->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    app(RecordTieDecisionAction::class)->execute(Users::actor(Role::Tabulator), standingsDecision($other, [Scene::BC, Scene::CEAT], [Scene::CEAT, Scene::BC]));

    expect(TieDecision::query()->where('edition_id', $world->editionId)->count())->toBe(0);
    expect(TieDecision::query()->where('edition_id', $other->editionId)->count())->toBe(1);
});
