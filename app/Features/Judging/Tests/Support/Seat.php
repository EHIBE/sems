<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use App\Features\Judging\DTOs\JudgeContext;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;

final readonly class Seat
{
    public function __construct(
        public int $assignmentId,
        public int $judgeId,
        public int $eventId,
        public string $handle,
        public string $pin,
    ) {}

    public function actor(): ActorData
    {
        return new ActorData(ActorKind::Judge, $this->judgeId, null, $this->handle);
    }

    public function context(): JudgeContext
    {
        return new JudgeContext($this->judgeId, $this->eventId);
    }
}
