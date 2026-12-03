<?php

declare(strict_types=1);

use App\Features\Events\Api\Controllers\SchedulePageController;
use App\Features\Events\Models\EventSession;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Database\Factories\ScheduleChangeFactory;
use Database\Factories\TeamFactory;
use Database\Factories\VenueFactory;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\get;
use function Pest\Laravel\withoutVite;

beforeEach(function (): void {
    withoutVite();
});

function scheduledEvent(int $editionId, string $name, int $sessions = 1, bool $isScored = true): int
{
    $category = CategoryFactory::new()->createOne(['name' => 'Sports '.$name]);
    $event = ($isScored ? EventFactory::new() : EventFactory::new()->unscored())
        ->forEdition($editionId)
        ->inCategory($category->id)
        ->createOne(['name' => $name]);

    for ($index = 0; $index < $sessions; $index++) {
        EventSessionFactory::new()->forEvent($event->id)->startingAt(sprintf('2026-12-14 0%d:00:00', $index + 1))->createOne();
    }

    return $event->id;
}

/**
 * @return array<mixed>
 */
function scheduleProp(): array
{
    $schedule = null;

    get(route('schedule'))->assertOk()->assertInertia(function (AssertableInertia $page) use (&$schedule): AssertableInertia {
        $props = $page->component('Schedule')->toArray()['props'] ?? null;
        $schedule = is_array($props) ? ($props['schedule'] ?? null) : null;

        return $page;
    });

    return is_array($schedule) ? $schedule : [];
}

it('renders the schedule page without a session, cookies or a user', function (): void {
    get(route('schedule'))
        ->assertOk()
        ->assertHeaderMissing('Set-Cookie')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Schedule')
            ->where('schedule', null)
            ->where('name', config('app.name'))
            ->missing('auth')
            ->missing('user'));
});

it('is served on a route that starts no session and can be cached like the standings', function (): void {
    $route = Route::getRoutes()->match(Request::create('/schedule', 'GET'));
    $middleware = Route::gatherRouteMiddleware($route);

    expect($route->getActionName())->toBe(SchedulePageController::class);

    foreach ([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class] as $excluded) {
        expect($middleware)->not->toContain($excluded);
    }

    expect(get(route('schedule'))->headers->get('Cache-Control'))->toBe(get(route('home'))->headers->get('Cache-Control'));
});

it('hands the page only the allow listed fields of each session and team', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne(['name' => 'Intramurals 2026']);
    $eventId = scheduledEvent($edition->id, 'Basketball');
    $team = TeamFactory::new()->createOne(['code' => 'BC', 'name' => 'Business College', 'squad_name' => 'Red Lions']);
    EventEntryFactory::new()->forEvent($eventId)->forTeam($team->id)->createOne();
    DB::table('event_entries')->update(['participant_names' => 'Juan Dela Cruz']);

    $schedule = scheduleProp();
    $session = is_array($schedule['sessions'] ?? null) && is_array($schedule['sessions'][0] ?? null) ? $schedule['sessions'][0] : [];
    $teamProp = is_array($schedule['teams'] ?? null) && is_array($schedule['teams'][0] ?? null) ? $schedule['teams'][0] : [];

    expect(array_keys($schedule))->toBe(['edition', 'teams', 'sessions']);
    expect($schedule['edition'])->toBe(['name' => 'Intramurals 2026', 'year' => $edition->year, 'final' => false]);
    expect(array_keys($session))->toBe(['starts_at', 'ends_at', 'label', 'day', 'venue', 'event', 'category', 'scored', 'teams', 'matchup', 'rescheduled_at', 'sides', 'days', 'open_to_public']);
    expect(array_keys($teamProp))->toBe(['code', 'name', 'squad_name', 'colors', 'logo']);
    expect($session['teams'])->toBe(['BC']);
    expect(json_encode($schedule))->not->toContain('Juan Dela Cruz');
});

it('shows the teams that play a session as a matchup with their logos, and the event teams on the other sessions', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    $eventId = scheduledEvent($edition->id, 'Basketball (Men)', 2);
    $entries = [];

    foreach (['BC', 'CEAT', 'SHS'] as $code) {
        $team = TeamFactory::new()->createOne(['code' => $code, 'logo_path' => 'images/teams/'.strtolower($code).'.webp']);
        $entries[$code] = EventEntryFactory::new()->forEvent($eventId)->forTeam($team->id)->createOne();
    }

    EventSession::query()->where('event_id', $eventId)->orderBy('starts_at')->firstOrFail()->entries()->attach([$entries['BC']->id, $entries['CEAT']->id]);
    EventSession::query()->where('event_id', $eventId)->orderByDesc('starts_at')->firstOrFail()->entries()->attach([$entries['SHS']->id]);
    $entries['SHS']->delete();

    expect(scheduleProp())
        ->toHaveKey('sessions.0.teams', ['BC', 'CEAT'])
        ->toHaveKey('sessions.0.matchup', true)
        ->toHaveKey('sessions.1.teams', ['BC', 'CEAT'])
        ->toHaveKey('sessions.1.matchup', false)
        ->toHaveKey('teams.0.logo', '/images/teams/bc.webp')
        ->toHaveKey('teams.1.logo', '/images/teams/ceat.webp');
});

it('shows the active real edition and never a rehearsal edition', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->active()->createOne();
    scheduledEvent($rehearsal->id, 'Rehearsal Futsal');
    $real = EditionFactory::new()->real()->active()->createOne();
    scheduledEvent($real->id, 'Futsal');

    $schedule = scheduleProp();

    expect(array_column(is_array($schedule['sessions'] ?? null) ? $schedule['sessions'] : [], 'event'))->toBe(['Futsal']);
});

it('shows nothing while only a rehearsal edition exists', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->active()->createOne();
    scheduledEvent($rehearsal->id, 'Rehearsal Futsal');

    get(route('schedule'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('schedule', null));
});

it('falls back to the newest closed real edition and marks it final', function (): void {
    $older = EditionFactory::new()->real()->closed()->createOne(['year' => 2025]);
    scheduledEvent($older->id, 'Old Chess');
    $newer = EditionFactory::new()->real()->closed()->createOne(['year' => 2026]);
    scheduledEvent($newer->id, 'Chess');

    $schedule = scheduleProp();

    expect($schedule['edition'] ?? null)->toMatchArray(['year' => 2026, 'final' => true]);
    expect(array_column(is_array($schedule['sessions'] ?? null) ? $schedule['sessions'] : [], 'event'))->toBe(['Chess']);
});

it('leaves out soft deleted sessions and the sessions of soft deleted events', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    $kept = scheduledEvent($edition->id, 'Volleyball', 2);
    $deleted = scheduledEvent($edition->id, 'Sepak Takraw');
    EventSession::query()->where('event_id', $kept)->orderBy('id')->firstOrFail()->delete();
    DB::table('events')->where('id', $deleted)->update(['deleted_at' => '2026-12-13 00:00:00']);

    $schedule = scheduleProp();

    expect(array_column(is_array($schedule['sessions'] ?? null) ? $schedule['sessions'] : [], 'event'))->toBe(['Volleyball']);
});

it('orders sessions by start time and then by event name, with UTC times and the announced gaps left empty', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $zumba = EventFactory::new()->forEdition($edition->id)->createOne(['name' => 'Zumba']);
    $chess = EventFactory::new()->forEdition($edition->id)->unscored()->createOne(['name' => 'Opening Ceremony']);
    EventSessionFactory::new()->forEvent($zumba->id)->atVenue($venue->id)->startingAt('2026-12-14 01:00:00', '2026-12-14 02:30:00')->labelled('Finals', '1.5')->createOne();
    EventSessionFactory::new()->forEvent($chess->id)->startingAt('2026-12-14 01:00:00')->createOne();
    EventSessionFactory::new()->forEvent($zumba->id)->startingAt('2026-12-14 00:00:00')->createOne();

    $sessions = scheduleProp()['sessions'] ?? [];
    $sessions = is_array($sessions) ? $sessions : [];

    expect(array_column($sessions, 'event'))->toBe(['Zumba', 'Opening Ceremony', 'Zumba']);
    expect($sessions[1] ?? null)->toMatchArray(['starts_at' => '2026-12-14T01:00:00+00:00', 'ends_at' => null, 'venue' => null, 'label' => null, 'day' => null, 'scored' => false]);
    expect($sessions[2] ?? null)->toMatchArray(['starts_at' => '2026-12-14T01:00:00+00:00', 'ends_at' => '2026-12-14T02:30:00+00:00', 'venue' => 'Covered Area 1', 'label' => 'Finals', 'day' => 1.5]);
});

it('tags a session moved during the edition with the time of its last change, and ignores edits made before the first day', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne(['starts_on' => '2026-12-14', 'ends_on' => '2026-12-18']);
    $movedId = scheduledEvent($edition->id, 'Debate');
    $draftedId = scheduledEvent($edition->id, 'Chess');
    $moved = EventSession::query()->where('event_id', $movedId)->value('id');
    $drafted = EventSession::query()->where('event_id', $draftedId)->value('id');
    $moved = is_int($moved) ? $moved : 0;
    $drafted = is_int($drafted) ? $drafted : 0;
    ScheduleChangeFactory::new()->forSession($moved)->createOne(['created_at' => '2026-12-13 15:59:59']);
    ScheduleChangeFactory::new()->forSession($moved)->createOne(['created_at' => '2026-12-14 05:00:00']);
    ScheduleChangeFactory::new()->forSession($drafted)->createOne(['created_at' => '2026-12-13 15:59:59']);

    $sessions = scheduleProp()['sessions'] ?? [];
    $tags = [];

    foreach (is_array($sessions) ? $sessions : [] as $session) {
        if (is_array($session) && is_string($session['event'] ?? null)) {
            $tags[$session['event']] = $session['rescheduled_at'] ?? null;
        }
    }

    expect($tags)->toEqual(['Debate' => '2026-12-14T05:00:00+00:00', 'Chess' => null]);
});

it('keeps an event closed to the public on the schedule and marks its sessions and rounds closed', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    scheduledEvent($edition->id, 'Basketball');
    $interview = EventFactory::new()->forEdition($edition->id)->closedToPublic()->createOne(['name' => 'Closed Door Interview']);
    EventSessionFactory::new()->forEvent($interview->id)->startingAt('2026-12-14 03:00:00')->createOne();
    RoundFactory::new()->forEvent($interview->id)->inSequence(1)
        ->scheduled(new CarbonImmutable('2026-12-14 05:00:00'), null, '1')->createOne(['name' => 'Final Q and A']);

    $sessions = scheduleProp()['sessions'] ?? [];

    expect(is_array($sessions) ? array_map(static fn (mixed $session): mixed => is_array($session) ? [$session['event'], $session['open_to_public']] : null, $sessions) : null)->toBe([
        ['Basketball', true],
        ['Closed Door Interview', false],
        ['Closed Door Interview', false],
    ]);
});

it('reads the schedule in the same number of queries for one session or many', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    $eventId = scheduledEvent($edition->id, 'Badminton');
    EventEntryFactory::new()->forEvent($eventId)->createOne();

    get(route('schedule'))->assertOk();
    DB::enableQueryLog();
    get(route('schedule'))->assertOk();
    $one = count(DB::getQueryLog());

    foreach (['Tennis', 'Table Tennis', 'Chess'] as $name) {
        $more = scheduledEvent($edition->id, $name, 3);
        $entries = EventEntryFactory::new()->forEvent($more)->count(2)->create();
        EventSession::query()->where('event_id', $more)->firstOrFail()->entries()->attach($entries->modelKeys());
    }

    DB::flushQueryLog();
    get(route('schedule'))->assertOk();

    expect(count(DB::getQueryLog()))->toBe($one)->toBeLessThanOrEqual(11);
});

it('lists a scheduled match round as a matchup and a side still to be decided by its placeholder, without scores', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    $event = EventFactory::new()->forEdition($edition->id)->inCategory($category->id)->createOne(['name' => 'Basketball (Men)']);
    $ceat = EventEntryFactory::new()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne(['code' => 'CEAT'])->id)->createOne();
    $shs = EventEntryFactory::new()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne(['code' => 'SHS'])->id)->createOne();
    $court = VenueFactory::new()->createOne(['name' => 'Vivomarista']);
    $round1 = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()
        ->scheduled(new CarbonImmutable('2026-12-14 00:00:00'), null, '1', $court->id)->createOne(['name' => 'Round 1']);
    RoundSideFactory::new()->forRound($round1->id, 1)->entry($ceat->id)->create();
    RoundSideFactory::new()->forRound($round1->id, 2)->entry($shs->id)->create();
    $final = RoundFactory::new()->forEvent($event->id)->inSequence(2)->match()
        ->scheduled(new CarbonImmutable('2026-12-18 08:00:00'), null, '5')->createOne(['name' => 'Round 2']);
    RoundSideFactory::new()->forRound($final->id, 1)->create(['source_round_id' => $round1->id, 'source_outcome' => 'winner']);
    RoundSideFactory::new()->forRound($final->id, 2)->entry($shs->id)->create();
    RoundFactory::new()->forEvent($event->id)->inSequence(3)->createOne(['name' => 'Unscheduled']);

    $sessions = scheduleProp()['sessions'] ?? [];

    expect(is_array($sessions) ? array_map(static fn (mixed $session): mixed => is_array($session) ? [$session['label'], $session['venue'], $session['teams'], $session['matchup'], $session['sides'], $session['days']] : null, $sessions) : null)->toBe([
        ['Round 1', 'Vivomarista', ['CEAT', 'SHS'], true, [['team' => 'CEAT', 'label' => 'CEAT'], ['team' => 'SHS', 'label' => 'SHS']], 'Day 1 to Day 5'],
        ['Round 2', null, ['SHS'], true, [['team' => null, 'label' => 'Winner of Round 1'], ['team' => 'SHS', 'label' => 'SHS']], 'Day 1 to Day 5'],
    ]);
});

it('names two entries of one college apart by their labels in a matchup', function (): void {
    $edition = EditionFactory::new()->real()->active()->createOne();
    $event = EventFactory::new()->forEdition($edition->id)->inCategory(CategoryFactory::new()->createOne()->id)->createOne(['name' => 'Chess']);
    $team = TeamFactory::new()->createOne(['code' => 'CEAS'])->id;
    $first = EventEntryFactory::new()->forEvent($event->id)->forTeam($team)->createOne(['label' => 'Board 1']);
    $second = EventEntryFactory::new()->forEvent($event->id)->forTeam($team)->createOne(['label' => 'Board 2']);
    $round = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()->scheduled(new CarbonImmutable('2026-12-14 00:00:00'), null, '1')->createOne(['name' => 'Round 1']);
    RoundSideFactory::new()->forRound($round->id, 1)->entry($first->id)->create();
    RoundSideFactory::new()->forRound($round->id, 2)->entry($second->id)->create();

    $sessions = scheduleProp()['sessions'] ?? [];
    $session = is_array($sessions) ? ($sessions[0] ?? null) : null;

    expect(is_array($session) ? $session['sides'] : null)->toBe([['team' => 'CEAS', 'label' => 'CEAS (Board 1)'], ['team' => 'CEAS', 'label' => 'CEAS (Board 2)']]);
});
