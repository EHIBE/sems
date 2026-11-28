<?php

declare(strict_types=1);

use App\Features\Events\Contracts\EventSpans;
use App\Features\Events\DTOs\EventSpanData;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use Carbon\CarbonImmutable;
use Database\Factories\RoundFactory;
use Illuminate\Support\Facades\DB;

it('spans an event from its first round to its last and follows a moved round on the next read', function (): void {
    $event = Event::factory()->createOne();
    RoundFactory::new()->forEvent($event->id)->inSequence(1)->scheduled(new CarbonImmutable('2027-03-23 00:00:00'), null, '1')->createOne();
    $last = RoundFactory::new()->forEvent($event->id)->inSequence(4)->scheduled(new CarbonImmutable('2027-03-27 08:00:00'), null, '5')->createOne();
    $spans = app(EventSpans::class);

    expect($spans->forEvents([$event->id])[$event->id]->label('Asia/Manila'))->toBe('Day 1 to Day 5');

    DB::table('rounds')->where('id', $last->id)->update(['starts_at' => '2027-03-26 08:00:00', 'day_number' => '4.0']);

    expect($spans->forEvents([$event->id])[$event->id]->label('Asia/Manila'))->toBe('Day 1 to Day 4');
});

it('merges the sessions of an event with its rounds and names a single day once', function (): void {
    $event = Event::factory()->createOne();
    EventSession::factory()->forEvent($event->id)->startingAt('2027-03-23 01:00:00', '2027-03-23 03:00:00')->labelled('Opening', '1')->create();
    RoundFactory::new()->forEvent($event->id)->inSequence(1)->scheduled(new CarbonImmutable('2027-03-23 05:00:00'), null, '1')->createOne();
    $sessionsOnly = Event::factory()->createOne();
    EventSession::factory()->forEvent($sessionsOnly->id)->startingAt('2027-03-24 01:00:00')->create();
    EventSession::factory()->forEvent($sessionsOnly->id)->startingAt('2027-03-25 01:00:00')->create();
    $nothing = Event::factory()->createOne();

    $spans = app(EventSpans::class)->forEvents([$event->id, $sessionsOnly->id, $nothing->id]);

    expect($spans[$event->id]->label('Asia/Manila'))->toBe('Day 1')
        ->and($spans[$event->id]->lastEndsAt->utc()->toDateTimeString())->toBe('2027-03-23 05:00:00')
        ->and($spans[$sessionsOnly->id]->label('Asia/Manila'))->toBe('Mar 24 to Mar 25')
        ->and($spans)->not->toHaveKey($nothing->id);
});

it('reads the spans of many events in two queries', function (): void {
    $events = Event::factory()->count(3)->create();

    foreach ($events as $event) {
        RoundFactory::new()->forEvent($event->id)->inSequence(1)->scheduled(new CarbonImmutable('2027-03-23 00:00:00'), null, '1')->createOne();
        EventSession::factory()->forEvent($event->id)->startingAt('2027-03-24 00:00:00')->create();
    }

    DB::enableQueryLog();
    app(EventSpans::class)->forEvents(array_values(array_map(static fn (Event $event): int => $event->id, $events->all())));

    expect(DB::getQueryLog())->toHaveCount(2);
});

it('keeps the earlier first day and the later last day when it merges two spans', function (): void {
    $left = new EventSpanData(new CarbonImmutable('2027-03-24'), new CarbonImmutable('2027-03-25'), '2.0', '3.0');
    $right = new EventSpanData(new CarbonImmutable('2027-03-23'), new CarbonImmutable('2027-03-24'), '1.0', '2.0');

    $merged = EventSpanData::merge($left, $right);

    expect($merged?->firstDay)->toBe('1.0')
        ->and($merged?->lastDay)->toBe('3.0')
        ->and($merged?->label('UTC'))->toBe('Day 1 to Day 3')
        ->and(EventSpanData::merge(null, $right))->toBe($right);
});
