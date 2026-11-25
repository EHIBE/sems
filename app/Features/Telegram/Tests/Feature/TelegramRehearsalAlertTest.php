<?php

declare(strict_types=1);

use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Support\ChannelPolicy;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Telegram\Tests\Support\TelegramSettings;
use App\Features\Telegram\Tests\Support\TelegramWorld;
use Illuminate\Support\Facades\Http;

it('skips every group of a rehearsal edition and sends nothing', function (): void {
    $rehearsal = MatrixWorld::create(rehearsal: true);
    TelegramWorld::boot('2026-12-14 06:00:00');
    TelegramSettings::use();
    NotificationWorld::recordBroadcasts();

    event($rehearsal->event('result_submitted'));

    Http::assertNothingSent();

    $rows = NotificationLogEntry::query()->where('channel', 'telegram')->orderBy('recipient_type')->get();

    expect($rows->pluck('recipient_type')->all())->toBe(['telegram.organizer', 'telegram.publication', 'telegram.tabulator'])
        ->and($rows->pluck('status')->map->value->unique()->all())->toBe(['skipped'])
        ->and($rows->pluck('error')->unique()->all())->toBe([ChannelPolicy::REHEARSAL_REASON]);
});
