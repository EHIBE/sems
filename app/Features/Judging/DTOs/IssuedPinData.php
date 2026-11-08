<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use Carbon\CarbonImmutable;
use SensitiveParameter;

final readonly class IssuedPinData
{
    public function __construct(
        public int $assignmentId,
        public int $judgeId,
        public int $eventId,
        public string $eventName,
        public string $handle,
        public string $name,
        public ?string $affiliation,
        #[SensitiveParameter]
        public string $pin,
        public CarbonImmutable $signInUntil,
        public bool $signInEnded,
    ) {}
}
