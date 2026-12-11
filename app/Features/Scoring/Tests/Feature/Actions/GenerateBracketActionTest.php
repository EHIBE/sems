<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Scoring\Actions\DeleteRoundAction;
use App\Features\Scoring\Actions\GenerateBracketAction;
use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\Actions\SwapBracketTeamsAction;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\DTOs\SwapBracketTeamsData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\ForbiddenException;
use App\Features\Scoring\Exceptions\InvalidBracketException;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Features\Scoring\Tests\Support\AuditLogReader;
use App\Features\Scoring\Tests\Support\FailingAuditRecorder;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Carbon\CarbonImmutable;
use Database\Factories\EventEntryFactory;
use Tests\Support\Thrown;

/**
 * @param  list<int>  $entryIds
 */
function bracketEvent(CompetitionFormat $format, array $entryIds = [11, 12, 13, 14, 15], int $editionId = 1, bool $isJudged = false, MatchSettingsData $match = new MatchSettingsData): void
{
    ScoringWorld::event(ScoringWorld::catalog($editionId), 7, $entryIds, editionId: $editionId, format: $format, isJudged: $isJudged, match: $match);

    foreach ($entryIds as $entryId) {
        EventEntryFactory::new()->forEvent(7)->createOne(['id' => $entryId]);
    }
}

function bracketOrganizer(): ActorData
{
    return User::factory()->organizer()->create()->toActorData();
}

/**
 * @param  list<int>  $seeding
 * @return list<RoundData>
 */
function generateBracket(ActorData $actor, array $seeding = [11, 12, 13, 14, 15], bool $withThirdPlace = false): array
{
    return app(GenerateBracketAction::class)->execute($actor, new GenerateBracketData(7, $seeding, $withThirdPlace));
}

/**
 * @return list<string>
 */
function storedBracket(): array
{
    return array_values(Round::query()->where('event_id', 7)->with('sides')->orderBy('sequence')->get()
        ->map(static fn (Round $round): string => $round->sequence.' '.$round->name.' ['.($round->bracket->value ?? 'hand-made').'] '.implode(' v ', $round->sideChoices()))
        ->all());
}

it('requires the round management ability', function (): void {
    $attribute = new ReflectionClass(GenerateBracketAction::class)->getAttributes(RequiresAbility::class)[0]->newInstance();
    $swap = new ReflectionClass(SwapBracketTeamsAction::class)->getAttributes(RequiresAbility::class)[0]->newInstance();

    expect($attribute->ability)->toBe('scoring.manage_rounds')
        ->and($swap->ability)->toBe('scoring.manage_rounds');
});

it('builds every round and side of a 5-team double elimination and audits it once', function (): void {
    bracketEvent(CompetitionFormat::DoubleElimination);
    $actor = bracketOrganizer();

    $rounds = generateBracket($actor);

    expect($rounds)->toHaveCount(9)
        ->and($rounds[8]->isConditional)->toBeTrue()
        ->and($rounds[8]->bracket)->toBe(BracketSide::GrandFinal)
        ->and($rounds[0]->format)->toBe(RoundFormat::Match);

    $ids = array_map(static fn (RoundData $round): int => $round->id, $rounds);

    expect(storedBracket())->toBe([
        '1 Winners Quarterfinal [winners] entry:14 v entry:15',
        '2 Winners Semifinal 2 [winners] entry:12 v entry:13',
        '3 Winners Semifinal 1 [winners] entry:11 v winner:'.$ids[0],
        '4 Losers Round 2 [losers] loser:'.$ids[0].' v loser:'.$ids[1],
        '5 Winners Final [winners] winner:'.$ids[2].' v winner:'.$ids[1],
        '6 Losers Semifinal [losers] winner:'.$ids[3].' v loser:'.$ids[2],
        '7 Losers Final [losers] winner:'.$ids[5].' v loser:'.$ids[4],
        '8 Grand Final [grand_final] winner:'.$ids[4].' v winner:'.$ids[6],
        '9 Grand Final Reset [grand_final] winner:'.$ids[7].' v loser:'.$ids[7],
    ]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('bracket.generated')
        ->and($audit[0]['subject_type'])->toBe('event')
        ->and($audit[0]['subject_id'])->toBe(7)
        ->and($audit[0]['edition_id'])->toBe(1)
        ->and($audit[0]['before'])->toBeNull()
        ->and($audit[0]['after']['competition_format'] ?? null)->toBe('double_elimination')
        ->and($audit[0]['after']['seeding'] ?? null)->toBe([11, 12, 13, 14, 15])
        ->and($audit[0]['after']['grand_final_reset'] ?? null)->toBeTrue();
});

it('builds a 5-team double elimination without the reset when the event turns it off', function (): void {
    bracketEvent(CompetitionFormat::DoubleElimination, match: new MatchSettingsData(hasGrandFinalReset: false));

    $rounds = generateBracket(bracketOrganizer());

    expect($rounds)->toHaveCount(8)
        ->and(array_filter($rounds, static fn (RoundData $round): bool => $round->isConditional))->toBe([])
        ->and($rounds[7]->name)->toBe('Grand Final')
        ->and(AuditLogReader::all()[0]['after']['grand_final_reset'] ?? null)->toBeFalse();
});

it('builds a 5-team round robin and final with ten league matches and a final that stores no side', function (): void {
    bracketEvent(CompetitionFormat::RoundRobinFinal);

    $rounds = generateBracket(bracketOrganizer());

    expect($rounds)->toHaveCount(11)
        ->and(array_count_values(array_map(static fn (RoundData $round): string => $round->bracket->value ?? '', $rounds)))->toBe(['group' => 10, 'final' => 1])
        ->and($rounds[10]->name)->toBe('Final')
        ->and($rounds[10]->sides)->toBe([])
        ->and(RoundSide::query()->where('round_id', $rounds[10]->id)->count())->toBe(0)
        ->and(RoundSide::query()->count())->toBe(20);
});

it('schedules the league final that stores no side without inventing one', function (): void {
    bracketEvent(CompetitionFormat::RoundRobinFinal);
    $actor = bracketOrganizer();
    $final = generateBracket($actor)[10];

    $saved = app(SaveRoundAction::class)->execute($actor, new SaveRoundData(
        id: $final->id,
        eventId: 7,
        name: $final->name,
        sequence: $final->sequence,
        kind: $final->kind,
        entryOrder: [],
        format: RoundFormat::Match,
        startsAt: CarbonImmutable::parse('2026-12-17 02:00:00'),
        endsAt: CarbonImmutable::parse('2026-12-17 04:00:00'),
        dayNumber: '4',
        sides: [],
    ));

    expect($saved->startsAt?->toDateTimeString())->toBe('2026-12-17 02:00:00')
        ->and($saved->sides)->toBe([])
        ->and(RoundSide::query()->where('round_id', $final->id)->count())->toBe(0);
});

it('numbers generated rounds after the hand-made rounds and leaves those alone', function (): void {
    bracketEvent(CompetitionFormat::SingleElimination, [11, 12, 13, 14]);
    Round::factory()->forEvent(7)->inSequence(4)->createOne(['name' => 'Opening show']);

    [$first, $second] = generateBracket(bracketOrganizer(), [11, 12, 13, 14], withThirdPlace: true);

    expect(storedBracket())->toBe([
        '4 Opening show [hand-made] ',
        '5 Semifinal 1 [winners] entry:11 v entry:14',
        '6 Semifinal 2 [winners] entry:12 v entry:13',
        "7 Battle for Third [third_place] loser:{$first->id} v loser:{$second->id}",
        "8 Final [winners] winner:{$first->id} v winner:{$second->id}",
    ]);
});

it('refuses a bracket whose rounds would run past the last sequence', function (): void {
    bracketEvent(CompetitionFormat::RoundRobin, [11, 12, 13, 14]);
    Round::factory()->forEvent(7)->inSequence(InvalidRoundException::SEQUENCE_MAX - 2)->createOne(['name' => 'Closing show']);

    expect(Thrown::by(fn (): array => generateBracket(bracketOrganizer(), [11, 12, 13, 14]), InvalidBracketException::class)->problemDetail())
        ->toBe('Event 7 has no room for this many rounds. Renumber its hand-made rounds to lower sequences first.')
        ->and(Round::query()->count())->toBe(1);
});

it('rebuilds the bracket in one step and audits the rounds it replaced', function (): void {
    bracketEvent(CompetitionFormat::RoundRobin, [11, 12, 13, 14]);
    $actor = bracketOrganizer();
    $first = generateBracket($actor, [11, 12, 13, 14]);

    $second = generateBracket($actor, [14, 13, 12, 11]);

    expect($second)->toHaveCount(6)
        ->and(Round::query()->whereKey(array_map(static fn (RoundData $round): int => $round->id, $first))->exists())->toBeFalse()
        ->and(Round::query()->count())->toBe(6)
        ->and(RoundSide::query()->count())->toBe(12)
        ->and($second[0]->sides)->toEqual([new RoundSideData(1, 14), new RoundSideData(2, 11)]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(2)
        ->and($audit[1]['before']['rounds'] ?? [])->toHaveCount(6);
});

it('removes the generated rounds when the event is back to Final ranking only', function (): void {
    bracketEvent(CompetitionFormat::FinalRankingOnly, [11, 12]);
    $left = Round::factory()->forEvent(7)->inSequence(1)->inBracket(BracketSide::Winners, 1, 1)->createOne(['name' => 'Final']);
    RoundSide::factory()->createOne(['round_id' => $left->id, 'side' => 1, 'event_entry_id' => 11]);
    RoundSide::factory()->createOne(['round_id' => $left->id, 'side' => 2, 'event_entry_id' => 12]);
    $kept = Round::factory()->forEvent(7)->inSequence(2)->createOne(['name' => 'Opening show']);

    $rounds = generateBracket(bracketOrganizer(), [11, 12]);

    expect($rounds)->toBe([])
        ->and(Round::query()->pluck('id')->all())->toBe([$kept->id])
        ->and(RoundSide::query()->count())->toBe(0)
        ->and(AuditLogReader::all()[0]['after']['rounds'] ?? null)->toBe([])
        ->and(AuditLogReader::all()[0]['before']['rounds'] ?? [])->toHaveCount(1);
});

it('refuses a Final ranking only event that has no bracket', function (): void {
    bracketEvent(CompetitionFormat::FinalRankingOnly, [11, 12]);

    $exception = Thrown::by(fn (): array => generateBracket(bracketOrganizer(), [11, 12]), InvalidBracketException::class);

    expect($exception->problemDetail())->toBe('Event 7 uses Final ranking only, so it has no bracket to build. Choose a competition format on the event first.')
        ->and(AuditLogReader::all())->toBe([]);
});

it('refuses a judged event', function (): void {
    bracketEvent(CompetitionFormat::SingleElimination, [11, 12], isJudged: true);

    $exception = Thrown::by(fn (): array => generateBracket(bracketOrganizer(), [11, 12]), InvalidBracketException::class);

    expect($exception->problemDetail())->toBe('Event 7 is judged, so its teams are ranked and no bracket is built.')
        ->and(Round::query()->count())->toBe(0);
});

it('refuses to rebuild once the event has any result and keeps the bracket', function (): void {
    bracketEvent(CompetitionFormat::SingleElimination, [11, 12, 13, 14]);
    $actor = bracketOrganizer();
    generateBracket($actor, [11, 12, 13, 14]);
    $before = storedBracket();
    app()->instance(EventResultGuard::class, new class implements EventResultGuard
    {
        public function hasResults(int $eventId): bool
        {
            return true;
        }
    });

    $exception = Thrown::by(fn (): array => generateBracket($actor, [14, 13, 12, 11]), InvalidBracketException::class);

    expect($exception->problemDetail())->toBe('Event 7 already has results. Its bracket can no longer be rebuilt.')
        ->and(storedBracket())->toBe($before)
        ->and(AuditLogReader::all())->toHaveCount(1);
});

it('refuses a seeding that is not every team of the event once', function (string $case): void {
    $seeding = match ($case) {
        'a team of another event' => [11, 12, 99],
        'a team left out' => [11, 12],
        'a team twice' => [11, 12, 12],
        default => [11],
    };
    bracketEvent(CompetitionFormat::DoubleElimination, [11, 12, 13]);
    EventEntryFactory::new()->createOne(['id' => 99]);

    expect(Thrown::by(fn (): array => generateBracket(bracketOrganizer(), $seeding), InvalidBracketException::class))->toBeInstanceOf(InvalidBracketException::class)
        ->and(Round::query()->count())->toBe(0)
        ->and(AuditLogReader::all())->toBe([]);
})->with([
    'a team of another event',
    'a team left out',
    'a team twice',
    'one team',
]);

it('refuses an event outside the current edition', function (): void {
    bracketEvent(CompetitionFormat::SingleElimination, [11, 12], editionId: 2);
    ScoringWorld::catalog(1);

    expect(Thrown::by(fn (): array => generateBracket(bracketOrganizer(), [11, 12]), InvalidRoundException::class))->toBeInstanceOf(InvalidRoundException::class)
        ->and(Round::query()->count())->toBe(0);
});

it('refuses every role but the organizer and the admin and audits the refusal', function (string $role): void {
    bracketEvent(CompetitionFormat::SingleElimination, [11, 12]);
    $users = User::factory();
    $factory = match ($role) {
        'tabulator' => $users->tabulator(),
        'publication' => $users->publication(),
        default => $users->volunteer(),
    };
    $actor = $factory->create()->toActorData();

    expect(Thrown::by(fn (): array => generateBracket($actor, [11, 12]), ForbiddenException::class))->toBeInstanceOf(ForbiddenException::class);
    expect(Round::query()->count())->toBe(0)
        ->and(AuditLogReader::all()[0]['action'] ?? null)->toBe('auth.denied')
        ->and(AuditLogReader::all()[0]['reason'] ?? null)->toBe('scoring.manage_rounds');
})->with(['tabulator', 'publication', 'volunteer']);

it('writes no round when the audit row fails', function (): void {
    bracketEvent(CompetitionFormat::DoubleElimination);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): array => generateBracket(bracketOrganizer()))->toThrow(RuntimeException::class);
    expect(Round::query()->count())->toBe(0)
        ->and(RoundSide::query()->count())->toBe(0);
});

it('swaps two teams across every opening slot and audits it', function (): void {
    bracketEvent(CompetitionFormat::SingleElimination, [11, 12, 13, 14, 15]);
    $actor = bracketOrganizer();
    generateBracket($actor);

    app(SwapBracketTeamsAction::class)->execute($actor, new SwapBracketTeamsData(7, 11, 15));

    expect(storedBracket()[0])->toBe('1 Quarterfinal [winners] entry:14 v entry:11')
        ->and(storedBracket()[2])->toStartWith('3 Semifinal 1 [winners] entry:15 v winner:')
        ->and(AuditLogReader::all()[1]['action'] ?? null)->toBe('bracket.teams_swapped');
});

it('refuses a swap once the event has results, for a team outside the bracket and for other roles', function (): void {
    bracketEvent(CompetitionFormat::SingleElimination, [11, 12, 13, 14]);
    $actor = bracketOrganizer();
    generateBracket($actor, [11, 12, 13, 14]);
    $before = storedBracket();
    $swap = app(SwapBracketTeamsAction::class);

    expect(Thrown::by(function () use ($swap, $actor): void {
        $swap->execute($actor, new SwapBracketTeamsData(7, 11, 99));
    }, InvalidBracketException::class)->problemDetail())->toBe('Pick two teams that play in the first round of this bracket.')
        ->and(Thrown::by(function () use ($swap, $actor): void {
            $swap->execute($actor, new SwapBracketTeamsData(7, 11, 11));
        }, InvalidBracketException::class))->toBeInstanceOf(InvalidBracketException::class)
        ->and(Thrown::by(function () use ($swap): void {
            $swap->execute(User::factory()->tabulator()->create()->toActorData(), new SwapBracketTeamsData(7, 11, 12));
        }, ForbiddenException::class))->toBeInstanceOf(ForbiddenException::class);

    app()->instance(EventResultGuard::class, new class implements EventResultGuard
    {
        public function hasResults(int $eventId): bool
        {
            return true;
        }
    });

    expect(Thrown::by(function () use ($actor): void {
        app(SwapBracketTeamsAction::class)->execute($actor, new SwapBracketTeamsData(7, 11, 12));
    }, InvalidBracketException::class)->problemDetail())->toBe('Event 7 already has results, so its opening matchups can no longer change.')
        ->and(storedBracket())->toBe($before);
});

/**
 * @param  list<RoundSideData>  $sides
 */
function renamedMatch(RoundData $match, array $sides): SaveRoundData
{
    return new SaveRoundData(
        id: $match->id,
        eventId: 7,
        name: 'Championship',
        sequence: $match->sequence,
        kind: RoundKind::Informational,
        entryOrder: [],
        format: RoundFormat::Match,
        sides: $sides,
    );
}

it('lets the organizer rename a generated match but not change its sides, format or existence', function (): void {
    bracketEvent(CompetitionFormat::SingleElimination, [11, 12, 13, 14]);
    $actor = bracketOrganizer();
    $final = generateBracket($actor, [11, 12, 13, 14])[2];

    $renamed = app(SaveRoundAction::class)->execute($actor, renamedMatch($final, $final->sides));

    expect($renamed->name)->toBe('Championship')
        ->and(Thrown::by(fn (): RoundData => app(SaveRoundAction::class)->execute($actor, renamedMatch($final, [new RoundSideData(1, 11), new RoundSideData(2, 12)])), InvalidBracketException::class)->problemDetail())
        ->toBe('This match belongs to a generated bracket. Its format, sides and place in the bracket change only when the bracket is rebuilt.')
        ->and(Thrown::by(function () use ($actor, $final): void {
            app(DeleteRoundAction::class)->execute($actor, $final->id);
        }, InvalidBracketException::class))->toBeInstanceOf(InvalidBracketException::class)
        ->and(Round::query()->whereKey($final->id)->exists())->toBeTrue();
});
