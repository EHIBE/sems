<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\ReleaseLagQuery;
use App\Features\Health\Tests\Support\FixedEditions;
use App\Features\Health\Tests\Support\FixedReleasableResults;
use App\Features\Health\Tests\Support\FixedSettings;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Carbon\CarbonImmutable;

function healthReleaseLagCard(CurrentEdition $editions, FixedReleasableResults $releasable, ?SettingsReader $settings = null): HealthCardData
{
    return new ReleaseLagQuery(
        $editions,
        $releasable,
        $settings ?? new FixedSettings,
        HealthWorld::clock(),
        HealthWorld::display(),
    )->card();
}

function healthReleaseDue(int $secondsAgo): FixedReleasableResults
{
    return new FixedReleasableResults(HealthWorld::ago($secondsAgo));
}

it('is ok and says so when no real edition is active', function (): void {
    $releasable = new FixedReleasableResults(HealthWorld::ago(3600));

    $card = healthReleaseLagCard(FixedEditions::none(), $releasable);

    expect($card->name)->toBe('Release lag')
        ->and($card->value)->toBe('No active edition')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($releasable->asked)->toBe([]);
});

it('is on time when no approved result is waiting', function (): void {
    $card = healthReleaseLagCard(FixedEditions::withActive(), new FixedReleasableResults(null));

    expect($card->value)->toBe('On time')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('5 minutes');
});

it('asks the submissions contract about the active edition at the current time', function (): void {
    $releasable = new FixedReleasableResults(null);

    healthReleaseLagCard(FixedEditions::withActive(7), $releasable);

    expect($releasable->asked)->toHaveCount(1)
        ->and($releasable->asked[0][0])->toBe(7)
        ->and($releasable->asked[0][1]->equalTo(HealthWorld::now()))->toBeTrue();
});

it('reports the lag in minutes and judges it against the threshold', function (int $lagSeconds, string $value, HealthStatus $expected): void {
    $card = healthReleaseLagCard(FixedEditions::withActive(), healthReleaseDue($lagSeconds));

    expect($card->value)->toBe($value)
        ->and($card->status)->toBe($expected);
})->with([
    'a release just due' => [20, 'Releasing now', HealthStatus::Ok],
    'two minutes late' => [120, '2 min late', HealthStatus::Ok],
    'one second short of the threshold' => [299, '4 min late', HealthStatus::Ok],
    'exactly the threshold' => [300, '5 min late', HealthStatus::Ok],
    'one second over the threshold' => [301, '5 min late', HealthStatus::Critical],
    'an hour late' => [3600, '60 min late', HealthStatus::Critical],
]);

it('reads the threshold from the settings', function (): void {
    $setting = FixedSettings::threshold(SettingKey::HealthReleaseLagMinutes, 20);

    $card = healthReleaseLagCard(FixedEditions::withActive(), healthReleaseDue(900), $setting);

    expect($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('20 minutes');
});

it('treats a due time in the future as no lag', function (): void {
    $releasable = new FixedReleasableResults(CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'));

    $card = healthReleaseLagCard(FixedEditions::withActive(), $releasable);

    expect($card->value)->toBe('Releasing now')
        ->and($card->status)->toBe(HealthStatus::Ok);
});

it('shows when the oldest waiting release was due', function (): void {
    $card = healthReleaseLagCard(FixedEditions::withActive(), healthReleaseDue(600));

    expect($card->detail)->toContain('14 Dec 2026 13:50');
});
