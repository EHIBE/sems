<?php

declare(strict_types=1);

use App\Features\Telegram\Tests\Support\BoardWorld;
use App\Features\Telegram\Tests\Support\TelegramWorld;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Database\Factories\TeamFactory;
use Database\Factories\VenueFactory;
use Illuminate\Support\Facades\DB;

/**
 * @param  array{edition: int, category: int, venue: int}  $place
 * @param  list<string>  $teams
 */
function telegramSession(array $place, string $name, string $startsAt, ?string $endsAt, ?string $label = null, array $teams = []): void
{
    $eventId = EventFactory::new()->forEdition($place['edition'])->inCategory($place['category'])->createOne(['name' => $name])->id;
    $session = EventSessionFactory::new()->forEvent($eventId)->startingAt($startsAt, $endsAt)->atVenue($place['venue']);

    ($label === null ? $session : $session->labelled($label))->createOne();

    foreach ($teams as $code) {
        EventEntryFactory::new()->forEvent($eventId)->forTeam(TeamFactory::new()->createOne(['code' => $code])->id)->createOne();
    }
}

beforeEach(function (): void {
    TelegramWorld::boot('2026-12-14 02:30:00');
    $place = [
        'edition' => BoardWorld::edition(),
        'category' => CategoryFactory::new()->createOne(['name' => 'Sports'])->id,
        'venue' => VenueFactory::new()->createOne(['name' => 'Gym'])->id,
    ];
    telegramSession($place, 'Basketball', '2026-12-14 01:00:00', '2026-12-14 03:00:00', 'Final', ['BC', 'CEAT']);
    telegramSession($place, 'Chess', '2026-12-14 02:00:00', null);
    telegramSession($place, 'Dance <Showcase>', '2026-12-14 06:00:00', '2026-12-14 08:00:00');
    telegramSession($place, 'Volleyball', '2026-12-15 01:00:00', null);
    telegramSession($place, 'Football', '2026-12-13 01:00:00', '2026-12-13 03:00:00');
});

it('lists the sessions of today in Manila time with day buttons', function (): void {
    $reply = BoardWorld::ask('schedule');

    expect($reply->text)->toBe(
        "<b>Schedule</b> · Mon 14 Dec\n"
        ."<b>09:00</b> Basketball (Sports) · Final · Gym · BC, CEAT\n"
        ."<b>10:00</b> Chess (Sports) · Gym\n"
        .'<b>14:00</b> Dance &lt;Showcase&gt; (Sports) · Gym',
    )->and($reply->keyboard)->toBe([[
        ['text' => 'Previous day', 'callback_data' => 'v1:schedule:2026-12-13'],
        ['text' => 'Next day', 'callback_data' => 'v1:schedule:2026-12-15'],
    ]]);
});

it('reads tomorrow and a given date', function (): void {
    expect(BoardWorld::ask('schedule', 'tomorrow')->text)->toContain('Volleyball')
        ->and(BoardWorld::ask('schedule', '2026-12-13')->text)->toContain('Football')
        ->and(BoardWorld::ask('schedule', '2026-12-20')->text)->toBe("<b>Schedule</b> · Sun 20 Dec\nNo sessions on this day.");
});

it('refuses a day that is not today, tomorrow or a real date', function (string $argument): void {
    expect(BoardWorld::ask('schedule', $argument)->text)->toBe('Use /schedule, /schedule today, /schedule tomorrow or /schedule 2026-12-14.');
})->with(['2026-02-30', 'yesterday', '14/12/2026', '2026-12-14; drop']);

it('shows what is playing now: started and not ended, or started today with no end time', function (): void {
    $text = BoardWorld::ask('live')->text;

    expect($text)->toStartWith('<b>Playing now</b>')
        ->and($text)->toContain('Basketball')
        ->and($text)->toContain('Chess')
        ->and($text)->not->toContain('Dance')
        ->and($text)->not->toContain('Football');
});

it('shows the next sessions grouped by day', function (): void {
    expect(BoardWorld::ask('upcoming')->text)->toBe(
        "<b>Up next</b>\n<i>Mon 14 Dec</i>\n<b>14:00</b> Dance &lt;Showcase&gt; (Sports) · Gym\n<i>Tue 15 Dec</i>\n<b>09:00</b> Volleyball (Sports) · Gym",
    );
});

it('says so when nothing is live or ahead', function (): void {
    TelegramWorld::boot('2026-12-16 02:30:00');

    expect(BoardWorld::ask('live')->text)->toBe('Nothing is being played right now.')
        ->and(BoardWorld::ask('upcoming')->text)->toBe('No more sessions scheduled.');
});

it('shows a match round as its matchup, a side still to be decided by its placeholder, and the days a long event spans', function (): void {
    $category = CategoryFactory::new()->createOne(['name' => 'Ball games'])->id;
    $event = EventFactory::new()->forEdition(is_numeric($editionId = DB::table('editions')->value('id')) ? (int) $editionId : 0)->inCategory($category)->createOne(['name' => 'Futsal']);
    $home = EventEntryFactory::new()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne(['code' => 'CAS'])->id)->createOne();
    $away = EventEntryFactory::new()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne(['code' => 'SHS'])->id)->createOne();
    $round1 = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()->scheduled(new CarbonImmutable('2026-12-14 04:00:00'), null, '1')->createOne(['name' => 'Round 1']);
    RoundSideFactory::new()->forRound($round1->id, 1)->entry($home->id)->create();
    RoundSideFactory::new()->forRound($round1->id, 2)->entry($away->id)->create();
    $round2 = RoundFactory::new()->forEvent($event->id)->inSequence(2)->match()->scheduled(new CarbonImmutable('2026-12-15 04:00:00'), null, '2')->createOne(['name' => 'Round 2']);
    RoundSideFactory::new()->forRound($round2->id, 1)->create(['source_round_id' => $round1->id, 'source_outcome' => 'winner']);
    RoundSideFactory::new()->forRound($round2->id, 2)->entry($away->id)->create();

    expect(BoardWorld::ask('schedule')->text)->toContain('<b>12:00</b> Futsal (Ball games, Day 1 to Day 2) · Round 1 · Venue to be announced · CAS vs SHS')
        ->and(BoardWorld::ask('schedule', 'tomorrow')->text)->toContain('Round 2 · Venue to be announced · Winner of Round 1 vs SHS');
});
