<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Enums\DocumentPanel;
use App\Features\Settings\Models\Document;
use App\Filament\Organizer\Resources\Documents\Pages\ListDocuments;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Storage::fake(Document::DISK);
    Filament::setCurrentPanel('organizer');
});

it('lists guidelines and hides manuals of other panels', function (): void {
    actingAs(User::factory()->organizer()->create());
    $guideline = Document::factory()->create();
    $own = Document::factory()->manualFor(DocumentPanel::Organizer)->create();
    $other = Document::factory()->manualFor(DocumentPanel::Tabulator)->create();

    Livewire::test(ListDocuments::class)
        ->assertCanSeeTableRecords([$guideline, $own])
        ->assertCanNotSeeTableRecords([$other]);
});

it('shows an empty state when there are no documents', function (): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(ListDocuments::class)->assertSeeText('No documents yet');
});

it('uploads a guideline PDF through the upload action', function (): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(ListDocuments::class)
        ->callAction('upload', [
            'title' => 'Event schedule',
            'file' => UploadedFile::fake()->createWithContent('schedule.pdf', "%PDF-1.4\n%%EOF\n"),
        ])
        ->assertNotified();

    expect(Document::query()->where('title', 'Event schedule')->count())->toBe(1);
});

it('refuses and stores nothing for a non PDF upload', function (): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(ListDocuments::class)
        ->callAction('upload', [
            'title' => 'Bad',
            'file' => UploadedFile::fake()->createWithContent('bad.pdf', 'plain text'),
        ]);

    expect(Document::query()->count())->toBe(0);
});

it('removes the temporary upload after a stored and after a refused PDF', function (string $content): void {
    actingAs(User::factory()->organizer()->create());

    Livewire::test(ListDocuments::class)
        ->callAction('upload', [
            'title' => 'Event schedule',
            'file' => UploadedFile::fake()->createWithContent('schedule.pdf', $content),
        ]);

    $bodies = array_filter(
        FileUploadConfiguration::storage()->allFiles(FileUploadConfiguration::directory()),
        fn (string $path): bool => ! str_ends_with($path, '.json'),
    );

    expect($bodies)->toBe([]);
})->with([
    'stored' => "%PDF-1.4\n%%EOF\n",
    'refused' => 'plain text',
]);

it('deletes a guideline from the table', function (): void {
    actingAs(User::factory()->organizer()->create());
    $document = Document::factory()->create();

    Livewire::test(ListDocuments::class)->callTableAction('delete', $document);

    expect(Document::query()->count())->toBe(0);
});
