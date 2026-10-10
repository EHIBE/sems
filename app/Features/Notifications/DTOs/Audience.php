<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

use App\Features\Notifications\Enums\RecipientGroup;

final readonly class Audience
{
    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $judgeAssignmentIds
     */
    public function __construct(
        public RecipientGroup $group,
        public array $userIds = [],
        public array $judgeAssignmentIds = [],
    ) {}

    public function isEmpty(): bool
    {
        if ($this->group->isJudge()) {
            return $this->judgeAssignmentIds === [];
        }

        return $this->userIds === [];
    }
}
