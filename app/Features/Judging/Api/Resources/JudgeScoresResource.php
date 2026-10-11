<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Resources;

use App\Features\Judging\DTOs\JudgeScoresData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Support\FixedPoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class JudgeScoresResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly JudgeScoresData $scores)
    {
        parent::__construct($scores);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'scores' => array_map(
                static fn (ScoreInputData $score): array => [
                    'event_entry_id' => $score->eventEntryId,
                    'criterion_id' => $score->criterionId,
                    'value' => FixedPoint::toNumber($score->valueThousandths, FixedPoint::THOUSANDTHS),
                ],
                $this->scores->scores,
            ),
            'revision' => $this->scores->revision,
            'locked' => $this->scores->isLocked,
        ];
    }
}
