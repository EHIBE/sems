<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Filament\Components\RelationManagers\ReadOnlySegmentsRelationManager;
use App\Filament\Organizer\Resources\Events\Pages\ViewEvent as OrganizerView;
use App\Filament\Organizer\Resources\Events\RelationManagers\SegmentsRelationManager as OrganizerSegments;
use App\Filament\Publication\Resources\Events\Pages\ViewEvent as PublicationView;
use App\Filament\Tabulator\Resources\Events\Pages\ViewEvent as TabulatorView;
use App\Filament\Tabulator\Resources\Events\RelationManagers\SegmentsRelationManager as TabulatorSegments;
use App\Shared\Authorization\Role;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\JudgingSetupFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

/**
 * @param  list<string>  $weights
 * @param  list<string>  $squads
 * @return array{0: Event, 1: list<Event>}
 */
function pageantWithScores(array $weights = ['40.00', '60.00'], bool $approveLast = true, array $squads = ['Alpha', 'Beta']): array
{
    $editionId = resolve(CurrentEdition::class)->resolve()->id ?? 0;
    $pageant = Event::factory()->forEdition($editionId)->pageant()->create(['name' => 'Hiyas '.count($weights)]);
    $teams = array_map(fn (string $squad) => TeamFactory::new()->createOne(['squad_name' => $squad]), $squads);

    foreach ($teams as $team) {
        EventEntry::factory()->forEvent($pageant->id)->forTeam($team->id)->create();
    }

    $segments = [];

    foreach ($weights as $index => $weight) {
        $segment = Event::factory()->segmentOf($pageant, $weight)->create(['name' => $pageant->name.', Part '.($index + 1)]);
        $entries = [];

        foreach ($teams as $position => $team) {
            $entry = EventEntry::factory()->forEvent($segment->id)->forTeam($team->id)->create();
            $entries[] = ['event_entry_id' => $entry->id, 'rank' => $position + 1, 'raw_score' => $position === 0 ? '90.000' : '70.000'];
        }

        if ($approveLast || $index < count($weights) - 1) {
            $version = ResultVersionFactory::new()->forEvent($segment->id)->approved()->withEntries($entries)->createOne();
            $segment->forceFill(['official_version_id' => $version->id])->save();
        }

        $segments[] = $segment;
    }

    return [$pageant, $segments];
}

beforeEach(function (): void {
    Support::useEdition(Support::edition());
});

it('shows the approved pageant ranking with weighted points on the read-only event pages', function (string $panel, Role $role, string $view): void {
    Filament::setCurrentPanel($panel);
    actingAs(Support::user($role));
    [$pageant] = pageantWithScores();

    Livewire::test($view, ['record' => $pageant->getRouteKey()])
        ->assertOk()
        ->assertSee('Pageant ranking')
        ->assertSee('Part 1 (40.00 %)')
        ->assertSee('Alpha')
        ->assertSee('36.000')
        ->assertSee('54.000')
        ->assertSee('90.000')
        ->assertSee('Approved');
})->with([
    'organizer' => ['organizer', Role::Organizer, OrganizerView::class],
    'tabulator' => ['tabulator', Role::Tabulator, TabulatorView::class],
    'publication' => ['publication', Role::Publication, PublicationView::class],
]);

it('lists the segments still waiting for an approved result instead of a ranking', function (): void {
    Filament::setCurrentPanel('tabulator');
    actingAs(Support::user(Role::Tabulator));
    [$pageant] = pageantWithScores(approveLast: false);

    Livewire::test(TabulatorView::class, ['record' => $pageant->getRouteKey()])
        ->assertSee('Waiting for the approved result of Part 2.')
        ->assertDontSee('Place');
});

it('encodes hostile team and segment names in the breakdown and the segments table', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Support::user(Role::Organizer));
    [$pageant, $segments] = pageantWithScores(squads: ['<img src=x onerror=alert(1)>', 'Beta']);
    $segments[0]->forceFill(['name' => $pageant->name.', <script>alert(2)</script>'])->save();

    Livewire::test(OrganizerView::class, ['record' => $pageant->getRouteKey()])
        ->assertSeeHtml('&lt;img src=x onerror=alert(1)&gt;')
        ->assertSeeHtml('&lt;script&gt;alert(2)&lt;/script&gt;')
        ->assertDontSeeHtml('<img src=x onerror=alert(1)>')
        ->assertDontSeeHtml('<script>alert(2)</script>');
});

it('keeps the breakdown and the segments table to a flat number of queries', function (): void {
    Filament::setCurrentPanel('tabulator');
    actingAs(Support::user(Role::Tabulator));
    [$few] = pageantWithScores();
    [$many] = pageantWithScores(['20.00', '20.00', '20.00', '20.00', '20.00']);

    $small = QueryCounter::during(fn () => Livewire::test(TabulatorView::class, ['record' => $few->getRouteKey()]));
    $large = QueryCounter::during(fn () => Livewire::test(TabulatorView::class, ['record' => $many->getRouteKey()]));

    expect($large)->toBe($small);
});

it('copies volunteers to the chosen segments from the tabulator event page', function (): void {
    Filament::setCurrentPanel('tabulator');
    actingAs(Support::user(Role::Tabulator));
    [$pageant, $segments] = pageantWithScores();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();

    Livewire::test(TabulatorSegments::class, ['ownerRecord' => $pageant, 'pageClass' => TabulatorView::class])
        ->assertActionVisible(TestAction::make('copyVolunteers')->table())
        ->callAction(TestAction::make('copyVolunteers')->table(), ['user_ids' => [$vic->id, $dan->id], 'segment_ids' => [$segments[0]->id, $segments[1]->id]])
        ->assertNotified('4 volunteer assignments added');

    expect(VolunteerAssignment::query()->whereIn('event_id', [$segments[0]->id, $segments[1]->id])->count())->toBe(4);
});

it('asks for at least one volunteer before copying', function (): void {
    Filament::setCurrentPanel('tabulator');
    actingAs(Support::user(Role::Tabulator));
    [$pageant] = pageantWithScores();

    Livewire::test(TabulatorSegments::class, ['ownerRecord' => $pageant, 'pageClass' => TabulatorView::class])
        ->callAction(TestAction::make('copyVolunteers')->table(), ['user_ids' => [], 'segment_ids' => []])
        ->assertHasFormErrors(['user_ids' => 'required', 'segment_ids' => 'required']);

    expect(VolunteerAssignment::query()->count())->toBe(0);
});

it('gives the publication panel the segments table without any write action', function (): void {
    Filament::setCurrentPanel('publication');
    actingAs(Support::user(Role::Publication));
    [$pageant] = pageantWithScores();

    Livewire::test(ReadOnlySegmentsRelationManager::class, ['ownerRecord' => $pageant, 'pageClass' => PublicationView::class])
        ->assertOk()
        ->assertSee('Part 1')
        ->assertActionDoesNotExist(TestAction::make('copyVolunteers')->table())
        ->assertActionDoesNotExist(TestAction::make('editSegments')->table());
});

it('lets COA enter the scores of a segment that is not judged with a tally photo', function (): void {
    Filament::setCurrentPanel('tabulator');
    Storage::fake('local');
    actingAs(Support::user(Role::Tabulator));
    [$pageant, $segments] = pageantWithScores(approveLast: false);
    $onTheGo = $segments[1];
    $onTheGo->forceFill(['is_judged' => false])->save();
    [$first, $second] = EventEntry::query()->where('event_id', $onTheGo->id)->orderBy('id')->get()->map(static fn (EventEntry $entry): int => $entry->id)->all();

    Livewire::test(TabulatorSegments::class, ['ownerRecord' => $pageant, 'pageClass' => TabulatorView::class])
        ->assertActionHidden(TestAction::make('enterScores')->table($segments[0]))
        ->callAction(TestAction::make('enterScores')->table($onTheGo), [
            'scores' => [$first => '81.5', $second => '90'],
            'photo' => [UploadedFile::fake()->image('tally.jpg', 40, 30)],
        ])
        ->assertHasNoFormErrors()
        ->assertNotified('Segment scores submitted for review');

    $version = ResultVersion::query()->where('event_id', $onTheGo->id)->sole();

    expect($version->state)->toBe(VersionState::Submitted)
        ->and($version->entries()->orderBy('rank')->pluck('raw_score')->all())->toBe(['90.000', '81.500']);
});

it('opens the judge scores of a judged segment from its row on the tabulator event page', function (): void {
    Filament::setCurrentPanel('tabulator');
    actingAs(Support::user(Role::Tabulator));
    [$pageant, $segments] = pageantWithScores();
    RoundFactory::new()->forEvent($segments[0]->id)->judged()->inSequence(1)->createOne();
    $setup = JudgingSetupFactory::new()->forEvent($segments[0]->id)->createOne();
    JudgeAssignmentFactory::new()->forSetup($setup->id)->createOne();
    $segments[1]->forceFill(['is_judged' => false])->save();

    Livewire::test(TabulatorSegments::class, ['ownerRecord' => $pageant, 'pageClass' => TabulatorView::class])
        ->assertActionHidden(TestAction::make('viewScores')->table($segments[1]))
        ->mountAction(TestAction::make('viewScores')->table($segments[0]))
        ->assertMountedActionModalSee(['Judge scores: Part 1', 'Totals by judge', 'Not started']);
});

it('hides score entry from SSG on the organizer event page', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Support::user(Role::Organizer));
    [$pageant, $segments] = pageantWithScores(approveLast: false);
    $segments[1]->forceFill(['is_judged' => false])->save();

    Livewire::test(OrganizerSegments::class, ['ownerRecord' => $pageant, 'pageClass' => OrganizerView::class])
        ->assertActionDoesNotExist(TestAction::make('enterScores')->table($segments[1]));
});
