<?php

declare(strict_types=1);

use App\Features\Events\Actions\AssignVolunteersAction;
use App\Features\Events\DTOs\AssignedVolunteerData;
use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\DTOs\VolunteerInputData;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

/**
 * @param  array<int, bool>  $flags
 */
function volunteersInput(int $eventId, array $flags): AssignVolunteersData
{
    $volunteers = [];

    foreach ($flags as $userId => $isPrimary) {
        $volunteers[] = new VolunteerInputData($userId, $isPrimary);
    }

    return new AssignVolunteersData($eventId, $volunteers);
}

/**
 * @return array<int, bool>
 */
function assignedFlags(int $eventId): array
{
    $flags = [];

    foreach (VolunteerAssignment::query()->where('event_id', $eventId)->orderBy('user_id')->get(['id', 'event_id', 'user_id', 'is_primary']) as $assignment) {
        $flags[$assignment->user_id] = $assignment->is_primary;
    }

    return $flags;
}

it('assigns volunteers to an event with one primary and audits it', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Reyes', 'username' => 'vic']);
    $dan = UserFactory::new()->volunteer()->createOne(['name' => 'Dan Cruz', 'username' => 'dan']);

    $assigned = app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true, $dan->id => false]));

    expect($assigned)->toHaveCount(2)
        ->and($assigned[0])->toBeInstanceOf(AssignedVolunteerData::class)
        ->and(array_map(fn (AssignedVolunteerData $volunteer): string => $volunteer->name, $assigned))->toBe(['Dan Cruz', 'Vic Reyes'])
        ->and($assigned[1]->isPrimary)->toBeTrue()
        ->and($assigned[1]->username)->toBe('vic');
    expect(assignedFlags($event->id))->toBe([$vic->id => true, $dan->id => false]);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['subject_type'])->toBe('event')
        ->and($audit[0]['subject_id'])->toBe($event->id)
        ->and($audit[0]['edition_id'])->toBe($event->edition_id)
        ->and($audit[0]['before'])->toBe(['volunteers' => []])
        ->and($audit[0]['after'])->toBe(['volunteers' => [
            ['user_id' => $vic->id, 'is_primary' => true],
            ['user_id' => $dan->id, 'is_primary' => false],
        ]]);
});

it('accepts a set without a primary volunteer', function (): void {
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();

    app(AssignVolunteersAction::class)->execute(Support::actor(Role::SsgOfficer), volunteersInput($event->id, [$vic->id => false]));

    expect(assignedFlags($event->id))->toBe([$vic->id => false]);
});

it('moves the primary flag to another volunteer without breaking the one-primary key', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true, $dan->id => false]));

    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => false, $dan->id => true]));

    expect(assignedFlags($event->id))->toBe([$vic->id => false, $dan->id => true]);
});

it('removes volunteers that are left out and adds new ones', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();
    $eve = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true, $dan->id => false]));

    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$dan->id => false, $eve->id => true]));

    expect(assignedFlags($event->id))->toBe([$dan->id => false, $eve->id => true]);
    expect(Support::audit())->toHaveCount(2);
});

it('writes and audits nothing when the set does not change', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    expect(Support::audit())->toHaveCount(1);
});

it('clears all assignments when the set is empty', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    $assigned = app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, []));

    expect($assigned)->toBe([]);
    expect(assignedFlags($event->id))->toBe([]);
});

it('keeps a volunteer that was deactivated after the assignment', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));
    $vic->forceFill(['active' => false])->save();

    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    expect(assignedFlags($event->id))->toBe([$vic->id => true]);
});

it('rejects an invalid volunteer set and keeps the previous assignments', function (Closure $flags, string $message): void {
    $event = Event::factory()->create();
    $kept = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($kept->id)->create();
    $other = UserFactory::new()->volunteer()->createOne();
    $inactive = UserFactory::new()->volunteer()->inactive()->createOne();
    $staff = UserFactory::new()->coaMember()->createOne();
    $actor = Support::actor(Role::SsgOfficer);

    /** @var AssignVolunteersData $input */
    $input = $flags($other->id, $inactive->id, $staff->id, $event->id);

    $attempt = fn (): mixed => app(AssignVolunteersAction::class)->execute($actor, $input);

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemDetail())->toBe($message)
        ->and($exception->problemExtensions())->toHaveKey('errors.volunteers');
    expect(assignedFlags($event->id))->toBe([$kept->id => false]);
    expect(Support::audit())->toBe([]);
})->with([
    'two primary volunteers' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => volunteersInput($event, [$other => true, $inactive => true]), 'Only one volunteer can be the primary volunteer of an event.'],
    'the same volunteer twice' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => new AssignVolunteersData($event, [new VolunteerInputData($other), new VolunteerInputData($other)]), 'A volunteer can be assigned to an event only once.'],
    'an unknown user' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => volunteersInput($event, [9999 => false]), 'A selected volunteer does not exist.'],
    'a staff account' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => volunteersInput($event, [$staff => false]), 'A selected volunteer does not exist.'],
    'a newly assigned deactivated volunteer' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => volunteersInput($event, [$inactive => false]), 'A deactivated volunteer cannot be assigned to an event.'],
]);

it('lets only the SSG officer assign volunteers and audits the refusals', function (Role $role): void {
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    $actor = Support::actor($role);

    $attempt = fn (): mixed => app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    expect($attempt)->toThrow(ForbiddenException::class);
    expect(assignedFlags($event->id))->toBe([]);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['reason'])->toBe('events.assignments.save');
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('reports an unknown event as not found', function (): void {
    $vic = UserFactory::new()->volunteer()->createOne();

    $attempt = fn (): mixed => app(AssignVolunteersAction::class)->execute(Support::actor(Role::SsgOfficer), volunteersInput(999, [$vic->id => true]));

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('rolls the assignments back when the audit row cannot be written', function (): void {
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    $actor = Support::actor(Role::SsgOfficer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    expect(assignedFlags($event->id))->toBe([]);
});
