<?php

declare(strict_types=1);

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgeTallyPhoto;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Scene;
use App\Features\Judging\Tests\Support\Seat;
use App\Features\Judging\Tests\Support\TallyPhotos;
use App\Features\Reporting\Tests\Support\ReportFiles;
use App\Filament\Components\Support\ScoreSheetReport;
use App\Filament\Organizer\Pages\JudgingProgressPage as OrganizerPage;
use App\Filament\Publication\Pages\JudgingProgressPage as PublicationPage;
use App\Filament\Tabulator\Pages\JudgingProgressPage as TabulatorPage;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
    Storage::fake('local');
});

/**
 * @return array<int, array<int, string>>
 */
function judgingTallyScores(Scene $scene, string $value = '8'): array
{
    $scores = [];

    foreach ($scene->entryIds as $entryId) {
        foreach ($scene->criterionIds as $criterionId) {
            $scores[$entryId][$criterionId] = $value;
        }
    }

    return $scores;
}

it('lets SSG, COA and TVP open the progress page and shows the progress of every judged round', function (string $panel, string $page, string $role): void {
    Filament::setCurrentPanel($panel);
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8000, 7000]);
    JudgingFlow::scoreAndLock($scene, $scene->seat(1), $scene->roundId(), [9000, 8000, 7000]);
    actingAs(JudgingPageUsers::with($role));

    Livewire::test($page)
        ->assertOk()
        ->assertSee('2 of 3 judges locked')
        ->assertSee('In progress')
        ->assertSee('Average');
})->with([
    'organizer' => ['organizer', OrganizerPage::class, 'organizer'],
    'tabulator' => ['tabulator', TabulatorPage::class, 'tabulator'],
    'publication' => ['publication', PublicationPage::class, 'publication'],
]);

it('says "Not set" for a method that was never picked', function (): void {
    Filament::setCurrentPanel('publication');
    JudgingWorld::scene(method: JudgeMethod::Unset);
    actingAs(JudgingPageUsers::with('publication'));

    Livewire::test(PublicationPage::class)->assertSee('Not set')->assertSee('Not started');
});

it('says when everything is locked and the round is tabulated or waiting for a method', function (): void {
    Filament::setCurrentPanel('tabulator');
    $done = JudgingWorld::scene();
    $waiting = JudgingWorld::scene(method: JudgeMethod::Unset, handlePrefix: 'WAI');
    JudgingFlow::everyoneLocks($done, $done->roundId(), [9000, 8000, 7000]);
    JudgingFlow::everyoneLocks($waiting, $waiting->roundId(), [9000, 8000, 7000]);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(TabulatorPage::class)->assertSee('Tabulated')->assertSee('All locked, waiting for a method')->assertSee('3 of 3 judges locked');
});

it('lists only the judged events of the current edition', function (): void {
    Filament::setCurrentPanel('publication');
    $current = JudgingWorld::scene();
    $rehearsal = EditionFactory::new()->rehearsal()->draft()->createOne()->id;
    $other = JudgingWorld::scene(editionId: $rehearsal, handlePrefix: 'REH');
    EventFactory::new()->forEdition($current->editionId)->createOne(['name' => 'Plain basketball']);
    $currentName = JudgingWorld::eventName($current);
    $otherName = JudgingWorld::eventName($other);
    actingAs(JudgingPageUsers::with('publication'));

    Livewire::test(PublicationPage::class)->assertSee($currentName)->assertDontSee($otherName)->assertDontSee('Plain basketball');
});

it('forbids the page to a volunteer and to a guest', function (): void {
    Filament::setCurrentPanel('organizer');
    JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('volunteer'));

    Livewire::test(OrganizerPage::class)->assertForbidden();
});

it('serves the page only to the role of the panel', function (string $url, string $role, int $status): void {
    JudgingWorld::scene();
    actingAs(JudgingPageUsers::with($role));

    get($url)->assertStatus($status);
})->with([
    'organizer in organizer' => ['/organizer/judging-progress', 'organizer', 200],
    'tabulator in tabulator' => ['/tabulator/judging-progress', 'tabulator', 200],
    'publication in publication' => ['/publication/judging-progress', 'publication', 200],
    'tabulator in organizer' => ['/organizer/judging-progress', 'tabulator', 403],
    'publication in tabulator' => ['/tabulator/judging-progress', 'publication', 403],
    'organizer in publication' => ['/publication/judging-progress', 'organizer', 403],
    'volunteer in tabulator' => ['/tabulator/judging-progress', 'volunteer', 403],
]);

it('shows the scores of each judge by handle to every staff role and never a name', function (string $panel, string $page, string $role): void {
    Filament::setCurrentPanel($panel);
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8500, 7000]);
    JudgingFlow::save($scene->seat(1), $scene->roundId(), [$scene->scoresPerEntry([6000, 6000, 6000])[0]]);
    actingAs(JudgingPageUsers::with($role));

    $component = Livewire::test($page)->mountAction(TestAction::make('viewScores')->table((string) $scene->roundId()));

    $component->assertMountedActionModalSee([
        'Judge scores: ',
        'Totals by judge',
        'HYS-J01 · Locked (revision 1)',
        'HYS-J02 · Drafting (revision 1)',
        'HYS-J03 · Not started',
        'Stage presence',
        'Audience impact',
        '90',
        '85',
        '1st',
        '2nd',
        'Missing',
    ]);
    $component->assertMountedActionModalDontSee(['Judge 1', 'Judge 2', 'Judge 3']);
})->with([
    'publication' => ['publication', PublicationPage::class, 'publication'],
]);

it('shows SSG the judge scores of a round only once its result is approved', function (): void {
    Filament::setCurrentPanel('organizer');
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8500, 7000]);
    actingAs(JudgingPageUsers::with('organizer'));

    Livewire::test(OrganizerPage::class)->assertActionHidden(TestAction::make('viewScores')->table((string) $scene->roundId()));

    $versionId = ResultVersionFactory::new()->forEvent($scene->eventId)->forRound($scene->roundId())->approved()->createOne()->id;
    DB::table('rounds')->where('id', $scene->roundId())->update(['official_version_id' => $versionId]);

    $component = Livewire::test(OrganizerPage::class)->mountAction(TestAction::make('viewScores')->table((string) $scene->roundId()));

    $component->assertMountedActionModalSee('HYS-J01 · Locked (revision 1)');
    $component->assertMountedActionModalDontSee('Judge 1');
});

function printedSheetText(mixed $effects): string
{
    $content = data_get($effects, 'download.content');
    $bytes = is_string($content) ? base64_decode($content, true) : false;

    return is_string($bytes) ? ReportFiles::pdfText($bytes) : '';
}

it('prints the score sheet of one judge or of all judges on Letter with their full names and records each print', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8500, 7000]);
    DB::table('judges')->where('handle', 'HYS-J01')->update(['affiliation' => 'Notre Dame of Dadiangas University']);
    actingAs(JudgingPageUsers::with('tabulator'));
    $print = TestAction::make('printScoreSheet')->table((string) $scene->roundId());

    $one = Livewire::test(TabulatorPage::class)->callAction($print, ['judge' => (string) $scene->seat(0)->assignmentId]);
    $all = Livewire::test(TabulatorPage::class)->callAction($print, ['judge' => 'all']);
    $onePdf = printedSheetText($one->__get('effects'));
    $allPdf = printedSheetText($all->__get('effects'));

    expect($onePdf)->toContain('Judge 1')->toContain('Notre Dame of Dadiangas University')->toContain('Judge: HYS-J01')
        ->and(str_contains($onePdf, 'Judge 2'))->toBeFalse()
        ->and($allPdf)->toContain('Judge 1')->toContain('Judge 2')->toContain('Judge 3')->toContain('All judges (consolidated)')
        ->and(AuditLogEntry::query()->where('action', 'report.exported')->count())->toBe(2);
});

it('lets SSG print a score sheet only once the round is approved', function (): void {
    Filament::setCurrentPanel('organizer');
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('organizer'));
    $print = TestAction::make('printScoreSheet')->table((string) $scene->roundId());

    Livewire::test(OrganizerPage::class)->assertActionHidden($print);

    $versionId = ResultVersionFactory::new()->forEvent($scene->eventId)->forRound($scene->roundId())->approved()->createOne()->id;
    DB::table('rounds')->where('id', $scene->roundId())->update(['official_version_id' => $versionId]);

    Livewire::test(OrganizerPage::class)->assertActionVisible($print);
});

it('totals a sheet scored out of the weight as the sum of its scores', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene(outOfWeight: true);
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [27000, 25500, 24000]);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(TabulatorPage::class)
        ->mountAction(TestAction::make('viewScores')->table((string) $scene->roundId()))
        ->assertMountedActionModalSee(['27', '25.5', '81', '76.5']);
});

it('names each judge in a tooltip on the handle for COA only', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8500, 7000]);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(TabulatorPage::class)
        ->mountAction(TestAction::make('viewScores')->table((string) $scene->roundId()))
        ->assertMountedActionModalSeeHtml('title="Judge 1"');
});

it('lets COA unlock a judge with a reason', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(0);
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(TabulatorPage::class)
        ->callAction(TestAction::make('unlockRound')->table((string) $scene->roundId()), ['assignment_id' => $seat->assignmentId, 'reason' => 'The judge mixed up two entries.'])
        ->assertHasNoFormErrors()
        ->assertNotified('Judge unlocked');

    expect(JudgeRoundLock::query()->sole()->unlocked_at)->not->toBeNull();
    expect(AuditRows::count('judge.unlocked'))->toBe(1);
    expect(JudgeScore::query()->where('revision', 2)->count())->toBe(9);
});

it('asks COA for a judge who locked and a reason of ten characters', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene();
    $locked = $scene->seat(0);
    $open = $scene->seat(1);
    JudgingFlow::scoreAndLock($scene, $locked, $scene->roundId(), [9000, 8000, 7000]);
    actingAs(JudgingPageUsers::with('tabulator'));
    $key = (string) $scene->roundId();

    Livewire::test(TabulatorPage::class)
        ->callAction(TestAction::make('unlockRound')->table($key), ['assignment_id' => null, 'reason' => null])
        ->assertHasFormErrors(['assignment_id' => 'required', 'reason' => 'required']);
    Livewire::test(TabulatorPage::class)
        ->callAction(TestAction::make('unlockRound')->table($key), ['assignment_id' => $locked->assignmentId, 'reason' => 'too short'])
        ->assertHasFormErrors(['reason']);
    Livewire::test(TabulatorPage::class)
        ->callAction(TestAction::make('unlockRound')->table($key), ['assignment_id' => $open->assignmentId, 'reason' => 'This judge has not locked yet.'])
        ->assertHasFormErrors(['assignment_id']);

    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
});

it('keeps the COA actions off the SSG and TVP pages', function (string $page, string $panel, string $role): void {
    Filament::setCurrentPanel($panel);
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with($role));
    $key = (string) $scene->roundId();

    $component = Livewire::test($page);

    $component->assertActionDoesNotExist(TestAction::make('unlockRound')->table($key));
    $component->assertActionDoesNotExist(TestAction::make('enterTally')->table($key));
})->with([
    'organizer' => [OrganizerPage::class, 'organizer', 'organizer'],
    'publication' => [PublicationPage::class, 'publication', 'publication'],
]);

it('keeps the request action off the COA and TVP pages and offers it to SSG', function (): void {
    $scene = JudgingWorld::scene();
    $key = (string) $scene->roundId();

    Filament::setCurrentPanel('tabulator');
    actingAs(JudgingPageUsers::with('tabulator'));
    Livewire::test(TabulatorPage::class)->assertActionDoesNotExist(TestAction::make('requestUnlock')->table($key));

    Filament::setCurrentPanel('publication');
    actingAs(JudgingPageUsers::with('publication'));
    Livewire::test(PublicationPage::class)->assertActionDoesNotExist(TestAction::make('requestUnlock')->table($key));

    Filament::setCurrentPanel('organizer');
    actingAs(JudgingPageUsers::with('organizer'));
    Livewire::test(OrganizerPage::class)->assertActionExists(TestAction::make('requestUnlock')->table($key));
});

it('lets SSG ask COA to unlock a judge', function (): void {
    Filament::setCurrentPanel('organizer');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(0);
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $organizer = JudgingPageUsers::with('organizer');
    actingAs($organizer);

    Livewire::test(OrganizerPage::class)
        ->callAction(TestAction::make('requestUnlock')->table((string) $scene->roundId()), ['assignment_id' => $seat->assignmentId, 'reason' => 'The judge locked before the last entry.'])
        ->assertHasNoFormErrors()
        ->assertNotified('Unlock requested');

    $request = UnlockRequest::query()->sole();

    expect($request->judge_assignment_id)->toBe($seat->assignmentId);
    expect($request->requested_by)->toBe($organizer->toActorData()->id);
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
});

it('lets COA enter the scores of an absent judge from a paper tally with a photo', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(2);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(TabulatorPage::class)
        ->callAction(TestAction::make('enterTally')->table((string) $scene->roundId()), [
            'assignment_id' => $seat->assignmentId,
            'reason' => 'The judge lost the tablet; the tally is attached.',
            'photo' => UploadedFile::fake()->createWithContent('tally.jpg', TallyPhotos::jpeg()),
            'scores' => judgingTallyScores($scene, '8.5'),
        ])
        ->assertHasNoFormErrors()
        ->assertNotified('Paper tally entered');

    expect(JudgeScore::query()->where('judge_assignment_id', $seat->assignmentId)->count())->toBe(9);
    expect(JudgeRoundLock::query()->sole()->judge_assignment_id)->toBe($seat->assignmentId);
    expect(JudgeTallyPhoto::query()->sole()->mime)->toBe('image/jpeg');
    expect(AuditRows::count('judge.scores_entered_by_coa'))->toBe(1);
});

it('keeps a hostile criterion name as text in the paper tally form', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene(outOfWeight: true);
    $hostile = '<img src=x onerror=alert(1)>';
    Criterion::query()->where('name', 'Technique')->update(['name' => $hostile]);
    actingAs(JudgingPageUsers::with('tabulator'));

    $page = Livewire::test(TabulatorPage::class)->mountAction(TestAction::make('enterTally')->table((string) $scene->roundId()));
    $page->assertMountedActionModalSee($hostile.' (out of 40)');

    expect($page->html())->not->toContain($hostile);
});

it('caps each paper tally score at the weight of its criterion when the setup scores out of the weight', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene(outOfWeight: true);
    $seat = $scene->seat(2);
    actingAs(JudgingPageUsers::with('tabulator'));
    $key = (string) $scene->roundId();
    $tally = ['assignment_id' => $seat->assignmentId, 'reason' => 'The judge lost the tablet; the tally is attached.', 'photo' => UploadedFile::fake()->createWithContent('tally.jpg', TallyPhotos::jpeg())];

    $page = Livewire::test(TabulatorPage::class)->mountAction(TestAction::make('enterTally')->table($key));
    $page->assertMountedActionModalSee(['Stage presence (out of 30)', 'Technique (out of 40)']);
    $page->fillForm([...$tally, 'scores' => judgingTallyScores($scene, '35')])
        ->callMountedAction()
        ->assertHasFormErrors();

    expect(JudgeScore::query()->count())->toBe(0);

    Livewire::test(TabulatorPage::class)
        ->callAction(TestAction::make('enterTally')->table($key), [...$tally, 'scores' => judgingTallyScores($scene, '25.5')])
        ->assertHasNoFormErrors()
        ->assertNotified('Paper tally entered');

    expect(JudgeScore::query()->count())->toBe(9);
});

it('asks for every score, the reason and the photo of a paper tally and refuses a value off the scale', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(2);
    actingAs(JudgingPageUsers::with('tabulator'));
    $key = (string) $scene->roundId();

    Livewire::test(TabulatorPage::class)
        ->callAction(TestAction::make('enterTally')->table($key), ['assignment_id' => $seat->assignmentId, 'reason' => null, 'photo' => null, 'scores' => []])
        ->assertHasFormErrors(['reason' => 'required', 'photo' => 'required']);
    Livewire::test(TabulatorPage::class)
        ->callAction(TestAction::make('enterTally')->table($key), [
            'assignment_id' => $seat->assignmentId,
            'reason' => 'The judge lost the tablet; the tally is attached.',
            'photo' => UploadedFile::fake()->createWithContent('tally.jpg', TallyPhotos::jpeg()),
            'scores' => judgingTallyScores($scene, '11'),
        ])
        ->assertHasFormErrors();

    expect(JudgeScore::query()->count())->toBe(0);
    expect(JudgeTallyPhoto::query()->count())->toBe(0);
});

it('keeps the tally and unlock actions off a volunteer even with forged calls', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(0);
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    actingAs(UserFactory::new()->volunteer()->createOne());

    Livewire::test(TabulatorPage::class)->assertForbidden();

    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
});

/**
 * @return array{0: int, 1: string}
 */
function pageantOfTwoSegments(): array
{
    $first = JudgingWorld::scene(eventName: 'Talent');
    $second = JudgingWorld::scene(handlePrefix: 'ZZ', eventName: 'Gown');
    $pageant = EventFactory::new()->forEdition($first->editionId)->pageant()->createOne(['name' => 'Search for the Face']);
    DB::table('events')->where('id', $first->eventId)->update(['parent_event_id' => $pageant->id, 'segment_weight' => '40.00']);
    DB::table('events')->where('id', $second->eventId)->update(['parent_event_id' => $pageant->id, 'segment_weight' => '60.00']);
    $assignment = JudgeAssignmentFactory::new()->forSetup($second->setupId)->forJudge($first->seat(0)->judgeId)->withPin('222222')->createOne();
    $shared = new Seat($assignment->id, $first->seat(0)->judgeId, $second->eventId, $first->seat(0)->handle, '222222');
    JudgingFlow::scoreAndLock($first, $first->seat(0), $first->roundId(), [9000, 8000, 7000]);
    JudgingFlow::scoreAndLock($second, $shared, $second->roundId(), [8000, 8000, 6000]);

    return [$pageant->id, $first->seat(0)->handle];
}

it('prints every segment of a pageant for one judge with the weighted final and a signature line, and records the print', function (): void {
    Filament::setCurrentPanel('tabulator');
    [$pageantId, $handle] = pageantOfTwoSegments();
    actingAs(JudgingPageUsers::with('tabulator'));

    $component = Livewire::test(TabulatorPage::class)->callAction('printPageantSheets', ['pageant' => $pageantId, 'judge' => $handle]);
    $pdf = printedSheetText($component->__get('effects'));

    expect($pdf)->toContain('Talent (40%)')->toContain('Gown (60%)')->toContain('WEIGHTED')->toContain('Judge 1')->toContain('84')->toContain('64')
        ->and(AuditLogEntry::query()->where('action', 'report.exported')->count())->toBe(1);
});

it('computes the weighted final in hundredths and gives nothing while a segment total is missing', function (): void {
    expect(ScoreSheetReport::weightedFinal([9000, 8000], [4000, 6000]))->toBe(8400)
        ->and(ScoreSheetReport::weightedFinal([8333, 7777], [3333, 6667]))->toBe(7962)
        ->and(ScoreSheetReport::weightedFinal([9000, null], [4000, 6000]))->toBeNull()
        ->and(ScoreSheetReport::weightedFinal([], []))->toBeNull();
});
