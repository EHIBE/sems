<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class DeductionInput
{
    /**
     * @param  int|null  $eventId  The event whose points it cuts, null when it cuts a category total
     * @param  int|null  $categoryId  The category whose total it cuts, null when it cuts one event
     * @param  string|null  $occurredOn  The Manila day a category deduction counts on, as Y-m-d
     */
    public function __construct(
        public int $id,
        public ?int $eventId,
        public int $teamId,
        public int $pointsTenths,
        public ?int $categoryId = null,
        public ?string $occurredOn = null,
    ) {}
}
