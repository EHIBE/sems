<?php

declare(strict_types=1);

use App\Features\Events\Models\EventSession;
use App\Features\Scoring\Models\Round;
use Carbon\CarbonImmutable;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\VenueFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;

const MOVE_ROUND_SESSIONS_MIGRATION = 'database/migrations/2026_11_28_080935_move_round_sessions_into_rounds.php';

function runRoundSessionsMigration(string $command): void
{
    $pending = artisan($command, ['--path' => base_path(MOVE_ROUND_SESSIONS_MIGRATION), '--realpath' => true]);

    if (! $pending instanceof PendingCommand) {
        throw new LogicException('The migration command did not run.');
    }

    $pending->assertSuccessful()->run();
}

/**
 * @return array{event: int, home: int, away: int, venue: int, match: int, ranked: int, unscheduled: int, matchSession: int, rankedSession: int, otherSession: int}
 */
function roundSessionsWorld(): array
{
    $event = EventFactory::new()->createOne();
    $home = EventEntryFactory::new()->forEvent($event->id)->createOne();
    $away = EventEntryFactory::new()->forEvent($event->id)->createOne();
    EventEntryFactory::new()->forEvent($event->id)->createOne();
    $venue = VenueFactory::new()->createOne();

    $match = RoundFactory::new()->forEvent($event->id)->inSequence(1)->createOne(['name' => 'Round 1']);
    $ranked = RoundFactory::new()->forEvent($event->id)->inSequence(2)->createOne(['name' => 'Heat 1']);
    $unscheduled = RoundFactory::new()->forEvent($event->id)->inSequence(3)->createOne(['name' => 'Final']);

    $matchSession = EventSessionFactory::new()->forEvent($event->id)->atVenue($venue->id)
        ->startingAt('2027-03-23 00:00:00', '2027-03-23 01:00:00')->labelled('Round 1', '1.0')->createOne();
    $matchSession->entries()->sync([$home->id, $away->id]);

    $rankedSession = EventSessionFactory::new()->forEvent($event->id)->atVenue($venue->id)
        ->startingAt('2027-03-24 02:00:00')->labelled('Heat 1', '2.0')->createOne();

    $otherSession = EventSessionFactory::new()->forEvent($event->id)
        ->startingAt('2027-03-25 02:00:00')->labelled('Opening', '3.0')->createOne();

    return [
        'event' => $event->id,
        'home' => $home->id,
        'away' => $away->id,
        'venue' => $venue->id,
        'match' => $match->id,
        'ranked' => $ranked->id,
        'unscheduled' => $unscheduled->id,
        'matchSession' => $matchSession->id,
        'rankedSession' => $rankedSession->id,
        'otherSession' => $otherSession->id,
    ];
}

it('moves each round-labelled session into its round and turns a two-team session into a match', function (): void {
    runRoundSessionsMigration('migrate:rollback');
    $world = roundSessionsWorld();

    runRoundSessionsMigration('migrate');

    $match = Round::query()->findOrFail($world['match']);
    $ranked = Round::query()->findOrFail($world['ranked']);

    expect($match->format->value)->toBe('match')
        ->and($match->venue_id)->toBe($world['venue'])
        ->and($match->day_number)->toBe('1.0')
        ->and($match->starts_at?->utc()->toDateTimeString())->toBe('2027-03-23 00:00:00')
        ->and($match->ends_at?->utc()->toDateTimeString())->toBe('2027-03-23 01:00:00')
        ->and($ranked->format->value)->toBe('ranked')
        ->and($ranked->day_number)->toBe('2.0')
        ->and(DB::table('rounds')->where('id', $world['unscheduled'])->value('starts_at'))->toBeNull()
        ->and(DB::table('round_sides')->where('round_id', $world['match'])->orderBy('side')->pluck('event_entry_id')->all())->toBe([$world['home'], $world['away']])
        ->and(EventSession::query()->pluck('id')->all())->toBe([$world['otherSession']])
        ->and(EventSession::withTrashed()->count())->toBe(3);
});

it('restores every session and its teams on rollback and moves them again on the next migrate', function (): void {
    runRoundSessionsMigration('migrate:rollback');
    $world = roundSessionsWorld();
    runRoundSessionsMigration('migrate');

    runRoundSessionsMigration('migrate:rollback');

    expect(EventSession::query()->orderBy('id')->pluck('id')->all())->toBe([$world['matchSession'], $world['rankedSession'], $world['otherSession']])
        ->and(DB::table('event_session_entries')->where('event_session_id', $world['matchSession'])->count())->toBe(2)
        ->and(DB::table('rounds')->whereNotNull('starts_at')->count())->toBe(0)
        ->and(DB::table('round_sides')->count())->toBe(0);

    runRoundSessionsMigration('migrate');

    expect(DB::table('rounds')->whereNotNull('starts_at')->count())->toBe(2)
        ->and(DB::table('round_sides')->count())->toBe(2)
        ->and(EventSession::withTrashed()->count())->toBe(3);
});

it('keeps a round scheduled after the move as a session on rollback', function (): void {
    $event = EventFactory::new()->createOne();
    $entry = EventEntryFactory::new()->forEvent($event->id)->createOne();
    $round = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()
        ->scheduled(new CarbonImmutable('2027-03-23 00:00:00'), null, '1.0')->createOne(['name' => 'Round 1']);
    DB::table('round_sides')->insert(['round_id' => $round->id, 'side' => 1, 'event_entry_id' => $entry->id]);

    runRoundSessionsMigration('migrate:rollback');

    $session = EventSession::query()->sole();

    expect($session->label)->toBe('Round 1')
        ->and($session->event_id)->toBe($event->id)
        ->and($session->day_number)->toBe('1.0')
        ->and($session->entries()->pluck('event_entries.id')->all())->toBe([$entry->id]);
});
