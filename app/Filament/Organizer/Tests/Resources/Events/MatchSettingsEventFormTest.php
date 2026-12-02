<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Models\Event;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Filament\Organizer\Resources\Events\Pages\CreateEvent;
use App\Filament\Organizer\Resources\Events\Pages\EditEvent;
use App\Filament\Organizer\Resources\Events\Pages\ViewEvent;
use App\Shared\Authorization\Role;
use Database\Factories\CategoryFactory;
use Database\Factories\EventFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::Organizer));
});

it('shows the Grand Final Reset only for double elimination, on by default', function (): void {
    Livewire::test(CreateEvent::class)
        ->assertFormFieldHidden('has_grand_final_reset')
        ->fillForm(['competition_format' => CompetitionFormat::DoubleElimination->value])
        ->assertFormFieldVisible('has_grand_final_reset')
        ->assertFormSet(['has_grand_final_reset' => true])
        ->fillForm(['competition_format' => CompetitionFormat::SingleElimination->value])
        ->assertFormFieldHidden('has_grand_final_reset');
});

it('shows the period fields once an event has periods and copies the count to the final', function (): void {
    Livewire::test(CreateEvent::class)
        ->assertFormSet(['period_count' => 0])
        ->assertFormFieldHidden('final_period_count')
        ->assertFormFieldHidden('period_label')
        ->fillForm(['period_count' => 3])
        ->assertFormFieldVisible('final_period_count')
        ->assertFormFieldVisible('period_label')
        ->assertFormFieldVisible('extra_period_label')
        ->assertFormFieldVisible('period_winner_rule')
        ->assertFormSet(['final_period_count' => 3]);
});

it('creates a volleyball event with sets, a five set final and no reset', function (): void {
    $category = CategoryFactory::new()->createOne();

    Livewire::test(CreateEvent::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Volleyball Men',
            'scoring_format' => 'rank_points',
            'tie_policy' => 'average',
            'forfeit_policy' => 'close_gap',
            'round_rule' => 'none',
            'competition_format' => CompetitionFormat::DoubleElimination->value,
            'has_grand_final_reset' => false,
            'period_count' => 3,
            'final_period_count' => 5,
            'period_label' => 'Set',
            'period_winner_rule' => PeriodWinnerRule::MostPeriodsWon->value,
            'one_place_per_college' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('events', [
        'name' => 'Volleyball Men',
        'has_grand_final_reset' => false,
        'period_count' => 3,
        'final_period_count' => 5,
        'period_label' => 'Set',
        'extra_period_label' => null,
        'period_winner_rule' => 'most_periods_won',
        'one_place_per_college' => true,
    ]);
});

it('shows the refusal of a bad period label as a form error', function (): void {
    $category = CategoryFactory::new()->createOne();

    Livewire::test(CreateEvent::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Basketball Men',
            'scoring_format' => 'rank_points',
            'tie_policy' => 'average',
            'forfeit_policy' => 'close_gap',
            'round_rule' => 'none',
            'period_count' => 4,
            'final_period_count' => 4,
            'period_label' => 'Q<b>',
        ])
        ->call('create')
        ->assertNotified('Validation failed');

    expect(Event::query()->where('name', 'Basketball Men')->exists())->toBeFalse();
});

it('locks the reset and the period fields once the event has a result', function (): void {
    $event = Event::factory()->forEdition(resolve(CurrentEdition::class)->resolve()->id ?? 0)->create(['competition_format' => CompetitionFormat::DoubleElimination]);
    Support::resultVersion($event->id);

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertFormFieldIsDisabled('has_grand_final_reset')
        ->assertFormFieldIsDisabled('period_count');
});

it('shows the match settings and the college rule on the event page', function (): void {
    $event = EventFactory::new()->forEdition(resolve(CurrentEdition::class)->resolve()->id ?? 0)->createOne([
        'competition_format' => CompetitionFormat::DoubleElimination,
        'has_grand_final_reset' => false,
        'period_count' => 3,
        'final_period_count' => 5,
        'period_label' => 'Set',
        'extra_period_label' => 'Golden set',
        'one_place_per_college' => true,
    ]);

    Livewire::test(ViewEvent::class, ['record' => $event->getRouteKey()])
        ->assertSee('Not played')
        ->assertSee('3 Sets (5 in the final), most periods won, then Golden set if level')
        ->assertSee('Yes, only the best entry of a college places');
});
