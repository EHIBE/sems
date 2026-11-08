<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\ResolveForfeitReportAction;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\ForfeitReportFactory;
use Tests\Support\Thrown;

it('lets a COA member confirm or dismiss a reported forfeit once and audits the decision', function (ForfeitReportStatus $status, string $action): void {
    $event = SubmissionsWorld::event(entries: 2);
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->createOne();
    $tabulator = SubmissionsWorld::user(Role::Tabulator);

    $resolved = app(ResolveForfeitReportAction::class)->execute($tabulator, $report->id, $status);

    expect($resolved->status)->toBe($status);
    expect(ForfeitReport::query()->findOrFail($report->id)->status)->toBe($status);

    $audit = AuditRows::all($action);

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($tabulator->id)
        ->and($audit[0]['subject_id'])->toBe($report->id)
        ->and($audit[0]['edition_id'])->toBe($event->editionId)
        ->and($audit[0]['before'])->toBe(['status' => 'reported'])
        ->and($audit[0]['after'])->toBe(['status' => $status->value]);
})->with([
    'confirm' => [ForfeitReportStatus::Confirmed, 'forfeit.confirmed'],
    'dismiss' => [ForfeitReportStatus::Dismissed, 'forfeit.dismissed'],
]);

it('lets the system resolve a report', function (): void {
    $report = ForfeitReportFactory::new()->createOne();

    $resolved = app(ResolveForfeitReportAction::class)->execute(ActorData::system(), $report->id, ForfeitReportStatus::Confirmed);

    expect($resolved->status)->toBe(ForfeitReportStatus::Confirmed);
});

it('answers 409 when the report was already resolved', function (ForfeitReportStatus $status): void {
    $report = ForfeitReportFactory::new()->state(['status' => $status])->createOne();
    $tabulator = SubmissionsWorld::user(Role::Tabulator);

    $exception = Thrown::by(fn () => app(ResolveForfeitReportAction::class)->execute($tabulator, $report->id, ForfeitReportStatus::Dismissed), VersionConflictException::class);

    expect($exception->problemType()->status())->toBe(409);
    expect(ForfeitReport::query()->findOrFail($report->id)->status)->toBe($status);
    expect(AuditRows::all())->toBe([]);
})->with([ForfeitReportStatus::Confirmed, ForfeitReportStatus::Dismissed]);

it('refuses to resolve a report back to reported', function (): void {
    $report = ForfeitReportFactory::new()->createOne();

    $exception = Thrown::by(fn () => app(ResolveForfeitReportAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), $report->id, ForfeitReportStatus::Reported), InvalidResultException::class);

    expect($exception->problemType()->status())->toBe(422);
});

it('answers 404 for a report that does not exist', function (): void {
    $exception = Thrown::by(fn () => app(ResolveForfeitReportAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), 999999, ForfeitReportStatus::Confirmed), NotFoundException::class);

    expect($exception->problemType()->status())->toBe(404);
});

it('refuses everyone except COA and the system and audits the denied attempt', function (Role $role): void {
    $report = ForfeitReportFactory::new()->createOne();
    $actor = SubmissionsWorld::user($role);

    Thrown::by(fn () => app(ResolveForfeitReportAction::class)->execute($actor, $report->id, ForfeitReportStatus::Confirmed), ForbiddenException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.resolve_forfeit');
    expect(ForfeitReport::query()->findOrFail($report->id)->status)->toBe(ForfeitReportStatus::Reported);
})->with([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer]);

it('keeps the report reported when the audit row cannot be written', function (): void {
    $report = ForfeitReportFactory::new()->createOne();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(ResolveForfeitReportAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), $report->id, ForfeitReportStatus::Confirmed))->toThrow(RuntimeException::class);

    expect(ForfeitReport::query()->findOrFail($report->id)->status)->toBe(ForfeitReportStatus::Reported);
});
