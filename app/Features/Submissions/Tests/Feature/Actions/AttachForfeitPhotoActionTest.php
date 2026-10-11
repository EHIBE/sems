<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\AttachForfeitPhotoAction;
use App\Features\Submissions\DTOs\AttachForfeitPhotoData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Media\UnsupportedPhotoException;
use Database\Factories\EditionFactory;
use Database\Factories\ForfeitReportFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Thrown;

beforeEach(function (): void {
    Storage::fake('local');
});

/**
 * @return array{0: EventFixture, 1: ActorData, 2: int}
 */
function forfeitPhotoWorld(bool $confirmed = false, ?int $editionId = null): array
{
    $event = SubmissionsWorld::event($editionId, entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $factory = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->reportedBy((int) $volunteer->id);

    return [$event, $volunteer, ($confirmed ? $factory->confirmed() : $factory)->createOne()->id];
}

it('stores the photo of a forfeit report on the private disk against the report', function (): void {
    [$event, $volunteer, $reportId] = forfeitPhotoWorld();

    $attachment = app(AttachForfeitPhotoAction::class)->execute($volunteer, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg()));

    expect($attachment->forfeitReportId)->toBe($reportId)
        ->and($attachment->resultVersionId)->toBeNull()
        ->and($attachment->kind)->toBe(AttachmentKind::ForfeitPhoto);

    $row = Attachment::query()->findOrFail($attachment->id);

    expect($row->disk)->toBe('local')
        ->and($row->path)->toStartWith("forfeit-reports/{$event->eventId}/{$reportId}/");
    Storage::disk('local')->assertExists($row->path);

    $audit = AuditRows::all('forfeit.photo_attached');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_type'])->toBe('forfeit_report')
        ->and($audit[0]['subject_id'])->toBe($reportId)
        ->and($audit[0]['edition_id'])->toBe($event->editionId);
});

it('refuses a photo for a report of a closed edition and keeps no file', function (): void {
    [, $volunteer, $reportId] = forfeitPhotoWorld(editionId: EditionFactory::new()->real()->closed()->createOne()->id);

    $exception = Thrown::by(fn () => app(AttachForfeitPhotoAction::class)->execute($volunteer, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg())), VersionConflictException::class);

    expect($exception->problemType()->status())->toBe(409)
        ->and($exception->problemDetail())->toBe('This edition is closed.');
    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and(AuditRows::all('forfeit.photo_attached'))->toBe([]);
});

it('answers 404 and audits when the volunteer is no longer assigned to the event of the report', function (): void {
    [$event, $volunteer, $reportId] = forfeitPhotoWorld();
    DB::table('volunteer_assignments')->where('event_id', $event->eventId)->where('user_id', $volunteer->id)->delete();

    Thrown::by(fn () => app(AttachForfeitPhotoAction::class)->execute($volunteer, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg())), NotFoundException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($event->eventId)
        ->and($audit[0]['reason'])->toBe('submissions.not_assigned');
    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('refuses a fourth photo for the report', function (): void {
    [, $volunteer, $reportId] = forfeitPhotoWorld();
    $action = app(AttachForfeitPhotoAction::class);

    foreach (range(1, 3) as $ignored) {
        $action->execute($volunteer, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg()));
    }

    Thrown::by(fn () => $action->execute($volunteer, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg())), InvalidResultException::class);

    expect(Attachment::query()->count())->toBe(3)
        ->and(Storage::disk('local')->allFiles())->toHaveCount(3);
});

it('refuses a file that is not a photo', function (): void {
    [, $volunteer, $reportId] = forfeitPhotoWorld();

    $exception = Thrown::by(fn () => app(AttachForfeitPhotoAction::class)->execute($volunteer, new AttachForfeitPhotoData($reportId, PhotoFiles::phpScript())), UnsupportedPhotoException::class);

    expect($exception->problemType()->status())->toBe(415);
    expect(Attachment::query()->count())->toBe(0);
});

it('takes no photo once COA resolved the report', function (): void {
    [, $volunteer, $reportId] = forfeitPhotoWorld(confirmed: true);

    $exception = Thrown::by(fn () => app(AttachForfeitPhotoAction::class)->execute($volunteer, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg())), VersionConflictException::class);

    expect($exception->problemType()->status())->toBe(409);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('answers 404 and audits when the report belongs to another volunteer', function (): void {
    [$event, , $reportId] = forfeitPhotoWorld();
    $other = SubmissionsWorld::volunteer($event->eventId);

    Thrown::by(fn () => app(AttachForfeitPhotoAction::class)->execute($other, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg())), NotFoundException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.not_owner')
        ->and($audit[0]['subject_type'])->toBe('forfeit_report');
    expect(Attachment::query()->count())->toBe(0);
});

it('refuses the staff roles', function (Role $role): void {
    [, , $reportId] = forfeitPhotoWorld();
    $actor = SubmissionsWorld::user($role);

    Thrown::by(fn () => app(AttachForfeitPhotoAction::class)->execute($actor, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg())), ForbiddenException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
})->with([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff]);

it('removes the stored file when the audit row cannot be written', function (): void {
    [, $volunteer, $reportId] = forfeitPhotoWorld();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(AttachForfeitPhotoAction::class)->execute($volunteer, new AttachForfeitPhotoData($reportId, PhotoFiles::jpeg())))->toThrow(RuntimeException::class);

    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});
