<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\ScheduledRoundData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Scoring\Actions\GenerateBracketAction;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Support\SkippedRounds;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use Database\Factories\EventEntryFactory;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<int, int>  $ranks
 */
function approveMatch(int $roundId, array $ranks): void
{
    $versionId = DB::table('result_versions')->insertGetId(['event_id' => 7, 'round_id' => $roundId, 'version_number' => 1, 'state' => 'approved', 'created_at' => now(), 'updated_at' => now()]);

    foreach ($ranks as $entryId => $rank) {
        DB::table('result_entries')->insert(['result_version_id' => $versionId, 'event_entry_id' => $entryId, 'status' => 'competing', 'rank' => $rank, 'created_at' => now()]);
    }

    Round::query()->whereKey($roundId)->update(['official_version_id' => $versionId]);
}

it('skips the grand final reset only after the winners champion wins the grand final', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12], format: CompetitionFormat::DoubleElimination);
    EventEntryFactory::new()->forEvent(7)->createOne(['id' => 11]);
    EventEntryFactory::new()->forEvent(7)->createOne(['id' => 12]);
    [$final, $grandFinal, $reset] = app(GenerateBracketAction::class)->execute(User::factory()->organizer()->create()->toActorData(), new GenerateBracketData(7, [11, 12]));
    $skipped = static fn (): array => app(SkippedRounds::class)->notNeeded(app(RoundCatalog::class)->forEvent(7));

    approveMatch($final->id, [11 => 1, 12 => 2]);

    expect($skipped())->toBe([]);

    approveMatch($grandFinal->id, [11 => 1, 12 => 2]);
    $schedule = app(RoundSchedule::class)->forEvents([7])[7] ?? [];

    expect($skipped())->toBe([$reset->id])
        ->and(array_map(static fn (ScheduledRoundData $round): int => $round->id, $schedule))->toBe([$final->id, $grandFinal->id]);
});
