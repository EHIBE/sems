<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\DTOs\ResultVersionData;

final readonly class LockPlanData
{
    /**
     * @param  list<ResultVersionData>  $official  The official version of every scope that has a result, final ranking first
     * @param  list<string>  $blocking  What stops the event from being locked, one phrase per scope
     */
    public function __construct(
        public array $official,
        public array $blocking,
        public ?ResultVersionData $finalRanking,
    ) {}
}
