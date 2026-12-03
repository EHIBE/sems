<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\PublicRanking\Actions\DeleteSlideAction;
use App\Features\PublicRanking\Actions\ReorderSlidesAction;
use App\Features\PublicRanking\Actions\SaveSlideAction;
use App\Features\PublicRanking\Actions\SetSlideActiveAction;
use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Enums\SlideKind;
use App\Features\PublicRanking\Exceptions\ForbiddenException;
use App\Features\PublicRanking\Exceptions\InvalidSlideException;
use App\Features\PublicRanking\Exceptions\SlideUploadThrottledException;
use App\Features\PublicRanking\Models\Slide;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Media\PhotoStore;
use App\Shared\Media\PhotoTooLargeException;
use App\Shared\Media\UnsupportedPhotoException;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CanonicalJson;

/**
 * @param  int<1, max>  $width
 */
function slidePng(int $width = 16): string
{
    $image = imagecreatetruecolor($width, 9);

    if ($image === false) {
        throw new RuntimeException('GD could not create an image.');
    }

    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

function slideOrganizer(): ActorData
{
    return User::factory()->organizer()->createOne()->toActorData();
}

function slideBuiltIn(SlideKind $kind): Slide
{
    return Slide::query()->where('kind', $kind)->firstOrFail();
}

function slideCreate(ActorData $actor, string $alt = 'Campus bookstore advertisement', ?int $seconds = null): Slide
{
    return resolve(SaveSlideAction::class)->execute($actor, new SlideData($alt, $seconds, slidePng()));
}

/**
 * @return list<string>
 */
function slideFiles(): array
{
    return array_values(Storage::disk(SlideData::DISK)->files(SlideData::DIRECTORY));
}

/**
 * @return list<int>
 */
function slideOrder(): array
{
    return array_values(Slide::query()->orderBy('position')->orderBy('id')->get()->map(fn (Slide $slide): int => $slide->id)->all());
}

beforeEach(function (): void {
    Storage::fake(SlideData::DISK);
});

it('ships the six built-in slides in the agreed order with their default durations', function (): void {
    $slides = Slide::query()->orderBy('position')->get();

    expect($slides->map(fn (Slide $slide): array => [$slide->kind, $slide->position, $slide->durationSeconds(), $slide->is_active])->all())->toBe([
        [SlideKind::Standings, 1, 25, true],
        [SlideKind::LatestResults, 2, 15, true],
        [SlideKind::SemsIntro, 3, 10, true],
        [SlideKind::Partners, 4, 10, true],
        [SlideKind::Credits, 5, 8, true],
        [SlideKind::UpcomingEvents, 6, 15, true],
    ]);
});

it('creates an image slide at the end of the order with a random name on the private disk and one audit row', function (): void {
    $slide = slideCreate(slideOrganizer(), seconds: 12);

    expect($slide->kind)->toBe(SlideKind::Image)
        ->and($slide->position)->toBe(7)
        ->and($slide->durationSeconds())->toBe(12)
        ->and($slide->image_path)->toMatch('/\Aslides\/[A-Za-z0-9]{40}\.png\z/')
        ->and(slideFiles())->toBe([$slide->image_path]);

    $rows = AuditRows::all('slideshow.updated');

    expect($rows)->toHaveCount(1)
        ->and($rows[0])->toMatchArray(['subject_type' => 'slide', 'subject_id' => $slide->id, 'before' => null])
        ->and(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['kind' => 'image', 'image_alt' => 'Campus bookstore advertisement', 'duration_seconds' => 12, 'position' => 7, 'is_active' => true, 'image_replaced' => false]));
});

it('replaces the image and removes the old file only after the update commits', function (): void {
    $actor = slideOrganizer();
    $slide = slideCreate($actor);
    $first = (string) $slide->image_path;

    $updated = resolve(SaveSlideAction::class)->execute($actor, new SlideData('New sponsor board', null, slidePng(32)), $slide->id);

    expect($updated->image_path)->not->toBe($first)
        ->and(slideFiles())->toBe([$updated->image_path])
        ->and(AuditRows::all('slideshow.updated')[1]['after'])->toMatchArray(['image_alt' => 'New sponsor board', 'image_replaced' => true]);
});

it('keeps the image when an edit sends no new file', function (): void {
    $actor = slideOrganizer();
    $slide = slideCreate($actor);

    $updated = resolve(SaveSlideAction::class)->execute($actor, new SlideData('Same image, new words', 20), $slide->id);

    expect($updated->image_path)->toBe($slide->image_path)
        ->and($updated->durationSeconds())->toBe(20)
        ->and(slideFiles())->toBe([$slide->image_path]);
});

it('stores nothing and writes no row when the audit write fails', function (): void {
    $actor = slideOrganizer();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): Slide => slideCreate($actor))->toThrow(RuntimeException::class);

    expect(slideFiles())->toBe([])
        ->and(Slide::query()->where('kind', SlideKind::Image)->count())->toBe(0);
});

it('keeps the old image when a replacement fails to commit', function (): void {
    $actor = slideOrganizer();
    $slide = slideCreate($actor);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => resolve(SaveSlideAction::class)->execute($actor, new SlideData('Replacement', null, slidePng(32)), $slide->id))
        ->toThrow(RuntimeException::class);

    expect(slideFiles())->toBe([$slide->image_path])
        ->and($slide->refresh()->image_alt)->toBe('Campus bookstore advertisement');
});

it('refuses a file that is not a real PNG, JPEG or WebP or is too large, and stores nothing', function (string $bytes, string $exception): void {
    expect(fn () => resolve(SaveSlideAction::class)->execute(slideOrganizer(), new SlideData('Advertisement', null, $bytes)))
        ->toThrow($exception);

    expect(slideFiles())->toBe([])
        ->and(Slide::query()->count())->toBe(6);
})->with([
    'an svg with script' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', UnsupportedPhotoException::class],
    'html renamed to png' => ["\x89PNG\r\n\x1a\n<script>alert(1)</script>", UnsupportedPhotoException::class],
    'a file over the size limit' => [str_repeat('x', PhotoStore::MAX_BYTES + 1), PhotoTooLargeException::class],
]);

it('refuses invalid slide input before storing a file', function (SlideData $input, string $message): void {
    expect(fn () => resolve(SaveSlideAction::class)->execute(slideOrganizer(), $input))
        ->toThrow(InvalidSlideException::class, $message);

    expect(slideFiles())->toBe([]);
})->with([
    'no image' => [new SlideData('Advertisement'), 'Upload the slide image.'],
    'no alt text' => [new SlideData(null, null, slidePng()), 'Describe the image'],
    'alt text too long' => [new SlideData(str_repeat('a', SlideData::ALT_MAX_LENGTH + 1), null, slidePng()), 'Describe the image'],
    'alt text with a control character' => [new SlideData("Line\none", null, slidePng()), 'Describe the image'],
    'too short' => [new SlideData('Advertisement', SlideData::MIN_SECONDS - 1, slidePng()), 'from 5 to 120'],
    'too long' => [new SlideData('Advertisement', SlideData::MAX_SECONDS + 1, slidePng()), 'from 5 to 120'],
]);

it('accepts the duration bounds', function (int $seconds): void {
    expect(slideCreate(slideOrganizer(), seconds: $seconds)->durationSeconds())->toBe($seconds);
})->with([SlideData::MIN_SECONDS, SlideData::MAX_SECONDS]);

it('caps the number of custom slides', function (): void {
    Slide::factory()->count(SlideData::MAX_CUSTOM_SLIDES)->create();

    expect(fn (): Slide => slideCreate(slideOrganizer()))->toThrow(InvalidSlideException::class, 'already has 30 custom slides');

    expect(slideFiles())->toBe([]);
});

it('limits image uploads per minute for each organizer', function (): void {
    $actor = slideOrganizer();

    foreach (range(1, SlideData::UPLOADS_PER_MINUTE) as $upload) {
        slideCreate($actor);
    }

    expect(fn (): Slide => slideCreate($actor))->toThrow(SlideUploadThrottledException::class);

    expect(slideFiles())->toHaveCount(SlideData::UPLOADS_PER_MINUTE);
});

it('changes only the duration of a built-in slide', function (): void {
    $actor = slideOrganizer();
    $standings = slideBuiltIn(SlideKind::Standings);

    $updated = resolve(SaveSlideAction::class)->execute($actor, new SlideData(null, 40), $standings->id);

    expect($updated->durationSeconds())->toBe(40)
        ->and(fn () => resolve(SaveSlideAction::class)->execute($actor, new SlideData('Hijacked'), $standings->id))->toThrow(InvalidSlideException::class, 'only takes a duration')
        ->and(fn () => resolve(SaveSlideAction::class)->execute($actor, new SlideData(null, null, slidePng()), $standings->id))->toThrow(InvalidSlideException::class, 'only takes a duration');

    expect(slideFiles())->toBe([]);
});

it('turns a slide off and on with one audit row each and skips an unchanged state', function (): void {
    $actor = slideOrganizer();
    $credits = slideBuiltIn(SlideKind::Credits);
    $toggle = resolve(SetSlideActiveAction::class);

    expect($toggle->execute($actor, $credits->id, false))->toBeTrue()
        ->and($toggle->execute($actor, $credits->id, false))->toBeFalse()
        ->and($credits->refresh()->is_active)->toBeFalse()
        ->and($toggle->execute($actor, $credits->id, true))->toBeTrue()
        ->and(AuditRows::all('slideshow.updated'))->toHaveCount(2);
});

it('never turns the standings slide off', function (): void {
    $standings = slideBuiltIn(SlideKind::Standings);

    expect(fn () => resolve(SetSlideActiveAction::class)->execute(slideOrganizer(), $standings->id, false))
        ->toThrow(InvalidSlideException::class, 'always stays on');

    expect($standings->refresh()->is_active)->toBeTrue();
});

it('reorders every slide in one audit row', function (): void {
    $actor = slideOrganizer();
    $image = slideCreate($actor);
    $ids = slideOrder();
    $reordered = [$image->id, ...array_slice($ids, 0, 6)];

    expect(resolve(ReorderSlidesAction::class)->execute($actor, $reordered))->toBeTrue()
        ->and(slideOrder())->toBe($reordered)
        ->and(Slide::query()->orderBy('position')->get()->map(fn (Slide $slide): int => $slide->position)->all())->toBe([1, 2, 3, 4, 5, 6, 7])
        ->and(AuditRows::all('slideshow.updated')[1]['after'])->toBe(['order' => $reordered])
        ->and(resolve(ReorderSlidesAction::class)->execute($actor, $reordered))->toBeFalse();
});

it('refuses an order that leaves out, repeats or invents a slide', function (string $flaw): void {
    $ids = slideOrder();
    $order = match ($flaw) {
        'missing' => array_slice($ids, 1),
        'repeated' => [$ids[0], ...array_slice($ids, 0, 4)],
        default => [...array_slice($ids, 1), 99999],
    };

    expect(fn () => resolve(ReorderSlidesAction::class)->execute(slideOrganizer(), $order))
        ->toThrow(InvalidSlideException::class, 'out of date');

    expect(slideOrder())->toBe($ids);
})->with(['missing', 'repeated', 'unknown']);

it('deletes an image slide and removes its file after commit', function (): void {
    $actor = slideOrganizer();
    $slide = slideCreate($actor);

    resolve(DeleteSlideAction::class)->execute($actor, $slide->id);

    expect(Slide::query()->find($slide->id))->toBeNull()
        ->and(slideFiles())->toBe([])
        ->and(AuditRows::all('slideshow.updated')[1])->toMatchArray(['subject_id' => $slide->id, 'after' => null]);
});

it('keeps the file when the delete fails to commit', function (): void {
    $actor = slideOrganizer();
    $slide = slideCreate($actor);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => resolve(DeleteSlideAction::class)->execute($actor, $slide->id))->toThrow(RuntimeException::class);

    expect(Slide::query()->find($slide->id))->not->toBeNull()
        ->and(slideFiles())->toBe([$slide->image_path]);
});

it('never deletes a built-in slide', function (SlideKind $kind): void {
    expect(fn () => resolve(DeleteSlideAction::class)->execute(slideOrganizer(), slideBuiltIn($kind)->id))
        ->toThrow(InvalidSlideException::class, 'cannot be deleted');

    expect(Slide::query()->where('kind', $kind)->exists())->toBeTrue();
})->with(SlideKind::builtIns());

it('refuses every other role on every slide action and audits each refusal', function (Role $role, Closure $attempt): void {
    $actor = User::factory()->state(['role' => $role, 'email' => $role->value.'@example.test'])->createOne()->toActorData();
    $slide = Slide::factory()->create();

    expect(fn () => $attempt($actor, $slide->id))->toThrow(ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1)
        ->and($denied[0])->toMatchArray(['subject_type' => 'slide', 'reason' => 'publicranking.manage_slides'])
        ->and(slideFiles())->toBe([])
        ->and(AuditRows::all('slideshow.updated'))->toBe([]);
})->with([Role::SuperAdmin, Role::Admin, Role::Tabulator, Role::Publication, Role::Volunteer])->with([
    'create' => [fn (ActorData $actor): Slide => slideCreate($actor)],
    'update' => [fn (ActorData $actor, int $id): Slide => resolve(SaveSlideAction::class)->execute($actor, new SlideData('Changed'), $id)],
    'toggle' => [fn (ActorData $actor, int $id): bool => resolve(SetSlideActiveAction::class)->execute($actor, $id, false)],
    'reorder' => [fn (ActorData $actor, int $id): bool => resolve(ReorderSlidesAction::class)->execute($actor, [$id])],
    'delete' => [fn (ActorData $actor, int $id) => resolve(DeleteSlideAction::class)->execute($actor, $id)],
]);
