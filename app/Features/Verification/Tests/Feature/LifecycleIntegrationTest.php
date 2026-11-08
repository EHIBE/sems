<?php

declare(strict_types=1);

use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\Enums\StandingView;
use App\Features\Submissions\Actions\EditResultAction;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\Contracts\ReleasableResults;
use App\Features\Submissions\DTOs\EditResultData;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\ResultView;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\LockEventAction;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\Actions\RejectResultAction;
use App\Features\Verification\Actions\ReopenResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\DTOs\RejectResultData;
use App\Features\Verification\DTOs\ReopenResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Authorization\ActorData;
use Database\Factories\UserFactory;
use Database\Factories\VolunteerAssignmentFactory;
use Illuminate\Support\Facades\Artisan;

/**
 * @return array{0: EventFixture, 1: ActorData}
 */
function verificationAssignedVolunteer(int $entries = 3): array
{
    $event = VerificationWorld::event(entries: $entries);
    $volunteer = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignmentFactory::new()->forEvent($event->eventId)->forVolunteer($volunteer->id)->createOne();

    return [$event, $volunteer->toActorData()];
}

function verificationSubmittedBy(ActorData $volunteer, EventFixture $event, int ...$order): ResultVersionData
{
    return resolve(SubmitResultAction::class)->execute(
        $volunteer,
        new NewResultData($event->eventId, null, null, null, VerificationWorld::ranking(...$order), null, 0),
    );
}

function verificationChampionCode(int $editionId): string
{
    $standings = resolve(StandingsQuery::class)->latest($editionId, StandingView::Official);

    return $standings === null ? '-' : $standings->rows[0]->departmentCode;
}

it('takes a result from submission to lock, reopen and a corrected revision with every decision recorded', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    [$event, $volunteer] = verificationAssignedVolunteer();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();

    $submitted = verificationSubmittedBy($volunteer, $event, $bc, $ceat, $ceas);
    resolve(OpenResultAction::class)->execute($tabulator, new OpenResultData($submitted->id, 1));
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($submitted->id, 1));

    expect(verificationChampionCode($event->editionId))->toBe('BC');

    resolve(LockEventAction::class)->execute($tabulator, $event->eventId);

    expect(VerificationWorld::stateOf($submitted->id))->toBe('locked');

    $revision = resolve(ReopenResultAction::class)->execute($tabulator, new ReopenResultData($submitted->id, 1, 'The sheet photo shows CEAT finished first.', VerificationWorld::ranking($ceat, $bc, $ceas)));
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($revision->id, 2));

    expect(VerificationWorld::stateOf($submitted->id))->toBe('superseded');
    expect(VerificationWorld::stateOf($revision->id))->toBe('approved');
    expect(verificationChampionCode($event->editionId))->toBe('CEAT');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($revision->id);
    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();

    $trail = Decision::query()->orderBy('id')->get()->map(static fn (Decision $decision): string => $decision->result_version_id.':'.$decision->decision->value)->all();

    expect($trail)->toBe([
        "{$submitted->id}:opened",
        "{$submitted->id}:approved",
        "{$submitted->id}:locked",
        "{$revision->id}:reopened",
        "{$revision->id}:reopen_approved",
        "{$submitted->id}:superseded",
    ]);
    expect(AuditRows::actions())->toContain('result.submitted', 'result.opened', 'result.approved', 'result.locked', 'result.reopened', 'result.reopen_approved', 'result.superseded', 'standings.recomputed');
    expect(AuditRows::all('auth.denied'))->toBe([]);
});

it('sends a rejected result back with its reason and approves the volunteer second try', function (): void {
    [$event, $volunteer] = verificationAssignedVolunteer();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();

    $first = verificationSubmittedBy($volunteer, $event, $bc, $ceat, $ceas);
    resolve(RejectResultAction::class)->execute($tabulator, new RejectResultData($first->id, 1, 'The photo shows CEAT in first place.'));

    expect(resolve(RejectionReasons::class)->forVersions([$first->id]))->toBe([$first->id => 'The photo shows CEAT in first place.']);

    $second = verificationSubmittedBy($volunteer, $event, $ceat, $bc, $ceas);

    expect($second->versionNumber)->toBe(2);

    resolve(OpenResultAction::class)->execute($tabulator, new OpenResultData($second->id, 2));
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($second->id, 2));

    expect(verificationChampionCode($event->editionId))->toBe('CEAT');
    expect(Decision::query()->orderBy('id')->get()->map(static fn (Decision $decision): string => $decision->result_version_id.':'.$decision->decision->value)->all())
        ->toBe(["{$first->id}:rejected", "{$second->id}:opened", "{$second->id}:approved"]);
});

it('records the superseded decision when a volunteer edit replaces a result that was still in the queue', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    [$event, $volunteer] = verificationAssignedVolunteer();
    [$bc, $ceat, $ceas] = $event->entryIds;

    $first = verificationSubmittedBy($volunteer, $event, $bc, $ceat, $ceas);
    $second = resolve(EditResultAction::class)->execute($volunteer, new EditResultData($first->id, 1, null, null, VerificationWorld::ranking($ceat, $bc, $ceas), null, 0));

    expect($second->versionNumber)->toBe(2);
    expect(VerificationWorld::stateOf($first->id))->toBe('superseded');

    $decision = Decision::query()->sole();

    expect($decision->result_version_id)->toBe($first->id);
    expect($decision->decision)->toBe(VerificationDecision::Superseded);
    expect($decision->decided_by)->toBeNull();
    expect($decision->from_state?->value)->toBe('submitted');
});

it('gives an expired claim back to the queue so another member can finish the review', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    [$event, $volunteer] = verificationAssignedVolunteer();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $first = Users::tabulator();
    $second = Users::tabulator();

    $submitted = verificationSubmittedBy($volunteer, $event, $bc, $ceat, $ceas);
    resolve(OpenResultAction::class)->execute($first, new OpenResultData($submitted->id, 1));
    $clock->advance('+11 minutes');
    Artisan::call('sems:verification:expire-claims');

    expect(VerificationWorld::stateOf($submitted->id))->toBe('submitted');
    expect(Claim::query()->count())->toBe(0);

    resolve(OpenResultAction::class)->execute($second, new OpenResultData($submitted->id, 1));
    resolve(ApproveResultAction::class)->execute($second, new ApproveResultData($submitted->id, 1));

    expect(VerificationWorld::stateOf($submitted->id))->toBe('approved');
    expect(Decision::query()->orderBy('id')->get()->map(static fn (Decision $decision): string => $decision->decision->value)->all())
        ->toBe(['opened', 'claim_expired', 'opened', 'approved']);
});

it('makes a correction after the release wait for a new release delay while the old version stays public', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    [$event, $volunteer] = verificationAssignedVolunteer();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();

    $original = verificationSubmittedBy($volunteer, $event, $bc, $ceat, $ceas);
    resolve(OpenResultAction::class)->execute($tabulator, new OpenResultData($original->id, 1));
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($original->id, 1));

    $clock->advance('+2 hours');
    VerificationWorld::publish($original->id, $clock->now());

    $revision = resolve(ReopenResultAction::class)->execute($tabulator, new ReopenResultData($original->id, 1, 'The sheet photo shows CEAT finished first.', VerificationWorld::ranking($ceat, $bc, $ceas)));
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($revision->id, 2));

    $released = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Released);
    $official = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Official);
    $dueNow = resolve(ReleasableResults::class)->dueVersionIds($event->editionId, $clock->now());
    $dueLater = resolve(ReleasableResults::class)->dueVersionIds($event->editionId, $clock->now()->addHours(2));

    expect($released[$event->eventId]->versionId)->toBe($original->id);
    expect($official[$event->eventId]->versionId)->toBe($revision->id);
    expect($dueNow)->toBe([]);
    expect($dueLater)->toBe([$revision->id]);
    expect(VerificationWorld::versionData($revision->id)->releaseAt?->toIso8601String())->toBe('2026-12-14T10:00:00+00:00');
});
