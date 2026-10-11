<?php

declare(strict_types=1);

use App\Features\Editions\Filament\Jpg\Livewire\EditionSwitcher as JpgEditionSwitcher;
use App\Features\Editions\Filament\Ssg\Livewire\EditionSwitcher as SsgEditionSwitcher;
use App\Features\Editions\Filament\Ssg\Pages\TieBreakRulesPage;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('registers the edition resource and the tie-break page with the SSG panel only', function (): void {
    expect(Filament::getPanel('ssg')->getResources())->toContain(EditionResource::class)
        ->and(Filament::getPanel('ssg')->getPages())->toContain(TieBreakRulesPage::class)
        ->and(Filament::getPanel('jpg')->getResources())->not->toContain(EditionResource::class)
        ->and(Filament::getPanel('coa')->getResources())->not->toContain(EditionResource::class)
        ->and(Filament::getPanel('tvp')->getResources())->not->toContain(EditionResource::class);
});

it('mounts each switcher by class name the way a panel render hook does', function (string $component, string $panel, Role $role): void {
    actingAs(Users::with($role));
    Filament::setCurrentPanel($panel);
    Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);

    $html = Blade::render('@livewire($component)', ['component' => $component]);

    expect($html)->toContain('wire:id=')
        ->and($html)->toContain('Training run (rehearsal, draft)');
})->with([
    'ssg panel' => [SsgEditionSwitcher::class, 'ssg', Role::SsgOfficer],
    'jpg panel' => [JpgEditionSwitcher::class, 'jpg', Role::JpgAdmin],
]);

it('lists the edition navigation entries in the SSG panel', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    get('/ssg')
        ->assertOk()
        ->assertSee('Edition')
        ->assertSee('Editions')
        ->assertSee('Tie-break rules');
});
