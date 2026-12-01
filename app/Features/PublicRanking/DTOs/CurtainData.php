<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

use App\Features\PublicRanking\Enums\CurtainMode;
use Carbon\CarbonImmutable;

final readonly class CurtainData
{
    public const int HEADLINE_MIN_LENGTH = 3;

    public const int HEADLINE_MAX_LENGTH = 80;

    public const int MESSAGE_MAX_LENGTH = 500;

    public const string DEFAULT_HEADLINE = 'Standings are hidden for the final reveal';

    public const int FOLLOW_URL_MAX_LENGTH = 255;

    public const array FOLLOW_URL_HOSTS = ['facebook.com', 'www.facebook.com', 'fb.me'];

    public function __construct(
        public CurtainMode $mode,
        public string $headline,
        public ?string $message = null,
        public ?CarbonImmutable $revealAt = null,
        public ?string $followUrl = null,
    ) {}

    public static function fromInput(CurtainMode $mode, string $headline, string $message, ?CarbonImmutable $revealAt, string $followUrl = ''): self
    {
        $message = trim(str_replace(["\r\n", "\r"], "\n", $message));
        $followUrl = trim($followUrl);

        return new self($mode, trim($headline), $message === '' ? null : $message, $revealAt, $followUrl === '' ? null : $followUrl);
    }

    public function isRevealDue(CarbonImmutable $now): bool
    {
        return $this->revealAt instanceof CarbonImmutable && ! $this->revealAt->greaterThan($now);
    }

    public function sameAs(self $other): bool
    {
        return $this->mode === $other->mode
            && $this->headline === $other->headline
            && $this->message === $other->message
            && $this->revealAt?->getTimestamp() === $other->revealAt?->getTimestamp()
            && $this->followUrl === $other->followUrl;
    }

    /**
     * @return array{mode: string, headline: string, message: string|null, reveal_at: string|null, follow_url?: string}
     */
    public function auditValues(): array
    {
        return [
            'mode' => $this->mode->value,
            'headline' => $this->headline,
            'message' => $this->message,
            'reveal_at' => $this->revealAt?->utc()->toIso8601String(),
        ] + ($this->followUrl === null ? [] : ['follow_url' => $this->followUrl]);
    }
}
