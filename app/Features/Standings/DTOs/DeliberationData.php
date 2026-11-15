<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Standings\Enums\DeliberationStatus;
use Carbon\CarbonImmutable;

final readonly class DeliberationData
{
    /**
     * @param  list<DeductionRowData>  $deductions  The active deductions, oldest first
     */
    public function __construct(
        public int $editionId,
        public DeliberationStatus $status,
        public ?CarbonImmutable $startedAt = null,
        public ?int $startedBy = null,
        public ?CarbonImmutable $finalizedAt = null,
        public ?int $finalizedBy = null,
        public array $deductions = [],
    ) {}

    public function isDeliberating(): bool
    {
        return $this->status === DeliberationStatus::InDeliberation;
    }

    public function isFinalized(): bool
    {
        return $this->status === DeliberationStatus::Finalized;
    }

    public function hasDeductions(): bool
    {
        return $this->deductions !== [];
    }

    /**
     * @return array<int, array<int, int>> Active deducted tenths keyed by event id, then team id
     */
    public function tenthsByEventAndTeam(): array
    {
        $tenths = [];

        foreach ($this->deductions as $deduction) {
            $tenths[$deduction->eventId][$deduction->teamId] = ($tenths[$deduction->eventId][$deduction->teamId] ?? 0) + $deduction->pointsTenths;
        }

        return $tenths;
    }
}
