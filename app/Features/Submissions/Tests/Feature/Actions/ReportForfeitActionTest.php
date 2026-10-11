<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\ReportForfeitAction;
use App\Features\Submissions\DTOs\ReportForfeitData;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Events\ForfeitReported;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\Problems;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

it('records the report as reported, audits it and tells the staff', function (): void {
    Event::fake([ForfeitReported::class]);
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $report = app(ReportForfeitAction::class)->execute($volunteer, new ReportForfeitData($event->eventId, $event->entryIds[2], '  CHS did not arrive after the third call  '));

    expect($report->eventId)->toBe($event->eventId)
        ->and($report->eventEntryId)->toBe($event->entryIds[2])
        ->and($report->reportedBy)->toBe($volunteer->id)
        ->and($report->reason)->toBe('CHS did not arrive after the third call')
        ->and($report->status)->toBe(ForfeitReportStatus::Reported);

    $audit = AuditRows::all('forfeit.reported');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($volunteer->id)
        ->and($audit[0]['subject_type'])->toBe('forfeit_report')
        ->and($audit[0]['subject_id'])->toBe($report->id)
        ->and($audit[0]['edition_id'])->toBe($event->editionId)
        ->and($audit[0]['reason'])->toBe('CHS did not arrive after the third call');
    Event::assertDispatched(ForfeitReported::class, fn (ForfeitReported $dispatched): bool => $dispatched->forfeitReportId === $report->id
        && $dispatched->eventId === $event->eventId
        && $dispatched->eventEntryId === $event->entryIds[2]
        && $dispatched->reportedByUserId === $volunteer->id
        && $dispatched->editionId === $event->editionId);
});

it('does not touch the results when a forfeit is reported', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    app(ReportForfeitAction::class)->execute($volunteer, new ReportForfeitData($event->eventId, $event->entryIds[0], 'No show at the court'));

    expect(ResultVersion::query()->count())->toBe(0);
});

it('lets the volunteer report a forfeit in a judged event', function (): void {
    $event = SubmissionsWorld::event(entries: 2, judged: true);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $report = app(ReportForfeitAction::class)->execute($volunteer, new ReportForfeitData($event->eventId, $event->entryIds[0], 'Left before the round'));

    expect($report->status)->toBe(ForfeitReportStatus::Reported);
});

it('rejects a reason that is too short or too long and an entry of another event', function (string $case, string $field): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $input = match ($case) {
        'two characters' => new ReportForfeitData($event->eventId, $event->entryIds[0], 'ab'),
        'blank' => new ReportForfeitData($event->eventId, $event->entryIds[0], "   \n  "),
        'too long' => new ReportForfeitData($event->eventId, $event->entryIds[0], str_repeat('a', 1001)),
        default => new ReportForfeitData($event->eventId, $other->entryIds[0], 'A valid reason'),
    };

    $exception = Thrown::by(fn () => app(ReportForfeitAction::class)->execute($volunteer, $input), InvalidResultException::class);

    expect(array_keys(Problems::errors($exception)))->toBe([$field]);
    expect(ForfeitReport::query()->count())->toBe(0);
})->with([
    'two characters' => ['two characters', 'reason'],
    'blank' => ['blank', 'reason'],
    'too long' => ['too long', 'reason'],
    'entry of another event' => ['entry of another event', 'event_entry_id'],
]);

it('accepts a reason of exactly 3 and exactly 1000 characters', function (int $length): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $report = app(ReportForfeitAction::class)->execute($volunteer, new ReportForfeitData($event->eventId, $event->entryIds[0], str_repeat('a', $length)));

    expect(mb_strlen($report->reason))->toBe($length);
})->with([3, 1000]);

it('answers 404 and audits when the volunteer is not assigned to the event', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = SubmissionsWorld::volunteer();

    Thrown::by(fn () => app(ReportForfeitAction::class)->execute($stranger, new ReportForfeitData($event->eventId, $event->entryIds[0], 'No show')), NotFoundException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.not_assigned');
    expect(ForfeitReport::query()->count())->toBe(0);
});

it('refuses a report for an event that takes no scores or is locked', function (): void {
    $unscored = SubmissionsWorld::event(entries: 2, scored: false);
    $locked = SubmissionsWorld::event(entries: 2, locked: true);
    $volunteer = SubmissionsWorld::volunteer($unscored->eventId);
    SubmissionsWorld::assign($locked->eventId, (int) $volunteer->id);
    $action = app(ReportForfeitAction::class);

    Thrown::by(fn () => $action->execute($volunteer, new ReportForfeitData($unscored->eventId, $unscored->entryIds[0], 'No show')), InvalidResultException::class);
    $exception = Thrown::by(fn () => $action->execute($volunteer, new ReportForfeitData($locked->eventId, $locked->entryIds[0], 'No show')), VersionConflictException::class);

    expect($exception->problemType()->status())->toBe(409);
});

it('refuses a forfeit report when the edition of the event is closed', function (): void {
    Event::fake([ForfeitReported::class]);
    $closed = SubmissionsWorld::event(EditionFactory::new()->real()->closed()->createOne()->id, entries: 2);
    $volunteer = SubmissionsWorld::volunteer($closed->eventId);

    $exception = Thrown::by(
        fn () => app(ReportForfeitAction::class)->execute($volunteer, new ReportForfeitData($closed->eventId, $closed->entryIds[0], 'No show at the court')),
        VersionConflictException::class,
    );

    expect($exception->problemType()->status())->toBe(409)
        ->and($exception->problemDetail())->toBe('This edition is closed.')
        ->and($exception->problemExtensions())->toBe(['retryable' => false]);
    expect(ForfeitReport::query()->count())->toBe(0)
        ->and(AuditRows::all('forfeit.reported'))->toBe([]);
    Event::assertNotDispatched(ForfeitReported::class);
});

it('refuses the staff roles and audits the denied attempt', function (Role $role): void {
    $event = SubmissionsWorld::event(entries: 2);
    $actor = SubmissionsWorld::user($role);

    Thrown::by(fn () => app(ReportForfeitAction::class)->execute($actor, new ReportForfeitData($event->eventId, $event->entryIds[0], 'No show')), ForbiddenException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.report_forfeit');
})->with([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff]);

it('rolls the report back and dispatches nothing when the audit row cannot be written', function (): void {
    Event::fake([ForfeitReported::class]);
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(ReportForfeitAction::class)->execute($volunteer, new ReportForfeitData($event->eventId, $event->entryIds[0], 'No show')))->toThrow(RuntimeException::class);

    expect(ForfeitReport::query()->count())->toBe(0);
    Event::assertNotDispatched(ForfeitReported::class);
});
