<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Enums\DocumentPanel;
use App\Features\Settings\Models\Document;
use App\Filament\Tabulator\Resources\Documents\Pages\ListDocuments;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

it('lists guidelines and its own manual only, without upload or delete', function (): void {
    actingAs(User::factory()->tabulator()->create());
    $guideline = Document::factory()->create();
    $own = Document::factory()->manualFor(DocumentPanel::Tabulator)->create();
    $other = Document::factory()->manualFor(DocumentPanel::Publication)->create();

    Livewire::test(ListDocuments::class)
        ->assertCanSeeTableRecords([$guideline, $own])
        ->assertCanNotSeeTableRecords([$other])
        ->assertActionHidden('upload')
        ->assertTableActionHidden('delete', $guideline);
});
