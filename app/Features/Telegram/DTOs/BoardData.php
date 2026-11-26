<?php

declare(strict_types=1);

namespace App\Features\Telegram\DTOs;

use Carbon\CarbonImmutable;

final readonly class BoardData
{
    /**
     * @param  list<BoardStanding>  $standings
     * @param  list<BoardResult>  $recent
     */
    public function __construct(
        public int $version,
        public string $editionName,
        public CarbonImmutable $generatedAt,
        public bool $isFinal,
        public array $standings,
        public array $recent,
        public ?string $curtainHeadline = null,
        public ?string $curtainMessage = null,
        public ?CarbonImmutable $revealAt = null,
    ) {}

    public function isHidden(): bool
    {
        return $this->curtainHeadline !== null;
    }

    public function teamName(string $code): string
    {
        foreach ($this->standings as $standing) {
            if ($standing->code === $code) {
                return $standing->name;
            }
        }

        return '';
    }
}
