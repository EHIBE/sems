<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AwardData
{
    public const int MINIMUM_TITLE_LENGTH = 3;

    public const int MAXIMUM_TITLE_LENGTH = 100;

    public const int MAXIMUM_POINTS_TENTHS = 100000;

    public function __construct(
        public int $editionId,
        public int $eventId,
        public string $title,
        public int $pointsTenths,
    ) {}
}
