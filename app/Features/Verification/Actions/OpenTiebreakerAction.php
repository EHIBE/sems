<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Actions\AddTiebreakerRoundAction;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\OpenTiebreakerData;
use App\Features\Verification\Exceptions\InvalidPageantRankingException;
use App\Features\Verification\Exceptions\PageantCrownApprovedException;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\PageantScores;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(VerificationAbilities::OPEN_TIEBREAKER)]
final readonly class OpenTiebreakerAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private EventCatalog $events,
        private ResultVersions $versions,
        private PageantScores $scores,
        private AddTiebreakerRoundAction $addRound,
    ) {}

    public function execute(ActorData $actor, OpenTiebreakerData $input): RoundData
    {
        $this->authorizer->authorize($actor, 'openTiebreaker', VerificationAbilities::OPEN_TIEBREAKER, AuditSubject::Event, $input->pageantId);

        $pageant = $this->events->find($input->pageantId);
        $segment = $this->events->find($input->segmentId);

        if (! $pageant instanceof EventData || ! $pageant->isPageant) {
            throw InvalidPageantRankingException::notAPageant();
        }

        if (! $segment instanceof EventData || $segment->parentEventId !== $pageant->id || ! $segment->isJudged) {
            throw InvalidPageantRankingException::tiebreakerSegment();
        }

        $this->guardCrownOpen($pageant);

        $scores = $this->scores->official($pageant);
        $tied = $this->sorted($input->entryIds);
        $repeated = $this->openRoundFor($scores->tiebreakers, $segment->id, $this->segmentEntries($pageant, $segment, $tied));

        if ($repeated instanceof RoundData) {
            return $repeated;
        }

        if ($scores->hasPendingTiebreaker()) {
            throw InvalidPageantRankingException::tiebreakerPending();
        }

        if (! in_array($tied, array_map($this->sorted(...), $scores->ties()), true)) {
            throw InvalidPageantRankingException::notATie();
        }

        return $this->addRound->execute($actor, $segment->id, $this->segmentEntries($pageant, $segment, $tied));
    }

    private function guardCrownOpen(EventData $pageant): void
    {
        if ($pageant->officialVersionId === null && ! $pageant->isLocked()) {
            return;
        }

        if ($this->versions->latestInScope($pageant->id, null)?->state === VersionState::Reopened) {
            return;
        }

        throw PageantCrownApprovedException::forTiebreaker($pageant->name);
    }

    /**
     * @param  list<int>  $pageantEntryIds
     * @return list<int> The entries of the segment that belong to the same candidates
     */
    private function segmentEntries(EventData $pageant, EventData $segment, array $pageantEntryIds): array
    {
        $entries = $this->events->entriesForEvents([$pageant->id, $segment->id]);
        $keys = [];
        $segmentEntryIds = [];

        foreach ($entries[$pageant->id] ?? [] as $entry) {
            if (in_array($entry->id, $pageantEntryIds, true)) {
                $keys[$this->key($entry)] = true;
            }
        }

        foreach ($entries[$segment->id] ?? [] as $entry) {
            if (isset($keys[$this->key($entry)])) {
                $segmentEntryIds[] = $entry->id;
            }
        }

        if (count($segmentEntryIds) !== count($pageantEntryIds)) {
            throw InvalidPageantRankingException::notATie();
        }

        return $this->sorted($segmentEntryIds);
    }

    /**
     * @param  list<RoundData>  $tiebreakers
     * @param  list<int>  $segmentEntryIds
     */
    private function openRoundFor(array $tiebreakers, int $segmentId, array $segmentEntryIds): ?RoundData
    {
        foreach ($tiebreakers as $round) {
            if ($round->eventId === $segmentId && $round->officialVersionId === null && $this->sorted(array_values($round->entryOrder)) === $segmentEntryIds) {
                return $round;
            }
        }

        return null;
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function sorted(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }

    private function key(EntryData $entry): string
    {
        return $entry->teamId.'|'.mb_strtolower($entry->label ?? '');
    }
}
