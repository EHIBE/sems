<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class EventPointsResult
{
    /**
     * @param  array<int, EntryPointsData>  $entries  Ordered by displayed rank (competing first), then by entry id
     */
    public function __construct(public array $entries) {}
}
