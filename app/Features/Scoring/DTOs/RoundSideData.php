<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Exceptions\InvalidRoundException;

final readonly class RoundSideData
{
    public const int FIRST = 1;

    public const int SECOND = 2;

    public const array SIDES = [self::FIRST, self::SECOND];

    public function __construct(
        public int $side,
        public ?int $eventEntryId,
        public ?int $sourceRoundId = null,
        public ?SideOutcome $sourceOutcome = null,
    ) {}

    private const string ENTRY_CHOICE = 'entry';

    public static function fromChoice(int $side, string $choice): self
    {
        $parts = explode(':', $choice, 2);
        $id = filter_var($parts[1] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false) {
            throw InvalidRoundException::invalidField('side_'.$side);
        }

        if ($parts[0] === self::ENTRY_CHOICE) {
            return new self($side, $id);
        }

        $outcome = SideOutcome::tryFrom($parts[0]) ?? throw InvalidRoundException::invalidField('side_'.$side);

        return new self($side, null, $id, $outcome);
    }

    public static function entryChoice(int $eventEntryId): string
    {
        return self::ENTRY_CHOICE.':'.$eventEntryId;
    }

    public static function sourceChoice(SideOutcome $outcome, int $roundId): string
    {
        return $outcome->value.':'.$roundId;
    }

    public function choice(): string
    {
        if ($this->sourceRoundId !== null && $this->sourceOutcome instanceof SideOutcome) {
            return self::sourceChoice($this->sourceOutcome, $this->sourceRoundId);
        }

        return self::entryChoice($this->eventEntryId ?? 0);
    }

    public function isSourced(): bool
    {
        return $this->sourceRoundId !== null;
    }
}
