<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AdditionData
{
    public const int MINIMUM_TITLE_LENGTH = 3;

    public const int MAXIMUM_TITLE_LENGTH = 100;

    public const int MAXIMUM_POINTS_TENTHS = 100000;

    public const int MAXIMUM_NOTE_LENGTH = 500;

    public const int MINIMUM_REASON_LENGTH = 10;

    public const int MAXIMUM_REASON_LENGTH = 500;

    public const string TIMEZONE = 'Asia/Manila';

    /**
     * @param  string  $awardedOn  A Manila calendar date, Y-m-d
     */
    public function __construct(
        public int $editionId,
        public int $teamId,
        public int $pointsTenths,
        public string $title,
        public string $awardedOn,
        public ?int $eventId = null,
        public ?int $place = null,
        public ?string $note = null,
        public ?int $deductionReportId = null,
    ) {}

    public function isEventLinked(): bool
    {
        return $this->eventId !== null;
    }
}
