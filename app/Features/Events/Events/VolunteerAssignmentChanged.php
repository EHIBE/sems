<?php

declare(strict_types=1);

namespace App\Features\Events\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class VolunteerAssignmentChanged implements ShouldDispatchAfterCommit
{
    /**
     * @param  list<int>  $addedRoundIds
     * @param  list<int>  $removedRoundIds
     */
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $volunteerUserId,
        public array $addedRoundIds,
        public array $removedRoundIds,
        public bool $wholeEventAdded,
        public bool $wholeEventRemoved,
    ) {}
}
