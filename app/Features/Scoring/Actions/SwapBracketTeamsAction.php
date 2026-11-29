<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Scoring\DTOs\SwapBracketTeamsData;
use App\Features\Scoring\Exceptions\InvalidBracketException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Scoring\Support\CurrentEditionGuard;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(RoundAccess::MANAGE_ABILITY)]
final readonly class SwapBracketTeamsAction
{
    public function __construct(
        private RoundAccess $access,
        private CurrentEditionGuard $currentEdition,
        private EventResultGuard $results,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, SwapBracketTeamsData $input): void
    {
        $this->access->authorizeManagement($actor, null);

        $event = $this->currentEdition->currentEvent($input->eventId);

        if ($input->entryId === $input->otherEntryId) {
            throw InvalidBracketException::slotNotInBracket();
        }

        $this->database->transaction(function () use ($actor, $input, $event): void {
            $roundIds = Round::query()->where('event_id', $event->id)->whereNotNull('bracket')->lockForUpdate()->pluck('id')->all();

            if ($this->results->hasResults($event->id)) {
                throw InvalidBracketException::slotsLocked($event->name);
            }

            $sides = RoundSide::query()->whereIn('round_id', $roundIds)->whereIn('event_entry_id', [$input->entryId, $input->otherEntryId])->get(['id', 'round_id', 'event_entry_id']);
            $placed = array_unique(array_map(static fn (RoundSide $side): int => $side->event_entry_id ?? 0, $sides->all()));

            if (count($placed) !== 2) {
                throw InvalidBracketException::slotNotInBracket();
            }

            foreach ($sides as $side) {
                $side->update(['event_entry_id' => $side->event_entry_id === $input->entryId ? $input->otherEntryId : $input->entryId]);
            }

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::BracketTeamsSwapped,
                actor: $actor,
                subject: AuditSubject::Event,
                subjectId: $event->id,
                editionId: $event->editionId,
                before: ['entries' => [$input->entryId, $input->otherEntryId]],
                after: ['entries' => [$input->otherEntryId, $input->entryId], 'round_ids' => array_values(array_unique(array_map(static fn (RoundSide $side): int => $side->round_id, $sides->all())))],
            ));
        });
    }
}
