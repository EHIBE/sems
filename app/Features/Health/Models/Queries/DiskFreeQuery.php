<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\DiskReadingData;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Support\ByteSize;
use App\Features\Health\Support\QuietCall;

final readonly class DiskFreeQuery
{
    public const string NAME = 'Disk free';

    public const int WARNING_AT_PERCENT = 80;

    public const int CRITICAL_AT_PERCENT = 90;

    /**
     * @param  array<string, string>  $paths  Path to measure, keyed by the label shown to the administrator
     */
    public function __construct(
        private array $paths,
        private int $warningAtPercent = self::WARNING_AT_PERCENT,
        private int $criticalAtPercent = self::CRITICAL_AT_PERCENT,
    ) {}

    public function card(): HealthCardData
    {
        $readings = [];

        foreach ($this->paths as $label => $path) {
            $reading = $this->reading($label, $path);

            if (! $reading instanceof DiskReadingData) {
                return new HealthCardData(self::NAME, 'Unreadable', HealthStatus::Critical, "The disk space of the {$label} path could not be read.", "the disk space of the {$label} path could not be read.");
            }

            $readings[] = $reading;
        }

        if ($readings === []) {
            return new HealthCardData(self::NAME, 'No path', HealthStatus::Critical, 'No path is configured for the disk check.', 'no path is configured for the disk check.');
        }

        usort($readings, static fn (DiskReadingData $first, DiskReadingData $second): int => $second->usedPercent() <=> $first->usedPercent());

        $fullest = $readings[0];

        return new HealthCardData(
            self::NAME,
            ByteSize::format($fullest->freeBytes).' free ('.$fullest->usedPercent().'% used)',
            $this->statusOf($fullest->usedPercent()),
            $this->detail($readings),
            'the fullest disk is '.$fullest->usedPercent().'% used.',
        );
    }

    private function reading(string $label, string $path): ?DiskReadingData
    {
        $free = QuietCall::run(static fn (): float|false => disk_free_space($path));
        $total = QuietCall::run(static fn (): float|false => disk_total_space($path));

        if ($free === false || $total === false || $total <= 0.0) {
            return null;
        }

        return new DiskReadingData($label, (int) $free, (int) $total);
    }

    private function statusOf(int $usedPercent): HealthStatus
    {
        return match (true) {
            $usedPercent >= $this->criticalAtPercent => HealthStatus::Critical,
            $usedPercent >= $this->warningAtPercent => HealthStatus::Warning,
            default => HealthStatus::Ok,
        };
    }

    /**
     * @param  array<int, DiskReadingData>  $readings
     */
    private function detail(array $readings): string
    {
        $lines = array_map(
            static fn (DiskReadingData $reading): string => "{$reading->label}: ".ByteSize::format($reading->freeBytes).' free of '.ByteSize::format($reading->totalBytes)." ({$reading->usedPercent()}% used).",
            $readings,
        );

        return implode(' ', $lines)." Warning at {$this->warningAtPercent}% used, critical at {$this->criticalAtPercent}%.";
    }
}
