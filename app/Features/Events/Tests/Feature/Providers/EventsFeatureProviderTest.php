<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Events\Contracts\EventAvailability;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\Contracts\PublicSchedule;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\Queries\EloquentEventAvailability;
use App\Features\Events\Models\Queries\EloquentEventCatalog;
use App\Features\Events\Models\Queries\EloquentEventsForVolunteer;
use App\Features\Events\Models\Queries\EloquentTieBreakParameterOptions;
use App\Features\Events\Models\Queries\PublicScheduleQuery;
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
    'event availability' => [EventAvailability::class, EloquentEventAvailability::class],
    'volunteer events' => [EventsForVolunteer::class, EloquentEventsForVolunteer::class],
    'tie-break options' => [TieBreakParameterOptions::class, EloquentTieBreakParameterOptions::class],
    'public schedule' => [PublicSchedule::class, PublicScheduleQuery::class],
]);

it('resolves the result guard to an implementation of the contract', function (): void {
    expect(app(EventResultGuard::class))->toBeInstanceOf(EventResultGuard::class);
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
