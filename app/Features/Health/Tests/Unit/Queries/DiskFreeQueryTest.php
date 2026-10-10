<?php

declare(strict_types=1);

use App\Features\Health\DTOs\DiskReadingData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\DiskFreeQuery;

it('reads the free space of the configured paths and shows the fullest one', function (): void {
    $card = new DiskFreeQuery(['Application' => __DIR__, 'Storage' => sys_get_temp_dir()])->card();

    expect($card->name)->toBe('Disk free')
        ->and($card->value)->toMatch('/^[\d,.]+ (B|KB|MB|GB|TB|PB) free \(\d+% used\)$/')
        ->and($card->detail)->toContain('Application: ')
        ->and($card->detail)->toContain('Storage: ')
        ->and($card->detail)->toContain('Warning at 80% used, critical at 90%.');
});

it('judges the usage against the warning and critical thresholds', function (int $warningAt, int $criticalAt, HealthStatus $expected): void {
    $card = new DiskFreeQuery(['Storage' => sys_get_temp_dir()], $warningAt, $criticalAt)->card();

    expect($card->status)->toBe($expected);
})->with([
    'thresholds nobody can reach' => [101, 101, HealthStatus::Ok],
    'warning reached' => [0, 101, HealthStatus::Warning],
    'critical reached' => [0, 0, HealthStatus::Critical],
]);

it('uses the documented thresholds by default', function (): void {
    expect(DiskFreeQuery::WARNING_AT_PERCENT)->toBe(80)
        ->and(DiskFreeQuery::CRITICAL_AT_PERCENT)->toBe(90);
});

it('is critical when a path cannot be read', function (): void {
    $card = new DiskFreeQuery(['Storage' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'no-such-folder-'.bin2hex(random_bytes(4))])->card();

    expect($card->value)->toBe('Unreadable')
        ->and($card->status)->toBe(HealthStatus::Critical)
        ->and($card->detail)->toContain('Storage');
});

it('is critical when no path is configured', function (): void {
    $card = new DiskFreeQuery([])->card();

    expect($card->value)->toBe('No path')
        ->and($card->status)->toBe(HealthStatus::Critical);
});

it('computes the used percentage from whole bytes', function (int $free, int $total, int $expected): void {
    expect(new DiskReadingData('Storage', $free, $total)->usedPercent())->toBe($expected);
})->with([
    'a quarter free' => [250, 1000, 75],
    'nothing free' => [0, 1000, 100],
    'everything free' => [1000, 1000, 0],
    'rounds down' => [201, 1000, 79],
    'more free than total' => [2000, 1000, 0],
    'no total' => [0, 0, 100],
]);
