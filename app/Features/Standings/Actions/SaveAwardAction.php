<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\AwardData;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardPlace;
use App\Features\Standings\Models\AwardSegment;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\AwardRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::MANAGE_AWARDS_ABILITY)]
final readonly class SaveAwardAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private AwardRules $rules,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, AwardData $data, ?int $awardId = null): Award
    {
        $this->authorizer->authorizeAwardCatalogue($actor, $data->editionId);

        $title = $this->rules->title($data->title);

        $this->rules->assertPoints($data->pointsTenths);
        $this->rules->assertPlaces($data->pointsTenths, $data->placePoints);

        /** @var Award $award */
        $award = $this->database->transaction(fn (): Award => $this->save($actor, $data, $title, $awardId));

        return $award;
    }

    private function save(ActorData $actor, AwardData $data, string $title, ?int $awardId): Award
    {
        $this->rules->assertCatalogueOpen($data->editionId);
        $this->rules->assertEventInEdition($data->editionId, $data->eventId);
        $this->rules->assertSegments($data->eventId, $data->segmentWeights);
        $this->rules->assertTitleFreeInEdition($data->editionId, $title, $awardId);

        $award = $awardId === null ? new Award : $this->rules->lockedOpenAward($data->editionId, $awardId);
        $before = $awardId === null ? null : $this->state($award);

        if ($awardId !== null) {
            $this->rules->assertNoActiveWinner($award);
        }

        $this->rules->saveAward($award, [
            'edition_id' => $data->editionId,
            'event_id' => $data->eventId,
            'title' => $title,
            'points_tenths' => $data->pointsTenths,
            'active_key' => Award::activeKey($data->eventId, $title, $data->editionId),
        ], $title);

        $this->saveShape($award, $data);

        $this->audit->execute(new AuditEntryData(
            action: $awardId === null ? AuditAction::AwardCreated : AuditAction::AwardUpdated,
            actor: $actor,
            subject: AuditSubject::Award,
            subjectId: $award->id,
            editionId: $data->editionId,
            before: $before,
            after: $this->state($award),
        ));

        return $award;
    }

    private function saveShape(Award $award, AwardData $data): void
    {
        $award->places()->delete();
        $award->segments()->delete();

        foreach ($data->placePoints as $index => $points) {
            $award->places()->create(['place' => $index + 2, 'points_tenths' => $points]);
        }

        foreach ($data->segmentWeights as $segmentId => $weight) {
            $award->segments()->create(['event_id' => $segmentId, 'weight_hundredths' => $weight]);
        }

        $award->unsetRelation('places');
        $award->unsetRelation('segments');
    }

    /**
     * @return array<string, mixed>
     */
    private function state(Award $award): array
    {
        $state = ['event_id' => $award->event_id, 'title' => $award->title, 'points_tenths' => $award->points_tenths];
        $places = array_values($award->places->map(static fn (AwardPlace $place): int => $place->points_tenths)->all());
        $segments = $award->segments->mapWithKeys(static fn (AwardSegment $segment): array => [$segment->event_id => $segment->weight_hundredths])->all();

        return [
            ...$state,
            ...($places === [] ? [] : ['place_points_tenths' => $places]),
            ...($segments === [] ? [] : ['segment_weights' => $segments]),
        ];
    }
}
