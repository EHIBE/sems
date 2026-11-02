<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;

final readonly class DemoJudge
{
    public function __construct(
        public int $judgeId,
        public string $handle,
    ) {}

    public function actor(): ActorData
    {
        return new ActorData(ActorKind::Judge, $this->judgeId, null, $this->handle);
    }
}
