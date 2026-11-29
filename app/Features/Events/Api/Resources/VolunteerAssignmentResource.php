<?php

declare(strict_types=1);

namespace App\Features\Events\Api\Resources;

use App\Features\Events\DTOs\AssignedRoundData;
use App\Features\Events\DTOs\AssignedSideData;
use App\Features\Events\DTOs\VolunteerAssignmentData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class VolunteerAssignmentResource extends JsonResource
{
    public function __construct(private readonly VolunteerAssignmentData $assignment)
    {
        parent::__construct($assignment);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->assignment->eventId,
            'name' => $this->assignment->eventName,
            'category' => $this->assignment->categoryName,
            'is_primary' => $this->assignment->isPrimary,
            'next_starts_at' => $this->assignment->nextStartsAt?->setTimezone($this->timezone())->toIso8601String(),
            'venue' => $this->assignment->venueName,
            'locked' => $this->assignment->isLocked,
            'rehearsal' => $this->assignment->editionIsRehearsal,
            'whole_event' => $this->assignment->isWholeEvent,
            'rounds' => array_map($this->round(...), $this->assignment->rounds),
            'days' => $this->assignment->days,
        ];
    }

    /**
     * @return array{id: int, name: string, sequence: int, format: string, is_primary: bool, starts_at: string|null, ends_at: string|null, day: string|null, venue: string|null, sides: list<array{side: int, entry_id: int|null, team_code: string|null, label: string}>}
     */
    private function round(AssignedRoundData $round): array
    {
        return [
            'id' => $round->id,
            'name' => $round->name,
            'sequence' => $round->sequence,
            'format' => $round->isMatch ? 'match' : 'ranked',
            'is_primary' => $round->isPrimary,
            'starts_at' => $round->startsAt?->setTimezone($this->timezone())->toIso8601String(),
            'ends_at' => $round->endsAt?->setTimezone($this->timezone())->toIso8601String(),
            'day' => $round->dayNumber,
            'venue' => $round->venueName,
            'sides' => array_map(
                static fn (AssignedSideData $side): array => ['side' => $side->side, 'entry_id' => $side->eventEntryId, 'team_code' => $side->teamCode, 'label' => $side->label],
                $round->sides,
            ),
        ];
    }

    private function timezone(): string
    {
        $timezone = config('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Manila';
    }
}
