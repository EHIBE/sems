<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Filament\Organizer\Resources\Events\Pages\ListEvents;
use App\Filament\Organizer\Resources\Events\Pages\ViewEvent;
use App\Filament\Organizer\Resources\Events\Pages\ViewEventBracket;
use App\Filament\Organizer\Resources\Events\RelationManagers\RoundsRelationManager;
use App\Filament\Tests\Support\BracketWorld;
use App\Shared\Authorization\Role;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Support::user(Role::Organizer));
});

function organizerEdition(): EditionData
{
    $edition = Support::edition();
    Support::useEdition($edition);

    return $edition;
}

it('saves a new match name through the edit action and keeps the teams', function (): void {
    $edition = organizerEdition();
    $world = BracketWorld::event($edition, CompetitionFormat::SingleElimination);
    BracketWorld::build($world['event'], $world['entries']);
    $round = Round::query()->where('event_id', $world['event']->id)->with('sides')->orderBy('sequence')->firstOrFail();
    $sides = $round->sideChoices();

    Livewire::test(ViewEventBracket::class, ['record' => $world['event']->getRouteKey()])
        ->callAction('editMatch', ['name' => 'Opening match', 'venue_id' => null, 'starts_at' => '2026-12-14 06:00:00', 'ends_at' => null, 'day_number' => '1'], ['round' => $round->id])
        ->assertHasNoActionErrors()
        ->assertNotified('Match saved');
    $saved = $round->refresh()->load('sides');

    expect($saved->name)->toBe('Opening match')
        ->and($saved->starts_at?->setTimezone('Asia/Manila')->format('Y-m-d H:i'))->toBe('2026-12-14 06:00')
        ->and($saved->sideChoices())->toBe($sides);
});

it('does not edit a round of another event', function (): void {
    $edition = organizerEdition();
    $world = BracketWorld::event($edition, CompetitionFormat::SingleElimination);
    $other = BracketWorld::event($edition, CompetitionFormat::SingleElimination);
    BracketWorld::build($other['event'], $other['entries']);
    $foreign = Round::query()->where('event_id', $other['event']->id)->firstOrFail();

    Livewire::test(ViewEventBracket::class, ['record' => $world['event']->getRouteKey()])
        ->assertActionHidden('editMatch', ['round' => $foreign->id]);
});

it('swaps two teams through the swap action', function (): void {
    $edition = organizerEdition();
    $world = BracketWorld::event($edition, CompetitionFormat::SingleElimination);
    BracketWorld::build($world['event'], $world['entries']);
    $round = Round::query()->where('event_id', $world['event']->id)->with('sides')->orderBy('sequence')->firstOrFail();
    $first = $round->sides->firstWhere('side', 1)?->event_entry_id;
    $other = array_values(array_filter($world['entries'], fn (EventEntry $entry): bool => ! in_array($entry->id, $round->sides->pluck('event_entry_id')->all(), true)))[0];

    Livewire::test(ViewEventBracket::class, ['record' => $world['event']->getRouteKey()])
        ->callAction('swapTeam', ['team' => $other->id], ['round' => $round->id, 'side' => 1])
        ->assertHasNoActionErrors();

    expect(RoundSide::query()->where('round_id', $round->id)->where('side', 1)->value('event_entry_id'))->toBe($other->id)
        ->and(RoundSide::query()->where('event_entry_id', $first)->exists())->toBeTrue();
});

it('hides the swap action on a side that takes the winner of another match', function (): void {
    $edition = organizerEdition();
    $world = BracketWorld::event($edition, CompetitionFormat::SingleElimination);
    BracketWorld::build($world['event'], $world['entries']);
    $final = Round::query()->where('event_id', $world['event']->id)->orderByDesc('sequence')->firstOrFail();

    Livewire::test(ViewEventBracket::class, ['record' => $world['event']->getRouteKey()])
        ->assertActionHidden('swapTeam', ['round' => $final->id, 'side' => 1]);
});

it('builds, rebuilds and refuses a duplicate seed', function (): void {
    $edition = organizerEdition();
    $world = BracketWorld::event($edition, CompetitionFormat::SingleElimination);
    $ids = array_map(static fn (EventEntry $entry): int => $entry->id, $world['entries']);

    Livewire::test(ViewEventBracket::class, ['record' => $world['event']->getRouteKey()])
        ->assertActionVisible('buildBracket')
        ->callAction('buildBracket', ['seed_1' => $ids[0], 'seed_2' => $ids[0], 'seed_3' => $ids[2], 'seed_4' => $ids[3]])
        ->assertHasActionErrors();

    expect(Round::query()->count())->toBe(0);

    Livewire::test(ViewEventBracket::class, ['record' => $world['event']->getRouteKey()])
        ->callAction('buildBracket', ['seed_1' => $ids[3], 'seed_2' => $ids[2], 'seed_3' => $ids[1], 'seed_4' => $ids[0], 'with_third_place' => true])
        ->assertHasNoActionErrors();

    expect(Round::query()->where('event_id', $world['event']->id)->count())->toBe(4);
    assertDatabaseHas('audit_log', ['action' => 'bracket.generated']);
});

it('removes the bracket of a Final ranking only event and hides the link without one', function (): void {
    $edition = organizerEdition();
    $world = BracketWorld::event($edition, CompetitionFormat::SingleElimination);
    BracketWorld::build($world['event'], $world['entries']);
    $plain = BracketWorld::event($edition, CompetitionFormat::FinalRankingOnly);
    $world['event']->forceFill(['competition_format' => CompetitionFormat::FinalRankingOnly])->save();

    Livewire::test(ListEvents::class)
        ->assertTableActionVisible('bracket', $world['event'])
        ->assertTableActionHidden('bracket', $plain['event']);

    Livewire::test(ViewEventBracket::class, ['record' => $world['event']->getRouteKey()])
        ->assertActionVisible('buildBracket')
        ->callAction('buildBracket')
        ->assertHasNoActionErrors();

    expect(Round::query()->where('event_id', $world['event']->id)->count())->toBe(0);
});

it('shows the event detail with the rounds relation and the bracket header action', function (): void {
    $edition = organizerEdition();
    $world = BracketWorld::event($edition, CompetitionFormat::SingleElimination);
    BracketWorld::build($world['event'], $world['entries']);

    Livewire::test(ViewEvent::class, ['record' => $world['event']->getRouteKey()])
        ->assertOk()
        ->assertSee('Basketball')
        ->assertActionVisible('bracket')
        ->assertActionVisible('edit');
});

it('lists, creates, edits and deletes rounds from the rounds relation manager through the actions', function (): void {
    $edition = organizerEdition();
    $event = Event::factory()->forEdition($edition->id)->create();
    $manual = Round::factory()->forEvent($event->id)->inSequence(1)->createOne(['name' => 'Heat 1']);
    $foreign = Round::factory()->forEvent(Event::factory()->forEdition($edition->id)->create()->id)->inSequence(1)->createOne();

    $manager = Livewire::test(RoundsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
        ->assertCanSeeTableRecords([$manual])
        ->assertCanNotSeeTableRecords([$foreign])
        ->callAction(TestAction::make('create')->table(), ['name' => 'Heat 2', 'sequence' => 2, 'kind' => 'informational', 'format' => 'ranked'])
        ->assertHasNoFormErrors();

    assertDatabaseHas('rounds', ['event_id' => $event->id, 'name' => 'Heat 2']);

    $manager->callAction(TestAction::make('edit')->table($manual), ['name' => 'Heat One', 'sequence' => 1, 'kind' => 'informational', 'format' => 'ranked'])
        ->assertHasNoFormErrors();
    assertDatabaseHas('rounds', ['id' => $manual->id, 'name' => 'Heat One']);

    $manager->callAction(TestAction::make('delete')->table($manual));
    expect(Round::query()->whereKey($manual->id)->exists())->toBeFalse()
        ->and(DB::table('audit_log')->where('action', 'round.updated')->count())->toBeGreaterThanOrEqual(2);
});

it('keeps the event list query count flat as events grow', function (): void {
    $edition = organizerEdition();
    $count = function (): int {
        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });
        Livewire::test(ListEvents::class)->assertOk();

        return $queries;
    };

    Event::factory()->forEdition($edition->id)->count(2)->create();
    $few = $count();
    Event::factory()->forEdition($edition->id)->count(8)->create();

    expect($count())->toBeLessThanOrEqual($few + 2);
});
