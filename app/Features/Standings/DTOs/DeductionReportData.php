<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use Carbon\CarbonImmutable;

final readonly class DeductionReportData
{
    public const int MAXIMUM_POINTS_TENTHS = 100000;

    public const int MAXIMUM_ARTICLE_LENGTH = 100;

    public const int MINIMUM_NOTE_LENGTH = 20;

    public const int MAXIMUM_NOTE_LENGTH = 1000;

    public const int MINIMUM_PHOTOS = 1;

    public const int MAXIMUM_PHOTOS = 3;

    public const int MINIMUM_REASON_LENGTH = 10;

    public const int MAXIMUM_REASON_LENGTH = 500;

    public const string TIMEZONE = 'Asia/Manila';

    /**
     * @param  list<string>  $photos  The raw bytes of each evidence photo. Empty on an edit keeps the stored photos
     */
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $teamId,
        public ?int $roundId,
        public int $pointsTenths,
        public string $guidelineArticle,
        public string $note,
        public CarbonImmutable $occurredAt,
        public array $photos = [],
    ) {}
}
