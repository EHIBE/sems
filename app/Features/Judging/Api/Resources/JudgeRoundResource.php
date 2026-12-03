<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Resources;

use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\JudgeRoundData;
use App\Features\Judging\DTOs\RoundEntryData;
use App\Features\Judging\Support\DisplayTime;
use App\Features\Judging\Support\FixedPoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class JudgeRoundResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly JudgeRoundData $round)
    {
        parent::__construct($round);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->round->id,
            'name' => $this->round->name,
            'entries' => array_map(
                static fn (RoundEntryData $entry): array => [
                    'id' => $entry->id,
                    'team_code' => $entry->teamCode,
                    'team_name' => $entry->teamName,
                    'order' => $entry->order,
                ],
                $this->round->entries,
            ),
            'criteria' => array_map(
                fn (CriterionData $criterion): array => [
                    'id' => $criterion->id,
                    'name' => $criterion->name,
                    'weight' => FixedPoint::toNumber($criterion->weightHundredths, FixedPoint::HUNDREDTHS),
                    ...($this->round->scale->isScoredOutOfWeight ? ['maximum' => FixedPoint::toNumber($this->round->scale->maximumFor($criterion->weightHundredths), FixedPoint::THOUSANDTHS)] : []),
                ],
                $this->round->criteria,
            ),
            'scale' => [
                'min' => FixedPoint::toNumber($this->round->scale->minThousandths, FixedPoint::THOUSANDTHS),
                'max' => FixedPoint::toNumber($this->round->scale->maxThousandths, FixedPoint::THOUSANDTHS),
                'step' => FixedPoint::toNumber($this->round->scale->stepThousandths, FixedPoint::THOUSANDTHS),
            ],
            'lock' => [
                'locked' => $this->round->isLocked,
                'locked_at' => DisplayTime::iso($this->round->lockedAt),
            ],
        ];
    }
}
