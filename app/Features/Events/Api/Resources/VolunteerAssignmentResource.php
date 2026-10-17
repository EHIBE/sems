<?php

declare(strict_types=1);

namespace App\Features\Events\Api\Resources;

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
        ];
    }

    private function timezone(): string
    {
        $timezone = config('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Manila';
    }
}
