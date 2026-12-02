<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Models\Event;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Filament\Organizer\Resources\Events\Pages\CreateEvent;
use App\Filament\Organizer\Resources\Events\Pages\EditEvent;
use App\Filament\Organizer\Resources\Events\Pages\ListEvents;
use App\Shared\Authorization\Role;
use Database\Factories\CategoryFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::Organizer));
});

function editionId(): int
{
    return resolve(CurrentEdition::class)->resolve()->id ?? 0;
}

it('turns Judged off and fixes the competition format when Pageant is switched on', function (): void {
    Livewire::test(CreateEvent::class)
        ->fillForm(['is_judged' => true])
        ->fillForm(['is_pageant' => true])
        ->assertFormSet(['is_judged' => false, 'competition_format' => CompetitionFormat::FinalRankingOnly])
        ->assertFormFieldIsDisabled('is_judged')
        ->assertFormFieldIsDisabled('competition_format');
});

it('shows the release delay only while results are released on the public page', function (): void {
    Livewire::test(CreateEvent::class)
        ->assertFormSet(['is_open_to_public' => true, 'releases_results' => true])
        ->assertFormFieldVisible('release_delay_override')
        ->fillForm(['releases_results' => false])
        ->assertFormFieldHidden('release_delay_override')
        ->assertSee('never released on the public page');
});

it('creates a pageant that is closed to the public and never released', function (): void {
    $category = CategoryFactory::new()->createOne();

    Livewire::test(CreateEvent::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Hiyas ng NDDU',
            'scoring_format' => 'rank_points',
            'tie_policy' => 'average',
            'forfeit_policy' => 'close_gap',
            'round_rule' => 'none',
            'is_pageant' => true,
            'is_open_to_public' => false,
            'releases_results' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('events', [
        'name' => 'Hiyas ng NDDU',
        'is_pageant' => true,
        'is_judged' => false,
        'is_open_to_public' => false,
        'releases_results' => false,
        'release_delay_override' => null,
    ]);
});

it('hides the pageant and release controls on a segment and explains why', function (): void {
    $pageant = Event::factory()->forEdition(editionId())->pageant()->create(['name' => 'Hiyas']);
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create(['name' => 'Hiyas, Talent']);

    Livewire::test(EditEvent::class, ['record' => $segment->getRouteKey()])
        ->assertFormFieldHidden('is_pageant')
        ->assertFormFieldHidden('releases_results')
        ->assertFormFieldHidden('release_delay_override')
        ->assertFormFieldIsEnabled('is_judged')
        ->assertSee('never released on its own')
        ->assertSee('COA enters a score from 0 to 100 per candidate');
});

it('locks the pageant switch once the pageant has segments', function (): void {
    $pageant = Event::factory()->forEdition(editionId())->pageant()->create();
    Event::factory()->segmentOf($pageant, '100.00')->create();

    Livewire::test(EditEvent::class, ['record' => $pageant->getRouteKey()])
        ->assertFormFieldIsDisabled('is_pageant')
        ->assertSee('Remove the segments first');
});

it('tags pageants and segments in the events table with the pageant name', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $pageant = Event::factory()->forEdition($edition->id)->pageant()->create(['name' => 'Hiyas']);
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create(['name' => 'Hiyas, Talent']);

    Livewire::test(ListEvents::class)
        ->assertCanSeeTableRecords([$pageant, $segment])
        ->assertSee('Pageant')
        ->assertSee('Segment of Hiyas');
});
