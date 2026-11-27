<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Enums\SlideKind;
use App\Features\PublicRanking\Models\Slide;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Filament\Organizer\Resources\Slides\Pages\CreateSlide;
use App\Filament\Organizer\Resources\Slides\Pages\EditSlide;
use App\Filament\Organizer\Resources\Slides\Pages\ListSlides;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

function slidePanelBuiltIn(SlideKind $kind): Slide
{
    return Slide::query()->where('kind', $kind)->firstOrFail();
}

/**
 * @return list<string>
 */
function slidePanelFiles(): array
{
    return array_values(Storage::disk(SlideData::DISK)->files(SlideData::DIRECTORY));
}

beforeEach(function (): void {
    Storage::fake(SlideData::DISK);
    Filament::setCurrentPanel('organizer');
});

it('lists the built-in slides in order for the organizer', function (): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(ListSlides::class)
        ->assertOk()
        ->assertCanSeeTableRecords(Slide::query()->orderBy('position')->get(), inOrder: true)
        ->assertSeeText('Standings')
        ->assertSeeText('Latest results')
        ->assertSeeText('SEMS introduction')
        ->assertSeeText('Official partnership')
        ->assertSeeText('Made by JPG')
        ->assertSeeText('25 s');
});

it('lists the slides with a constant number of queries', function (): void {
    actingAs(User::factory()->organizer()->create());
    Slide::factory()->count(2)->create();
    DB::enableQueryLog();
    Livewire::test(ListSlides::class);
    $few = count(DB::getQueryLog());

    Slide::factory()->count(10)->create();
    DB::flushQueryLog();
    Livewire::test(ListSlides::class);

    expect(count(DB::getQueryLog()))->toBe($few);
});

it('encodes alt text that contains markup or quotes', function (string $alt): void {
    actingAs(User::factory()->organizer()->create());
    Slide::factory()->create(['image_alt' => $alt]);

    Livewire::test(ListSlides::class)
        ->assertSeeText($alt)
        ->assertDontSeeHtml($alt);
})->with(['<script>alert(1)</script>', 'x" onerror="alert(2)']);

it('creates an image slide from an upload through the save action', function (): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(CreateSlide::class)
        ->fillForm([
            'image' => UploadedFile::fake()->image('sponsor.png', 32, 18),
            'image_alt' => 'Sponsor of the day',
            'duration_seconds' => 12,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $slide = Slide::query()->where('kind', SlideKind::Image)->sole();

    expect($slide->image_alt)->toBe('Sponsor of the day')
        ->and($slide->duration_seconds)->toBe(12)
        ->and(slidePanelFiles())->toBe([$slide->image_path])
        ->and(AuditRows::all('slideshow.updated'))->toHaveCount(1);
});

it('requires an image and alt text and keeps the duration in range', function (): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(CreateSlide::class)
        ->fillForm(['image' => null, 'image_alt' => '', 'duration_seconds' => 200])
        ->call('create')
        ->assertHasFormErrors(['image' => 'required', 'image_alt' => 'required', 'duration_seconds' => 'max']);

    expect(Slide::query()->where('kind', SlideKind::Image)->exists())->toBeFalse();
});

it('shows a plain message and stores nothing when the upload is not a real image', function (): void {
    actingAs(User::factory()->organizer()->create());
    $truncated = substr(UploadedFile::fake()->image('ad.png', 8, 8)->getContent(), 0, 40);

    Livewire::test(CreateSlide::class)
        ->fillForm([
            'image' => UploadedFile::fake()->createWithContent('ad.png', $truncated),
            'image_alt' => 'Broken advertisement',
        ])
        ->call('create')
        ->assertNotified();

    expect(Slide::query()->where('kind', SlideKind::Image)->exists())->toBeFalse()
        ->and(slidePanelFiles())->toBe([]);
});

it('edits only the duration of a built-in slide and hides its image fields', function (): void {
    actingAs(User::factory()->organizer()->create());
    $standings = slidePanelBuiltIn(SlideKind::Standings);

    Livewire::test(EditSlide::class, ['record' => $standings->getRouteKey()])
        ->assertFormFieldHidden('image')
        ->assertFormFieldHidden('image_alt')
        ->assertActionHidden('delete')
        ->fillForm(['duration_seconds' => 40])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($standings->refresh()->duration_seconds)->toBe(40);
});

it('edits the alt text of an image slide and keeps its image', function (): void {
    actingAs(User::factory()->organizer()->create());
    $slide = Slide::factory()->create();

    Livewire::test(EditSlide::class, ['record' => $slide->getRouteKey()])
        ->fillForm(['image_alt' => 'Updated words'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($slide->refresh()->image_alt)->toBe('Updated words')
        ->and($slide->image_path)->not->toBeNull();
});

it('turns a slide off from the table and refuses to turn the standings off', function (): void {
    actingAs(User::factory()->organizer()->create());
    $credits = slidePanelBuiltIn(SlideKind::Credits);
    $standings = slidePanelBuiltIn(SlideKind::Standings);

    Livewire::test(ListSlides::class)
        ->call('updateTableColumnState', 'is_active', (string) $credits->id, false)
        ->call('updateTableColumnState', 'is_active', (string) $standings->id, false);

    expect($credits->refresh()->is_active)->toBeFalse()
        ->and($standings->refresh()->is_active)->toBeTrue();
});

it('reorders the slides through the reorder action', function (): void {
    actingAs(User::factory()->organizer()->create());
    $image = Slide::factory()->create();
    $order = [$image->id, ...Slide::query()->where('kind', '!=', SlideKind::Image)->orderBy('position')->get()->map(fn (Slide $slide): int => $slide->id)->all()];

    Livewire::test(ListSlides::class)
        ->call('reorderTable', array_map(strval(...), $order));

    expect(Slide::query()->orderBy('position')->get()->map(fn (Slide $slide): int => $slide->id)->all())->toBe($order)
        ->and(AuditRows::all('slideshow.updated'))->toHaveCount(1);
});

it('deletes an image slide from the table and hides delete on built-in slides', function (): void {
    actingAs(User::factory()->organizer()->create());
    $slide = Slide::factory()->create();

    Livewire::test(ListSlides::class)
        ->assertTableActionHidden('delete', slidePanelBuiltIn(SlideKind::Partners))
        ->callTableAction('delete', $slide);

    expect(Slide::query()->find($slide->id))->toBeNull();
});

it('answers every other staff role with 403 at the panel door', function (Role $role): void {
    actingAs(User::factory()->state(['role' => $role, 'email' => $role->value.'@example.test'])->createOne());

    get('/organizer/slides')->assertForbidden();
})->with([Role::SuperAdmin, Role::Admin, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('sends a guest to the panel login', function (): void {
    get('/organizer/slides')->assertRedirect('/organizer/login');
});
