<?php

declare(strict_types=1);

use App\Features\Standings\Actions\AssignAwardWinnerAction;
use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Actions\RemoveAdditionAction;
use App\Features\Standings\Actions\RemoveAwardWinnerAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\AwardWinnerData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidAdditionException;
use App\Features\Standings\Exceptions\InvalidAwardException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FailingAuditRecorder;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\AwardFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseCount;

const WINNER_REMOVAL_REASON = 'Assigned to the wrong debater.';

beforeEach(function (): void {
    FrozenClock::at('2026-12-14 04:00:00');
});

function deliberatingWorld(): StandingsWorld
{
    $world = StandingsWorld::forDeliberation();
    resolve(StartDeliberationAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId);

    return $world;
}

function chessAward(StandingsWorld $world, int $tenths = 750, string $title = 'Best Debater'): Award
{
    return AwardFactory::new()->tenths($tenths)->titled($title)->createOne(['edition_id' => $world->editionId, 'event_id' => StandingsWorld::CHESS]);
}

/**
 * @param  string|list<string>  $name
 */
function assignWinner(StandingsWorld $world, Award $award, int $teamId = Scene::SHS, string|array $name = 'Juan Dela Cruz', ?ActorData $actor = null): AwardWinner
{
    return resolve(AssignAwardWinnerAction::class)->execute($actor ?? Users::actor(Role::Tabulator), new AwardWinnerData($world->editionId, $award->id, $teamId, is_string($name) ? [$name] : $name));
}

function removeWinner(StandingsWorld $world, AwardWinner $winner, ?ActorData $actor = null): AwardWinner
{
    return resolve(RemoveAwardWinnerAction::class)->execute($actor ?? Users::actor(Role::Tabulator), $world->editionId, $winner->id, WINNER_REMOVAL_REASON);
}

function officialRow(StandingsWorld $world, string $code): StandingRowData
{
    $standings = resolve(StandingsQuery::class)->latest($world->editionId, StandingView::Official);
    $rows = $standings instanceof StandingsData ? $standings->rows : [];

    return array_values(array_filter($rows, fn (StandingRowData $row): bool => $row->teamCode === $code))[0];
}

it('assigns a winner with points as one linked addition and grows only the team total by those points', function (): void {
    $world = deliberatingWorld();
    $award = chessAward($world);
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official, StandingView::Projected);
    $before = officialRow($world, 'SHS');
    $others = officialRow($world, 'BC');

    $winner = assignWinner($world, $award, Scene::SHS, '  Juan Dela Cruz  ');
    $after = officialRow($world, 'SHS');
    $addition = Addition::query()->findOrFail($winner->addition_id);

    expect($winner->winner_names)->toBe(['Juan Dela Cruz'])
        ->and($winner->awarded_on->toDateString())->toBe('2026-12-14')
        ->and($winner->active_key)->toBe($award->id)
        ->and($addition->title)->toBe('Best Debater')
        ->and($addition->points_tenths)->toBe(750)
        ->and($addition->event_id)->toBe(StandingsWorld::CHESS)
        ->and($after->totalPointsTenths)->toBe($before->totalPointsTenths + 750)
        ->and($after->additionsTenths)->toBe($before->additionsTenths + 750)
        ->and($after->lines)->toEqual($before->lines)
        ->and($after->gold)->toBe($before->gold)
        ->and(officialRow($world, 'BC')->totalPointsTenths)->toBe($others->totalPointsTenths)
        ->and(AuditLogReader::all('addition.recorded'))->toHaveCount(1)
        ->and(CanonicalJson::of(AuditLogReader::all('award.winner_assigned')[0]['after']))->toBe(CanonicalJson::of([
            'award_id' => $award->id,
            'event_id' => StandingsWorld::CHESS,
            'team_id' => Scene::SHS,
            'winner_names' => ['Juan Dela Cruz'],
            'points_tenths' => 750,
            'awarded_on' => '2026-12-14',
        ]));
});

it('records the winner of a 0 point award with no addition and no tally change', function (): void {
    $world = deliberatingWorld();
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);
    $before = officialRow($world, 'BC')->totalPointsTenths;

    $winner = assignWinner($world, chessAward($world, 0, 'Best Speaker'), Scene::BC);

    expect($winner->addition_id)->toBeNull()
        ->and(Addition::query()->count())->toBe(0)
        ->and(officialRow($world, 'BC')->totalPointsTenths)->toBe($before);
});

it('dates the points on the last edition day when the deliberation runs after it', function (): void {
    $world = deliberatingWorld();
    FrozenClock::at('2026-12-21 04:00:00');

    expect(assignWinner($world, chessAward($world))->awarded_on->toDateString())->toBe('2026-12-19');
});

it('removes a winner with a reason, removes its addition in the same step and drops the total back', function (): void {
    $world = deliberatingWorld();
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);
    $before = officialRow($world, 'SHS')->totalPointsTenths;
    $award = chessAward($world);
    $winner = assignWinner($world, $award);

    $removed = removeWinner($world, $winner);

    expect($removed->isActive())->toBeFalse()
        ->and($removed->active_key)->toBeNull()
        ->and($removed->removal_reason)->toBe(WINNER_REMOVAL_REASON)
        ->and(Addition::query()->findOrFail($winner->addition_id)->isActive())->toBeFalse()
        ->and(officialRow($world, 'SHS')->totalPointsTenths)->toBe($before)
        ->and(AuditLogReader::all('award.winner_removed')[0]['reason'])->toBe(WINNER_REMOVAL_REASON)
        ->and(AuditLogReader::all('addition.removed'))->toHaveCount(1)
        ->and(assignWinner($world, $award, Scene::CEAT, 'Maria Santos')->team_id)->toBe(Scene::CEAT);
});

it('refuses a second winner, a replay and a too short removal reason', function (): void {
    $world = deliberatingWorld();
    $award = chessAward($world);
    $winner = assignWinner($world, $award);

    expect(fn (): AwardWinner => assignWinner($world, $award, Scene::BC))->toThrow(InvalidAwardException::class, 'Best Debater already has a winner. Remove it first.')
        ->and(fn (): AwardWinner => resolve(RemoveAwardWinnerAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $winner->id, 'too short'))->toThrow(InvalidDeductionException::class);

    removeWinner($world, $winner);

    expect(fn (): AwardWinner => removeWinner($world, $winner))->toThrow(InvalidAwardException::class, 'not an active winner')
        ->and(AwardWinner::query()->count())->toBe(1)
        ->and(Addition::query()->whereNull('removed_at')->count())->toBe(0);
});

it('refuses a team without a place in the event official result and a team of no edition', function (int $teamId, string $message): void {
    $world = deliberatingWorld();

    expect(fn (): AwardWinner => assignWinner($world, chessAward($world), $teamId))->toThrow(InvalidAdditionException::class, $message);

    assertDatabaseCount('award_winners', 0);
})->with([
    'forfeited in chess' => [Scene::CHS, 'no place in the official result'],
    'unknown team' => [999, 'no entry in a scored event'],
]);

it('gives one answer for an unknown, foreign or archived award', function (): void {
    $world = deliberatingWorld();
    $foreignEvent = EventFactory::new()->forEdition(EditionFactory::new()->createOne()->id)->createOne();
    $foreign = AwardFactory::new()->forEvent($foreignEvent)->createOne();
    $archived = chessAward($world);
    $archived->update(['archived_at' => now(), 'active_key' => null]);

    foreach ([999, $foreign->id, $archived->id] as $awardId) {
        expect(fn (): AwardWinner => resolve(AssignAwardWinnerAction::class)->execute(Users::actor(Role::Tabulator), new AwardWinnerData($world->editionId, $awardId, Scene::SHS, ['Juan Dela Cruz'])))
            ->toThrow(InvalidAwardException::class, 'That award is not an open award of this edition.');
    }
});

it('refuses an invalid winner name', function (string $name, string $message): void {
    $world = deliberatingWorld();

    expect(fn (): AwardWinner => assignWinner($world, chessAward($world), name: $name))->toThrow(InvalidAwardException::class, $message);
})->with([
    'too short' => [' Jo ', '3 to 100 characters'],
    'too long' => [str_repeat('a', 101), '3 to 100 characters'],
    'two lines' => ["Juan\nDela Cruz", 'one line'],
]);

it('names the team itself, one person or several people as the winner', function (): void {
    $world = deliberatingWorld();

    expect(assignWinner($world, chessAward($world), name: [])->winner_names)->toBe([])
        ->and(assignWinner($world, chessAward($world, 0, 'Best Speaker'), name: [' Juan Dela Cruz ', 'Maria Santos'])->winner_names)->toBe(['Juan Dela Cruz', 'Maria Santos'])
        ->and(fn (): AwardWinner => assignWinner($world, chessAward($world, 0, 'Best Anchor'), name: ['Juan Dela Cruz', 'Jo']))->toThrow(InvalidAwardException::class, '3 to 100 characters')
        ->and(fn (): AwardWinner => assignWinner($world, chessAward($world, 0, 'Best Float'), name: array_map(static fn (int $index): string => 'Member '.$index, range(1, 11))))->toThrow(InvalidAwardException::class, 'at most 10 people');
});

it('assigns and removes winners only while the deliberation is in progress', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = StandingsWorld::forDeliberation();
    $award = chessAward($world);

    expect(fn (): AwardWinner => assignWinner($world, $award))->toThrow(DeliberationStateException::class, 'only while the final deliberation is in progress');

    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    $winner = assignWinner($world, $award);
    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every award winner aloud and agreed.');

    expect(fn (): AwardWinner => removeWinner($world, $winner))->toThrow(DeliberationStateException::class, 'only while the final deliberation is in progress')
        ->and(fn (): AwardWinner => assignWinner($world, chessAward($world, 0, 'Best Speaker')))->toThrow(DeliberationStateException::class)
        ->and($winner->fresh()?->isActive())->toBeTrue()
        ->and(AuditLogReader::all('deliberation.finalized')[0]['after']['award_winners'] ?? null)->toBe(1);
});

it('lets only the tabulator assign or remove a winner and writes auth denied for everyone else', function (Role $role): void {
    $world = deliberatingWorld();
    $award = chessAward($world);
    $winner = assignWinner($world, $award);

    expect(fn (): AwardWinner => assignWinner($world, $award, actor: Users::actor($role)))->toThrow(ForbiddenException::class, 'not allowed to assign or remove an award winner')
        ->and(fn (): AwardWinner => removeWinner($world, $winner, Users::actor($role)))->toThrow(ForbiddenException::class);

    expect(AuditLogReader::all('auth.denied'))->toHaveCount(2)
        ->and(AuditLogReader::all('auth.denied')[0]['reason'])->toBe('standings.assign_award_winner')
        ->and($winner->fresh()?->isActive())->toBeTrue();
})->with([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer]);

it('refuses the system actor', function (): void {
    $world = deliberatingWorld();

    expect(fn (): AwardWinner => assignWinner($world, chessAward($world), actor: ActorData::system()))->toThrow(ForbiddenException::class);
});

it('keeps an award linked addition off the additions page removal', function (): void {
    $world = deliberatingWorld();
    $winner = assignWinner($world, chessAward($world));

    expect(fn (): Addition => resolve(RemoveAdditionAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $winner->addition_id ?? 0, WINNER_REMOVAL_REASON))
        ->toThrow(InvalidAwardException::class, 'belongs to an award winner');
});

it('rolls back the winner, its addition and the recompute when an audit row fails', function (): void {
    $world = deliberatingWorld();
    $award = chessAward($world);
    $winner = assignWinner($world, $award);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): AwardWinner => removeWinner($world, $winner))->toThrow(RuntimeException::class, 'audit log is unavailable')
        ->and(fn (): AwardWinner => assignWinner($world, chessAward($world, 500, 'Best Speaker'), Scene::BC))->toThrow(RuntimeException::class, 'audit log is unavailable');

    expect(AwardWinner::query()->count())->toBe(1)
        ->and($winner->fresh()?->isActive())->toBeTrue()
        ->and(Addition::query()->count())->toBe(1);
});

function rankedAward(StandingsWorld $world): Award
{
    $award = chessAward($world, 2500, 'Best Advocacy');
    $award->places()->createMany([['place' => 2, 'points_tenths' => 2250], ['place' => 3, 'points_tenths' => 2000]]);

    return $award;
}

function assignPlace(StandingsWorld $world, Award $award, int $teamId, int $place): AwardWinner
{
    return resolve(AssignAwardWinnerAction::class)->execute(Users::actor(Role::Tabulator), new AwardWinnerData($world->editionId, $award->id, $teamId, [], $place));
}

it('confirms each place of a ranked award as its own addition with the place points and title', function (): void {
    $world = deliberatingWorld();
    $award = rankedAward($world);

    $first = assignPlace($world, $award, Scene::BC, 1);
    $second = assignPlace($world, $award, Scene::SHS, 2);
    $additions = Addition::query()->whereIn('id', [$first->addition_id, $second->addition_id])->orderBy('points_tenths', 'desc')->get();

    expect([$first->place, $second->place])->toBe([1, 2])
        ->and($additions->map(fn (Addition $addition): array => [$addition->team_id, $addition->title, $addition->points_tenths, $addition->place])->all())->toBe([
            [Scene::BC, 'Best Advocacy - 1st place', 2500, 1],
            [Scene::SHS, 'Best Advocacy - 2nd place', 2250, 2],
        ])
        ->and(AuditLogReader::all('award.winner_assigned')[1]['after'])->toMatchArray(['place' => 2, 'points_tenths' => 2250]);
});

it('refuses a taken place, a second place for the same team and a place the award does not offer', function (): void {
    $world = deliberatingWorld();
    $award = rankedAward($world);
    assignPlace($world, $award, Scene::BC, 1);

    expect(fn (): AwardWinner => assignPlace($world, $award, Scene::SHS, 1))->toThrow(InvalidAwardException::class)
        ->and(fn (): AwardWinner => assignPlace($world, $award, Scene::BC, 2))->toThrow(InvalidAwardException::class, 'already holds a place')
        ->and(fn (): AwardWinner => assignPlace($world, $award, Scene::SHS, 4))->toThrow(InvalidAwardException::class, 'has no place 4');

    expect(AwardWinner::query()->count())->toBe(1);
});

it('gives an award of the whole edition to any team of the edition without an event', function (): void {
    $world = deliberatingWorld();
    $award = AwardFactory::new()->tenths(1500)->titled('Best Float')->createOne(['edition_id' => $world->editionId, 'event_id' => null]);

    $winner = assignPlace($world, $award, Scene::CHS, 1);

    expect(Addition::query()->findOrFail($winner->addition_id)->event_id)->toBeNull()
        ->and(Addition::query()->findOrFail($winner->addition_id)->title)->toBe('Best Float');
});
