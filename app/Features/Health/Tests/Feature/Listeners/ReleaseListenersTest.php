<?php

declare(strict_types=1);

use App\Features\Health\Listeners\RecordReleaseCompleted;
use App\Features\Health\Listeners\RecordStandingsRecomputed;
use App\Features\Health\Support\HealthCacheKeys;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Events\StandingsRecomputed;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

it('stores the time of a completed release for its edition', function (): void {
    event(new ReleaseCompleted(3, 12, 2, CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')));

    expect(Cache::get(HealthCacheKeys::releaseCompleted(3)))->toBe(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')->getTimestamp())
        ->and(Cache::has(HealthCacheKeys::releaseCompleted(4)))->toBeFalse();
});

it('keeps only the latest release time', function (): void {
    event(new ReleaseCompleted(3, 12, 2, CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')));
    event(new ReleaseCompleted(3, 13, 1, CarbonImmutable::parse('2026-12-14 07:30:00', 'UTC')));

    expect(Cache::get(HealthCacheKeys::releaseCompleted(3)))->toBe(CarbonImmutable::parse('2026-12-14 07:30:00', 'UTC')->getTimestamp());
});

it('stores the time of the latest standings recompute for its edition', function (): void {
    event(new StandingsRecomputed(3, StandingView::Released, 55, CarbonImmutable::parse('2026-12-14 05:45:00', 'UTC'), true));

    expect(Cache::get(HealthCacheKeys::standingsRecomputed(3)))->toBe(CarbonImmutable::parse('2026-12-14 05:45:00', 'UTC')->getTimestamp())
        ->and(Cache::has(HealthCacheKeys::standingsRecomputed(4)))->toBeFalse();
});

it('records the recompute of every standing view', function (StandingView $view): void {
    event(new StandingsRecomputed(3, $view, 55, CarbonImmutable::parse('2026-12-14 05:45:00', 'UTC'), false));

    expect(Cache::has(HealthCacheKeys::standingsRecomputed(3)))->toBeTrue();
})->with([StandingView::Official, StandingView::Projected, StandingView::Released]);

it('listens to both events and queues its work', function (): void {
    expect(Event::hasListeners(ReleaseCompleted::class))->toBeTrue()
        ->and(Event::hasListeners(StandingsRecomputed::class))->toBeTrue()
        ->and(new ReflectionClass(RecordReleaseCompleted::class)->implementsInterface(ShouldQueue::class))->toBeTrue()
        ->and(new ReflectionClass(RecordStandingsRecomputed::class)->implementsInterface(ShouldQueue::class))->toBeTrue();
});
