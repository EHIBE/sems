<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Resources;

use App\Features\Judging\DTOs\JudgeEventData;
use App\Features\Judging\DTOs\JudgeRoundSummaryData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class JudgeEventResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly JudgeEventData $judgeEvent)
    {
        parent::__construct($judgeEvent);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'assignment_id' => $this->judgeEvent->assignmentId,
            'event' => [
                'id' => $this->judgeEvent->eventId,
                'name' => $this->judgeEvent->eventName,
            ],
            'rounds' => array_map(
                static fn (JudgeRoundSummaryData $round): array => [
                    'id' => $round->id,
                    'name' => $round->name,
                    'sequence' => $round->sequence,
                    'locked' => $round->isLocked,
                ],
                $this->judgeEvent->rounds,
            ),
        ];
    }
}
