<?php

declare(strict_types=1);

use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Filament\Components\RelationManagers\ReadOnlyRoundsRelationManager;
use App\Filament\Organizer\Resources\Events\Pages\EditEvent;
use App\Filament\Organizer\Resources\Events\RelationManagers\RoundsRelationManager;
use App\Filament\Publication\Resources\Events\Pages\ViewEvent as PublicationView;
use App\Filament\Tabulator\Resources\Events\Pages\ViewEvent as TabulatorView;
use App\Shared\Authorization\Role;
use Database\Factories\ResultVersionFactory;
use Database\Factories\TeamFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

dataset('round panels', [
    'organizer' => ['organizer', Role::Organizer, RoundsRelationManager::class, EditEvent::class],
    'tabulator' => ['tabulator', Role::Tabulator, ReadOnlyRoundsRelationManager::class, TabulatorView::class],
    'publication' => ['publication', Role::Publication, ReadOnlyRoundsRelationManager::class, PublicationView::class],
]);

function matchupEntry(int $eventId, string $code, string $squad = 'Squad'): int
{
    $team = TeamFactory::new()->createOne(['code' => $code, 'squad_name' => $squad]);

    return EventEntry::factory()->forEvent($eventId)->forTeam($team->id)->createOne()->id;
}

function matchupRound(int $eventId, int $sequence, string $name, int $first, int $second): Round
{
    $round = Round::factory()->forEvent($eventId)->inSequence($sequence)->match()->createOne(['name' => $name]);
    RoundSide::factory()->forRound($round->id, 1)->entry($first)->createOne();
    RoundSide::factory()->forRound($round->id, 2)->entry($second)->createOne();

    return $round;
}

/**
 * @return Testable<Component>
 */
function matchupManager(string $panel, Role $role, string $manager, string $page, Event $event): Testable
{
    Filament::setCurrentPanel($panel);
    actingAs(Support::user($role));

    return Livewire::test($manager, ['ownerRecord' => $event, 'pageClass' => $page]);
}

/**
 * @param  Testable<Component>  $component
 */
function matchupModalHtml(Testable $component): string
{
    $instance = $component->instance();

    return $instance instanceof HasSchemas ? ($instance->getSchema('mountedActionSchema0')?->toHtml() ?? '') : '';
}

function matchupQueries(Closure $work): int
{
    app()->forgetScopedInstances();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $work();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

beforeEach(function (): void {
    Support::useEdition(Support::edition());
});

it('shows who fights, what feeds a side and how many entries a ranked round has', function (string $panel, Role $role, string $manager, string $page): void {
    $event = Event::factory()->create();
    $ceat = matchupEntry($event->id, 'CEAT');
    $bc = matchupEntry($event->id, 'BC');
    $first = matchupRound($event->id, 1, 'Round 1', $ceat, $bc);
    $second = matchupRound($event->id, 2, 'Round 2', $bc, $ceat);
    $final = Round::factory()->forEvent($event->id)->inSequence(3)->match()->createOne(['name' => 'Final']);
    RoundSide::factory()->forRound($final->id, 1)->source($first->id, SideOutcome::Winner)->createOne();
    RoundSide::factory()->forRound($final->id, 2)->source($second->id, SideOutcome::Loser)->createOne();
    $ranked = Round::factory()->forEvent($event->id)->inSequence(4)->withEntryOrder(1, 2, 3, 4, 5, 6)->createOne();

    matchupManager($panel, $role, $manager, $page, $event)
        ->assertTableColumnStateSet('matchup', 'CEAT vs BC', $first)
        ->assertTableColumnStateSet('matchup', 'Winner of Round 1 vs Loser of Round 2', $final)
        ->assertTableColumnStateSet('matchup', '6 entries', $ranked)
        ->assertTableColumnDoesNotExist('kind')
        ->assertTableColumnDoesNotExist('format');
})->with('round panels');

it('adds no queries to the matchup column for more rounds', function (): void {
    $few = Event::factory()->create();
    $many = Event::factory()->create();
    matchupRound($few->id, 1, 'Only', matchupEntry($few->id, 'AA'), matchupEntry($few->id, 'BB'));

    foreach (range(1, 8) as $number) {
        matchupRound($many->id, $number, 'Match '.$number, matchupEntry($many->id, 'M'.$number.'A'), matchupEntry($many->id, 'M'.$number.'B'));
    }

    matchupManager('tabulator', Role::Tabulator, ReadOnlyRoundsRelationManager::class, TabulatorView::class, $few);

    $fewQueries = matchupQueries(fn () => matchupManager('tabulator', Role::Tabulator, ReadOnlyRoundsRelationManager::class, TabulatorView::class, $few)->call('$refresh'));
    $manyQueries = matchupQueries(fn () => matchupManager('tabulator', Role::Tabulator, ReadOnlyRoundsRelationManager::class, TabulatorView::class, $many)->call('$refresh'));

    expect($manyQueries)->toBe($fewQueries);
});

it('opens a read-only view of the round with both teams, escaped', function (string $panel, Role $role, string $manager, string $page): void {
    $event = Event::factory()->create();
    $hostile = matchupEntry($event->id, 'CEAT', '<script>alert(1)</script>');
    $bc = matchupEntry($event->id, 'BC', 'Business Squad');
    $round = matchupRound($event->id, 1, 'Opening match', $hostile, $bc);

    $component = matchupManager($panel, $role, $manager, $page, $event)
        ->assertActionVisible(TestAction::make('view')->table($round))
        ->mountAction(TestAction::make('view')->table($round));
    $html = matchupModalHtml($component);

    expect($html)->toContain('CEAT vs BC')
        ->toContain('Business Squad')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->and(str_contains($html, '<script>alert(1)</script>'))->toBeFalse()
        ->and(str_contains($html, 'Result state'))->toBe($panel !== 'publication');
})->with('round panels');

it('shows SSG the state of the approved result of a round and nothing of a newer submitted one', function (): void {
    $event = Event::factory()->create();
    $round = matchupRound($event->id, 1, 'Opening match', matchupEntry($event->id, 'CEAT'), matchupEntry($event->id, 'BC'));
    ResultVersionFactory::new()->forEvent($event->id)->forRound($round->id)->numbered(1)->submitted()->createOne();
    $view = TestAction::make('view')->table($round);

    $before = matchupModalHtml(matchupManager('organizer', Role::Organizer, RoundsRelationManager::class, EditEvent::class, $event)->mountAction($view));

    expect($before)->toContain('No result yet')
        ->and(str_contains($before, 'Submitted'))->toBeFalse();

    $approved = ResultVersionFactory::new()->forEvent($event->id)->forRound($round->id)->numbered(2)->approved()->createOne();
    ResultVersionFactory::new()->forEvent($event->id)->forRound($round->id)->numbered(3)->submitted()->createOne();
    DB::table('rounds')->where('id', $round->id)->update(['official_version_id' => $approved->id]);

    $after = matchupModalHtml(matchupManager('organizer', Role::Organizer, RoundsRelationManager::class, EditEvent::class, $event)->mountAction($view));

    expect($after)->toContain('Approved')
        ->and(str_contains($after, 'Submitted'))->toBeFalse();
});
