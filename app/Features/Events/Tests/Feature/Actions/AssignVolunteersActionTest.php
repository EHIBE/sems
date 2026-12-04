<?php

declare(strict_types=1);

use App\Features\Events\Actions\AssignVolunteersAction;
use App\Features\Events\DTOs\AssignedVolunteerData;
use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\DTOs\VolunteerInputData;
use App\Features\Events\Events\VolunteerAssignmentChanged;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Database\Factories\RoundFactory;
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
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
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
            ['user_id' => $vic->id, 'round_id' => null, 'is_primary' => true],
            ['user_id' => $dan->id, 'round_id' => null, 'is_primary' => false],
        ]]);
});

it('accepts a set without a primary volunteer', function (): void {
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();

    app(AssignVolunteersAction::class)->execute(Support::actor(Role::Tabulator), volunteersInput($event->id, [$vic->id => false]));

    expect(assignedFlags($event->id))->toBe([$vic->id => false]);
});

it('moves the primary flag to another volunteer without breaking the one-primary key', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true, $dan->id => false]));

    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => false, $dan->id => true]));

    expect(assignedFlags($event->id))->toBe([$vic->id => false, $dan->id => true]);
});

it('removes volunteers that are left out and adds new ones', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();
    $eve = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true, $dan->id => false]));

    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$dan->id => false, $eve->id => true]));

    expect(assignedFlags($event->id))->toBe([$dan->id => false, $eve->id => true]);
    expect(Support::audit())->toHaveCount(2);
});

it('writes and audits nothing when the set does not change', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    expect(Support::audit())->toHaveCount(1);
});

it('clears all assignments when the set is empty', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    $assigned = app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, []));

    expect($assigned)->toBe([]);
    expect(assignedFlags($event->id))->toBe([]);
});

it('keeps a volunteer that was deactivated after the assignment', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));
    $vic->forceFill(['active' => false])->save();

    app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    expect(assignedFlags($event->id))->toBe([$vic->id => true]);
});

it('rejects an invalid volunteer set and keeps the previous assignments', function (Closure $flags, string $message): void {
    $event = Event::factory()->createOne();
    $kept = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($kept->id)->createOne();
    $other = UserFactory::new()->volunteer()->createOne();
    $inactive = UserFactory::new()->volunteer()->inactive()->createOne();
    $staff = UserFactory::new()->tabulator()->createOne();
    $actor = Support::actor(Role::Tabulator);

    /** @var AssignVolunteersData $input */
    $input = $flags($other->id, $inactive->id, $staff->id, $event->id);

    $attempt = fn (): mixed => app(AssignVolunteersAction::class)->execute($actor, $input);

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemDetail())->toBe($message)
        ->and($exception->problemExtensions())->toHaveKey('errors.volunteers');
    expect(assignedFlags($event->id))->toBe([$kept->id => false]);
    expect(Support::audit())->toBe([]);
})->with([
    'two primary volunteers' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => volunteersInput($event, [$other => true, $inactive => true]), 'Only one volunteer can be the primary volunteer of a round or of the whole event.'],
    'the same volunteer twice' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => new AssignVolunteersData($event, [new VolunteerInputData($other), new VolunteerInputData($other)]), 'A volunteer can be assigned to the same round, or to the whole event, only once.'],
    'an unknown user' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => volunteersInput($event, [9999 => false]), 'A selected volunteer does not exist.'],
    'a staff account' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => volunteersInput($event, [$staff => false]), 'A selected volunteer does not exist.'],
    'a newly assigned deactivated volunteer' => [fn (int $other, int $inactive, int $staff, int $event): AssignVolunteersData => volunteersInput($event, [$inactive => false]), 'A deactivated volunteer cannot be assigned to an event.'],
]);

it('lets only the COA member assign volunteers and audits the refusals', function (Role $role): void {
    $event = Event::factory()->createOne();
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
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('reports an unknown event as not found', function (): void {
    $vic = UserFactory::new()->volunteer()->createOne();

    $attempt = fn (): mixed => app(AssignVolunteersAction::class)->execute(Support::actor(Role::Tabulator), volunteersInput(999, [$vic->id => true]));

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('rolls the assignments back when the audit row cannot be written', function (): void {
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    $actor = Support::actor(Role::Tabulator);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(AssignVolunteersAction::class)->execute($actor, volunteersInput($event->id, [$vic->id => true]));

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    expect(assignedFlags($event->id))->toBe([]);
});

it('assigns one volunteer to two rounds and another to a later round, each with its own primary', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $round1 = RoundFactory::new()->forEvent($event->id)->inSequence(1)->createOne();
    $round2 = RoundFactory::new()->forEvent($event->id)->inSequence(2)->createOne();
    $round3 = RoundFactory::new()->forEvent($event->id)->inSequence(3)->createOne();
    $ana = UserFactory::new()->volunteer()->createOne(['name' => 'Ana Lim']);
    $ben = UserFactory::new()->volunteer()->createOne(['name' => 'Ben Uy']);

    $assigned = app(AssignVolunteersAction::class)->execute($actor, new AssignVolunteersData($event->id, [
        new VolunteerInputData($ana->id, true, $round1->id),
        new VolunteerInputData($ana->id, true, $round2->id),
        new VolunteerInputData($ben->id, true, $round3->id),
    ]));

    expect(array_map(static fn (AssignedVolunteerData $volunteer): array => [$volunteer->roundId, $volunteer->userId, $volunteer->isPrimary], $assigned))->toBe([
        [$round1->id, $ana->id, true],
        [$round2->id, $ana->id, true],
        [$round3->id, $ben->id, true],
    ])
        ->and(VolunteerAssignment::query()->orderBy('round_id')->pluck('round_id')->all())->toBe([$round1->id, $round2->id, $round3->id])
        ->and(Support::audit()[0]['after'])->toBe(['volunteers' => [
            ['user_id' => $ana->id, 'round_id' => $round1->id, 'is_primary' => true],
            ['user_id' => $ana->id, 'round_id' => $round2->id, 'is_primary' => true],
            ['user_id' => $ben->id, 'round_id' => $round3->id, 'is_primary' => true],
        ]]);
});

it('keeps a whole-event assignment beside round assignments and removes only the round that is dropped', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $round1 = RoundFactory::new()->forEvent($event->id)->inSequence(1)->createOne();
    $round2 = RoundFactory::new()->forEvent($event->id)->inSequence(2)->createOne();
    $ana = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($ana->id)->primary()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($ana->id)->forRound($round1->id)->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($ana->id)->forRound($round2->id)->createOne();

    app(AssignVolunteersAction::class)->execute($actor, new AssignVolunteersData($event->id, [
        new VolunteerInputData($ana->id, true),
        new VolunteerInputData($ana->id, false, $round1->id),
    ]));

    expect(VolunteerAssignment::query()->orderBy('id')->get(['round_id', 'is_primary'])->map(fn (VolunteerAssignment $row): array => [$row->round_id, $row->is_primary])->all())
        ->toBe([[null, true], [$round1->id, false]])
        ->and(Support::audit()[0]['before'])->toBe(['volunteers' => [
            ['user_id' => $ana->id, 'round_id' => null, 'is_primary' => true],
            ['user_id' => $ana->id, 'round_id' => $round1->id, 'is_primary' => false],
            ['user_id' => $ana->id, 'round_id' => $round2->id, 'is_primary' => false],
        ]]);
});

it('refuses a round of another event and two primaries for one round', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $round = RoundFactory::new()->forEvent($event->id)->inSequence(1)->createOne();
    $foreign = RoundFactory::new()->forEvent(Event::factory()->createOne()->id)->inSequence(1)->createOne();
    $ana = UserFactory::new()->volunteer()->createOne();
    $ben = UserFactory::new()->volunteer()->createOne();
    $assign = app(AssignVolunteersAction::class);

    $foreignRound = Thrown::by(fn (): mixed => $assign->execute($actor, new AssignVolunteersData($event->id, [new VolunteerInputData($ana->id, false, $foreign->id)])), EventValidationException::class);
    $twoPrimaries = Thrown::by(fn (): mixed => $assign->execute($actor, new AssignVolunteersData($event->id, [
        new VolunteerInputData($ana->id, true, $round->id),
        new VolunteerInputData($ben->id, true, $round->id),
    ])), EventValidationException::class);

    expect($foreignRound->getMessage())->toBe('A volunteer can be assigned only to a round of this event.')
        ->and($twoPrimaries->getMessage())->toBe('Only one volunteer can be the primary volunteer of a round or of the whole event.')
        ->and(VolunteerAssignment::query()->count())->toBe(0);
});

it('reads one form row with several rounds as one assignment per round and no rounds as the whole event', function (): void {
    $input = AssignVolunteersData::fromForm(7, [
        ['user_id' => '3', 'round_ids' => ['11', 12], 'is_primary' => true],
        ['user_id' => 4, 'round_ids' => []],
    ]);

    expect($input->volunteers)->toEqual([
        new VolunteerInputData(3, true, 11),
        new VolunteerInputData(3, true, 12),
        new VolunteerInputData(4, false),
    ]);
    expect(fn (): AssignVolunteersData => AssignVolunteersData::fromForm(7, [['user_id' => 3, 'round_ids' => ['x']]]))
        ->toThrow(EventValidationException::class);
});

it('announces one assignment change for each volunteer whose assignments were added or removed and none when nothing changed', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();
    Illuminate\Support\Facades\Event::fake([VolunteerAssignmentChanged::class]);
    $action = app(AssignVolunteersAction::class);

    $action->execute($actor, volunteersInput($event->id, [$vic->id => true, $dan->id => false]));
    $action->execute($actor, volunteersInput($event->id, [$vic->id => true, $dan->id => false]));
    $action->execute($actor, volunteersInput($event->id, [$vic->id => false, $dan->id => true]));
    $action->execute($actor, volunteersInput($event->id, [$vic->id => false]));

    $announced = [];

    Illuminate\Support\Facades\Event::assertDispatchedTimes(VolunteerAssignmentChanged::class, 3);
    Illuminate\Support\Facades\Event::assertDispatched(VolunteerAssignmentChanged::class, function (VolunteerAssignmentChanged $change) use ($dan, &$announced): bool {
        $announced[] = [$change->volunteerUserId === $dan->id, $change->wholeEventAdded, $change->wholeEventRemoved];

        return true;
    });
    expect($announced)->toBe([[false, true, false], [true, true, false], [true, false, true]]);
});

it('lists the rounds added to a volunteer in the one announcement of the save', function (): void {
    $actor = Support::actor(Role::Tabulator);
    $event = Event::factory()->createOne();
    $first = RoundFactory::new()->forEvent($event->id)->createOne();
    $second = RoundFactory::new()->forEvent($event->id)->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    Illuminate\Support\Facades\Event::fake([VolunteerAssignmentChanged::class]);

    app(AssignVolunteersAction::class)->execute($actor, new AssignVolunteersData($event->id, [
        new VolunteerInputData($vic->id, false, $first->id),
        new VolunteerInputData($vic->id, false, $second->id),
    ]));

    Illuminate\Support\Facades\Event::assertDispatchedTimes(VolunteerAssignmentChanged::class, 1);
    Illuminate\Support\Facades\Event::assertDispatched(
        VolunteerAssignmentChanged::class,
        fn (VolunteerAssignmentChanged $change): bool => $change->addedRoundIds === [$first->id, $second->id] && ! $change->wholeEventAdded,
    );
});
