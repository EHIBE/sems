<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\AttachPhotoAction;
use App\Features\Submissions\DTOs\AttachPhotoData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Events\LateEvidenceAttached;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\Queries\ResultVersionReader;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Features\Submissions\Tests\Support\Problems;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Media\PhotoTooLargeException;
use App\Shared\Media\UnsupportedPhotoException;
use Database\Factories\AttachmentFactory;
use Database\Factories\EditionFactory;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Thrown;

beforeEach(function (): void {
    Storage::fake('local');
});

/**
 * @return array{0: EventFixture, 1: ActorData, 2: int}
 */
function photoWorld(VersionState $state = VersionState::Submitted, ?int $editionId = null): array
{
    $event = SubmissionsWorld::event($editionId, entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->byUser((int) $volunteer->id)->state(['state' => $state])->withPhotosExpected(2)->createOne();

    return [$event, $volunteer, $version->id];
}

it('stores a re-encoded photo on the private disk and records it against the version', function (): void {
    [$event, $volunteer, $versionId] = photoWorld();

    $attachment = app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));

    expect($attachment->resultVersionId)->toBe($versionId)
        ->and($attachment->forfeitReportId)->toBeNull()
        ->and($attachment->kind)->toBe(AttachmentKind::ScoreSheet)
        ->and($attachment->mime)->toBe('image/jpeg');

    $row = Attachment::query()->findOrFail($attachment->id);

    expect($row->disk)->toBe('local')
        ->and($row->path)->toStartWith("results/{$event->eventId}/{$versionId}/")
        ->and($row->path)->toEndWith('.jpg')
        ->and($row->size)->toBe($attachment->size);

    Storage::disk('local')->assertExists($row->path);

    $bytes = (string) Storage::disk('local')->get($row->path);

    expect($row->sha256)->toBe(hash('sha256', $bytes))
        ->and(strlen($bytes))->toBe($row->size);
});

it('counts the photo as received and no longer pending once all expected photos arrived', function (): void {
    [, $volunteer, $versionId] = photoWorld();
    $action = app(AttachPhotoAction::class);

    $action->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));

    $afterOne = resolve(ResultVersionReader::class)->get($versionId);
    $action->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::webp()));
    $afterTwo = resolve(ResultVersionReader::class)->get($versionId);

    expect($afterOne->photosReceived)->toBe(1)
        ->and($afterOne->photosPending())->toBeTrue()
        ->and($afterTwo->photosReceived)->toBe(2)
        ->and($afterTwo->photosPending())->toBeFalse();
});

it('accepts a webp photo and keeps its type', function (): void {
    [, $volunteer, $versionId] = photoWorld();

    $attachment = app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::webp()));

    expect($attachment->mime)->toBe('image/webp');
    expect(Attachment::query()->findOrFail($attachment->id)->path)->toEndWith('.webp');
});

it('strips the exif block of the photo', function (): void {
    [, $volunteer, $versionId] = photoWorld();

    $attachment = app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpegWithExif()));

    $stored = (string) Storage::disk('local')->get(Attachment::query()->findOrFail($attachment->id)->path);

    expect(str_contains($stored, 'Exif'))->toBeFalse();
});

it('audits the photo against the result version', function (): void {
    [$event, $volunteer, $versionId] = photoWorld();

    $attachment = app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));

    $audit = AuditRows::all('result.photo_attached');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($volunteer->id)
        ->and($audit[0]['subject_type'])->toBe('result_version')
        ->and($audit[0]['subject_id'])->toBe($versionId)
        ->and($audit[0]['edition_id'])->toBe($event->editionId);
    expect($audit[0]['after']['attachment_id'] ?? null)->toBe($attachment->id);
    expect($audit[0]['after']['kind'] ?? null)->toBe('score_sheet');
});

it('takes photos while the result waits for review', function (VersionState $state): void {
    [, $volunteer, $versionId] = photoWorld($state);

    $attachment = app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));

    expect($attachment->kind)->toBe(AttachmentKind::ScoreSheet);
})->with([VersionState::Submitted, VersionState::UnderReview]);

it('accepts a photo for an approved or locked result as late evidence and tells the staff', function (VersionState $state): void {
    Event::fake([LateEvidenceAttached::class]);
    [$event, $volunteer, $versionId] = photoWorld($state);

    $attachment = app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));

    expect($attachment->kind)->toBe(AttachmentKind::LateEvidence);
    expect(resolve(ResultVersionReader::class)->get($versionId)->photosReceived)->toBe(1);
    Event::assertDispatched(LateEvidenceAttached::class, fn (LateEvidenceAttached $dispatched): bool => $dispatched->versionId === $versionId
        && $dispatched->attachmentId === $attachment->id
        && $dispatched->eventId === $event->eventId
        && $dispatched->editionId === $event->editionId);
})->with([VersionState::Approved, VersionState::Locked]);

it('does not announce late evidence for a normal score sheet', function (): void {
    Event::fake([LateEvidenceAttached::class]);
    [, $volunteer, $versionId] = photoWorld();

    app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));

    Event::assertNotDispatched(LateEvidenceAttached::class);
});

it('refuses a fourth photo and keeps no file for it', function (): void {
    [, $volunteer, $versionId] = photoWorld();
    $action = app(AttachPhotoAction::class);

    foreach (range(1, 3) as $ignored) {
        $action->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));
    }

    $exception = Thrown::by(fn () => $action->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg())), InvalidResultException::class);

    expect(array_keys(Problems::errors($exception)))->toBe(['photo']);
    expect(Attachment::query()->count())->toBe(3)
        ->and(Storage::disk('local')->allFiles())->toHaveCount(3);
});

it('refuses a file that is not a photo whatever it is called', function (string $bytes): void {
    [, $volunteer, $versionId] = photoWorld();

    $exception = Thrown::by(fn () => app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, $bytes)), UnsupportedPhotoException::class);

    expect($exception->problemType()->status())->toBe(415);
    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'php script' => [PhotoFiles::phpScript()],
    'jpeg header with php behind it' => ["\xFF\xD8\xFF\xE0<?php system(\$_GET['c']); ?>"],
    'empty file' => [''],
]);

it('refuses a photo above 1.5 MB', function (): void {
    [, $volunteer, $versionId] = photoWorld();

    $exception = Thrown::by(fn () => app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::oversized())), PhotoTooLargeException::class);

    expect($exception->problemType()->status())->toBe(413);
    expect(Attachment::query()->count())->toBe(0);
});

it('refuses a photo for a version that is closed to evidence', function (VersionState $state): void {
    [, $volunteer, $versionId] = photoWorld($state);

    $exception = Thrown::by(fn () => app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg())), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => $state->value]);
    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([VersionState::Rejected, VersionState::Superseded, VersionState::Discarded, VersionState::Draft]);

it('refuses a photo for a result of a closed edition and keeps no file', function (VersionState $state): void {
    [, $volunteer, $versionId] = photoWorld($state, EditionFactory::new()->real()->closed()->createOne()->id);

    $exception = Thrown::by(fn () => app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg())), VersionConflictException::class);

    expect($exception->problemType()->status())->toBe(409)
        ->and($exception->problemDetail())->toBe('This edition is closed.')
        ->and($exception->problemExtensions())->toBe(['retryable' => false]);
    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and(AuditRows::all('result.photo_attached'))->toBe([]);
})->with([VersionState::Submitted, VersionState::UnderReview, VersionState::Approved, VersionState::Locked]);

it('answers 404 and audits when the volunteer is no longer assigned to the event', function (): void {
    [$event, $volunteer, $versionId] = photoWorld();
    DB::table('volunteer_assignments')->where('event_id', $event->eventId)->where('user_id', $volunteer->id)->delete();

    Thrown::by(fn () => app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg())), NotFoundException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($volunteer->id)
        ->and($audit[0]['subject_type'])->toBe('event')
        ->and($audit[0]['subject_id'])->toBe($event->eventId)
        ->and($audit[0]['reason'])->toBe('submissions.not_assigned');
    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('still takes late evidence for a locked result of an event that is locked', function (): void {
    [$event, $volunteer, $versionId] = photoWorld(VersionState::Locked);
    DB::table('events')->where('id', $event->eventId)->update(['locked_at' => '2026-12-14 06:00:00']);

    $attachment = app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));

    expect($attachment->kind)->toBe(AttachmentKind::LateEvidence);
});

it('answers 404 and audits when the version belongs to another volunteer', function (): void {
    [$event, , $versionId] = photoWorld();
    $other = SubmissionsWorld::volunteer($event->eventId);

    Thrown::by(fn () => app(AttachPhotoAction::class)->execute($other, new AttachPhotoData($versionId, PhotoFiles::jpeg())), NotFoundException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($other->id)
        ->and($audit[0]['reason'])->toBe('submissions.not_owner');
    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('answers 404 for a version that does not exist', function (): void {
    $volunteer = SubmissionsWorld::volunteer();

    $exception = Thrown::by(fn () => app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData(999999, PhotoFiles::jpeg())), NotFoundException::class);

    expect($exception->problemType()->status())->toBe(404);
});

it('refuses the staff roles', function (Role $role): void {
    [, , $versionId] = photoWorld();
    $actor = SubmissionsWorld::user($role);

    Thrown::by(fn () => app(AttachPhotoAction::class)->execute($actor, new AttachPhotoData($versionId, PhotoFiles::jpeg())), ForbiddenException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
    expect(Attachment::query()->count())->toBe(0);
})->with([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff]);

it('removes the stored file when the audit row cannot be written', function (): void {
    [, $volunteer, $versionId] = photoWorld();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg())))->toThrow(RuntimeException::class);

    expect(Attachment::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('counts the photos of the version only, not those of other versions', function (): void {
    [, $volunteer, $versionId] = photoWorld();
    $other = ResultVersionFactory::new()->createOne();
    AttachmentFactory::new()->forVersion($other->id)->createMany(3);

    $attachment = app(AttachPhotoAction::class)->execute($volunteer, new AttachPhotoData($versionId, PhotoFiles::jpeg()));

    expect($attachment->resultVersionId)->toBe($versionId);
});
