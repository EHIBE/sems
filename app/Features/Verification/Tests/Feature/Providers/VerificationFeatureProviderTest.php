<?php

declare(strict_types=1);

use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Submissions\Models\Queries\NoRejectionReasons;
use App\Features\Verification\Actions\PurgeVerificationAction;
use App\Features\Verification\Filament\Coa\Pages\EventLifecyclePage;
use App\Features\Verification\Filament\Coa\Pages\ReviewPage;
use App\Features\Verification\Filament\Coa\Pages\ReviewQueuePage;
use App\Features\Verification\Filament\Ssg\Pages\VerificationActivityPage as SsgActivityPage;
use App\Features\Verification\Filament\Tvp\Pages\VerificationActivityPage as TvpActivityPage;
use App\Features\Verification\Models\Queries\EloquentRejectionReasons;
use App\Features\Verification\Providers\VerificationFeatureProvider;
use App\Shared\Rehearsal\RehearsalPurger;
use Filament\Facades\Filament;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

it('is listed in the bootstrap providers', function (): void {
    $registered = require base_path('bootstrap/providers.php');

    expect($registered)->toContain(VerificationFeatureProvider::class);
});

it('replaces the default rejection reasons of Submissions with its own', function (): void {
    $bound = resolve(RejectionReasons::class);

    expect($bound::class)->toBe(EloquentRejectionReasons::class);
    expect($bound::class)->not->toBe(NoRejectionReasons::class);
});

it('tags the purger for the rehearsal reset', function (): void {
    $classes = [];

    foreach (Container::getInstance()->tagged(RehearsalPurger::class) as $purger) {
        if (is_object($purger)) {
            $classes[] = $purger::class;
        }
    }

    expect($classes)->toContain(PurgeVerificationAction::class);
});

it('registers the scheduled commands', function (): void {
    $commands = array_keys(Artisan::all());

    expect($commands)->toContain('sems:verification:expire-claims', 'sems:verification:check-queue-age');
});

it('listens to result submissions', function (): void {
    expect(Container::getInstance()->make('events')->hasListeners(ResultSubmitted::class))->toBeTrue();
});

it('adds no API route, so no PWA token can reach a verification action', function (): void {
    $found = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (str_starts_with($route->uri(), 'api/') && str_contains(strtolower($route->uri()), 'verif')) {
            $found[] = $route->uri();
        }
    }

    expect($found)->toBe([]);
});

it('serves its pages from the right panels only', function (): void {
    $coa = array_values(Filament::getPanel('coa')->getPages());
    $ssg = array_values(Filament::getPanel('ssg')->getPages());
    $tvp = array_values(Filament::getPanel('tvp')->getPages());
    $jpg = array_values(Filament::getPanel('jpg')->getPages());

    expect($coa)->toContain(ReviewQueuePage::class, ReviewPage::class, EventLifecyclePage::class);
    expect($ssg)->toContain(SsgActivityPage::class);
    expect($tvp)->toContain(TvpActivityPage::class);
    expect($ssg)->not->toContain(ReviewQueuePage::class);
    expect($tvp)->not->toContain(ReviewQueuePage::class);
    expect($jpg)->not->toContain(ReviewQueuePage::class, SsgActivityPage::class, TvpActivityPage::class);
});
