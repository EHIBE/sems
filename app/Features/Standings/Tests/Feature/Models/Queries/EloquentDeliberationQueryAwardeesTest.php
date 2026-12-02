<?php

declare(strict_types=1);

use App\Features\Standings\Contracts\DeliberationQuery;
use App\Features\Standings\DTOs\AwardeeData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Models\Deliberation;
use Database\Factories\AwardFactory;
use Database\Factories\AwardWinnerFactory;
use Database\Factories\DeliberationFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\TeamFactory;

/**
 * @return array{int, Deliberation}
 */
function awardeesEdition(): array
{
    $edition = EditionFactory::new()->createOne();
    $deliberation = DeliberationFactory::new()->createOne(['edition_id' => $edition->id]);
    $debate = EventFactory::new()->forEdition($edition->id)->createOne(['name' => 'Debate']);
    $team = TeamFactory::new()->createOne()->id;
    $debater = AwardFactory::new()->forEvent($debate)->titled('Best Debater')->tenths(750)->createOne();
    $speaker = AwardFactory::new()->forEvent($debate)->titled('Best Speaker')->tenths(0)->createOne();
    $archived = AwardFactory::new()->forEvent($debate)->titled('Best Anchor')->createOne();
    $removed = AwardFactory::new()->forEvent($debate)->titled('Best Thumbnail')->createOne();
    AwardWinnerFactory::new()->forAward($debater, $deliberation, $team)->createOne(['winner_names' => ['Juan Dela Cruz'], 'awarded_on' => '2026-12-17']);
    AwardWinnerFactory::new()->forAward($speaker, $deliberation, $team)->createOne(['winner_names' => ['Maria Santos', 'Ana Reyes'], 'awarded_on' => '2026-12-18']);
    AwardWinnerFactory::new()->forAward($archived, $deliberation, $team)->createOne();
    $archived->update(['archived_at' => '2026-12-18 02:00:00', 'active_key' => null]);
    AwardWinnerFactory::new()->forAward($removed, $deliberation, $team)->createOne(['removed_at' => '2026-12-18 02:00:00', 'removed_by' => $deliberation->started_by, 'removal_reason' => 'Assigned to the wrong team.']);

    return [$edition->id, $deliberation];
}

it('lists no awardee while the final deliberation is not finalized', function (): void {
    [$editionId] = awardeesEdition();

    expect(resolve(DeliberationQuery::class)->finalizedAwardees($editionId))->toBe([])
        ->and(resolve(DeliberationQuery::class)->finalizedAwardees(999))->toBe([]);
});

it('lists the active winners of open awards newest first once finalized', function (): void {
    [$editionId, $deliberation] = awardeesEdition();
    $deliberation->update(['status' => DeliberationStatus::Finalized]);

    $awardees = resolve(DeliberationQuery::class)->finalizedAwardees($editionId);

    expect(array_map(static fn (AwardeeData $awardee): array => [$awardee->awardTitle, $awardee->eventName, $awardee->winnerNames, $awardee->pointsTenths, $awardee->awardedOn], $awardees))->toBe([
        ['Best Speaker', 'Debate', ['Maria Santos', 'Ana Reyes'], 0, '2026-12-18'],
        ['Best Debater', 'Debate', ['Juan Dela Cruz'], 750, '2026-12-17'],
    ]);
});

it('lists a ranked award winner with the place points and an edition award without an event', function (): void {
    $edition = EditionFactory::new()->createOne();
    $deliberation = DeliberationFactory::new()->createOne(['edition_id' => $edition->id, 'status' => DeliberationStatus::Finalized]);
    $advocacy = AwardFactory::new()->forEvent(EventFactory::new()->forEdition($edition->id)->createOne(['name' => 'Hiyas: Binibini']))->titled('Best Advocacy')->tenths(2500)->createOne();
    $advocacy->places()->create(['place' => 2, 'points_tenths' => 2250]);
    $float = AwardFactory::new()->titled('Best Float')->tenths(1000)->createOne(['edition_id' => $edition->id, 'event_id' => null]);
    AwardWinnerFactory::new()->forAward($advocacy, $deliberation, TeamFactory::new()->createOne()->id)->createOne(['place' => 2, 'active_key' => $advocacy->id, 'awarded_on' => '2026-12-18']);
    AwardWinnerFactory::new()->forAward($float, $deliberation, TeamFactory::new()->createOne()->id)->createOne(['awarded_on' => '2026-12-17']);

    $awardees = resolve(DeliberationQuery::class)->finalizedAwardees($edition->id);

    expect(array_map(static fn (AwardeeData $awardee): array => [$awardee->awardTitle, $awardee->eventName, $awardee->pointsTenths], $awardees))->toBe([
        ['Best Advocacy - 2nd place', 'Hiyas: Binibini', 2250],
        ['Best Float', '', 1000],
    ]);
});
