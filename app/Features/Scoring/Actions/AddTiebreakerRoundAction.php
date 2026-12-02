<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(RoundAccess::TIEBREAKER_ABILITY)]
final readonly class AddTiebreakerRoundAction
{
    private const int MINIMUM_ENTRIES = 2;

    public function __construct(
        private RoundAccess $access,
        private EventCatalog $events,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    /**
     * @param  list<int>  $entryIds  The tied entries of the event, in the order the judges see them
     */
    public function execute(ActorData $actor, int $eventId, array $entryIds): RoundData
    {
        $this->access->authorizeTiebreaker($actor, $eventId);

        $event = $this->events->find($eventId);

        if (! $event instanceof EventData || ! $event->isJudged) {
            throw InvalidRoundException::tiebreakerNeedsJudges();
        }

        $this->guardEntries($event, $entryIds);

        return $this->database->transaction(fn (): RoundData => $this->add($actor, $event, $entryIds));
    }

    /**
     * @param  list<int>  $entryIds
     */
    private function guardEntries(EventData $event, array $entryIds): void
    {
        $known = array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($event->id));

        if (count($entryIds) < self::MINIMUM_ENTRIES || count(array_unique($entryIds)) !== count($entryIds) || array_diff($entryIds, $known) !== []) {
            throw InvalidRoundException::tiebreakerEntries();
        }
    }

    /**
     * @param  list<int>  $entryIds
     */
    private function add(ActorData $actor, EventData $event, array $entryIds): RoundData
    {
        $rounds = Round::query()->where('event_id', $event->id)->lockForUpdate()->get(['id', 'sequence', 'is_tiebreaker', 'official_version_id']);

        if ($rounds->contains(static fn (Round $round): bool => $round->is_tiebreaker && $round->official_version_id === null)) {
            throw InvalidRoundException::tiebreakerPending();
        }

        $number = $rounds->where('is_tiebreaker', true)->count() + 1;
        $sequence = $rounds->reduce(static fn (int $highest, Round $round): int => max($highest, $round->sequence), 0) + 1;

        $round = Round::query()->create([
            'event_id' => $event->id,
            'name' => 'Tiebreaker '.$number,
            'sequence' => $sequence,
            'kind' => RoundKind::Judged,
            'format' => RoundFormat::Ranked,
            'entry_order' => $entryIds,
            'is_tiebreaker' => true,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::TiebreakerOpened,
            actor: $actor,
            subject: AuditSubject::Round,
            subjectId: $round->id,
            editionId: $event->editionId,
            after: ['event_id' => $event->id, 'name' => $round->name, 'entry_ids' => $entryIds],
        ));

        return $round->toData();
    }
}
