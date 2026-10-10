<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Filament\Ssg\Resources\RoundResource;
use App\Features\Scoring\Filament\Ssg\Resources\RoundResource\Pages\CreateRound;
use App\Features\Scoring\Filament\Ssg\Resources\RoundResource\Pages\ListRounds;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Shared\Filament\PanelNavigationGroup;
use Filament\Facades\Filament;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('gives every round kind a label, a colour and an icon and keeps the stored values', function (): void {
    foreach (RoundKind::cases() as $kind) {
        expect($kind)->toBeInstanceOf(HasLabel::class)
            ->and($kind)->toBeInstanceOf(HasColor::class)
            ->and($kind)->toBeInstanceOf(HasIcon::class)
            ->and($kind->getLabel() !== '')->toBeTrue()
            ->and($kind->getIcon())->toBeInstanceOf(Heroicon::class);
    }

    expect(array_map(fn (RoundKind $kind): string => $kind->value, RoundKind::cases()))->toBe(['informational', 'judged'])
        ->and(RoundKind::Judged->getLabel())->toBe('Judged')
        ->and(RoundKind::Informational->getLabel())->toBe('Informational');
});

it('puts rounds in the Events navigation group after the events', function (): void {
    expect(RoundResource::getNavigationGroup())->toBe(PanelNavigationGroup::Events)
        ->and(RoundResource::getNavigationSort())->toBe(20);
});

it('shows the event under the round name and the kind as a badge', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7, name: 'Basketball');
    $round = Round::factory()->forEvent(7)->inSequence(1)->judged()->createOne(['name' => 'Semi final']);

    $component = Livewire::test(ListRounds::class)
        ->assertCanSeeTableRecords([$round])
        ->assertSee('Semi final')
        ->assertSee('Basketball')
        ->assertSee('Judged');

    $component->assertTableColumnFormattedStateSet('kind', 'Judged', $round);
});

it('shows an empty state with a create link when there are no rounds', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7, name: 'Basketball');

    Livewire::test(ListRounds::class)
        ->assertSee('No rounds yet')
        ->assertSee('New round');
});

it('organises the round form into sections', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7, name: 'Basketball');

    Livewire::test(CreateRound::class)
        ->assertFormFieldExists('event_id')
        ->assertFormFieldExists('name')
        ->assertFormFieldExists('sequence')
        ->assertFormFieldExists('kind')
        ->assertFormFieldExists('entry_order')
        ->assertSeeInOrder(['Round', 'Judging and order']);
});
