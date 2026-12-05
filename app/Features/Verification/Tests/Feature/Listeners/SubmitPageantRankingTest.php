<?php

declare(strict_types=1);

use App\Features\Events\Contracts\PageantFinalists;
use App\Features\Events\Models\EventEntry;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Events\SegmentDeductionsChanged;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\OpenTiebreakerAction;
use App\Features\Verification\Actions\ReopenResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\OpenTiebreakerData;
use App\Features\Verification\DTOs\ReopenResultData;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Exceptions\ForbiddenException as VerificationForbiddenException;
use App\Features\Verification\Exceptions\InvalidPageantRankingException;
use App\Features\Verification\Exceptions\PageantCrownApprovedException;
use App\Features\Verification\Listeners\SubmitPageantRanking;
use App\Features\Verification\Support\OfficialPointer;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\DeductionReportFactory;
use Database\Factories\UserFactory;
use Database\Factories\VolunteerAssignmentFactory;
use Illuminate\Support\Facades\DB;

/**
 * @return array{0: EventFixture, 1: EventFixture, 2: EventFixture}
 */
function pageantWithTwoSegments(): array
{
    $pageant = VerificationWorld::event(entries: 2, name: 'Hiyas ng NDDU: Binibini', session: null);
    $talent = VerificationWorld::event(entries: 2, name: 'Hiyas ng NDDU: Binibini, Talent');
    $final = VerificationWorld::event(entries: 2, name: 'Hiyas ng NDDU: Binibini, Final Q and A');
    DB::table('events')->where('id', $pageant->eventId)->update(['is_pageant' => true, 'scoring_format' => 'rubric']);
    DB::table('events')->where('id', $talent->eventId)->update(['parent_event_id' => $pageant->eventId, 'segment_weight' => '40.00', 'is_judged' => true]);
    DB::table('events')->where('id', $final->eventId)->update(['parent_event_id' => $pageant->eventId, 'segment_weight' => '60.00', 'is_judged' => true]);

    return [$pageant, $talent, $final];
}

/**
 * @param  array{0: string, 1: string}  $scores  The score of the first and the second entry
 */
function approveSegment(EventFixture $segment, array $scores, EntryStatus $secondStatus = EntryStatus::Competing): int
{
    [$first, $second] = $segment->entryIds;
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($segment, entries: [
        ['event_entry_id' => $first, 'rank' => 1, 'raw_score' => $scores[0]],
        ['event_entry_id' => $second, 'status' => $secondStatus, 'rank' => $secondStatus === EntryStatus::Competing ? 2 : null, 'raw_score' => $secondStatus === EntryStatus::Competing ? $scores[1] : null],
    ]);
    VerificationWorld::open($tabulator, $versionId);
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($versionId, 1));

    return $versionId;
}

function pageantRankingCount(int $eventId): int
{
    return DB::table('result_versions')->where('event_id', $eventId)->whereNull('round_id')->count();
}

it('submits the weighted pageant ranking once the last segment is approved', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    [$ceat, $bc] = $pageant->entryIds;

    approveSegment($talent, ['90.000', '80.000']);

    expect(pageantRankingCount($pageant->eventId))->toBe(0);

    approveSegment($final, ['70.000', '85.500']);

    $ranking = VerificationWorld::versionData(VerificationWorld::newestVersionId($pageant->eventId));
    $lines = [];

    foreach ($ranking->entries as $entry) {
        $lines[$entry->eventEntryId] = [$entry->rank, $entry->rawScoreThousandths];
    }

    expect(pageantRankingCount($pageant->eventId))->toBe(1)
        ->and($ranking->state)->toBe(VersionState::Submitted)
        ->and($ranking->createdBy)->toBeNull()
        ->and($ranking->remarks)->toBe(SubmitPageantRanking::REMARKS)
        ->and($lines)->toEqualCanonicalizing([$bc => [1, 83300], $ceat => [2, 78000]]);
});

it('lists only the finalists in later segments and ranks the crown by the segments after the cut', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    [$ceat, $bc] = $pageant->entryIds;
    DB::table('events')->where('id', $talent->eventId)->update(['cut_size' => 1]);

    expect(resolve(PageantFinalists::class)->entryIdsOf($final->eventId))->toBeNull();

    approveSegment($talent, ['90.000', '80.000']);

    expect(resolve(PageantFinalists::class)->entryIdsOf($final->eventId))->toBe([$final->entryIds[0]]);

    approveSegment($final, ['70.000', '0'], EntryStatus::NoShow);

    $ranking = VerificationWorld::versionData(VerificationWorld::newestVersionId($pageant->eventId));
    $lines = [];

    foreach ($ranking->entries as $entry) {
        $lines[$entry->eventEntryId] = [$entry->rank, $entry->rawScoreThousandths];
    }

    expect($lines)->toEqualCanonicalizing([$ceat => [1, 70000], $bc => [2, 80000]]);
});

it('scores an entry that did not compete in a segment as zero', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    [$ceat, $bc] = $pageant->entryIds;

    approveSegment($talent, ['90.000', '0'], EntryStatus::NoShow);
    approveSegment($final, ['70.000', '85.500']);

    $ranking = VerificationWorld::versionData(VerificationWorld::newestVersionId($pageant->eventId));
    $totals = [];

    foreach ($ranking->entries as $entry) {
        $totals[$entry->eventEntryId] = $entry->rawScoreThousandths;
    }

    expect($totals)->toEqualCanonicalizing([$ceat => 78000, $bc => 51300]);
});

it('submits the same ranking only once when the approval is handled again', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    approveSegment($talent, ['90.000', '80.000']);
    $versionId = approveSegment($final, ['70.000', '85.500']);

    resolve(SubmitPageantRanking::class)->handle(new ResultApproved($pageant->editionId, $final->eventId, null, $versionId, 1, 1, null, null, false));

    expect(pageantRankingCount($pageant->eventId))->toBe(1);
});

it('refuses a typed final ranking on a pageant from anyone but the system', function (): void {
    [$pageant] = pageantWithTwoSegments();
    [$ceat, $bc] = $pageant->entryIds;

    $volunteer = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignmentFactory::new()->forEvent($pageant->eventId)->forVolunteer($volunteer->id)->createOne();

    expect(fn () => resolve(SubmitResultAction::class)->execute($volunteer->toActorData(), new NewResultData($pageant->eventId, null, null, null, VerificationWorld::ranking($ceat, $bc), null, 0)))
        ->toThrow(ForbiddenException::class, 'The final ranking of a pageant is built from its approved segment scores.');

    expect(pageantRankingCount($pageant->eventId))->toBe(0)
        ->and(DB::table('audit_log')->where('action', 'auth.denied')->where('reason', 'submissions.pageant_ranking_is_automatic')->count())->toBe(1);
});

it('refuses to change a segment score after the pageant ranking is approved', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    approveSegment($talent, ['90.000', '80.000']);
    approveSegment($final, ['70.000', '85.500']);
    DB::table('events')->where('id', $pageant->eventId)->update(['official_version_id' => VerificationWorld::newestVersionId($pageant->eventId)]);
    [$first, $second] = $talent->entryIds;
    $revision = VerificationWorld::version($talent, number: 2, entries: [
        ['event_entry_id' => $first, 'rank' => 2, 'raw_score' => '10.000'],
        ['event_entry_id' => $second, 'rank' => 1, 'raw_score' => '99.000'],
    ]);

    expect(fn () => resolve(OfficialPointer::class)->point(ActorData::system(), null, VerificationWorld::versionData($revision)))
        ->toThrow(PageantCrownApprovedException::class);
});

it('leaves a pageant without segments, and a segment of an unweighted pageant, alone', function (): void {
    [$pageant, $talent] = pageantWithTwoSegments();
    DB::table('events')->where('id', $pageant->eventId)->update(['is_pageant' => false]);

    approveSegment($talent, ['90.000', '80.000']);

    expect(pageantRankingCount($pageant->eventId))->toBe(0);
});

/**
 * @return array<int, array{int|null, int|null}>
 */
function crownLines(int $versionId): array
{
    $lines = [];

    foreach (VerificationWorld::versionData($versionId)->entries as $entry) {
        $lines[$entry->eventEntryId] = [$entry->rank, $entry->rawScoreThousandths];
    }

    return $lines;
}

function approveSegmentDeduction(EventFixture $segment, int $entryId, int $tenths): void
{
    $teamId = EventEntry::query()->findOrFail($entryId)->team_id;
    DeductionReportFactory::new()->forTeam($segment->editionId, $segment->eventId, $teamId)->tenths($tenths)->status(DeductionReportStatus::Approved)->createOne();

    resolve(SubmitPageantRanking::class)->handle(new SegmentDeductionsChanged($segment->editionId, $segment->eventId));
}

it('rebuilds the submitted crown from the deducted segment score when a segment deduction is approved', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    [$ceat, $bc] = $pageant->entryIds;
    approveSegment($talent, ['90.000', '80.000']);
    approveSegment($final, ['70.000', '85.500']);

    approveSegmentDeduction($talent, $talent->entryIds[1], 150);

    expect(crownLines(VerificationWorld::newestVersionId($pageant->eventId)))->toEqualCanonicalizing([$ceat => [1, 78000], $bc => [2, 77300]])
        ->and(VerificationWorld::versionData(VerificationWorld::newestVersionId($pageant->eventId))->state)->toBe(VersionState::Submitted);
});

it('rebuilds a reopened crown revision after a segment deduction and leaves an approved crown alone', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    [$ceat, $bc] = $pageant->entryIds;
    $tabulator = Users::tabulator();
    approveSegment($talent, ['90.000', '80.000']);
    approveSegment($final, ['70.000', '85.500']);
    $crownId = VerificationWorld::newestVersionId($pageant->eventId);
    VerificationWorld::open($tabulator, $crownId);
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($crownId, 1));

    approveSegmentDeduction($talent, $talent->entryIds[1], 150);

    expect(VerificationWorld::newestVersionId($pageant->eventId))->toBe($crownId);

    $reopened = resolve(ReopenResultAction::class)->execute($tabulator, new ReopenResultData($crownId, 1, 'Talent deduction approved after the crown.'));

    $rebuiltId = VerificationWorld::newestVersionId($pageant->eventId);

    expect(VerificationWorld::versionData($reopened->id)->state)->toBe(VersionState::Discarded)
        ->and(VerificationWorld::versionData($rebuiltId)->state)->toBe(VersionState::Reopened)
        ->and(crownLines($rebuiltId))->toEqualCanonicalizing([$ceat => [1, 78000], $bc => [2, 77300]]);
});

it('lets a segment score change while the crown is reopened', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    $tabulator = Users::tabulator();
    approveSegment($talent, ['90.000', '80.000']);
    approveSegment($final, ['70.000', '85.500']);
    $crownId = VerificationWorld::newestVersionId($pageant->eventId);
    VerificationWorld::open($tabulator, $crownId);
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($crownId, 1));
    resolve(ReopenResultAction::class)->execute($tabulator, new ReopenResultData($crownId, 1, 'The talent tally was entered for the wrong candidate.'));
    [$first, $second] = $talent->entryIds;
    $revision = VerificationWorld::version($talent, number: 2, entries: [
        ['event_entry_id' => $first, 'rank' => 2, 'raw_score' => '10.000'],
        ['event_entry_id' => $second, 'rank' => 1, 'raw_score' => '99.000'],
    ]);

    resolve(OfficialPointer::class)->point(ActorData::system(), null, VerificationWorld::versionData($revision));

    expect(DB::table('events')->where('id', $talent->eventId)->value('official_version_id'))->toBe($revision);
});

it('breaks a crown tie through a tiebreaker round on the Final Q and A without touching any total', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    [$ceat, $bc] = $pageant->entryIds;
    [$finalCeat, $finalBc] = $final->entryIds;
    $tabulator = Users::tabulator();
    approveSegment($talent, ['90.000', '80.000']);
    approveSegment($final, ['70.000', '76.667']);

    expect(crownLines(VerificationWorld::newestVersionId($pageant->eventId)))->toEqualCanonicalizing([$ceat => [1, 78000], $bc => [1, 78000]]);

    $round = resolve(OpenTiebreakerAction::class)->execute($tabulator, new OpenTiebreakerData($pageant->eventId, $final->eventId, [$bc, $ceat]));
    $again = resolve(OpenTiebreakerAction::class)->execute($tabulator, new OpenTiebreakerData($pageant->eventId, $final->eventId, [$ceat, $bc]));

    expect($again->id)->toBe($round->id)
        ->and($round->entryOrder)->toEqualCanonicalizing([$finalCeat, $finalBc]);

    $tiebreak = VerificationWorld::version($final, roundId: $round->id, entries: [
        ['event_entry_id' => $finalBc, 'rank' => 1, 'raw_score' => '88.000'],
        ['event_entry_id' => $finalCeat, 'rank' => 2, 'raw_score' => '81.000'],
    ], bySystem: true);
    VerificationWorld::open($tabulator, $tiebreak);
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($tiebreak, 1));

    expect(crownLines(VerificationWorld::newestVersionId($pageant->eventId)))->toEqualCanonicalizing([$bc => [1, 78000], $ceat => [2, 78000]]);
});

it('refuses a tiebreaker without a tie, on an untied group, on a segment that is not judged and after the crown is approved', function (): void {
    [$pageant, $talent, $final] = pageantWithTwoSegments();
    [$ceat, $bc] = $pageant->entryIds;
    $tabulator = Users::tabulator();
    approveSegment($talent, ['90.000', '80.000']);
    approveSegment($final, ['70.000', '85.500']);
    $open = fn (int $segmentId, int ...$entryIds): RoundData => resolve(OpenTiebreakerAction::class)->execute($tabulator, new OpenTiebreakerData($pageant->eventId, $segmentId, array_values($entryIds)));

    expect(fn (): RoundData => $open($final->eventId, $ceat, $bc))->toThrow(InvalidPageantRankingException::class, 'shares one place');

    DB::table('events')->where('id', $talent->eventId)->update(['is_judged' => false]);

    expect(fn (): RoundData => $open($talent->eventId, $ceat, $bc))->toThrow(InvalidPageantRankingException::class, 'judged segment');

    DB::table('events')->where('id', $pageant->eventId)->update(['official_version_id' => VerificationWorld::newestVersionId($pageant->eventId)]);

    expect(fn (): RoundData => $open($final->eventId, $ceat, $bc))->toThrow(PageantCrownApprovedException::class);
});

it('refuses SSG and volunteers and audits the attempt', function (): void {
    [$pageant, , $final] = pageantWithTwoSegments();

    expect(fn () => resolve(OpenTiebreakerAction::class)->execute(Users::actor(Role::Organizer), new OpenTiebreakerData($pageant->eventId, $final->eventId, $pageant->entryIds)))
        ->toThrow(VerificationForbiddenException::class);

    expect(DB::table('audit_log')->where('action', 'auth.denied')->where('reason', 'verification.open_tiebreaker')->count())->toBe(1);
});
