<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\Queries\EloquentEventCatalog;
use App\Features\Events\Models\Queries\EloquentEventsForVolunteer;
use App\Features\Events\Models\Queries\EloquentTieBreakParameterOptions;
use App\Features\Events\Models\Queries\NoEventResults;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Policies\EventEntryPolicy;
use App\Features\Events\Policies\EventPolicy;
use App\Features\Events\Policies\EventSessionPolicy;
use App\Features\Events\Policies\PointsTablePolicy;
use App\Features\Events\Policies\VolunteerAssignmentPolicy;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

it('binds the contracts of Events and the tie-break option contract of Editions', function (string $contract, string $implementation): void {
    Support::useEdition(Support::edition());

    /** @var class-string $expected */
    $expected = $implementation;

    expect(app($contract))->toBeInstanceOf($expected);
})->with([
    'event catalog' => [EventCatalog::class, EloquentEventCatalog::class],
    'volunteer events' => [EventsForVolunteer::class, EloquentEventsForVolunteer::class],
    'tie-break options' => [TieBreakParameterOptions::class, EloquentTieBreakParameterOptions::class],
]);

it('binds the result guard to the default that reports no results until Submissions rebinds it', function (): void {
    $guard = app(EventResultGuard::class);

    expect($guard)->toBeInstanceOf(NoEventResults::class)
        ->and($guard->hasResults(1))->toBeFalse()
        ->and($guard->hasResults(PHP_INT_MAX))->toBeFalse();
});

it('registers the matching policy for each model of Events', function (string $model, string $policy): void {
    expect(Gate::getPolicyFor($model) instanceof $policy)->toBeTrue();
})->with([
    'events' => [Event::class, EventPolicy::class],
    'sessions' => [EventSession::class, EventSessionPolicy::class],
    'entries' => [EventEntry::class, EventEntryPolicy::class],
    'points table' => [PointsTableRow::class, PointsTablePolicy::class],
    'volunteer assignments' => [VolunteerAssignment::class, VolunteerAssignmentPolicy::class],
]);

it('registers the volunteer assignments route in the api group', function (): void {
    $route = Route::getRoutes()->getByName('api.volunteer.assignments');

    expect($route)->not->toBeNull()
        ->and($route?->uri())->toBe('api/v1/volunteer/assignments')
        ->and($route?->methods())->toContain('GET');
});
