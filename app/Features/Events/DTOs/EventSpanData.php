<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Carbon\CarbonImmutable;

final readonly class EventSpanData
{
    public function __construct(
        public CarbonImmutable $firstStartsAt,
        public CarbonImmutable $lastEndsAt,
        public ?string $firstDay,
        public ?string $lastDay,
    ) {}

    public static function of(CarbonImmutable $startsAt, ?CarbonImmutable $endsAt, ?string $dayNumber): self
    {
        return new self($startsAt, $endsAt ?? $startsAt, $dayNumber, $dayNumber);
    }

    public static function fromAggregate(object $row): ?self
    {
        $first = $row->first_starts_at ?? null;
        $last = $row->last_ends_at ?? null;

        if (! is_string($first) || ! is_string($last)) {
            return null;
        }

        return new self(
            CarbonImmutable::parse($first, 'UTC'),
            CarbonImmutable::parse($last, 'UTC'),
            self::dayText($row->first_day ?? null),
            self::dayText($row->last_day ?? null),
        );
    }

    public static function merge(?self $left, ?self $right): ?self
    {
        if (! $left instanceof self || ! $right instanceof self) {
            return $left ?? $right;
        }

        return new self(
            $left->firstStartsAt->min($right->firstStartsAt),
            $left->lastEndsAt->max($right->lastEndsAt),
            self::day($left->firstDay, $right->firstDay, static fn (float $one, float $two): float => min($one, $two)),
            self::day($left->lastDay, $right->lastDay, static fn (float $one, float $two): float => max($one, $two)),
        );
    }

    public function label(string $timezone): string
    {
        if ($this->firstDay !== null && $this->lastDay !== null) {
            $first = 'Day '.$this->trimmed($this->firstDay);
            $last = 'Day '.$this->trimmed($this->lastDay);

            return $first === $last ? $first : $first.' to '.$last;
        }

        $first = $this->firstStartsAt->setTimezone($timezone)->format('M j');
        $last = $this->lastEndsAt->setTimezone($timezone)->format('M j');

        return $first === $last ? $first : $first.' to '.$last;
    }

    /**
     * @param  callable(float, float): float  $pick
     */
    private static function day(?string $left, ?string $right, callable $pick): ?string
    {
        if ($left === null || $right === null) {
            return $left ?? $right;
        }

        return (float) $left === $pick((float) $left, (float) $right) ? $left : $right;
    }

    private static function dayText(mixed $day): ?string
    {
        return is_numeric($day) ? number_format((float) $day, 1, '.', '') : null;
    }

    private function trimmed(string $day): string
    {
        return str_contains($day, '.') ? rtrim(rtrim($day, '0'), '.') : $day;
    }
}
