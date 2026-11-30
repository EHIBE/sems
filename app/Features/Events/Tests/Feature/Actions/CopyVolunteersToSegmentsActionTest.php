<?php

declare(strict_types=1);

use App\Features\Events\Actions\CopyVolunteersToSegmentsAction;
use App\Features\Events\DTOs\CopyVolunteersData;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;

/**
 * @return array{0: Event, 1: Event, 2: Event}
 */
function pageantForVolunteers(): array
{
    $pageant = Event::factory()->pageant()->create();

    return [
        $pageant,
        Event::factory()->segmentOf($pageant, '40.00')->create(),
        Event::factory()->segmentOf($pageant, '60.00')->create(),
    ];
}

it('adds the chosen volunteers to every chosen segment and keeps the volunteers already there', function (): void {
    [$pageant, $talent, $final] = pageantForVolunteers();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::query()->create(['event_id' => $talent->id, 'user_id' => $vic->id, 'is_primary' => true]);

    $added = app(CopyVolunteersToSegmentsAction::class)->execute(Support::actor(Role::Tabulator), new CopyVolunteersData($pageant->id, [$vic->id, $dan->id], [$talent->id, $final->id]));

    expect($added)->toBe(3)
        ->and(VolunteerAssignment::query()->where('event_id', $talent->id)->orderBy('user_id')->pluck('is_primary', 'user_id')->all())->toBe([$vic->id => true, $dan->id => false])
        ->and(VolunteerAssignment::query()->where('event_id', $final->id)->count())->toBe(2)
        ->and(Support::audit('event.updated'))->toHaveCount(2);
});

it('adds nothing when every volunteer is already assigned', function (): void {
    [$pageant, $talent] = pageantForVolunteers();
    $vic = UserFactory::new()->volunteer()->createOne();
    $input = new CopyVolunteersData($pageant->id, [$vic->id], [$talent->id]);
    $action = app(CopyVolunteersToSegmentsAction::class);

    $action->execute(Support::actor(Role::Tabulator), $input);

    expect($action->execute(Support::actor(Role::Tabulator), $input))->toBe(0);
});

it('refuses a segment of another pageant, a plain event and a deactivated volunteer', function (): void {
    [$pageant, $talent] = pageantForVolunteers();
    [, $foreign] = pageantForVolunteers();
    $vic = UserFactory::new()->volunteer()->createOne();
    $gone = UserFactory::new()->volunteer()->inactive()->createOne();
    $action = app(CopyVolunteersToSegmentsAction::class);
    $tabulator = Support::actor(Role::Tabulator);

    expect(fn (): int => $action->execute($tabulator, new CopyVolunteersData($pageant->id, [$vic->id], [$foreign->id])))
        ->toThrow(InvalidSegmentException::class, 'Choose one or more segments of this pageant.')
        ->and(fn (): int => $action->execute($tabulator, new CopyVolunteersData($talent->id, [$vic->id], [$talent->id])))
        ->toThrow(InvalidSegmentException::class)
        ->and(fn (): int => $action->execute($tabulator, new CopyVolunteersData($pageant->id, [$gone->id], [$talent->id])))
        ->toThrow(EventValidationException::class);

    expect(VolunteerAssignment::query()->count())->toBe(0);
});

it('refuses roles that do not assign volunteers', function (Role $role): void {
    [$pageant, $talent] = pageantForVolunteers();
    $vic = UserFactory::new()->volunteer()->createOne();

    expect(fn (): int => app(CopyVolunteersToSegmentsAction::class)->execute(Support::actor($role), new CopyVolunteersData($pageant->id, [$vic->id], [$talent->id])))
        ->toThrow(ForbiddenException::class);

    expect(Support::audit('auth.denied'))->toHaveCount(1);
})->with([
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('rolls back every segment when an audit row fails', function (): void {
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);
    [$pageant, $talent, $final] = pageantForVolunteers();
    $vic = UserFactory::new()->volunteer()->createOne();

    expect(fn (): int => app(CopyVolunteersToSegmentsAction::class)->execute(Support::actor(Role::Tabulator), new CopyVolunteersData($pageant->id, [$vic->id], [$talent->id, $final->id])))
        ->toThrow(RuntimeException::class);

    expect(VolunteerAssignment::query()->count())->toBe(0);
});
