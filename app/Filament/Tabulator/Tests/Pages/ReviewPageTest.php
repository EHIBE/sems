<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Filament\Tabulator\Pages\ReviewPage;
use App\Shared\Authorization\Role;
use Database\Factories\DecisionFactory;
use Database\Factories\EditionFactory;
use Database\Factories\ForfeitReportFactory;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

function verificationTabulatorViewing(): int
{
    $user = Users::with(Role::Tabulator);
    actingAs($user);

    return (int) $user->toActorData()->id;
}

/**
 * @return list<array{event_entry_id: int, status: string, rank: int|null, raw_score: string|null}>
 */
function verificationRowsRanked(EventFixture $event, int ...$order): array
{
    $rows = [];

    foreach (array_values($order) as $position => $entryId) {
        $rows[] = ['event_entry_id' => $entryId, 'status' => 'competing', 'rank' => $position + 1, 'raw_score' => null];
    }

    return $rows;
}

it('shows the submitted result with its facts, ranking and history', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $volunteer = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Volunteer']);
    $versionId = VerificationWorld::version($event, createdBy: $volunteer->id);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertOk()
        ->assertSee('Final ranking')
        ->assertSee('Vic Volunteer')
        ->assertSeeInOrder(['Rank 1', 'BC BC team', 'Rank 2', 'CEAT CEAT team', 'Rank 3', 'CEAS CEAS team'])
        ->assertSee('Waiting in the queue')
        ->assertSee('Version 1: Submitted (this page)')
        ->assertSee('Nobody has decided anything about this result yet.');
});

it('shows tied entries as tied instead of a plain rank', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $versionId = VerificationWorld::version($event, entries: [
        ['event_entry_id' => $bc, 'rank' => 1, 'raw_score' => null],
        ['event_entry_id' => $ceat, 'rank' => 1, 'raw_score' => null],
        ['event_entry_id' => $ceas, 'rank' => 3, 'raw_score' => null],
    ]);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertOk()
        ->assertSeeInOrder(['Tied for rank 1', 'BC BC team', 'Tied for rank 1', 'CEAT CEAT team', 'Rank 3', 'CEAS CEAS team'])
        ->assertDontSee('Rank 1');
});

it('answers 404 for a result that does not exist, is not numeric or belongs to another edition', function (): void {
    $foreign = VerificationWorld::version(VerificationWorld::event(EditionFactory::new()->rehearsal()->active()->createOne()->id));
    VerificationWorld::event();
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => 999999])->assertNotFound();
    Livewire::test(ReviewPage::class, ['version' => 'abc'])->assertNotFound();
    Livewire::test(ReviewPage::class, ['version' => $foreign])->assertNotFound();
});

it('opens at its panel address for COA and turns every other role away', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    get("/tabulator/review/{$versionId}")->assertRedirect('/tabulator/login');

    verificationTabulatorViewing();
    get("/tabulator/review/{$versionId}")->assertOk()->assertSee('Review result');

    foreach ([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer] as $role) {
        actingAs(Users::with($role));
        get("/tabulator/review/{$versionId}")->assertForbidden();
    }
});

it('offers only the actions that fit the state of the result', function (VersionState $state, array $visible, array $hidden): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, $state);
    verificationTabulatorViewing();

    $component = Livewire::test(ReviewPage::class, ['version' => $versionId]);

    foreach ($visible as $action) {
        assert(is_string($action));

        $component->assertActionVisible($action);
    }

    foreach ($hidden as $action) {
        assert(is_string($action));

        $component->assertActionHidden($action);
    }
})->with([
    'submitted' => [VersionState::Submitted, ['open', 'reject', 'addNote'], ['approve', 'correct', 'forfeit', 'release', 'reopen', 'discard']],
    'approved' => [VersionState::Approved, ['reopen', 'addNote'], ['open', 'approve', 'reject', 'correct', 'forfeit', 'release', 'discard']],
    'locked' => [VersionState::Locked, ['reopen', 'addNote'], ['open', 'approve', 'reject', 'correct', 'discard']],
    'reopened' => [VersionState::Reopened, ['approve', 'discard', 'addNote'], ['open', 'reject', 'correct', 'reopen']],
    'rejected' => [VersionState::Rejected, ['addNote'], ['open', 'approve', 'reject', 'correct', 'reopen', 'discard']],
    'superseded' => [VersionState::Superseded, ['addNote'], ['open', 'approve', 'reject', 'correct', 'reopen', 'discard']],
]);

it('lets the member who holds the claim review, approve, correct and release it', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $tabulator = Users::with(Role::Tabulator);
    actingAs($tabulator);
    VerificationWorld::open($tabulator->toActorData(), $versionId);

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertActionHidden('open')
        ->assertActionVisible('approve')
        ->assertActionVisible('correct')
        ->assertActionVisible('forfeit')
        ->assertActionVisible('release')
        ->assertSee('You are reviewing this result');
});

it('shows another member that the result is being reviewed and offers no way to release the claim', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $holder = UserFactory::new()->tabulator()->createOne(['name' => 'Carla Tabulator']);
    VerificationWorld::open($holder->toActorData(), $versionId);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertSee('Being reviewed by Carla Tabulator')
        ->assertActionHidden('release')
        ->assertActionHidden('open');
});

it('opens a result for review from its page', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $actorId = verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->assertNotified('Result opened')
        ->assertSee('You are reviewing this result');

    expect(Claim::query()->sole()->claimed_by)->toBe($actorId);
});

it('approves the result and shows the new state', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->callAction('approve')
        ->assertNotified('Result approved')
        ->assertSee('This result is approved');

    expect(VerificationWorld::stateOf($versionId))->toBe('approved');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($versionId);
});

it('approves without publishing when the box is unticked and publishes later from the page', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    verificationTabulatorViewing();

    $component = Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->assertActionHidden('publish')
        ->callAction('approve', ['publish' => false])
        ->assertNotified('Result approved')
        ->assertSee('Not published')
        ->assertActionVisible('publish');

    expect(VerificationWorld::versionData($versionId)->releaseAt)->toBeNull();

    $component->callAction('publish')
        ->assertNotified('Result scheduled for publication')
        ->assertActionHidden('publish');

    expect(VerificationWorld::versionData($versionId)->releaseAt?->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
});

it('publishes after the release delay when the box is left ticked', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->mountAction('approve')
        ->assertSchemaStateSet(['publish' => true], 'mountedActionSchema0')
        ->callMountedAction()
        ->assertActionHidden('publish');

    expect(VerificationWorld::versionData($versionId)->releaseAt?->toIso8601String())->toBe('2026-12-14T08:00:00+00:00');
});

it('corrects and approves without publishing when the box is unticked', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    verificationTabulatorViewing();
    $versionId = VerificationWorld::version($event);

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->callAction('correct', ['entries' => verificationRowsRanked($event, $ceat, $bc, $ceas), 'reason' => 'The sheet photo shows CEAT first.', 'publish' => false])
        ->assertHasNoActionErrors();

    expect(VerificationWorld::versionData(VerificationWorld::newestVersionId($event->eventId))->releaseAt)->toBeNull();
});

it('offers no publish choice for a round result and still schedules its release time', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, roundId: VerificationWorld::round($event->eventId));
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->mountAction('approve')
        ->assertDontSee('Publish after the release delay')
        ->callMountedAction();

    expect(VerificationWorld::versionData($versionId)->releaseAt?->toIso8601String())->toBe('2026-12-14T08:00:00+00:00');
});

it('hides the publish action from a forged call on a scheduled result', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Approved);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertActionHidden('publish')
        ->call('mountAction', 'publish')
        ->assertActionNotMounted('publish');

    expect(AuditRows::all('result.release_scheduled'))->toBe([]);
});

it('tells the member why approval is blocked until the photos arrive and lets them waive the photos', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, photosExpected: 2);
    verificationTabulatorViewing();

    $component = Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertSee('Waiting for the score-sheet photos')
        ->assertSee('0 of 2 photos arrived')
        ->assertActionVisible('waivePhotos')
        ->callAction('open')
        ->callAction('approve')
        ->assertNotified('Validation failed');

    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');

    $component
        ->callAction('waivePhotos', ['reason' => 'The photo was lost in the rain.'])
        ->assertNotified('Photos waived')
        ->assertSee('The missing photos were waived')
        ->assertActionHidden('waivePhotos')
        ->callAction('approve')
        ->assertNotified('Result approved');

    expect(VerificationWorld::stateOf($versionId))->toBe('approved');
});

it('rejects a result with a reason of at least ten characters', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('reject', ['reason' => 'too short'])
        ->assertHasActionErrors(['reason']);

    expect(VerificationWorld::stateOf($versionId))->toBe('submitted');

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('reject', ['reason' => 'The sheet does not match the ranks.'])
        ->assertHasNoActionErrors()
        ->assertNotified('Result rejected');

    expect(VerificationWorld::stateOf($versionId))->toBe('rejected');
    expect(Decision::query()->where('decision', VerificationDecision::Rejected->value)->sole()->reason)->toBe('The sheet does not match the ranks.');
});

it('corrects and approves with the edited entries and moves to the new version', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $versionId = VerificationWorld::version($event);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->callAction('correct', ['entries' => verificationRowsRanked($event, $ceat, $bc, $ceas), 'reason' => 'The sheet photo shows CEAT first.'])
        ->assertHasNoActionErrors()
        ->assertRedirect();

    $correctedId = VerificationWorld::newestVersionId($event->eventId);

    expect(VerificationWorld::versionData($correctedId)->versionNumber)->toBe(2);
    expect(VerificationWorld::stateOf($versionId))->toBe('superseded');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($correctedId);
});

it('shows what changed on the corrected version', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $versionId = VerificationWorld::version($event);
    $actorId = verificationTabulatorViewing();
    $tabulator = Users::with(Role::Tabulator);
    actingAs($tabulator);
    VerificationWorld::open($tabulator->toActorData(), $versionId);

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('correct', ['entries' => verificationRowsRanked($event, $ceat, $bc, $ceas), 'reason' => 'The sheet photo shows CEAT first.']);

    $correctedId = VerificationWorld::newestVersionId($event->eventId);

    Livewire::test(ReviewPage::class, ['version' => $correctedId])
        ->assertSeeInOrder(['Rank 1', 'CEAT CEAT team', 'Was rank 2', 'Rank 2', 'BC BC team', 'Was rank 1'])
        ->assertSee('Version 2: Approved, corrected (this page)')
        ->assertSee('Version 1: Superseded')
        ->assertSee('Corrected and approved by');

    expect($actorId)->toBeGreaterThan(0);
});

it('marks an entry as forfeit, closes the gap and confirms the pending report', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $versionId = VerificationWorld::version($event);
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($ceat)->withReason('They did not show up at the court.')->createOne();
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertSee('Forfeit reported for CEAT CEAT team')
        ->assertSee('They did not show up at the court.')
        ->callAction('open')
        ->callAction('forfeit', ['entry' => $ceat, 'status' => 'forfeit', 'reason' => 'COA confirmed the forfeit with the referee.'])
        ->assertHasNoActionErrors()
        ->assertRedirect();

    $entries = VerificationWorld::entriesOf(VerificationWorld::newestVersionId($event->eventId));
    usort($entries, static fn (ResultEntryData $left, ResultEntryData $right): int => $left->eventEntryId <=> $right->eventEntryId);

    expect(array_map(static fn (ResultEntryData $entry): string => $entry->eventEntryId.':'.$entry->status->value.':'.($entry->rank ?? '-'), $entries))
        ->toBe(["{$bc}:competing:1", "{$ceat}:forfeit:-", "{$ceas}:competing:2"]);
    expect(VerificationWorld::pendingForfeitIds($event->eventId))->not->toContain($report->id);
});

it('disqualifies an entry with an audit row', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $versionId = VerificationWorld::version($event);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->callAction('forfeit', ['entry' => $bc, 'status' => 'disqualified', 'reason' => 'Used an ineligible player in the final.'])
        ->assertRedirect();

    expect(AuditRows::all('entry.disqualified'))->toHaveCount(1);
    expect(Decision::query()->where('decision', VerificationDecision::Disqualified->value)->count())->toBe(1);

    $statuses = [];

    foreach (VerificationWorld::entriesOf(VerificationWorld::newestVersionId($event->eventId)) as $entry) {
        $statuses[$entry->eventEntryId] = $entry->status;
    }

    expect($statuses[$bc])->toBe(EntryStatus::Disqualified);
    expect($ceat)->toBeGreaterThan(0);
    expect($ceas)->toBeGreaterThan(0);
});

it('refuses a forfeit that is not a forfeit, a no show or a disqualification', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('open')
        ->callAction('forfeit', ['entry' => $event->entryIds[0], 'status' => 'competing', 'reason' => 'This should not be allowed.'])
        ->assertHasActionErrors(['status']);

    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
});

it('keeps a note as plain text for SSG and TVP and never as markup', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('addNote', ['note' => '<script>alert(1)</script> Referee confirmed.'])
        ->assertNotified('Note added')
        ->assertSee('Referee confirmed.')
        ->assertDontSeeHtml('<script>alert(1)</script>');

    expect(Decision::query()->where('decision', VerificationDecision::Note->value)->sole()->reason)->toBe('<script>alert(1)</script> Referee confirmed.');
});

it('encodes the remarks of the volunteer', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, remarks: '<img src=x onerror=alert(1)>');
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertDontSeeHtml('<img src=x onerror=alert(1)>');
});

it('reopens an approved result and then approves or discards the revision', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $official = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $official);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $official])
        ->assertActionVisible('reopen')
        ->callAction('reopen', ['justification' => 'The sheet photo shows the ranks were swapped.', 'entries' => verificationRowsRanked($event, $ceat, $bc, $ceas)])
        ->assertHasNoActionErrors()
        ->assertRedirect();

    $revisionId = VerificationWorld::newestVersionId($event->eventId);

    expect(VerificationWorld::stateOf($revisionId))->toBe('reopened');
    expect(VerificationWorld::stateOf($official))->toBe('approved');

    $page = Livewire::test(ReviewPage::class, ['version' => $revisionId])
        ->assertSee('Reopened revision')
        ->assertSee('Approve revision');
    $page->assertSeeInOrder(['Rank 1', 'CEAT CEAT team', 'Was rank 2']);
    $page->callAction('approve')
        ->assertNotified('Result approved');

    expect(VerificationWorld::stateOf($revisionId))->toBe('approved');
    expect(VerificationWorld::stateOf($official))->toBe('superseded');
});

it('reopens with an unchanged copy when the entries were not touched and can discard it', function (): void {
    $event = VerificationWorld::event();
    $official = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $official);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $official])
        ->callAction('reopen', ['justification' => 'COA wants to double check the sheet.', 'entries' => verificationRowsRanked($event, ...$event->entryIds)]);

    $revisionId = VerificationWorld::newestVersionId($event->eventId);

    Livewire::test(ReviewPage::class, ['version' => $revisionId])
        ->callAction('discard', ['reason' => 'Nothing was wrong after all.'])
        ->assertNotified('Reopen discarded');

    expect(VerificationWorld::stateOf($revisionId))->toBe('discarded');
    expect(VerificationWorld::stateOf($official))->toBe('approved');
});

it('asks for a justification of at least twenty characters to reopen', function (): void {
    $event = VerificationWorld::event();
    $official = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $official);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $official])
        ->callAction('reopen', ['justification' => 'too short', 'entries' => verificationRowsRanked($event, ...$event->entryIds)])
        ->assertHasActionErrors(['justification']);

    expect(VerificationWorld::versionCount())->toBe(1);
});

it('tells the second member that the result was already handled', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $first = Users::with(Role::Tabulator);
    VerificationWorld::open($first->toActorData(), $versionId);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('approve')
        ->assertNotified('Already handled');

    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
});

it('releases the claim from the page', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $tabulator = Users::with(Role::Tabulator);
    actingAs($tabulator);
    VerificationWorld::open($tabulator->toActorData(), $versionId);

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->callAction('release')
        ->assertNotified('Claim released');

    expect(VerificationWorld::stateOf($versionId))->toBe('submitted');
    expect(Claim::query()->count())->toBe(0);
});

it('serves the photos through the staff attachment route and lets the member rotate and zoom them', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, photosExpected: 1);
    $attachmentId = VerificationWorld::attach($versionId, 1)[0];
    verificationTabulatorViewing();

    $component = Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertSee(route('staff.attachments.show', ['attachment' => $attachmentId]), false)
        ->assertSee('1 of 1 expected photos arrived on this version')
        ->assertSeeHtml('rotate(0deg)');

    $component->callAction('rotatePhotos')->assertSeeHtml('rotate(90deg)');
    $component->callAction('rotatePhotos')->callAction('rotatePhotos')->callAction('rotatePhotos')->assertSeeHtml('rotate(0deg)');
    $component->callAction('zoomIn')->assertSeeHtml('height: 28rem');
    $component->callAction('zoomIn')->callAction('zoomIn')->assertSeeHtml('height: 42rem');
    $component->callAction('zoomOut')->callAction('zoomOut')->callAction('zoomOut')->assertSeeHtml('height: 16rem');
});

it('shows the photos of every version in the chain of a corrected result', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $original = VerificationWorld::version($event, photosExpected: 1);
    $attachmentId = VerificationWorld::attach($original, 1)[0];
    $tabulator = Users::with(Role::Tabulator);
    actingAs($tabulator);
    VerificationWorld::open($tabulator->toActorData(), $original);

    Livewire::test(ReviewPage::class, ['version' => $original])
        ->callAction('correct', ['entries' => verificationRowsRanked($event, $ceat, $bc, $ceas), 'reason' => 'The sheet photo shows CEAT first.']);

    $correctedId = VerificationWorld::newestVersionId($event->eventId);

    Livewire::test(ReviewPage::class, ['version' => $correctedId])
        ->assertSee(route('staff.attachments.show', ['attachment' => $attachmentId]), false);
});

it('hides every hidden action from a forged call and locks the version being reviewed', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Approved);
    $other = VerificationWorld::version(VerificationWorld::event());
    verificationTabulatorViewing();

    $component = Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertActionHidden('approve')
        ->call('mountAction', 'approve')
        ->assertActionNotMounted('approve');

    expect(fn () => $component->set('versionId', $other))->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => $component->set('rotation', 90))->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => $component->set('zoom', 3))->toThrow(CannotUpdateLockedPropertyException::class);
    expect(VerificationWorld::stateOf($versionId))->toBe('approved');
});

it('shows the decisions of the chain with who decided them', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $decider = UserFactory::new()->tabulator()->createOne(['name' => 'Carla Tabulator']);
    DecisionFactory::new()->forVersion($versionId)->decidedBy($decider->id)->rejected('The sheet does not match.')->createOne();
    DecisionFactory::new()->forVersion($versionId)->decidedBy(null)->of(VerificationDecision::ClaimExpired, VersionState::UnderReview, VersionState::Submitted, 'The claim expired.')->createOne();
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertSee('Rejected by Carla Tabulator - The sheet does not match.')
        ->assertSee('Claim released by System - The claim expired.');
});

it('shows the match score with each set and escapes a hostile entry label', function (): void {
    $event = VerificationWorld::event(entries: 2);
    [$home, $away] = $event->entryIds;
    DB::table('event_entries')->where('id', $home)->update(['label' => '<b>Board 1</b>']);
    $versionId = VerificationWorld::version($event, entries: [
        ['event_entry_id' => $home, 'rank' => 1, 'raw_score' => '2', 'period_scores' => [25, 25]],
        ['event_entry_id' => $away, 'rank' => 2, 'raw_score' => '0', 'period_scores' => [20, 18]],
    ]);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertOk()
        ->assertSee('Match score')
        ->assertSee('2 – 0')
        ->assertSee('25-20, 25-18')
        ->assertSee('(25, 25)')
        ->assertSee('&lt;b&gt;Board 1&lt;/b&gt;', escape: false)
        ->assertDontSee('<b>Board 1</b>', escape: false)
        ->assertDontSee('Government');
});

it('names the Government and Opposition sides of a debate match', function (): void {
    $event = VerificationWorld::event(entries: 2);
    [$government, $opposition] = $event->entryIds;
    DB::table('events')->where('id', $event->eventId)->update(['side_labels' => 'government_and_opposition']);
    DB::table('event_entries')->where('id', $government)->update(['label' => 'Team Gov']);
    DB::table('event_entries')->where('id', $opposition)->update(['label' => 'Team Opp']);
    $versionId = VerificationWorld::version($event, entries: [
        ['event_entry_id' => $government, 'rank' => 2, 'raw_score' => '1'],
        ['event_entry_id' => $opposition, 'rank' => 1, 'raw_score' => '2'],
    ]);
    verificationTabulatorViewing();

    Livewire::test(ReviewPage::class, ['version' => $versionId])
        ->assertOk()
        ->assertSeeInOrder(['Opposition: ', 'Team Opp', 'Government: ', 'Team Gov']);
});
