<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Models\Venue;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Models\Round;
use Database\Factories\EditionFactory;
use Database\Factories\UserFactory;
use Database\Seeders\CategorySeeder;
use Database\Seeders\Schedule\ScheduleData;
use Database\Seeders\Schedule\ScheduleRefusedException;
use Database\Seeders\ScheduleSeeder;
use Database\Seeders\TeamSeeder;
use Database\Seeders\VenueSeeder;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\seed;

beforeEach(function (): void {
    seed(CategorySeeder::class);
    seed(TeamSeeder::class);
    seed(VenueSeeder::class);
    UserFactory::new()->organizer()->createOne();
});

/**
 * @return array<string, int>
 */
function scheduleTableCounts(): array
{
    $counts = [];

    foreach (['editions', 'events', 'event_entries', 'event_sessions', 'rounds', 'round_sides', 'points_table_rows', 'judging_setups', 'criteria', 'audit_log'] as $table) {
        $counts[$table] = DB::table($table)->count();
    }

    return $counts;
}

/**
 * @return array<int, int>
 */
function scheduleEventIds(string $name): array
{
    return Event::query()->where('name', $name)->get(['id'])->map(static fn (Event $event): int => $event->id)->values()->all();
}

/**
 * @return array<int, string>
 */
function scheduleTeamCodes(): array
{
    $codes = [];

    foreach (Team::query()->get(['id', 'code']) as $team) {
        $codes[$team->id] = $team->code;
    }

    $byEntry = [];

    foreach (EventEntry::query()->get(['id', 'team_id']) as $entry) {
        $byEntry[$entry->id] = $codes[$entry->team_id];
    }

    return $byEntry;
}

function scheduleNumber(mixed $value): float
{
    return is_numeric($value) ? (float) $value : throw new UnexpectedValueException('The stored value is not a number.');
}

it('seeds the whole schedule with the counts of the checked-in expectation', function (): void {
    seed(ScheduleSeeder::class);

    $byCategory = Event::query()->join('categories', 'categories.id', '=', 'events.category_id')->selectRaw('categories.slug as slug, count(*) as total')->groupBy('categories.slug')->pluck('total', 'slug')->all();
    $bracketRounds = Round::query()->whereNotNull('bracket')->count();

    expect(Edition::query()->where('name', 'VIVOMARISTA 2026')->count())->toBe(1)
        ->and(Event::query()->count())->toBe(85)
        ->and($byCategory)->toBe(['academic' => 18, 'alumni' => 1, 'socio-cultural' => 39, 'special' => 3, 'sports' => 24])
        ->and(EventEntry::query()->count())->toBe(85 * 5)
        ->and(EventSession::query()->count())->toBe(46)
        ->and(Round::query()->count())->toBe(150)
        ->and($bracketRounds)->toBe(9 * 9 + 2 * 11)
        ->and(DB::table('round_sides')->count())->toBe(202)
        ->and(DB::table('points_table_rows')->count())->toBe(200)
        ->and(DB::table('judging_setups')->count())->toBe(33)
        ->and(DB::table('criteria')->count())->toBe(128);
});

it('lists every row of the schedule once on its own day', function (): void {
    seed(ScheduleSeeder::class);

    $perDay = [];
    $segmentDays = Event::query()->whereNotNull('parent_event_id')->pluck('id');

    foreach (EventSession::query()->get(['day_number']) as $session) {
        $perDay[(string) (float) $session->day_number] = ($perDay[(string) (float) $session->day_number] ?? 0) + 1;
    }

    foreach (Round::query()->whereNotNull('starts_at')->whereNotIn('event_id', $segmentDays)->get(['day_number']) as $round) {
        $perDay[(string) (float) $round->day_number] = ($perDay[(string) (float) $round->day_number] ?? 0) + 1;
    }

    $segmentSlots = Round::query()->whereIn('event_id', $segmentDays)->whereIn('day_number', [1, 3])->get(['day_number', 'starts_at'])->unique(static fn (Round $round): string => $round->day_number.'|'.$round->starts_at);

    foreach ($segmentSlots as $round) {
        $perDay[(string) (float) $round->day_number] = ($perDay[(string) (float) $round->day_number] ?? 0) + 1;
    }

    ksort($perDay);

    expect($perDay)->toBe(['0' => 7, '0.5' => 18, '1' => 20, '2' => 35, '3' => 53, '4' => 20, '5' => 25]);
});

it('stores a Manila slot as UTC with its venue', function (): void {
    seed(ScheduleSeeder::class);

    $basketball = Round::query()->whereIn('event_id', scheduleEventIds("Women's Basketball"))->where('sequence', 1)->firstOrFail();
    $seminar = EventSession::query()->whereIn('event_id', scheduleEventIds('Debate Seminar'))->firstOrFail();
    $fun = EventSession::query()->whereIn('event_id', scheduleEventIds('Marist Move: Fun Run for a Cause'))->firstOrFail();
    $parade = EventSession::query()->whereIn('event_id', scheduleEventIds('Departmental Parade'))->first();

    expect($basketball->starts_at?->toDateTimeString())->toBe('2026-12-12 05:00:00')
        ->and($basketball->ends_at?->toDateTimeString())->toBe('2026-12-12 06:00:00')
        ->and(Venue::query()->find($basketball->venue_id)?->name)->toBe('Covered Area 1')
        ->and((string) (float) $basketball->day_number)->toBe('0')
        ->and($seminar->starts_at->toDateTimeString())->toBe('2026-12-12 04:30:00')
        ->and($fun->starts_at->toDateTimeString())->toBe('2026-12-12 19:00:00')
        ->and($fun->ends_at?->toDateTimeString())->toBe('2026-12-13 03:30:00')
        ->and($parade)->toBeNull();
});

it('leaves an end time and a venue empty when the schedule names none', function (): void {
    seed(ScheduleSeeder::class);

    $parade = Round::query()->whereIn('event_id', scheduleEventIds('Departmental Parade'))->firstOrFail();
    $salu = EventSession::query()->whereIn('event_id', scheduleEventIds('VIVOMARISTA Salu-Salo'))->firstOrFail();

    expect($parade->ends_at)->toBeNull()
        ->and($parade->venue_id)->toBeNull()
        ->and($salu->ends_at)->toBeNull()
        ->and($salu->venue_id)->toBeNull();
});

it('changes nothing when it runs a second time', function (): void {
    seed(ScheduleSeeder::class);
    $before = scheduleTableCounts();
    $names = Event::query()->orderBy('id')->pluck('name')->all();

    seed(ScheduleSeeder::class);

    expect(scheduleTableCounts())->toBe($before)
        ->and(Event::query()->orderBy('id')->pluck('name')->all())->toBe($names);
});

it('keeps what an organizer edited and does not resurrect what was deleted', function (): void {
    seed(ScheduleSeeder::class);
    Event::query()->where('name', 'Quiz Bowl')->update(['name' => 'Quiz Bowl (edited)']);
    Event::query()->where('name', 'Remarks')->firstOrFail()->delete();

    seed(ScheduleSeeder::class);

    expect(Event::query()->where('name', 'Quiz Bowl (edited)')->exists())->toBeTrue()
        ->and(Event::query()->where('name', 'Quiz Bowl')->exists())->toBeFalse()
        ->and(Event::query()->where('name', 'Remarks')->exists())->toBeFalse()
        ->and(Event::withTrashed()->where('name', 'Remarks')->count())->toBe(1);
});

it('refuses without an active organizer and changes nothing', function (): void {
    User::query()->delete();
    $before = scheduleTableCounts();

    expect(fn () => seed(ScheduleSeeder::class))->toThrow(ScheduleRefusedException::class, 'active organizer')
        ->and(scheduleTableCounts())->toBe($before);
});

it('refuses when the venues are missing and changes nothing', function (): void {
    Venue::query()->where('name', 'Tennis Court')->delete();
    $before = scheduleTableCounts();

    expect(fn () => seed(ScheduleSeeder::class))->toThrow(ScheduleRefusedException::class, 'venues')
        ->and(scheduleTableCounts())->toBe($before);
});

it('refuses when the teams are missing and changes nothing', function (): void {
    Team::query()->where('code', 'BC')->delete();

    expect(fn () => seed(ScheduleSeeder::class))->toThrow(ScheduleRefusedException::class, 'teams')
        ->and(Edition::query()->count())->toBe(0);
});

it('refuses next to an open real edition and changes nothing', function (): void {
    EditionFactory::new()->real()->active()->createOne(['name' => 'Another edition']);
    $before = scheduleTableCounts();

    expect(fn () => seed(ScheduleSeeder::class))->toThrow(ScheduleRefusedException::class, 'Another edition')
        ->and(scheduleTableCounts())->toBe($before);
});

it('rolls the whole run back when one step fails', function (): void {
    Event::creating(static function (Event $event): void {
        if ($event->name === 'Quiz Bowl') {
            throw new RuntimeException('A step failed.');
        }
    });
    $before = scheduleTableCounts();

    expect(fn () => seed(ScheduleSeeder::class))->toThrow(RuntimeException::class, 'A step failed.')
        ->and(scheduleTableCounts())->toBe($before);
});

it('runs in production because the schedule layer holds no result and no account', function (): void {
    $users = User::query()->count();
    app()['env'] = 'production';

    app()->call([new ScheduleSeeder, 'run']);

    expect(Event::query()->count())->toBe(85)
        ->and(User::query()->count())->toBe($users)
        ->and(DB::table('judges')->count())->toBe(0)
        ->and(DB::table('result_versions')->count())->toBe(0)
        ->and(DB::table('judge_scores')->count())->toBe(0)
        ->and(Event::query()->whereNotNull('official_version_id')->count())->toBe(0);
});

it('gives every judged event a valid scale, a method and weights that total 100', function (): void {
    seed(ScheduleSeeder::class);

    $judged = Event::query()->where('is_judged', true)->count();
    $setups = DB::table('judging_setups')->get();
    $totals = [];

    foreach (DB::table('criteria')->selectRaw('judging_setup_id, sum(weight) as total')->groupBy('judging_setup_id')->get() as $total) {
        $totals[(int) scheduleNumber($total->judging_setup_id)] = scheduleNumber($total->total);
    }

    expect($setups)->toHaveCount($judged)
        ->and($setups->every(static fn (stdClass $setup): bool => scheduleNumber($setup->scale_min) === 0.0 && scheduleNumber($setup->scale_max) === 100.0 && scheduleNumber($setup->scale_step) === 0.5))->toBeTrue()
        ->and($setups->pluck('method')->unique()->sort()->values()->all())->toBe(['average', 'rank_sum'])
        ->and($setups->every(static fn (stdClass $setup): bool => ($totals[(int) scheduleNumber($setup->id)] ?? 0.0) === 100.0))->toBeTrue();
});

it('gives every scored event a contiguous points table that never rises', function (): void {
    seed(ScheduleSeeder::class);

    $scored = Event::query()->where('is_scored', true)->whereNull('parent_event_id')->get(['id']);

    foreach ($scored as $event) {
        $points = [];

        foreach (DB::table('points_table_rows')->where('event_id', $event->id)->orderBy('rank')->get() as $row) {
            $points[(int) scheduleNumber($row->rank)] = scheduleNumber($row->points);
        }

        expect(array_keys($points))->toBe([1, 2, 3, 4, 5])
            ->and($points)->toBe(collect($points)->sortDesc()->all());
    }
});

it('resolves every bracket match through the planner to the matchup of the grid', function (): void {
    seed(ScheduleSeeder::class);
    $codes = scheduleTeamCodes();

    foreach (ScheduleData::EVENTS as $row) {
        if ($row['format'] === 'final_ranking') {
            continue;
        }

        $rounds = Round::query()->whereIn('event_id', scheduleEventIds($row['name']))->with('sides')->orderBy('sequence')->get()->values();
        $positions = [];

        foreach ($rounds as $position => $round) {
            $positions[$round->id] = $position;
        }

        expect($rounds)->toHaveCount(count($row['matchups']));

        foreach ($rounds as $index => $round) {
            $expected = $row['matchups'][$index];

            if ($expected === null || $expected === 'FINALS') {
                continue;
            }

            $labels = [];

            foreach ($round->sides as $side) {
                $labels[] = $side->event_entry_id !== null
                    ? $codes[$side->event_entry_id]
                    : ($side->source_outcome === SideOutcome::Winner ? 'W' : 'L').(($positions[(int) $side->source_round_id] ?? 0) + 1);
            }

            $wanted = explode(' vs ', $expected);

            expect(collect($labels)->sort()->values()->all())->toBe(collect($wanted)->sort()->values()->all(), $row['name'].' game '.($index + 1));
        }

        foreach ($rounds as $round) {
            foreach ($round->sides as $side) {
                expect($side->event_entry_id !== null || $side->source_round_id !== null)->toBeTrue();
            }
        }
    }
});

it('keeps the number of queries under the budget of the whole schedule', function (): void {
    $queries = 0;
    DB::listen(static function () use (&$queries): void {
        $queries++;
    });

    seed(ScheduleSeeder::class);

    expect($queries)->toBeLessThan(5000);
});

it('shows the Hiyas pageants with their segments and the crown points', function (): void {
    seed(ScheduleSeeder::class);

    $pageants = Event::query()->where('is_pageant', true)->orderBy('name')->get();

    expect($pageants->pluck('name')->all())->toBe(['Hiyas ng NDDU: Binibini', 'Hiyas ng NDDU: Ginoo']);

    foreach ($pageants as $pageant) {
        $segments = Event::query()->where('parent_event_id', $pageant->id)->get();

        expect($segments)->toHaveCount(10)
            ->and($segments->where('is_judged', false)->pluck('name')->all())->toHaveCount(1)
            ->and(scheduleNumber($segments->sum('segment_weight')))->toBe(100.0)
            ->and(array_map(scheduleNumber(...), DB::table('points_table_rows')->where('event_id', $pageant->id)->orderBy('rank')->pluck('points')->all()))->toBe([2500.0, 2350.0, 2175.0, 1975.0, 1750.0]);
    }
});

it('loads the public pages and every panel on the seeded schedule', function (): void {
    seed(ScheduleSeeder::class);

    get('/')->assertSuccessful();
    get('/schedule')->assertSuccessful();

    $pages = [
        'admin' => [UserFactory::new()->admin(), ['/admin', '/admin/staff-users']],
        'organizer' => [UserFactory::new()->organizer(), ['/organizer', '/organizer/events', '/organizer/sessions-calendar', '/organizer/rounds', '/organizer/judging-setups', '/organizer/standings']],
        'tabulator' => [UserFactory::new()->tabulator(), ['/tabulator/dashboard', '/tabulator/events', '/tabulator/consolidation']],
        'publication' => [UserFactory::new()->publication(), ['/publication/dashboard', '/publication/events', '/publication/coverage']],
    ];

    foreach ($pages as [$factory, $urls]) {
        $user = $factory->createOne(['must_change_password' => false]);

        foreach ($urls as $url) {
            $response = actingAs($user)->get($url);

            expect($response->status())->toBeLessThan(300, $url);
        }
    }
});
