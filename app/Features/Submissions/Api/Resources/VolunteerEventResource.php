<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Resources;

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Submissions\DTOs\VolunteerEventDetailData;
use App\Features\Submissions\DTOs\VolunteerLatestData;
use App\Features\Submissions\Support\DisplayTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class VolunteerEventResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly VolunteerEventDetailData $detail)
    {
        parent::__construct($detail);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $event = $this->detail->event;

        return [
            'id' => $event->event->id,
            'name' => $event->event->name,
            'category' => $event->event->categoryName,
            'rehearsal' => $event->event->editionIsRehearsal,
            'sessions' => array_map($this->session(...), $event->sessions),
            'entries' => array_map($this->entry(...), $event->entries),
            'points_table' => $this->pointsTable($event->pointsTable->tenthsByRank),
            'rounds' => array_map($this->round(...), $this->detail->rounds),
            'latest' => array_map($this->latest(...), $this->detail->latest),
            'whole_event' => $this->detail->isWholeEvent,
            'periods' => $this->periods($event->event->match),
            'side_labels' => ['first' => $event->event->match->sideLabels->first(), 'second' => $event->event->match->sideLabels->second()],
        ];
    }

    /**
     * @return array{label: string, count: int, final_count: int, extra_label: string|null, winner_rule: string}|null
     */
    private function periods(MatchSettingsData $match): ?array
    {
        if (! $match->hasPeriods()) {
            return null;
        }

        return [
            'label' => $match->periodLabel ?? 'Period',
            'count' => $match->periodCount,
            'final_count' => $match->finalPeriodCount,
            'extra_label' => $match->extraPeriodLabel,
            'winner_rule' => $match->periodWinnerRule->value,
        ];
    }

    /**
     * @return array{id: int, name: string, sequence: int, kind: string, format: string, starts_at: string|null, ends_at: string|null, day: string|null, venue: string|null, is_deciding_match: bool, sides: list<array{side: int, entry_id: int|null, label: string}>}
     */
    private function round(RoundData $round): array
    {
        return [
            'id' => $round->id,
            'name' => $round->name,
            'sequence' => $round->sequence,
            'kind' => $round->kind->value,
            'format' => $round->format->value,
            'starts_at' => DisplayTime::iso($round->startsAt),
            'ends_at' => DisplayTime::iso($round->endsAt),
            'day' => $round->dayNumber,
            'venue' => $round->venueId === null ? null : ($this->detail->venueNames[$round->venueId] ?? null),
            'is_deciding_match' => in_array($round->id, $this->detail->decidingRoundIds, true),
            'sides' => array_map($this->side(...), $this->detail->sides[$round->id] ?? []),
        ];
    }

    /**
     * @return array{side: int, entry_id: int|null, label: string}
     */
    private function side(ResolvedSideData $side): array
    {
        $teamCode = null;

        foreach ($this->detail->event->entries as $entry) {
            if ($entry->id === $side->eventEntryId) {
                $teamCode = $entry->code();
            }
        }

        return [
            'side' => $side->side,
            'entry_id' => $side->eventEntryId,
            'label' => $teamCode ?? $side->placeholder ?? 'To be decided',
        ];
    }

    /**
     * @return array{id: int, starts_at: string|null, ends_at: string|null, venue: string|null}
     */
    private function session(SessionData $session): array
    {
        return [
            'id' => $session->id,
            'starts_at' => DisplayTime::iso($session->startsAt),
            'ends_at' => DisplayTime::iso($session->endsAt),
            'venue' => $session->venueName,
        ];
    }

    /**
     * @return array{id: int, team_code: string, team_name: string, squad_name: string, label: string|null}
     */
    private function entry(EntryData $entry): array
    {
        return [
            'id' => $entry->id,
            'team_code' => $entry->teamCode,
            'team_name' => $entry->teamName,
            'squad_name' => $entry->squadName,
            'label' => $entry->label,
        ];
    }

    /**
     * @param  array<int, int>  $tenthsByRank
     * @return list<array{rank: int, points: int|float}>
     */
    private function pointsTable(array $tenthsByRank): array
    {
        $rows = [];

        foreach ($tenthsByRank as $rank => $tenths) {
            $rows[] = ['rank' => $rank, 'points' => $tenths % 10 === 0 ? intdiv($tenths, 10) : $tenths / 10];
        }

        return $rows;
    }

    /**
     * @return array{round_id: int|null, version_number: int, state: string, rejection_reason: string|null}
     */
    private function latest(VolunteerLatestData $latest): array
    {
        return [
            'round_id' => $latest->roundId,
            'version_number' => $latest->versionNumber,
            'state' => $latest->state->value,
            'rejection_reason' => $latest->rejectionReason,
        ];
    }
}
