<?php

declare(strict_types=1);

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Filament\Organizer\Resources\Events\Pages\ViewEventBracket as OrganizerBracket;
use App\Filament\Tabulator\Resources\Events\Pages\ViewEventBracket as TabulatorBracket;
use App\Filament\Tests\Support\BracketWorld;
use App\Shared\Authorization\Role;
use Database\Factories\ResultEntryFactory;
use Database\Factories\ResultVersionFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\AssertionFailedError;

use function Pest\Laravel\actingAs;

/**
 * @return list<int> The entry ids of a three-team league where every team won once
 */
function tiedLeaguePage(string $panel, Role $role): array
{
    Filament::setCurrentPanel($panel);
    $edition = Support::edition();
    Support::useEdition($edition);
    $world = BracketWorld::event($edition, CompetitionFormat::RoundRobinFinal, 3);
    BracketWorld::build($world['event'], $world['entries']);
    actingAs(Support::user($role));
    $ids = array_map(static fn (EventEntry $entry): int => $entry->id, $world['entries']);
    $beats = [$ids[0] => $ids[1], $ids[1] => $ids[2], $ids[2] => $ids[0]];

    foreach (Round::query()->where('bracket', BracketSide::Group)->with('sides')->get() as $round) {
        [$first, $second] = [$round->sides[0]->event_entry_id ?? 0, $round->sides[1]->event_entry_id ?? 0];
        $winner = ($beats[$first] ?? null) === $second ? $first : $second;
        $version = ResultVersionFactory::new()->createOne(['event_id' => $round->event_id, 'round_id' => $round->id, 'state' => 'approved']);
        ResultEntryFactory::new()->create(['result_version_id' => $version->id, 'event_entry_id' => $winner, 'rank' => 1, 'status' => 'competing']);
        ResultEntryFactory::new()->create(['result_version_id' => $version->id, 'event_entry_id' => $winner === $first ? $second : $first, 'rank' => 2, 'status' => 'competing']);
        $round->forceFill(['official_version_id' => $version->id])->save();
    }

    return [...$ids, $world['event']->id];
}

it('lets COA settle a league tie from the bracket page', function (): void {
    [$first, , $third, $eventId] = tiedLeaguePage('tabulator', Role::Tabulator);

    Livewire::test(TabulatorBracket::class, ['record' => $eventId])
        ->assertSee('Waiting for the league tie')
        ->assertActionVisible('settleLeagueTie')
        ->callAction('settleLeagueTie', ['first' => $third, 'second' => $first, 'reason' => 'Drawing of lots'])
        ->assertHasNoActionErrors()
        ->assertNotified('League tie settled');

    $final = Round::query()->where('bracket', BracketSide::Final)->firstOrFail();

    expect(RoundSide::query()->where('round_id', $final->id)->orderBy('side')->pluck('event_entry_id')->all())->toBe([$third, $first]);
});

it('hides the league tie action from the organizer and ignores a forged call', function (): void {
    [$first, $second, , $eventId] = tiedLeaguePage('organizer', Role::Organizer);

    $component = Livewire::test(OrganizerBracket::class, ['record' => $eventId])
        ->assertActionHidden('settleLeagueTie');

    expect(fn () => $component->callAction('settleLeagueTie', ['first' => $first, 'second' => $second, 'reason' => 'Forged']))->toThrow(AssertionFailedError::class);

    expect(RoundSide::query()->whereIn('round_id', Round::query()->where('bracket', BracketSide::Final)->select('id'))->count())->toBe(0);
});
