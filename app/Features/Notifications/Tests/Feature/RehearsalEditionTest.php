<?php

declare(strict_types=1);

use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Notifications\Tests\Support\Plans;
use Illuminate\Notifications\DatabaseNotification;

it('marks the notifications of a rehearsal edition as rehearsal', function (): void {
    $rehearsal = MatrixWorld::create(rehearsal: true);

    expect(Plans::plan(Plans::compose($rehearsal->event('result_approved')), 'tabulator')->isRehearsal)->toBeTrue();
});

it('marks the notifications of a real edition as real', function (): void {
    $real = MatrixWorld::create();

    expect(Plans::plan(Plans::compose($real->event('result_approved')), 'tabulator')->isRehearsal)->toBeFalse();
});

it('delivers a rehearsal notification in app on the database and the private channels', function (): void {
    $world = MatrixWorld::create(rehearsal: true);
    $broadcaster = NotificationWorld::recordBroadcasts();

    event($world->event('result_approved'));

    expect(DatabaseNotification::query()->count())->toBe(4);
    expect($broadcaster->channelNames())->toContain('private-role.tabulator.'.$world->editionId);
});

it('logs no external channel attempt for a rehearsal edition', function (): void {
    $world = MatrixWorld::create(rehearsal: true);
    NotificationWorld::recordBroadcasts();

    event($world->event('result_approved'));

    $channels = [];

    foreach (NotificationLogEntry::query()->get() as $entry) {
        $channels[$entry->channel->value] = true;
    }

    $names = array_keys($channels);
    sort($names);

    expect($names)->toBe(['database', 'reverb']);
    expect(NotificationLogEntry::query()->where('status', DeliveryStatus::Skipped->value)->count())->toBe(0);
});
