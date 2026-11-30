<?php

declare(strict_types=1);

use App\Features\Events\Models\Event;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\RelationManagers\ReadOnlyRoundsRelationManager;
use App\Filament\Publication\Resources\Events\Pages\ViewEvent as PublicationView;
use App\Filament\Tabulator\Resources\Events\Pages\ViewEvent as TabulatorView;
use App\Shared\Authorization\Role;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

dataset('rounds panels', [
    'tabulator' => ['tabulator', Role::Tabulator, TabulatorView::class],
    'publication' => ['publication', Role::Publication, PublicationView::class],
]);

it('lists the rounds read-only with no create, edit or delete', function (string $panel, Role $role, string $view): void {
    Filament::setCurrentPanel($panel);
    Support::useEdition($edition = Support::edition());
    actingAs(Support::user($role));
    $event = Event::factory()->forEdition($edition->id)->create();
    $round = Round::factory()->forEvent($event->id)->inSequence(1)->createOne(['name' => 'Heat 1']);

    Livewire::test(ReadOnlyRoundsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => $view])
        ->assertOk()
        ->assertCanSeeTableRecords([$round])
        ->assertSee('Heat 1')
        ->assertActionDoesNotExist(TestAction::make('create')->table())
        ->assertActionDoesNotExist(TestAction::make('edit')->table($round))
        ->assertActionDoesNotExist(TestAction::make('delete')->table($round));
})->with('rounds panels');
