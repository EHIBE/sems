<?php

declare(strict_types=1);

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Filament\Organizer\Resources\Events\Pages\ViewEventBracket as OrganizerBracket;
use App\Filament\Publication\Resources\Events\Pages\ViewEventBracket as PublicationBracket;
use App\Filament\Tabulator\Resources\Events\Pages\ViewEventBracket as TabulatorBracket;
use App\Filament\Tests\Support\BracketWorld;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\AssertionFailedError;

use function Pest\Laravel\actingAs;

dataset('bracket panels', [
    'organizer' => ['organizer', Role::Organizer, OrganizerBracket::class],
    'tabulator' => ['tabulator', Role::Tabulator, TabulatorBracket::class],
    'publication' => ['publication', Role::Publication, PublicationBracket::class],
]);

dataset('read-only bracket panels', [
    'tabulator' => ['tabulator', Role::Tabulator, TabulatorBracket::class],
    'publication' => ['publication', Role::Publication, PublicationBracket::class],
]);

dataset('formats', [
    'single' => [CompetitionFormat::SingleElimination, 4, 'Semifinals'],
    'double' => [CompetitionFormat::DoubleElimination, 4, 'Losers Final'],
    'round robin' => [CompetitionFormat::RoundRobin, 4, 'League table'],
    'round robin and final' => [CompetitionFormat::RoundRobinFinal, 5, 'League ranks 1 and 2 play the final'],
]);

/**
 * @return array{event: Event, entries: list<EventEntry>}
 */
function bracketSetup(string $panel, Role $role, CompetitionFormat $format, int $teams = 4, bool $hostile = false, bool $build = true): array
{
    Filament::setCurrentPanel($panel);
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $world = BracketWorld::event($edition, $format, $teams, $hostile);

    if ($build) {
        BracketWorld::build($world['event'], $world['entries']);
    }

    return $world;
}

it('renders every format with state labels and polls', function (string $panel, Role $role, string $page, CompetitionFormat $format, int $teams, string $marker): void {
    $world = bracketSetup($panel, $role, $format, $teams);

    Livewire::test($page, ['record' => $world['event']->getRouteKey()])
        ->assertOk()
        ->assertSee($marker)
        ->assertSee('Next to play')
        ->assertSeeHtml('wire:poll.10s.visible')
        ->assertSeeHtml('data-bracket-format="'.$format->value.'"');
})->with('bracket panels')->with('formats');

it('shows the empty state before a bracket is built', function (string $panel, Role $role, string $page): void {
    $world = bracketSetup($panel, $role, CompetitionFormat::SingleElimination, build: false);

    Livewire::test($page, ['record' => $world['event']->getRouteKey()])->assertSee('No bracket yet');
})->with('bracket panels');

it('encodes a hostile round and squad name', function (string $panel, Role $role, string $page): void {
    $world = bracketSetup($panel, $role, CompetitionFormat::SingleElimination, hostile: true);
    Round::query()->where('event_id', $world['event']->id)->first()?->forceFill(['name' => BracketWorld::HOSTILE])->save();

    Livewire::test($page, ['record' => $world['event']->getRouteKey()])
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
})->with('bracket panels');

it('cannot open the bracket of an event of another edition', function (string $panel, Role $role, string $page): void {
    bracketSetup($panel, $role, CompetitionFormat::SingleElimination);
    $other = Event::factory()->forEdition(Support::edition(name: 'Other')->id)->create();

    Livewire::test($page, ['record' => $other->getRouteKey()])->assertNotFound();
})->with('bracket panels');

it('refuses a volunteer', function (): void {
    Filament::setCurrentPanel('tabulator');
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Volunteer));
    $world = BracketWorld::event($edition, CompetitionFormat::SingleElimination);

    Livewire::test(TabulatorBracket::class, ['record' => $world['event']->getRouteKey()])->assertForbidden();
});

it('writes nothing for a preview, a what if pick or a reset', function (): void {
    $world = bracketSetup('organizer', Role::Organizer, CompetitionFormat::SingleElimination);
    $before = BracketWorld::counts();

    $page = Livewire::test(OrganizerBracket::class, ['record' => $world['event']->getRouteKey()])
        ->callAction('whatIf')
        ->assertSet('isWhatIfMode', true);
    $ready = Round::query()->where('event_id', $world['event']->id)->orderBy('sequence')->firstOrFail();

    $page->call('pick', $ready->id, 1)
        ->assertSet('picks', [$ready->id => 1])
        ->assertSee('What if, not saved')
        ->call('pick', $ready->id, 1)
        ->assertSet('picks', [])
        ->call('pick', $ready->id, 3)
        ->assertStatus(422);

    Livewire::test(OrganizerBracket::class, ['record' => $world['event']->getRouteKey()])
        ->callAction('preview', ['seed_1' => $world['entries'][1]->id, 'seed_2' => $world['entries'][0]->id, 'seed_3' => $world['entries'][2]->id, 'seed_4' => $world['entries'][3]->id])
        ->assertSet('isPreview', true)
        ->assertSee('Preview, not saved')
        ->assertDontSeeHtml('wire:poll');

    expect(BracketWorld::counts())->toBe($before);
});

it('refuses build, edit, swap and pick from a read-only panel and writes nothing', function (string $panel, Role $role, string $page): void {
    $world = bracketSetup($panel, $role, CompetitionFormat::SingleElimination);
    $before = BracketWorld::counts();
    $round = Round::query()->where('event_id', $world['event']->id)->orderBy('sequence')->firstOrFail();
    $entries = $world['entries'];

    $component = Livewire::test($page, ['record' => $world['event']->getRouteKey()])
        ->assertActionHidden('buildBracket')
        ->assertActionHidden('preview')
        ->assertActionHidden('whatIf');

    $forged = [
        fn () => $component->callAction('buildBracket', ['seed_1' => $entries[3]->id, 'seed_2' => $entries[2]->id, 'seed_3' => $entries[1]->id, 'seed_4' => $entries[0]->id]),
        fn () => $component->callAction('editMatch', ['name' => 'Hacked'], ['round' => $round->id]),
        fn () => $component->callAction('swapTeam', ['team' => $entries[3]->id], ['round' => $round->id, 'side' => 1]),
    ];

    foreach ($forged as $call) {
        expect($call)->toThrow(AssertionFailedError::class);
    }

    $component->call('pick', $round->id, 1)->assertStatus(403);

    expect(BracketWorld::counts())->toBe($before)
        ->and(Round::query()->whereKey($round->id)->value('name'))->toBe($round->name);
})->with('read-only bracket panels');

it('draws a line only where a winner moves on to the next column', function (CompetitionFormat $format, int $teams): void {
    $world = bracketSetup('organizer', Role::Organizer, $format, $teams);
    $page = Livewire::test(OrganizerBracket::class, ['record' => $world['event']->getRouteKey()])->instance();
    expect($page)->toBeInstanceOf(OrganizerBracket::class);
    assert($page instanceof OrganizerBracket);

    foreach ([BracketSide::Winners, BracketSide::Losers] as $side) {
        $columns = $page->columns($side);
        $columnOf = [];

        foreach ($columns as $index => $column) {
            foreach ($column['slots'] as $slot) {
                if ($slot['match'] !== null) {
                    $columnOf[$slot['match']->roundId] = $index;
                }
            }
        }

        $expected = RoundSide::query()
            ->whereIn('round_id', array_keys($columnOf))
            ->whereIn('source_round_id', array_keys($columnOf))
            ->where('source_outcome', SideOutcome::Winner)
            ->get()
            ->map(static fn (RoundSide $feed): string => $feed->source_round_id.'>'.$feed->round_id)
            ->sort()->values()->all();
        $drawn = [];
        $joinedIn = [];

        foreach ($columns as $index => $column) {
            foreach ($column['slots'] as $position => $slot) {
                if ($slot['joinsIn']) {
                    $joinedIn[] = $slot['match']?->roundId;
                }

                if ($slot['joinsOut']) {
                    $drawn[] = $slot['match']?->roundId.'>'.$columns[$index + 1]['slots'][$column['pairs'] ? intdiv($position, 2) : $position]['match']?->roundId;
                }
            }
        }

        sort($drawn);
        $targets = array_values(array_unique(array_map(static fn (string $line): int => (int) explode('>', $line)[1], $drawn)));
        sort($targets);
        sort($joinedIn);

        expect($drawn)->toBe($expected)->and($joinedIn)->toBe($targets);
    }
})->with([CompetitionFormat::SingleElimination, CompetitionFormat::DoubleElimination])->with([2, 3, 4, 5, 6, 7, 8, 9, 12, 16]);

it('renders a card action only where it is allowed', function (string $panel, Role $role, string $page): void {
    $world = bracketSetup($panel, $role, CompetitionFormat::SingleElimination);
    $html = Livewire::test($page, ['record' => $world['event']->getRouteKey()])->html();
    $isOrganizer = $role === Role::Organizer;

    expect(substr_count($html, "wire:click=\"mountAction('swapTeam'"))->toBe($isOrganizer ? 4 : 0)
        ->and(substr_count($html, "wire:click=\"mountAction('editMatch'"))->toBe($isOrganizer ? 3 : 0)
        ->and($html)->not->toContain('Review result')
        ->and($html)->not->toContain('disabled="disabled"');
})->with('bracket panels');
