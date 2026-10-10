<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Verification\Actions\RecordSupersededAction;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Listeners\ReleaseClaimOnSupersede;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Authorization\ActorData;
use Database\Factories\ClaimFactory;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

function verificationSupersededSubmission(int $editionId, int $eventId, int $newVersionId, ?int $supersededId): ResultSubmitted
{
    return new ResultSubmitted($editionId, $eventId, null, $newVersionId, 2, null, $supersededId);
}

it('releases the claim and records the superseded decision when a re-tabulation replaces a result under review', function (): void {
    $event = VerificationWorld::event();
    $old = VerificationWorld::version($event, VersionState::Superseded);
    $new = VerificationWorld::version($event, number: 2);
    ClaimFactory::new()->forVersion($old)->heldBy(UserFactory::new()->coaMember()->createOne()->id)->createOne();

    event(verificationSupersededSubmission($event->editionId, $event->eventId, $new, $old));

    expect(Claim::query()->count())->toBe(0);

    $decision = Decision::query()->sole();

    expect($decision->result_version_id)->toBe($old);
    expect($decision->decision)->toBe(VerificationDecision::Superseded);
    expect($decision->decided_by)->toBeNull();
    expect($decision->from_state)->toBe(VersionState::UnderReview);
    expect($decision->to_state)->toBe(VersionState::Superseded);
});

it('records the superseded decision of a result that was still waiting in the queue', function (): void {
    $event = VerificationWorld::event();
    $old = VerificationWorld::version($event, VersionState::Superseded);
    $new = VerificationWorld::version($event, number: 2);

    event(verificationSupersededSubmission($event->editionId, $event->eventId, $new, $old));

    expect(Decision::query()->sole()->from_state)->toBe(VersionState::Submitted);
});

it('does nothing for a first submission that replaces nothing', function (): void {
    $event = VerificationWorld::event();
    $new = VerificationWorld::version($event);

    event(verificationSupersededSubmission($event->editionId, $event->eventId, $new, null));

    expect(Decision::query()->count())->toBe(0);
});

it('ignores a result that is not superseded and records a superseded result only once', function (): void {
    $event = VerificationWorld::event();
    $submitted = VerificationWorld::version($event);
    $superseded = VerificationWorld::version($event, VersionState::Superseded, number: 2);
    $action = resolve(RecordSupersededAction::class);

    expect($action->execute(ActorData::system(), $submitted))->toBeFalse();
    expect($action->execute(ActorData::system(), 999999))->toBeFalse();
    expect($action->execute(ActorData::system(), $superseded))->toBeTrue();
    expect($action->execute(ActorData::system(), $superseded))->toBeFalse();
    expect(Decision::query()->count())->toBe(1);
});

it('is queued so a slow listener never holds the submission back', function (): void {
    expect(new ReflectionClass(ReleaseClaimOnSupersede::class)->implementsInterface(ShouldQueue::class))->toBeTrue();
});

it('listens to result submissions', function (): void {
    expect(Event::hasListeners(ResultSubmitted::class))->toBeTrue();
});

it('refuses everyone but the system to record a superseded result', function (string $name): void {
    $event = VerificationWorld::event();
    $superseded = VerificationWorld::version($event, VersionState::Superseded);

    Thrown::by(fn () => resolve(RecordSupersededAction::class)->execute(Users::named($name), $superseded), ForbiddenException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
    expect(Decision::query()->count())->toBe(0);
})->with(['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge']);
