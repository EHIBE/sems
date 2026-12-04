<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

final readonly class CreatedRehearsalData
{
    /**
     * @param  list<int>  $volunteerUserIds
     * @param  list<int>  $judgeAssignmentIds
     */
    public function __construct(
        public EditionData $edition,
        public array $volunteerUserIds = [],
        public array $judgeAssignmentIds = [],
    ) {}
}
