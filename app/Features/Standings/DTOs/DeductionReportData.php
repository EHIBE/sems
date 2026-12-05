<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\ReportDirection;
use Carbon\CarbonImmutable;

final readonly class DeductionReportData
{
    public const int MAXIMUM_POINTS_TENTHS = 100000;

    public const int MAXIMUM_PERCENT_HUNDREDTHS = 10000;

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
     * @param  int|null  $percentHundredths  The percent of the segment score for a percent deduction, in hundredths
     * @param  ReportDirection  $direction  An addition report adds points to one team, to one event or to the team total when it has no event, and never takes a round or a category
     * @param  int|null  $eventId  The event it takes points from, null when it takes them from a category total (an addition may have none)
     * @param  int|null  $categoryId  The category whose total it takes points from, null when it takes them from one event
     */
    public function __construct(
        public int $editionId,
        public ?int $eventId,
        public int $teamId,
        public ?int $roundId,
        public int $pointsTenths,
        public string $guidelineArticle,
        public string $note,
        public CarbonImmutable $occurredAt,
        public array $photos = [],
        public DeductionKind $kind = DeductionKind::Fixed,
        public ?int $percentHundredths = null,
        public ?int $categoryId = null,
        public ReportDirection $direction = ReportDirection::Deduction,
    ) {}

    /**
     * @return array{kind: DeductionKind, points_tenths: int|null, percent_hundredths: int|null}
     */
    public function amountColumns(): array
    {
        return [
            'kind' => $this->kind,
            'points_tenths' => $this->kind->isPercent() ? null : $this->pointsTenths,
            'percent_hundredths' => $this->kind->isPercent() ? $this->percentHundredths : null,
        ];
    }
}
