<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Submissions\Contracts\PendingForfeitReports;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\Contracts\VersionAttachments;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\DTOs\DecisionData;
use App\Features\Verification\DTOs\ReviewDetailData;
use App\Features\Verification\DTOs\ReviewEntryLineData;
use App\Features\Verification\DTOs\ReviewVersionLineData;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\Labels;
use App\Features\Verification\Support\PhotoGuard;
use App\Features\Verification\Support\ScoreText;

final readonly class ReviewDetail
{
    public function __construct(
        private ResultVersions $versions,
        private EventCatalog $events,
        private RoundCatalog $rounds,
        private ActorLookup $actors,
        private Decisions $decisions,
        private VersionAttachments $attachments,
        private PendingForfeitReports $forfeits,
        private PhotoGuard $photoGuard,
        private Claims $claims,
    ) {}

    public function for(int $versionId): ?ReviewDetailData
    {
        $version = $this->versions->find($versionId);

        if (! $version instanceof ResultVersionData) {
            return null;
        }

        $event = $this->currentEvent($version->eventId);

        if (! $event instanceof EventData) {
            return null;
        }

        $history = $this->versions->history($version->eventId, $version->roundId);
        $versionIds = $this->idsOf($history, $version);
        $decisions = $this->decisions->forVersions($versionIds);
        $claim = $this->claims->find($version->id);
        $labels = $this->entryLabels($event->id);
        $names = $this->namesOf($version, $decisions, $claim);

        return new ReviewDetailData(
            version: $version,
            event: $event,
            scopeLabel: $this->scopeLabel($version),
            volunteerName: $version->createdBy === null ? 'System' : ($names[$version->createdBy] ?? 'User #'.$version->createdBy),
            entries: $this->entryLines($version, $this->previousOf($version, $history), $labels, $event),
            photos: $this->photosOf($versionIds),
            decisions: $decisions,
            versions: $this->versionLines($history, $version),
            pendingForfeits: $this->forfeits->forEvents([$event->id])[$event->id] ?? [],
            actorNames: $names,
            entryLabels: $labels,
            photosWaived: $this->photoGuard->isWaived($version->id),
            claimedByName: $claim instanceof Claim ? ($names[$claim->claimed_by] ?? 'User #'.$claim->claimed_by) : null,
            claimedById: $claim?->claimed_by,
            claimExpiresAt: $claim?->expires_at,
            claimActive: $claim instanceof Claim && $this->claims->isActive($claim),
        );
    }

    /**
     * @param  list<int>  $versionIds  Oldest version first
     * @return list<AttachmentData>
     */
    private function photosOf(array $versionIds): array
    {
        $byVersion = $this->attachments->forVersions($versionIds);
        $photos = [];

        foreach ($versionIds as $versionId) {
            foreach ($byVersion[$versionId] ?? [] as $photo) {
                $photos[] = $photo;
            }
        }

        return $photos;
    }

    private function currentEvent(int $eventId): ?EventData
    {
        foreach ($this->events->forCurrentEdition() as $event) {
            if ($event->id === $eventId) {
                return $event;
            }
        }

        return null;
    }

    /**
     * @param  array<int, ResultVersionData>  $history
     * @return list<int> Ids of every version of the scope, oldest first
     */
    private function idsOf(array $history, ResultVersionData $version): array
    {
        $ids = [];

        foreach ($history as $item) {
            $ids[] = $item->id;
        }

        if (! in_array($version->id, $ids, true)) {
            $ids[] = $version->id;
        }

        sort($ids);

        return $ids;
    }

    /**
     * @param  array<int, ResultVersionData>  $history
     */
    private function previousOf(ResultVersionData $version, array $history): ?ResultVersionData
    {
        foreach ($history as $candidate) {
            if ($version->reopenedFromId !== null && $candidate->id === $version->reopenedFromId) {
                return $candidate;
            }

            if ($version->reopenedFromId === null && $candidate->versionNumber < $version->versionNumber) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function entryLabels(int $eventId): array
    {
        $labels = [];

        foreach ($this->events->entries($eventId) as $entry) {
            $labels[$entry->id] = $this->labelOf($entry);
        }

        return $labels;
    }

    private function labelOf(EntryData $entry): string
    {
        $code = $entry->label === null ? $entry->teamCode : $entry->teamCode.' ('.$entry->label.')';

        return $code.' '.$entry->squadName;
    }

    private function scopeLabel(ResultVersionData $version): string
    {
        if ($version->roundId === null) {
            return ReviewQueue::FINAL_RANKING;
        }

        $round = $this->rounds->find($version->roundId);

        return $round instanceof RoundData ? $round->name : 'Round #'.$version->roundId;
    }

    /**
     * @param  array<int, string>  $labels
     * @return list<ReviewEntryLineData>
     */
    private function entryLines(ResultVersionData $version, ?ResultVersionData $previous, array $labels, EventData $event): array
    {
        $before = [];

        foreach ($previous instanceof ResultVersionData ? $previous->entries : [] as $entry) {
            $before[$entry->eventEntryId] = $entry;
        }

        $lines = [];
        $sides = count($version->entries) === 2 && $event->match->sideLabels->isNamed() ? [$event->match->sideLabels->first(), $event->match->sideLabels->second()] : [];

        foreach (array_values($version->entries) as $index => $entry) {
            $lines[] = new ReviewEntryLineData(
                eventEntryId: $entry->eventEntryId,
                label: $labels[$entry->eventEntryId] ?? 'Entry #'.$entry->eventEntryId,
                status: $entry->status,
                rank: $entry->rank,
                rawScoreThousandths: $entry->rawScoreThousandths,
                change: $previous instanceof ResultVersionData ? $this->change($before[$entry->eventEntryId] ?? null, $entry) : null,
                periodScores: $entry->periodScores,
                side: $sides[$index] ?? null,
            );
        }

        usort($lines, static fn (ReviewEntryLineData $left, ReviewEntryLineData $right): int => [$left->rank ?? PHP_INT_MAX, $left->label] <=> [$right->rank ?? PHP_INT_MAX, $right->label]);

        return $lines;
    }

    private function change(?ResultEntryData $before, ResultEntryData $after): ?string
    {
        if (! $before instanceof ResultEntryData) {
            return 'New entry';
        }

        if ($before->status === $after->status && $before->rank === $after->rank && $before->rawScoreThousandths === $after->rawScoreThousandths && $before->periodScores === $after->periodScores) {
            return null;
        }

        $was = $before->status->isCompeting() ? 'rank '.($before->rank ?? '-') : Labels::entryStatus($before->status);

        return $before->rawScoreThousandths === null ? "Was {$was}" : "Was {$was}, score ".ScoreText::fromThousandths($before->rawScoreThousandths);
    }

    /**
     * @param  array<int, ResultVersionData>  $history
     * @return list<ReviewVersionLineData>
     */
    private function versionLines(array $history, ResultVersionData $version): array
    {
        $items = $history === [] ? [$version] : $history;
        $lines = [];

        foreach ($items as $item) {
            $lines[] = new ReviewVersionLineData($item->id, $item->versionNumber, $item->state, $item->corrected, $item->reopenedFromId !== null);
        }

        return $lines;
    }

    /**
     * @param  list<DecisionData>  $decisions
     * @return array<int, string>
     */
    private function namesOf(ResultVersionData $version, array $decisions, ?Claim $claim): array
    {
        $ids = [];

        if ($version->createdBy !== null) {
            $ids[$version->createdBy] = $version->createdBy;
        }

        if ($claim instanceof Claim) {
            $ids[$claim->claimed_by] = $claim->claimed_by;
        }

        foreach ($decisions as $decision) {
            if ($decision->decidedBy !== null) {
                $ids[$decision->decidedBy] = $decision->decidedBy;
            }
        }

        $names = [];

        foreach ($this->actors->byIds(array_values($ids)) as $id => $actor) {
            $names[$id] = $actor->name;
        }

        return $names;
    }
}
