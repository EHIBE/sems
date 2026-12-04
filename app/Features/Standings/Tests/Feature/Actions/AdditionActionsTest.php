<?php

declare(strict_types=1);

use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Actions\RecordAdditionAction;
use App\Features\Standings\Actions\RecordAdditionRankingAction;
use App\Features\Standings\Actions\RemoveAdditionAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\AdditionRankingData;
use App\Features\Standings\DTOs\AdditionRankingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidAdditionException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FailingAuditRecorder;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\AdditionFactory;
use Database\Factories\EditionFactory;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseCount;

const ADDITION_DAY = '2026-12-13';

const REMOVAL_REASON = 'Recorded against the wrong team.';

beforeEach(function (): void {
    FrozenClock::at('2026-12-14 04:00:00');
});

function addition(StandingsWorld $world, int $teamId, int $tenths = 750, string $title = 'Best Debater', string $day = ADDITION_DAY, ?int $eventId = null, ?int $place = null, ?string $note = null): AdditionData
{
    return new AdditionData($world->editionId, $teamId, $tenths, $title, $day, $eventId, $place, $note);
}

/**
 * @param  array<int, array{0: int|null, 1: int}>  $placesAndTenths  Place, or null for none, and points in tenths keyed by team id
 */
function ranking(StandingsWorld $world, array $placesAndTenths, string $title = 'War on Waste', string $day = ADDITION_DAY): AdditionRankingData
{
    $rows = [];

    foreach ($placesAndTenths as $teamId => [$place, $tenths]) {
        $rows[] = new AdditionRankingRowData($teamId, $place, $tenths);
    }

    return new AdditionRankingData($world->editionId, $title, $day, $rows);
}

/**
 * @return array<string, int>
 */
function totalsIn(StandingsWorld $world, StandingView $view): array
{
    $standings = resolve(StandingsQuery::class)->latest($world->editionId, $view);
    $totals = [];

    foreach ($standings instanceof StandingsData ? $standings->rows : [] as $row) {
        $totals[$row->teamCode] = $row->totalPointsTenths;
    }

    return $totals;
}

/**
 * @return array<string, int>
 */
function recomputedTotals(StandingsWorld $world): array
{
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official, StandingView::Projected, StandingView::Released);

    return totalsIn($world, StandingView::Official);
}

function recordAddition(AdditionData $data): Addition
{
    return resolve(RecordAdditionAction::class)->execute(Users::actor(Role::Tabulator), $data);
}

it('records an addition before the deliberation starts, audits it and leaves every total unchanged until the deliberation', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = StandingsWorld::forDeliberation();
    $before = recomputedTotals($world);
    $releasedBefore = totalsIn($world, StandingView::Released);

    $recorded = resolve(RecordAdditionAction::class)->execute($tabulator, addition($world, Scene::SHS, 750, '  Best Debater  ', eventId: StandingsWorld::CHESS, place: 1, note: ' Championship round '));
    $audit = AuditLogReader::all('addition.recorded');

    expect($recorded->title)->toBe('Best Debater')
        ->and($recorded->note)->toBe('Championship round')
        ->and($recorded->recorded_by)->toBe($tabulator->id)
        ->and($recorded->active_key)->toBe(Addition::activeKey($world->editionId, Scene::SHS, ADDITION_DAY, 'best debater'))
        ->and($audit)->toHaveCount(1)
        ->and($audit[0]['subject_type'])->toBe('addition')
        ->and($audit[0]['reason'])->toBe('Best Debater')
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['team_id' => Scene::SHS, 'event_id' => StandingsWorld::CHESS, 'awarded_on' => ADDITION_DAY, 'place' => 1, 'points_tenths' => 750]))
        ->and(totalsIn($world, StandingView::Official))->toBe($before)
        ->and(totalsIn($world, StandingView::Projected)['SHS'])->toBe($before['SHS'])
        ->and(totalsIn($world, StandingView::Released))->toBe($releasedBefore);
});

it('counts an addition in the projected totals during the deliberation and in the official totals only once finalized', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = StandingsWorld::forDeliberation();
    $before = recomputedTotals($world);
    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    recordAddition(addition($world, Scene::SHS, 750, eventId: StandingsWorld::CHESS));

    expect(totalsIn($world, StandingView::Projected)['SHS'])->toBe($before['SHS'] + 750)
        ->and(totalsIn($world, StandingView::Official)['SHS'])->toBe($before['SHS']);

    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every addition aloud and agreed.');

    expect(totalsIn($world, StandingView::Official)['SHS'])->toBe($before['SHS'] + 750)
        ->and(totalsIn($world, StandingView::Official)['BC'])->toBe($before['BC']);
});

it('records additions while in deliberation and refuses every write once finalized', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = StandingsWorld::forDeliberation();
    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    $recorded = recordAddition(addition($world, Scene::BC));
    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every addition aloud and agreed.');

    expect(fn (): Addition => recordAddition(addition($world, Scene::CEAT)))->toThrow(DeliberationStateException::class, 'Its additions can no longer change.')
        ->and(fn (): array => resolve(RecordAdditionRankingAction::class)->execute($tabulator, ranking($world, [Scene::CEAT => [1, 3000]])))->toThrow(DeliberationStateException::class)
        ->and(fn (): Addition => resolve(RemoveAdditionAction::class)->execute($tabulator, $world->editionId, $recorded->id, REMOVAL_REASON))->toThrow(DeliberationStateException::class);

    expect(Addition::query()->count())->toBe(1)
        ->and($recorded->fresh()?->isActive())->toBeTrue()
        ->and(AuditLogReader::all('deliberation.finalized')[0]['after']['additions'] ?? null)->toBe(1);
});

it('refuses an addition outside an active edition', function (string $status): void {
    $world = StandingsWorld::forDeliberation();
    Edition::query()->whereKey($world->editionId)->update(['status' => $status]);

    expect(fn (): Addition => recordAddition(addition($world, Scene::BC)))->toThrow(DeliberationStateException::class, 'only in an active edition');

    assertDatabaseCount('additions', 0);
})->with([EditionStatus::Draft->value, EditionStatus::Closed->value]);

it('refuses an invalid addition', function (Closure $attempt, string $message): void {
    $world = StandingsWorld::forDeliberation();

    expect(fn (): mixed => $attempt($world))->toThrow(InvalidAdditionException::class, $message);

    assertDatabaseCount('additions', 0);
})->with([
    'title too short' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, title: ' ab ')), 'at least 3 characters'],
    'title too long' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, title: str_repeat('a', 101))), 'at most 100 characters'],
    'zero points' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, 0)), 'more than 0 points'],
    'negative points' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, -10)), 'more than 0 points'],
    'points above the cap' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, 100001)), 'at most 10000.0 points'],
    'place zero' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, place: 0)), 'place must be 1 or more'],
    'note too long' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, note: str_repeat('n', 501))), 'at most 500 characters'],
    'day before the edition' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, day: '2026-12-11')), 'from 2026-12-12 to 2026-12-19'],
    'day that does not exist' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, day: '2026-12-32')), 'from 2026-12-12 to 2026-12-19'],
    'day not a date' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, day: '13 Dec')), 'from 2026-12-12 to 2026-12-19'],
    'day after today' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, day: '2026-12-15')), 'after today (2026-12-14)'],
    'team outside the edition' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, 999)), 'no entry in a scored event'],
    'event of another edition' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::BC, eventId: 999)), 'not an event of this edition'],
    'team without a place in the event' => [fn (StandingsWorld $world): Addition => recordAddition(addition($world, Scene::CHS, eventId: StandingsWorld::CHESS)), 'no place in the official result'],
]);

it('accepts the cap and the first and last day of the edition', function (): void {
    FrozenClock::at('2026-12-19 15:00:00');
    $world = StandingsWorld::forDeliberation();

    recordAddition(addition($world, Scene::BC, 100000, day: '2026-12-12'));
    recordAddition(addition($world, Scene::BC, 10, day: '2026-12-19'));

    expect(Addition::query()->orderBy('id')->get()->map(static fn (Addition $row): string => $row->awarded_on->toDateString())->all())->toBe(['2026-12-12', '2026-12-19'])
        ->and(fn (): Addition => recordAddition(addition($world, Scene::BC, day: '2026-12-20')))->toThrow(InvalidAdditionException::class, 'from 2026-12-12 to 2026-12-19');
});

it('refuses the same title on the same day for the same team after trimming and case folding, and allows it again once removed', function (): void {
    $world = StandingsWorld::forDeliberation();
    $first = recordAddition(addition($world, Scene::BC, title: 'War on Waste'));

    expect(fn (): Addition => recordAddition(addition($world, Scene::BC, title: ' war on waste ')))->toThrow(InvalidAdditionException::class, 'already has an active addition');

    recordAddition(addition($world, Scene::BC, title: 'War on Waste', day: '2026-12-14'));
    recordAddition(addition($world, Scene::CEAT, title: 'War on Waste'));
    resolve(RemoveAdditionAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $first->id, REMOVAL_REASON);
    recordAddition(addition($world, Scene::BC, title: 'WAR ON WASTE'));

    expect(Addition::query()->count())->toBe(4)
        ->and(Addition::query()->whereNotNull('active_key')->count())->toBe(3);
});

it('backs the duplicate rule with the unique active key in storage', function (): void {
    $world = StandingsWorld::forDeliberation();
    AdditionFactory::new()->forTeam($world->editionId, Scene::BC)->createOne(['title' => 'War on Waste']);

    expect(fn (): Addition => AdditionFactory::new()->forTeam($world->editionId, Scene::BC)->createOne(['title' => 'war on waste']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('stacks several awards of one team', function (): void {
    $world = StandingsWorld::forDeliberation();
    $before = recomputedTotals($world)['SHS'];

    recordAddition(addition($world, Scene::SHS, 750, 'Best Debater', eventId: StandingsWorld::CHESS));
    recordAddition(addition($world, Scene::SHS, 750, 'Best Speaker', eventId: StandingsWorld::CHESS));

    resolve(StartDeliberationAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId);
    resolve(FinalizeDeliberationAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, 'COA read every addition aloud and agreed.');

    expect(totalsIn($world, StandingView::Official)['SHS'])->toBe($before + 1500);
});

it('records a tied daily ranking as one addition per team in one transaction with an audit row each', function (): void {
    $world = StandingsWorld::forDeliberation();

    $additions = resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, [
        Scene::BC => [1, 3000],
        Scene::CEAT => [1, 3000],
        Scene::CEAS => [3, 2000],
        Scene::SHS => [4, 2000],
    ]));
    $audit = AuditLogReader::all('addition.recorded');

    expect($additions)->toHaveCount(4)
        ->and(array_map(static fn (Addition $row): array => [$row->team_id, $row->place, $row->points_tenths, $row->event_id], $additions))
        ->toBe([[Scene::BC, 1, 3000, null], [Scene::CEAT, 1, 3000, null], [Scene::CEAS, 3, 2000, null], [Scene::SHS, 4, 2000, null]])
        ->and($audit)->toHaveCount(4)
        ->and(array_column($audit, 'reason'))->toBe(array_fill(0, 4, 'War on Waste'));
});

it('records the same points for every team without places', function (): void {
    $world = StandingsWorld::forDeliberation();
    $teams = array_fill_keys(array_keys(Scene::teams()), [null, 2000]);

    $additions = resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, $teams, 'WOW 16 to 20 hearts'));

    expect(array_map(static fn (Addition $row): array => [$row->place, $row->points_tenths], $additions))->toBe(array_fill(0, count($teams), [null, 2000]))
        ->and(array_column(array_column(AuditLogReader::all('addition.recorded'), 'after'), 'place'))->toBe(array_fill(0, count($teams), null));

    expect(fn (): array => resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, $teams, 'WOW 16 to 20 hearts')))
        ->toThrow(InvalidAdditionException::class);

    expect(Addition::query()->count())->toBe(count($teams));
});

it('refuses a whole ranking when any row is invalid or duplicates an active addition', function (Closure $attempt, string $exception, string $message): void {
    $world = StandingsWorld::forDeliberation();
    recordAddition(addition($world, Scene::SHS, title: 'War on Waste'));

    expect(fn (): mixed => $attempt($world))->toThrow($exception, $message);

    assertDatabaseCount('additions', 1);
})->with([
    'empty' => [fn (StandingsWorld $world): array => resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, [])), InvalidAdditionException::class, 'at least one team'],
    'a zero row' => [fn (StandingsWorld $world): array => resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, [Scene::BC => [1, 3000], Scene::CEAT => [2, 0]])), InvalidAdditionException::class, 'more than 0 points'],
    'a team outside the edition' => [fn (StandingsWorld $world): array => resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, [Scene::BC => [1, 3000], 999 => [2, 2000]])), InvalidAdditionException::class, 'no entry in a scored event'],
    'a replayed day' => [fn (StandingsWorld $world): array => resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, [Scene::BC => [1, 3000], Scene::SHS => [2, 2000]])), InvalidAdditionException::class, 'already has an active addition'],
    'a short title' => [fn (StandingsWorld $world): array => resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, [Scene::BC => [1, 3000]], 'WO')), InvalidAdditionException::class, 'at least 3 characters'],
    'a future day' => [fn (StandingsWorld $world): array => resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), ranking($world, [Scene::BC => [1, 3000]], day: '2026-12-15')), InvalidAdditionException::class, 'after today'],
]);

it('refuses a team listed twice in one ranking', function (): void {
    $world = StandingsWorld::forDeliberation();
    $data = new AdditionRankingData($world->editionId, 'War on Waste', ADDITION_DAY, [new AdditionRankingRowData(Scene::BC, 1, 3000), new AdditionRankingRowData(Scene::BC, 2, 2000)]);

    expect(fn (): array => resolve(RecordAdditionRankingAction::class)->execute(Users::actor(Role::Tabulator), $data))->toThrow(InvalidAdditionException::class, 'only once in a ranking');

    assertDatabaseCount('additions', 0);
});

it('removes an addition softly with who, when and why and takes it off the totals', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = StandingsWorld::forDeliberation();
    $before = recomputedTotals($world)['BC'];
    $recorded = recordAddition(addition($world, Scene::BC, place: 2));

    $removed = resolve(RemoveAdditionAction::class)->execute($tabulator, $world->editionId, $recorded->id, '  '.REMOVAL_REASON.'  ');
    $audit = AuditLogReader::all('addition.removed');

    expect($removed->isActive())->toBeFalse()
        ->and($removed->removed_by)->toBe($tabulator->id)
        ->and($removed->removal_reason)->toBe(REMOVAL_REASON)
        ->and($removed->active_key)->toBeNull()
        ->and($audit[0]['reason'])->toBe(REMOVAL_REASON)
        ->and(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of(['team_id' => Scene::BC, 'event_id' => null, 'awarded_on' => ADDITION_DAY, 'place' => 2, 'points_tenths' => 750, 'active' => true]))
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['active' => false]))
        ->and(totalsIn($world, StandingView::Official)['BC'])->toBe($before);
});

it('gives one answer for an unknown, foreign or already removed addition', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = StandingsWorld::forDeliberation();
    $removed = recordAddition(addition($world, Scene::BC));
    resolve(RemoveAdditionAction::class)->execute($tabulator, $world->editionId, $removed->id, REMOVAL_REASON);
    $foreign = AdditionFactory::new()->forTeam(EditionFactory::new()->real()->closed()->createOne()->id, Scene::BC)->createOne();

    foreach ([999999, $foreign->id, $removed->id] as $additionId) {
        expect(fn (): Addition => resolve(RemoveAdditionAction::class)->execute($tabulator, $world->editionId, $additionId, REMOVAL_REASON))
            ->toThrow(InvalidAdditionException::class, 'not an active addition of this edition');
    }

    expect($foreign->fresh()?->isActive())->toBeTrue();
});

it('refuses a removal reason outside 10 to 500 characters', function (string $reason): void {
    $world = StandingsWorld::forDeliberation();
    $recorded = recordAddition(addition($world, Scene::BC));

    expect(fn (): Addition => resolve(RemoveAdditionAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $recorded->id, $reason))
        ->toThrow(InvalidDeductionException::class);

    expect($recorded->fresh()?->isActive())->toBeTrue();
})->with(['short' => ['Too short'], 'long' => [str_repeat('r', 501)]]);

it('refuses every addition action to a role other than tabulator and audits the refusal', function (string $role, Closure $act): void {
    $world = StandingsWorld::forDeliberation();
    $recorded = recordAddition(addition($world, Scene::BC));

    expect(fn (): mixed => $act(Users::named($role), $world, $recorded))->toThrow(ForbiddenException::class);

    $denied = AuditLogReader::all('auth.denied');

    expect($denied)->toHaveCount(1)
        ->and($denied[0]['reason'])->toBe('standings.award')
        ->and($denied[0]['subject_type'])->toBe('addition')
        ->and(Addition::query()->count())->toBe(1)
        ->and($recorded->fresh()?->isActive())->toBeTrue();
})->with(['system', 'judge', 'super_admin', 'admin', 'organizer', 'publication', 'volunteer'])->with([
    'record' => [fn (ActorData $actor, StandingsWorld $world): Addition => resolve(RecordAdditionAction::class)->execute($actor, addition($world, Scene::CEAT))],
    'ranking' => [fn (ActorData $actor, StandingsWorld $world): array => resolve(RecordAdditionRankingAction::class)->execute($actor, ranking($world, [Scene::CEAT => [1, 3000]]))],
    'remove' => [fn (ActorData $actor, StandingsWorld $world, Addition $recorded): Addition => resolve(RemoveAdditionAction::class)->execute($actor, $world->editionId, $recorded->id, REMOVAL_REASON)],
]);

it('rolls back a record, a whole ranking and a removal when the audit row fails', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = StandingsWorld::forDeliberation();
    $recorded = recordAddition(addition($world, Scene::BC));
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): Addition => recordAddition(addition($world, Scene::CEAT)))->toThrow(RuntimeException::class, 'audit log is unavailable')
        ->and(fn (): array => resolve(RecordAdditionRankingAction::class)->execute($tabulator, ranking($world, [Scene::CEAT => [1, 3000], Scene::CEAS => [2, 2000]])))->toThrow(RuntimeException::class, 'audit log is unavailable')
        ->and(fn (): Addition => resolve(RemoveAdditionAction::class)->execute($tabulator, $world->editionId, $recorded->id, REMOVAL_REASON))->toThrow(RuntimeException::class, 'audit log is unavailable');

    assertDatabaseCount('additions', 1);
    expect($recorded->fresh()?->isActive())->toBeTrue();
});
