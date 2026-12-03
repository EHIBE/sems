<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Actions\CreateRevisionAction;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\RevisionData;
use App\Features\Submissions\Enums\RevisionKind;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\Problems;
use App\Features\Submissions\Tests\Support\ResultInputs;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

/**
 * @return array{eventId: int, roundId: int, home: int, away: int, volunteer: ActorData}
 */
function periodMatch(?BracketSide $bracket = BracketSide::Group): array
{
    $event = SubmissionsWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['period_count' => 3, 'final_period_count' => 5, 'period_label' => 'Set', 'period_winner_rule' => 'most_periods_won']);
    [$home, $away] = $event->entryIds;
    $round = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->match()->inBracket($bracket ?? BracketSide::Group, 1, 1)->createOne(['name' => 'Match']);
    RoundSideFactory::new()->forRound($round->id, 1)->entry($home)->create();
    RoundSideFactory::new()->forRound($round->id, 2)->entry($away)->create();
    $volunteer = SubmissionsWorld::volunteer();
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $round->id);

    return [
        'eventId' => $event->eventId,
        'roundId' => $round->id,
        'home' => $home,
        'away' => $away,
        'volunteer' => $volunteer,
    ];
}

/**
 * @param  array{eventId: int, roundId: int, home: int, away: int, volunteer: ActorData}  $match
 * @param  list<ResultEntryData>  $entries
 */
function submitPeriods(array $match, array $entries, ?string $remarks = null): ResultVersionData
{
    return app(SubmitResultAction::class)->execute($match['volunteer'], ResultInputs::newResult($match['eventId'], $entries, roundId: $match['roundId'], remarks: $remarks));
}

it('stores the set scores with the sets won as the match score', function (): void {
    $match = periodMatch();

    $version = submitPeriods($match, [
        new ResultEntryData($match['away'], EntryStatus::Competing, 2, 1000, [20, 25, 13]),
        new ResultEntryData($match['home'], EntryStatus::Competing, 1, 2000, [25, 22, 15]),
    ]);

    $stored = ResultEntry::query()->where('result_version_id', $version->id)->orderBy('event_entry_id')->get();

    expect($stored->pluck('period_scores', 'event_entry_id')->all())->toBe([$match['home'] => [25, 22, 15], $match['away'] => [20, 25, 13]])
        ->and(array_map(static fn (ResultEntryData $entry): ?array => $entry->periodScores, array_values($version->entries)))->toEqualCanonicalizing([[25, 22, 15], [20, 25, 13]]);
});

it('refuses missing sets, a wrong match score and a changed winner without a remark', function (Closure $entries, string $field, string $message): void {
    $match = periodMatch();

    $given = $entries($match['home'], $match['away']);
    $built = is_array($given) ? array_values(array_filter($given, static fn (mixed $entry): bool => $entry instanceof ResultEntryData)) : [];

    $thrown = Thrown::by(fn (): mixed => submitPeriods($match, $built), InvalidResultException::class);

    expect(Problems::errors($thrown)[$field] ?? [])->toBe([$message])
        ->and(ResultVersion::query()->count())->toBe(0);
})->with([
    'no sets' => [fn (int $home, int $away): array => [new ResultEntryData($home, EntryStatus::Competing, 1, 2000), new ResultEntryData($away, EntryStatus::Competing, 2, 0)], 'entries', 'Enter the score of every set played.'],
    'a set short' => [fn (int $home, int $away): array => [new ResultEntryData($home, EntryStatus::Competing, 1, 1000, [25]), new ResultEntryData($away, EntryStatus::Competing, 2, 0, [20])], 'entries', 'Enter every set played.'],
    'points as the match score' => [fn (int $home, int $away): array => [new ResultEntryData($home, EntryStatus::Competing, 1, 50000, [25, 25]), new ResultEntryData($away, EntryStatus::Competing, 2, 40000, [20, 20])], 'entries', 'The match score is the number of sets each side won.'],
    'the loser ranked first' => [fn (int $home, int $away): array => [new ResultEntryData($home, EntryStatus::Competing, 2, 2000, [25, 25]), new ResultEntryData($away, EntryStatus::Competing, 1, 0, [20, 20])], 'remarks', 'The result differs from the set scores. Give the reason in the remarks.'],
    'sets on a walkover' => [fn (int $home, int $away): array => [new ResultEntryData($home, EntryStatus::Competing, 1, null, [25]), new ResultEntryData($away, EntryStatus::Forfeit, null, null, [0])], 'entries', 'A walkover has no period scores.'],
]);

it('accepts a changed winner with a remark and a walkover without sets', function (): void {
    $override = periodMatch();
    $walkover = periodMatch();

    submitPeriods($override, [
        new ResultEntryData($override['home'], EntryStatus::Competing, 2, 2000, [25, 25]),
        new ResultEntryData($override['away'], EntryStatus::Competing, 1, 0, [20, 20]),
    ], 'Home fielded an ineligible player');
    submitPeriods($walkover, [
        new ResultEntryData($walkover['home'], EntryStatus::Competing, 1, null),
        new ResultEntryData($walkover['away'], EntryStatus::Forfeit, null, null),
    ]);

    expect(ResultVersion::query()->count())->toBe(2);
});

it('asks for the final set count in the deciding match', function (): void {
    $match = periodMatch(BracketSide::GrandFinal);

    $thrown = Thrown::by(fn (): mixed => submitPeriods($match, [
        new ResultEntryData($match['home'], EntryStatus::Competing, 1, 2000, [25, 25]),
        new ResultEntryData($match['away'], EntryStatus::Competing, 2, 0, [20, 20]),
    ]), InvalidResultException::class);

    expect(Problems::errors($thrown)['entries'] ?? [])->toBe(['Enter every set played.']);

    submitPeriods($match, [
        new ResultEntryData($match['home'], EntryStatus::Competing, 1, 3000, [25, 25, 25]),
        new ResultEntryData($match['away'], EntryStatus::Competing, 2, 0, [20, 20, 20]),
    ]);

    expect(ResultVersion::query()->count())->toBe(1);
});

it('refuses set scores on an event that records none', function (): void {
    $match = periodMatch();
    DB::table('events')->where('id', $match['eventId'])->update(['period_count' => 0, 'final_period_count' => 0, 'period_label' => null]);

    $thrown = Thrown::by(fn (): mixed => submitPeriods($match, [
        new ResultEntryData($match['home'], EntryStatus::Competing, 1, 2000, [25, 25]),
        new ResultEntryData($match['away'], EntryStatus::Competing, 2, 0, [20, 20]),
    ]), InvalidResultException::class);

    expect(Problems::errors($thrown)['entries'] ?? [])->toBe(['This event does not record period scores.']);
});

it('keeps the set scores when COA corrects only the ranks of a match', function (): void {
    $match = periodMatch();
    $source = submitPeriods($match, [
        new ResultEntryData($match['home'], EntryStatus::Competing, 1, 2000, [25, 25]),
        new ResultEntryData($match['away'], EntryStatus::Competing, 2, 0, [20, 20]),
    ]);
    DB::table('result_versions')->where('id', $source->id)->update(['state' => 'under_review']);

    $corrected = app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), new RevisionData($source->id, 1, RevisionKind::Corrected, [
        new ResultEntryData($match['home'], EntryStatus::Competing, 2, 2000),
        new ResultEntryData($match['away'], EntryStatus::Competing, 1, 0),
    ], 'Home fielded an ineligible player', CarbonImmutable::parse('2026-12-14T16:30:00+08:00')));

    expect(array_map(static fn (ResultEntryData $entry): array => [$entry->eventEntryId, $entry->rank, $entry->periodScores], array_values($corrected->entries)))
        ->toEqualCanonicalizing([[$match['home'], 2, [25, 25]], [$match['away'], 1, [20, 20]]]);
});
