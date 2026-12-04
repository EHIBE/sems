<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Filament\Tabulator\Pages\PageantMonitorPage;
use App\Filament\Tabulator\Pages\ReviewPage;
use App\Shared\Authorization\Role;
use Database\Factories\AwardFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\JudgeRoundLockFactory;
use Database\Factories\JudgingSetupFactory;
use Database\Factories\RoundFactory;
use Database\Factories\TeamFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

/**
 * @param  array{0: string, 1: string}  $weights
 * @return array{0: EventFixture, 1: EventFixture, 2: EventFixture}
 */
function monitoredPageant(string $name = 'Hiyas ng NDDU: Binibini', array $weights = ['40.00', '60.00'], ?int $editionId = null): array
{
    $pageant = VerificationWorld::event($editionId, entries: 2, name: $name, session: null);
    $talent = VerificationWorld::event($editionId, entries: 2, name: $name.', Talent');
    $final = VerificationWorld::event($editionId, entries: 2, name: $name.', Final Q and A');
    DB::table('events')->where('id', $pageant->eventId)->update(['is_pageant' => true, 'scoring_format' => 'rubric']);
    DB::table('events')->where('id', $talent->eventId)->update(['parent_event_id' => $pageant->eventId, 'segment_weight' => $weights[0], 'is_judged' => true]);
    DB::table('events')->where('id', $final->eventId)->update(['parent_event_id' => $pageant->eventId, 'segment_weight' => $weights[1], 'is_judged' => true]);

    return [$pageant, $talent, $final];
}

/**
 * @param  array{0: string, 1: string}  $scores
 */
function monitoredVersion(EventFixture $segment, array $scores, VersionState $state = VersionState::Submitted): int
{
    [$first, $second] = $segment->entryIds;

    return VerificationWorld::version($segment, $state, entries: [
        ['event_entry_id' => $first, 'rank' => 1, 'raw_score' => $scores[0]],
        ['event_entry_id' => $second, 'rank' => 2, 'raw_score' => $scores[1]],
    ]);
}

/**
 * @param  array{0: string, 1: string}  $scores
 */
function approvedSegment(EventFixture $segment, array $scores): int
{
    $versionId = monitoredVersion($segment, $scores, VersionState::Approved);
    VerificationWorld::point($segment->eventId, $versionId);

    return $versionId;
}

it('shows each segment and the weighted contributions that exist while a segment waits', function (): void {
    [, $talent] = monitoredPageant();
    approvedSegment($talent, ['90.000', '80.000']);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)
        ->assertOk()
        ->assertSeeInOrder(['Final Q and A', '60%', 'No result yet', 'Talent', '40%', 'Approved'])
        ->assertSee('1 of 2')
        ->assertSee('Provisional')
        ->assertSee('Waiting for: Final Q and A')
        ->assertSee('36.000')
        ->assertSee('32.000')
        ->assertSee('Crown order: provisional')
        ->assertSeeHtml('wire:poll.5s');
});

it('ranks the crown from results still awaiting review and links COA to the review', function (): void {
    [, $talent, $final] = monitoredPageant();
    approvedSegment($talent, ['90.000', '80.000']);
    $waiting = monitoredVersion($final, ['70.000', '85.500']);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)
        ->assertSee('Submitted')
        ->assertSee('Open review')
        ->assertSeeHtml(e(ReviewPage::getUrl(['version' => $waiting])))
        ->assertDontSee('Waiting for:')
        ->assertSeeInOrder(['83.300', '78.000'])
        ->assertSee('Provisional');
});

it('shows the crown ready for COA review and then approved', function (): void {
    [$pageant, $talent, $final] = monitoredPageant();
    approvedSegment($talent, ['90.000', '80.000']);
    approvedSegment($final, ['70.000', '85.500']);
    $ranking = VerificationWorld::version($pageant, bySystem: true);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)
        ->assertSee('Ready for COA review')
        ->assertSeeHtml(e(ReviewPage::getUrl(['version' => $ranking])))
        ->assertSee('2 of 2');

    VerificationWorld::point($pageant->eventId, $ranking);

    Livewire::test(PageantMonitorPage::class)
        ->assertSee('Crown order: official')
        ->assertDontSee('Ready for COA review');
});

it('warns when the segment weights do not total 100 percent', function (): void {
    monitoredPageant(weights: ['40.00', '50.00']);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)->assertSee('The segment weights total 90%, not 100%');
});

it('shows the judges progress of each segment round', function (): void {
    [, $talent] = monitoredPageant();
    $round = RoundFactory::new()->forEvent($talent->eventId)->judged()->inSequence(1)->createOne();
    $setup = JudgingSetupFactory::new()->forEvent($talent->eventId)->createOne();
    $locked = JudgeAssignmentFactory::new()->forSetup($setup->id)->createOne();
    JudgeAssignmentFactory::new()->forSetup($setup->id)->createOne();
    JudgeRoundLockFactory::new()->forAssignment($locked->id)->forRound($round->id)->createOne();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)->assertSee('1 of 2 judges locked');
});

it('opens the judge scores of every judged segment in one slide-over, a tab per segment', function (): void {
    [, $talent] = monitoredPageant();
    RoundFactory::new()->forEvent($talent->eventId)->judged()->inSequence(1)->createOne();
    $setup = JudgingSetupFactory::new()->forEvent($talent->eventId)->createOne();
    $assignment = JudgeAssignmentFactory::new()->forSetup($setup->id)->createOne();
    $handle = DB::table('judges')->where('id', $assignment->judge_id)->value('handle');
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)
        ->mountAction(TestAction::make('segmentScores')->schemaComponent('live.segments_section', schema: 'content'))
        ->assertMountedActionModalSee(['Judge scores: Hiyas ng NDDU: Binibini', 'Talent', 'Totals by judge', is_string($handle) ? $handle : '']);
});

it('opens the first pageant, switches to another and refuses an event that is not a pageant of the edition', function (): void {
    [$binibini] = monitoredPageant();
    [$ginoo] = monitoredPageant('Hiyas ng NDDU: Ginoo');
    $other = VerificationWorld::event(name: 'Basketball Men');
    [$foreign] = monitoredPageant('Old pageant', editionId: EditionFactory::new()->rehearsal()->createOne()->id);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)
        ->assertSet('pageant', (string) $binibini->eventId)
        ->set('pageant', (string) $ginoo->eventId)
        ->assertSet('pageant', (string) $ginoo->eventId)
        ->assertSee('Hiyas ng NDDU: Ginoo')
        ->set('pageant', (string) $other->eventId)
        ->assertSet('pageant', (string) $binibini->eventId)
        ->set('pageant', (string) $foreign->eventId)
        ->assertSet('pageant', (string) $binibini->eventId)
        ->assertDontSee('Old pageant');
});

it('explains an edition without a pageant and a pageant without segments', function (): void {
    VerificationWorld::event();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)->assertSee('There is no pageant in this edition');

    $pageant = VerificationWorld::event(entries: 2, name: 'Hiyas ng NDDU: Ginoo', session: null);
    DB::table('events')->where('id', $pageant->eventId)->update(['is_pageant' => true, 'scoring_format' => 'rubric']);

    Livewire::test(PageantMonitorPage::class)->assertSee('This pageant has no segments yet');
});

it('escapes hostile segment and team names', function (): void {
    [$pageant, $talent] = monitoredPageant();
    DB::table('events')->where('id', $talent->eventId)->update(['name' => 'Hiyas ng NDDU: Binibini, <script>alert(1)</script>']);
    DB::table('event_entries')->where('event_id', $pageant->eventId)->update(['label' => null]);
    DB::table('teams')->update(['squad_name' => '<img src=x onerror=alert(2)>']);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<img src=x onerror=alert(2)>')
        ->assertSeeHtml(e('<script>alert(1)</script>'))
        ->assertSeeHtml(e('<img src=x onerror=alert(2)>'));
});

it('reads the board in a fixed number of queries however many entries compete', function (): void {
    [$pageant, $talent, $final] = monitoredPageant();
    approvedSegment($talent, ['90.000', '80.000']);
    monitoredVersion($final, ['70.000', '85.500']);
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(PageantMonitorPage::class);
    DB::enableQueryLog();
    $component->call('$refresh');
    $few = count(DB::getQueryLog());

    foreach (['XA', 'XB', 'XC'] as $code) {
        $teamId = TeamFactory::new()->createOne(['code' => $code])->id;

        foreach ([$pageant, $talent, $final] as $event) {
            EventEntryFactory::new()->forEvent($event->eventId)->forTeam($teamId)->createOne();
        }
    }

    DB::flushQueryLog();
    $component->call('$refresh');

    expect(count(DB::getQueryLog()))->toBe($few);
});

it('opens at its panel address for COA and turns every other role away', function (): void {
    monitoredPageant();
    actingAs(Users::with(Role::Tabulator));
    get('/tabulator/pageant-monitor')->assertOk()->assertSee('Pageant monitor');

    foreach ([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer] as $role) {
        actingAs(Users::with($role));
        get('/tabulator/pageant-monitor')->assertForbidden();
    }
});

it('refuses every role but COA even when the page is mounted directly', function (Role $role): void {
    monitoredPageant();
    actingAs(Users::with($role));

    Livewire::test(PageantMonitorPage::class)->assertForbidden();
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('opens a tiebreaker on the Final Q and A for a tie in the crown and lists it', function (): void {
    [$pageant, $talent, $final] = monitoredPageant();
    approvedSegment($talent, ['90.000', '80.000']);
    approvedSegment($final, ['70.000', '76.667']);
    actingAs(Users::with(Role::Tabulator));
    [$ceat, $bc] = $pageant->entryIds;

    Livewire::test(PageantMonitorPage::class)
        ->assertActionVisible('openTiebreaker')
        ->callAction('openTiebreaker', ['tie' => $ceat.','.$bc, 'segment_id' => $final->eventId])
        ->assertHasNoActionErrors()
        ->assertNotified('Tiebreaker 1 opened')
        ->assertSee('Tiebreakers')
        ->assertSee('Waiting for the judges and COA');

    expect(DB::table('rounds')->where('event_id', $final->eventId)->where('is_tiebreaker', true)->count())->toBe(1);
});

it('hides the tiebreaker action when the crown has no tie', function (): void {
    [$pageant, $talent, $final] = monitoredPageant();
    approvedSegment($talent, ['90.000', '80.000']);
    approvedSegment($final, ['70.000', '85.500']);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(PageantMonitorPage::class)->assertActionHidden('openTiebreaker');

    expect(DB::table('rounds')->where('is_tiebreaker', true)->count())->toBe(0);
});

it('suggests the places of a Best in award from the approved segment scores', function (): void {
    [$pageant, $talent, $final] = monitoredPageant();
    approvedSegment($talent, ['90.000', '80.000']);
    $award = AwardFactory::new()->tenths(2500)->titled('Best in Talent')->createOne(['edition_id' => $pageant->editionId, 'event_id' => $pageant->eventId]);
    $award->segments()->create(['event_id' => $talent->eventId, 'weight_hundredths' => 10000]);
    $award->places()->create(['place' => 2, 'points_tenths' => 2250]);
    actingAs(Users::with(Role::Tabulator));
    [$first, $second] = array_values($pageant->codes);

    Livewire::test(PageantMonitorPage::class)
        ->assertSee('Best in Talent')
        ->assertSeeInOrder(['1st place, 250.0 points', $first, '90.000', '2nd place, 225.0 points', $second, '80.000'])
        ->assertSee('Not confirmed');

    $award->segments()->create(['event_id' => $final->eventId, 'weight_hundredths' => 1]);

    Livewire::test(PageantMonitorPage::class)->assertSee('Waiting for every linked segment to have an approved score.');
});
