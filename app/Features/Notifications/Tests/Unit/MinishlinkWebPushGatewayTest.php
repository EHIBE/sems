<?php

declare(strict_types=1);

use App\Features\Notifications\DTOs\PushTarget;
use App\Features\Notifications\Support\MinishlinkWebPushGateway;
use App\Features\Notifications\Support\PushEndpoint;
use App\Features\Notifications\Support\WebPushConfig;
use Illuminate\Config\Repository;

it('accepts only browser push service hosts on port 443', function (string $endpoint, bool $allowed): void {
    expect(PushEndpoint::isAllowed($endpoint))->toBe($allowed);
})->with([
    'google' => ['https://fcm.googleapis.com/fcm/send/abc', true],
    'mozilla' => ['https://updates.push.services.mozilla.com/wpush/v2/abc', true],
    'apple' => ['https://web.push.apple.com/abc', true],
    'windows' => ['https://wns2-par02p.notify.windows.com/w/?token=abc', true],
    'loopback' => ['https://127.0.0.1/abc', false],
    'lookalike host' => ['https://fcm.googleapis.com.evil.example/abc', false],
    'suffix without a dot' => ['https://evilpush.apple.com.example/abc', false],
    'other port' => ['https://fcm.googleapis.com:8443/abc', false],
    'credentials' => ['https://user@fcm.googleapis.com/abc', false],
    'plain http' => ['http://fcm.googleapis.com/abc', false],
]);

it('drops a stored subscription it must not call without sending anything', function (): void {
    $report = new MinishlinkWebPushGateway(new WebPushConfig(new Repository))->send(new PushTarget('https://127.0.0.1/abc', str_repeat('B', 87), str_repeat('a', 22)), '{}');

    expect($report->delivered)->toBeFalse()
        ->and($report->expired)->toBeTrue();
});
