<?php

declare(strict_types=1);

use App\Features\Health\DTOs\ReverbTargetData;
use App\Features\Health\Support\QuietCall;
use App\Features\Health\Support\ReverbProbe;
use App\Features\Health\Tests\Support\LocalListener;

it('reports a listening port as reachable', function (): void {
    $listener = LocalListener::open();

    expect(new ReverbProbe()->isReachable(new ReverbTargetData('127.0.0.1', $listener->port(), true)))->toBeTrue();

    $listener->close();
});

it('reports a closed port as unreachable without raising a warning', function (): void {
    $listener = LocalListener::open();
    $port = $listener->port();
    $listener->close();

    expect(new ReverbProbe()->isReachable(new ReverbTargetData('127.0.0.1', $port, true)))->toBeFalse();
});

it('reports a host that does not resolve as unreachable', function (): void {
    expect(new ReverbProbe()->isReachable(new ReverbTargetData('no-such-host.invalid', 8080, true)))->toBeFalse();
});

it('limits the wait to one second', function (): void {
    expect(ReverbProbe::TIMEOUT_SECONDS)->toBe(1.0);
});

it('writes the address of the target as host and port', function (): void {
    expect(new ReverbTargetData('127.0.0.1', 8080, true)->address())->toBe('127.0.0.1:8080');
});

it('passes the result of a quiet call through and keeps the caller error handler', function (): void {
    $seen = [];
    set_error_handler(static function (int $level, string $message) use (&$seen): bool {
        $seen[] = $message;

        return true;
    });

    $result = QuietCall::run(static function (): string {
        trigger_error('inside the quiet call', E_USER_WARNING);

        return 'done';
    });

    trigger_error('after the quiet call', E_USER_WARNING);
    restore_error_handler();

    expect($result)->toBe('done')
        ->and($seen)->toBe(['after the quiet call']);
});

it('restores the error handler when the quiet call throws', function (): void {
    $seen = [];
    set_error_handler(static function (int $level, string $message) use (&$seen): bool {
        $seen[] = $message;

        return true;
    });

    try {
        QuietCall::run(static function (): never {
            throw new RuntimeException('failed');
        });
    } catch (RuntimeException) {
        trigger_error('after the failure', E_USER_WARNING);
    }

    restore_error_handler();

    expect($seen)->toBe(['after the failure']);
});
