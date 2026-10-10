<?php

declare(strict_types=1);

use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Support\ChannelPolicy;

it('lets every channel through for a real edition', function (NotificationChannel $channel): void {
    expect(new ChannelPolicy()->permits($channel, false))->toBeTrue();
})->with(NotificationChannel::cases());

it('lets the in-app channels through for a rehearsal edition', function (NotificationChannel $channel): void {
    expect(new ChannelPolicy()->permits($channel, true))->toBeTrue();
})->with([NotificationChannel::Database, NotificationChannel::Reverb]);

it('never lets an external channel through for a rehearsal edition', function (NotificationChannel $channel): void {
    expect($channel->isExternal())->toBeTrue();
    expect(new ChannelPolicy()->permits($channel, true))->toBeFalse();
})->with([NotificationChannel::WebPush, NotificationChannel::Telegram, NotificationChannel::Messenger, NotificationChannel::Email]);

it('classifies exactly the documented MVP channels as in-app', function (): void {
    $inApp = array_values(array_filter(
        NotificationChannel::cases(),
        static fn (NotificationChannel $channel): bool => ! $channel->isExternal(),
    ));

    expect($inApp)->toBe([NotificationChannel::Database, NotificationChannel::Reverb]);
});
