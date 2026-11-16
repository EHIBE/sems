<?php

declare(strict_types=1);

use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\Users;
use App\Filament\Admin\Livewire\EditionSwitcher as AdminEditionSwitcher;
use App\Filament\Organizer\Livewire\EditionSwitcher as OrganizerEditionSwitcher;
use App\Filament\Organizer\Pages\TieBreakRulesPage;
use App\Filament\Organizer\Resources\Editions\EditionResource;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('registers the edition resource and the tie-break page with the SSG panel only', function (): void {
    expect(Filament::getPanel('organizer')->getResources())->toContain(EditionResource::class)
        ->and(Filament::getPanel('organizer')->getPages())->toContain(TieBreakRulesPage::class)
        ->and(Filament::getPanel('admin')->getResources())->not->toContain(EditionResource::class)
        ->and(Filament::getPanel('tabulator')->getResources())->not->toContain(EditionResource::class)
        ->and(Filament::getPanel('publication')->getResources())->not->toContain(EditionResource::class);
});

it('mounts each switcher by class name the way a panel render hook does', function (string $component, string $panel, Role $role): void {
    actingAs(Users::with($role));
    Filament::setCurrentPanel($panel);
    Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);

    $html = Blade::render('@livewire($component)', ['component' => $component]);

    expect($html)->toContain('wire:id=')
        ->and($html)->toContain('>Training run</option>');
})->with([
    'organizer panel' => [OrganizerEditionSwitcher::class, 'organizer', Role::Organizer],
    'admin panel' => [AdminEditionSwitcher::class, 'admin', Role::Admin],
]);

it('lists the edition navigation entries in the SSG panel', function (): void {
    actingAs(Users::with(Role::Organizer));

    get('/organizer')
        ->assertOk()
        ->assertSee('Edition')
        ->assertSee('Editions')
        ->assertSee('Tie-break rules');
});
