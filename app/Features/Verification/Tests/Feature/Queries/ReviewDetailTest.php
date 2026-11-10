<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\CorrectResultAction;
use App\Features\Verification\DTOs\CorrectResultData;
use App\Features\Verification\Models\Queries\ReviewDetail;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use Database\Factories\DecisionFactory;
use Database\Factories\EditionFactory;
use Database\Factories\ForfeitReportFactory;
use Database\Factories\UserFactory;

it('gathers everything the review page shows about a result', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat] = $event->entryIds;
    $volunteer = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Volunteer']);
    $versionId = VerificationWorld::version($event, photosExpected: 2, createdBy: $volunteer->id);
    VerificationWorld::attach($versionId, 1);
    $holder = UserFactory::new()->tabulator()->createOne(['name' => 'Carla Tabulator']);
    VerificationWorld::open($holder->toActorData(), $versionId);
    DecisionFactory::new()->forVersion($versionId)->decidedBy($holder->id)->note('Referee confirmed.')->createOne();
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($ceat)->withReason('No show at the court.')->createOne();

    $detail = resolve(ReviewDetail::class)->for($versionId);

    expect($detail)->not->toBeNull();
    expect($detail?->version->id)->toBe($versionId);
    expect($detail?->event->id)->toBe($event->eventId);
    expect($detail?->scopeLabel)->toBe('Final ranking');
    expect($detail?->volunteerName)->toBe('Vic Volunteer');
    expect($detail?->claimedByName)->toBe('Carla Tabulator');
    expect($detail?->claimedById)->toBe($holder->id);
    expect($detail?->claimActive)->toBeTrue();
    expect($detail?->photosWaived)->toBeFalse();
    expect($detail?->photos)->toHaveCount(1);
    expect($detail?->pendingForfeits[0]->id)->toBe($report->id);
    expect($detail?->entryLabels[$bc])->toBe('BC BC team');
    expect(array_map(static fn ($line): string => $line->label, $detail->entries ?? []))->toBe(['BC BC team', 'CEAT CEAT team', 'CEAS CEAS team']);
    expect(array_map(static fn ($decision): string => $decision->decision->value, $detail->decisions ?? []))->toBe(['opened', 'note']);
    expect($detail?->actorNames[$holder->id])->toBe('Carla Tabulator');
});

it('knows nothing about results of other editions or that do not exist', function (): void {
    $foreign = VerificationWorld::version(VerificationWorld::event(EditionFactory::new()->rehearsal()->active()->createOne()->id));
    VerificationWorld::event();

    expect(resolve(ReviewDetail::class)->for($foreign))->toBeNull();
    expect(resolve(ReviewDetail::class)->for(999999))->toBeNull();
});

it('compares a corrected result with the one it replaced and keeps the photos of the chain', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $original = VerificationWorld::version($event, photosExpected: 1);
    VerificationWorld::attach($original, 1);
    $tabulator = Users::tabulator();
    VerificationWorld::open($tabulator, $original);

    $corrected = resolve(CorrectResultAction::class)->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), 'The sheet shows CEAT first.'));
    $detail = resolve(ReviewDetail::class)->for($corrected->id);

    expect(array_map(static fn ($line): ?string => $line->change, $detail->entries ?? []))->toBe(['Was rank 2', 'Was rank 1', null]);
    expect($detail?->photos)->toHaveCount(1);
    expect(array_map(static fn ($line): string => $line->state->value, $detail->versions ?? []))->toBe(['approved', 'superseded']);
    expect(array_map(static fn ($decision): string => $decision->decision->value, $detail->decisions ?? []))->toBe(['opened', 'corrected_approved', 'superseded']);
});

it('compares a reopened copy with the result it was made from', function (): void {
    $event = VerificationWorld::event();
    $official = VerificationWorld::version($event, VersionState::Approved);
    $revision = VerificationWorld::version($event, VersionState::Reopened, number: 2, reopenedFrom: $official, entries: [
        ['event_entry_id' => $event->entryIds[0], 'status' => EntryStatus::Disqualified, 'rank' => null],
        ['event_entry_id' => $event->entryIds[1], 'rank' => 2],
        ['event_entry_id' => $event->entryIds[2], 'rank' => 3],
    ]);

    $detail = resolve(ReviewDetail::class)->for($revision);
    $changes = [];

    foreach ($detail->entries ?? [] as $line) {
        $changes[$line->eventEntryId] = $line->change;
    }

    expect($changes[$event->entryIds[0]])->toBe('Was rank 1');
    expect($changes[$event->entryIds[1]])->toBeNull();
});

it('reports an active waiver and an expired claim', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, photosExpected: 1);
    VerificationWorld::open(Users::tabulator(), $versionId);
    DecisionFactory::new()->forVersion($versionId)->photoWaived('The photo was lost.')->createOne();
    $clock->advance('+11 minutes');

    $detail = resolve(ReviewDetail::class)->for($versionId);

    expect($detail?->photosWaived)->toBeTrue();
    expect($detail?->claimActive)->toBeFalse();
    expect($detail?->claimedByName)->not->toBeNull();
});

it('lists the photos of every version of the chain, oldest version first, and no path', function (): void {
    $event = VerificationWorld::event();
    $first = VerificationWorld::version($event, VersionState::Superseded);
    $second = VerificationWorld::version($event, number: 2);
    $other = VerificationWorld::version(VerificationWorld::event());
    VerificationWorld::attach($first, 2);
    VerificationWorld::attach($second, 1);
    VerificationWorld::attach($other, 1);

    $photos = resolve(ReviewDetail::class)->for($second)->photos ?? [];

    expect(array_map(static fn (AttachmentData $photo): ?int => $photo->resultVersionId, $photos))->toBe([$first, $first, $second]);
    expect(array_map(static fn (AttachmentData $photo): string => $photo->kind->value, $photos))->toBe(['score_sheet', 'score_sheet', 'score_sheet']);
    expect(array_keys(get_object_vars($photos[0])))->toBe(['id', 'resultVersionId', 'forfeitReportId', 'kind', 'mime', 'size', 'createdAt']);
});

it('shows no photos for a result without any', function (): void {
    $versionId = VerificationWorld::version(VerificationWorld::event());

    expect(resolve(ReviewDetail::class)->for($versionId)?->photos)->toBe([]);
});

it('lists only the forfeit reports of the event that still wait for COA', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat] = $event->entryIds;
    $waiting = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($ceat)->withReason('No show at the court.')->createOne();
    ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($bc)->confirmed()->createOne();
    ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($bc)->dismissed()->createOne();
    $otherEvent = VerificationWorld::event();
    ForfeitReportFactory::new()->forEvent($otherEvent->eventId)->forEventEntry($otherEvent->entryIds[0])->createOne();
    $versionId = VerificationWorld::version($event);

    $pending = resolve(ReviewDetail::class)->for($versionId)->pendingForfeits ?? [];

    expect(array_map(static fn (ForfeitReportData $report): int => $report->id, $pending))->toBe([$waiting->id]);
    expect($pending[0]->reason)->toBe('No show at the court.');
    expect($pending[0]->eventEntryId)->toBe($ceat);
});
