<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\Problems;
use App\Features\Submissions\Tests\Support\ResultInputs;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

function matchBetween(int $eventId, int $sequence, int $home, int $away): int
{
    $round = RoundFactory::new()->forEvent($eventId)->inSequence($sequence)->match()->createOne(['name' => 'Round '.$sequence]);
    RoundSideFactory::new()->forRound($round->id, 1)->entry($home)->create();
    RoundSideFactory::new()->forRound($round->id, 2)->entry($away)->create();

    return $round->id;
}

it('lets a volunteer submit only the rounds assigned to them and refuses another round with an audit row', function (): void {
    $event = SubmissionsWorld::event(entries: 4);
    [$a, $b, $c, $d] = $event->entryIds;
    $round1 = matchBetween($event->eventId, 1, $a, $b);
    $round3 = matchBetween($event->eventId, 3, $c, $d);
    $ana = SubmissionsWorld::volunteer();
    SubmissionsWorld::assign($event->eventId, (int) $ana->id, roundId: $round1);
    $action = app(SubmitResultAction::class);

    $accepted = $action->execute($ana, ResultInputs::newResult($event->eventId, [
        new ResultEntryData($a, EntryStatus::Competing, 1, 68000),
        new ResultEntryData($b, EntryStatus::Competing, 2, 61000),
    ], roundId: $round1));

    Thrown::by(fn (): mixed => $action->execute($ana, ResultInputs::newResult($event->eventId, [
        new ResultEntryData($c, EntryStatus::Competing, 1, null),
        new ResultEntryData($d, EntryStatus::Competing, 2, null),
    ], roundId: $round3)), NotFoundException::class);

    $denied = AuditRows::all('auth.denied');

    expect($accepted->roundId)->toBe($round1)
        ->and($denied)->toHaveCount(1)
        ->and($denied[0]['reason'])->toBe('submissions.not_assigned')
        ->and(ResultVersion::query()->count())->toBe(1);
});

it('keeps a whole-event assignment for the final ranking but not for a round', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    [$a, $b] = $event->entryIds;
    $round1 = matchBetween($event->eventId, 1, $a, $b);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $action = app(SubmitResultAction::class);

    $final = $action->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    Thrown::by(fn (): mixed => $action->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked([$a, $b]), roundId: $round1)), NotFoundException::class);

    expect($final->isFinalRanking())->toBeTrue();
});

it('refuses a typed final ranking for an event whose bracket builds it and audits the refusal', function (string $format): void {
    $event = SubmissionsWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['competition_format' => $format]);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $thrown = Thrown::by(fn (): mixed => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))), ForbiddenException::class);

    expect($thrown->problemDetail())->toBe('The final ranking of a bracket or round robin event is built from its approved matches.')
        ->and(ResultVersion::query()->count())->toBe(0)
        ->and(AuditRows::all()[0]['reason'] ?? null)->toBe('submissions.bracket_ranking_is_automatic');
})->with(['round_robin', 'single_elimination', 'double_elimination']);

/**
 * @param  array<mixed>  $rows
 * @return list<array{0: string, 1: EntryStatus, 2: int|null, 3: int|null}>
 */
function matchRows(array $rows): array
{
    $typed = [];

    foreach ($rows as $row) {
        if (is_array($row) && is_string($row[0] ?? null) && ($row[1] ?? null) instanceof EntryStatus) {
            $typed[] = [$row[0], $row[1], is_int($row[2] ?? null) ? $row[2] : null, is_int($row[3] ?? null) ? $row[3] : null];
        }
    }

    return $typed;
}

/**
 * @param  list<array{0: string, 1: EntryStatus, 2: int|null, 3: int|null}>  $entries
 * @return list<ResultEntryData>
 */
function matchEntries(array $entries, int $a, int $b): array
{
    return array_map(static fn (array $row): ResultEntryData => new ResultEntryData($row[0] === 'a' ? $a : $b, $row[1], $row[2], $row[3]), $entries);
}

/**
 * @param  list<array{0: string, 1: EntryStatus, 2: int|null, 3: int|null}>  $entries
 * @return list<array{EntryStatus, int|null, int|null}>
 */
function matchExpected(array $entries): array
{
    return array_map(static fn (array $row): array => [$row[1], $row[2], $row[3]], $entries);
}

it('stores a win, a draw and a walkover as a two-entry ranking', function (array $entries): void {
    $event = SubmissionsWorld::event(entries: 3);
    [$a, $b] = $event->entryIds;
    $round = matchBetween($event->eventId, 1, $a, $b);
    $volunteer = SubmissionsWorld::volunteer();
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $round);
    $built = matchEntries(matchRows($entries), $a, $b);

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, $built, roundId: $round));

    expect(array_map(static fn (ResultEntryData $entry): array => [$entry->status, $entry->rank, $entry->rawScoreThousandths], $result->entries))
        ->toBe(matchExpected(matchRows($entries)));
})->with([
    'a win with scores' => [[['a', EntryStatus::Competing, 1, 3000], ['b', EntryStatus::Competing, 2, 1000]]],
    'a chess draw' => [[['a', EntryStatus::Competing, 1, 500], ['b', EntryStatus::Competing, 1, 500]]],
    'a walkover' => [[['a', EntryStatus::Competing, 1, null], ['b', EntryStatus::Forfeit, null, null]]],
]);

it('refuses a match result that names another entry or has no winner', function (Closure $entries, string $message): void {
    $event = SubmissionsWorld::event(entries: 3);
    [$a, $b, $c] = $event->entryIds;
    $round = matchBetween($event->eventId, 1, $a, $b);
    $volunteer = SubmissionsWorld::volunteer();
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $round);

    $given = $entries($a, $b, $c);
    $built = is_array($given) ? array_values(array_filter($given, static fn (mixed $entry): bool => $entry instanceof ResultEntryData)) : [];

    $thrown = Thrown::by(fn (): mixed => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, $built, roundId: $round)), InvalidResultException::class);

    expect(Problems::errors($thrown)['entries'] ?? [])->toBe([$message])
        ->and(ResultVersion::query()->count())->toBe(0);
})->with([
    'a third entry' => [fn (int $a, int $b, int $c): array => [new ResultEntryData($a, EntryStatus::Competing, 1, null), new ResultEntryData($c, EntryStatus::Competing, 2, null)], 'A match result names exactly the two sides of the match.'],
    'two winners at rank 2' => [fn (int $a, int $b, int $c): array => [new ResultEntryData($a, EntryStatus::Competing, 2, null), new ResultEntryData($b, EntryStatus::Competing, 2, null)], 'A match result is a win, a draw or a walkover: rank 1 and 2, both rank 1, or rank 1 against a side that did not play.'],
    'both sides absent' => [fn (int $a, int $b, int $c): array => [new ResultEntryData($a, EntryStatus::Forfeit, null, null), new ResultEntryData($b, EntryStatus::NoShow, null, null)], 'A match result is a win, a draw or a walkover: rank 1 and 2, both rank 1, or rank 1 against a side that did not play.'],
]);

it('refuses a draw in an elimination match and accepts it in a round robin match', function (BracketSide $bracket, bool $isRefused): void {
    $event = SubmissionsWorld::event(entries: 2);
    [$a, $b] = $event->entryIds;
    $round = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->inBracket($bracket, 1, 1)->createOne(['name' => 'Final']);
    RoundSideFactory::new()->forRound($round->id, 1)->entry($a)->create();
    RoundSideFactory::new()->forRound($round->id, 2)->entry($b)->create();
    $volunteer = SubmissionsWorld::volunteer();
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $round->id);
    $draw = [new ResultEntryData($a, EntryStatus::Competing, 1, 2000), new ResultEntryData($b, EntryStatus::Competing, 1, 2000)];

    $attempt = fn (): mixed => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, $draw, roundId: $round->id));

    if ($isRefused) {
        expect(Problems::errors(Thrown::by($attempt, InvalidResultException::class))['entries'] ?? [])->toBe(['An elimination match needs a winner. Enter who won, or a walkover.'])
            ->and(ResultVersion::query()->count())->toBe(0);

        return;
    }

    $attempt();

    expect(ResultVersion::query()->count())->toBe(1);
})->with([
    'winners bracket' => [BracketSide::Winners, true],
    'losers bracket' => [BracketSide::Losers, true],
    'grand final' => [BracketSide::GrandFinal, true],
    'battle for third' => [BracketSide::ThirdPlace, true],
    'final of round robin and final' => [BracketSide::Final, true],
    'round robin' => [BracketSide::Group, false],
]);

it('refuses a result for a grand final reset that is not needed', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    [$a, $b] = $event->entryIds;
    $grandFinal = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->inBracket(BracketSide::GrandFinal, 1, 1)->createOne(['name' => 'Grand Final']);
    RoundSideFactory::new()->forRound($grandFinal->id, 1)->entry($a)->create();
    RoundSideFactory::new()->forRound($grandFinal->id, 2)->entry($b)->create();
    $reset = RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->inBracket(BracketSide::GrandFinal, 2, 1, isConditional: true)->createOne(['name' => 'Grand Final Reset']);
    RoundSideFactory::new()->forRound($reset->id, 1)->source($grandFinal->id, SideOutcome::Winner)->create();
    RoundSideFactory::new()->forRound($reset->id, 2)->source($grandFinal->id, SideOutcome::Loser)->create();
    $versionId = DB::table('result_versions')->insertGetId(['event_id' => $event->eventId, 'round_id' => $grandFinal->id, 'version_number' => 1, 'state' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('result_entries')->insert([
        ['result_version_id' => $versionId, 'event_entry_id' => $a, 'status' => 'competing', 'rank' => 1, 'created_at' => now()],
        ['result_version_id' => $versionId, 'event_entry_id' => $b, 'status' => 'competing', 'rank' => 2, 'created_at' => now()],
    ]);
    DB::table('rounds')->where('id', $grandFinal->id)->update(['official_version_id' => $versionId]);
    $volunteer = SubmissionsWorld::volunteer();
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $reset->id);

    $thrown = Thrown::by(fn (): mixed => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, [
        new ResultEntryData($a, EntryStatus::Competing, 1, null),
        new ResultEntryData($b, EntryStatus::Competing, 2, null),
    ], roundId: $reset->id)), InvalidResultException::class);

    expect(Problems::errors($thrown)['round_id'] ?? [])->toBe(['This match is not needed: the winners bracket champion already won the grand final.'])
        ->and(ResultVersion::query()->where('round_id', $reset->id)->count())->toBe(0);
});

it('refuses a result for a match whose side still waits for an earlier round', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    [$a, $b, $c] = $event->entryIds;
    $round1 = matchBetween($event->eventId, 1, $a, $b);
    $final = RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->match()->createOne(['name' => 'Round 2']);
    RoundSideFactory::new()->forRound($final->id, 1)->source($round1, SideOutcome::Winner)->create();
    RoundSideFactory::new()->forRound($final->id, 2)->entry($c)->create();
    $volunteer = SubmissionsWorld::volunteer();
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $final->id);

    $thrown = Thrown::by(fn (): mixed => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, [
        new ResultEntryData($a, EntryStatus::Competing, 1, null),
        new ResultEntryData($c, EntryStatus::Competing, 2, null),
    ], roundId: $final->id)), InvalidResultException::class);

    expect(Problems::errors($thrown)['round_id'] ?? [])->toBe(['This match waits for winner of Round 1 before it takes a result.']);
});
