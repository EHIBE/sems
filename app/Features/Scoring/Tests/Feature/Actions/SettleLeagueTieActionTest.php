<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Scoring\Actions\GenerateBracketAction;
use App\Features\Scoring\Actions\SettleLeagueTieAction;
use App\Features\Scoring\Contracts\BracketView;
use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\SettleLeagueTieData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\MatchState;
use App\Features\Scoring\Exceptions\ForbiddenException;
use App\Features\Scoring\Exceptions\InvalidBracketException;
use App\Features\Scoring\Models\RoundSide;
use App\Features\Scoring\Tests\Support\AuditLogReader;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Shared\Authorization\RequiresAbility;
use Database\Factories\EventEntryFactory;
use Database\Factories\ResultEntryFactory;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\DB;

/**
 * @param  Closure(int, int): int  $winner
 * @param  list<int>  $entryIds
 * @return list<RoundData> The league rounds
 */
function tiedLeague(Closure $winner, array $entryIds = [11, 12, 13]): array
{
    ScoringWorld::event(ScoringWorld::catalog(), 7, $entryIds, format: CompetitionFormat::RoundRobinFinal);

    foreach ($entryIds as $entryId) {
        EventEntryFactory::new()->forEvent(7)->createOne(['id' => $entryId]);
    }

    $rounds = resolve(GenerateBracketAction::class)->execute(User::factory()->organizer()->create()->toActorData(), new GenerateBracketData(7, $entryIds));
    $league = array_values(array_filter($rounds, static fn (RoundData $round): bool => $round->bracket === BracketSide::Group));

    foreach ($league as $round) {
        $first = $round->sides[0]->eventEntryId ?? 0;
        $second = $round->sides[1]->eventEntryId ?? 0;
        $won = $winner($first, $second);
        $version = ResultVersionFactory::new()->createOne(['event_id' => 7, 'round_id' => $round->id, 'state' => 'approved']);
        ResultEntryFactory::new()->create(['result_version_id' => $version->id, 'event_entry_id' => $won, 'rank' => 1, 'status' => 'competing']);
        ResultEntryFactory::new()->create(['result_version_id' => $version->id, 'event_entry_id' => $won === $first ? $second : $first, 'rank' => 2, 'status' => 'competing']);
        DB::table('rounds')->where('id', $round->id)->update(['official_version_id' => $version->id]);
    }

    return $league;
}

/**
 * @return list<array{action: string, actor_type: string, actor_id: int|null, edition_id: int|null, subject_type: string|null, subject_id: int|null, before: array<string, mixed>|null, after: array<string, mixed>|null, reason: string|null}>
 */
function tieAudit(): array
{
    return array_values(array_filter(AuditLogReader::all(), static fn (array $row): bool => $row['action'] !== 'bracket.generated'));
}

function cycleWinner(int $first, int $second): int
{
    return match ([min($first, $second), max($first, $second)]) {
        [11, 12] => 11,
        [12, 13] => 12,
        default => 13,
    };
}

function leagueFinal(): BracketMatchViewData
{
    return array_find(resolve(BracketView::class)->forEvent(7)->matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Final) ?? throw new RuntimeException('No final.');
}

function settle(User $user, int $first, int $second, string $reason = 'Coin toss by both captains'): void
{
    resolve(SettleLeagueTieAction::class)->execute($user->toActorData(), new SettleLeagueTieData(7, $first, $second, $reason));
}

it('requires the league tie ability', function (): void {
    $attribute = new ReflectionClass(SettleLeagueTieAction::class)->getAttributes(RequiresAbility::class)[0]->newInstance();

    expect($attribute->ability)->toBe('scoring.settle_league_tie');
});

it('lets COA pick the finalists of a tied league and audits the decision', function (): void {
    tiedLeague(cycleWinner(...));

    expect(leagueFinal()->first->placeholder)->toBe('Waiting for the league tie');

    settle(User::factory()->tabulator()->create(), 13, 11);

    $final = leagueFinal();
    $audit = tieAudit();

    expect([$final->first->entryId, $final->second->entryId])->toBe([13, 11])
        ->and($final->state)->toBe(MatchState::Ready)
        ->and($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('bracket.league_tie_settled')
        ->and($audit[0]['reason'])->toBe('Coin toss by both captains')
        ->and($audit[0]['after']['finalists'] ?? null)->toBe([13, 11])
        ->and($audit[0]['after']['tied'] ?? null)->toBe([11, 12, 13]);
});

it('refuses a choice outside the tie, the same team twice and a missing reason', function (int $first, int $second, string $reason, string $message): void {
    tiedLeague(cycleWinner(...));

    expect(fn () => settle(User::factory()->tabulator()->create(), $first, $second, $reason))->toThrow(InvalidBracketException::class, $message);
    expect(RoundSide::query()->count())->toBe(6)
        ->and(tieAudit())->toBe([]);
})->with([
    'a team outside the event' => [11, 99, 'Coin toss', 'Pick two different teams'],
    'one team twice' => [11, 11, 'Coin toss', 'Pick two different teams'],
    'no reason' => [11, 12, '  ', 'Give a reason'],
]);

it('requires the team that is certain to play the final', function (): void {
    tiedLeague(static fn (int $first, int $second): int => match ([min($first, $second), max($first, $second)]) {
        [11, 12], [11, 13], [11, 14] => 11,
        [12, 13] => 12,
        [13, 14] => 13,
        default => 14,
    }, [11, 12, 13, 14]);

    expect(fn () => settle(User::factory()->tabulator()->create(), 12, 13))->toThrow(InvalidBracketException::class, 'Pick two different teams');

    settle(User::factory()->tabulator()->create(), 11, 14);

    expect([leagueFinal()->first->entryId, leagueFinal()->second->entryId])->toBe([11, 14]);
});

it('refuses when the final is not waiting for a tie or is already settled', function (): void {
    tiedLeague(static fn (int $first, int $second): int => min($first, $second));

    expect(fn () => settle(User::factory()->tabulator()->create(), 11, 12))->toThrow(InvalidBracketException::class, 'is not waiting for a league tie');
});

it('refuses a second decision once the tie is settled', function (): void {
    tiedLeague(cycleWinner(...));
    settle(User::factory()->tabulator()->create(), 11, 12);

    expect(fn () => settle(User::factory()->tabulator()->create(), 12, 13))->toThrow(InvalidBracketException::class, 'is not waiting for a league tie');
});

it('refuses every role but COA and audits the attempt', function (string $role): void {
    tiedLeague(cycleWinner(...));
    $user = match ($role) {
        'organizer' => User::factory()->organizer()->create(),
        'admin' => User::factory()->admin()->create(),
        default => User::factory()->publication()->create(),
    };

    expect(fn () => settle($user, 11, 12))->toThrow(ForbiddenException::class, 'Only COA can settle a league tie.');
    expect(RoundSide::query()->count())->toBe(6)
        ->and(tieAudit()[0]['reason'] ?? null)->toBe('scoring.settle_league_tie');
})->with(['organizer', 'admin', 'publication']);
