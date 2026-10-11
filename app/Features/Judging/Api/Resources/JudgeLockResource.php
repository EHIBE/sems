<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Resources;

use App\Features\Judging\DTOs\JudgeLockData;
use App\Features\Judging\Support\DisplayTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class JudgeLockResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly JudgeLockData $lock)
    {
        parent::__construct($lock);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'locked' => true,
            'revision' => $this->lock->revision,
            'locked_at' => DisplayTime::iso($this->lock->lockedAt),
        ];
    }
}
