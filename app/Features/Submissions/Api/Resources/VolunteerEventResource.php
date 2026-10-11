<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Resources;

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\SessionData;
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
        ];
    }

    /**
     * @return array{id: int, name: string, sequence: int, kind: string}
     */
    private function round(RoundData $round): array
    {
        return [
            'id' => $round->id,
            'name' => $round->name,
            'sequence' => $round->sequence,
            'kind' => $round->kind->value,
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
     * @return array{id: int, department_code: string, department_name: string, team_name: string, label: string|null}
     */
    private function entry(EntryData $entry): array
    {
        return [
            'id' => $entry->id,
            'department_code' => $entry->departmentCode,
            'department_name' => $entry->departmentName,
            'team_name' => $entry->teamName,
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
