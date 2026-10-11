<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Shared\Authorization\ActorData;

final readonly class ApiVolunteer
{
    public function __construct(
        public int $userId,
        public ActorData $actor,
        public string $token,
    ) {}
}
