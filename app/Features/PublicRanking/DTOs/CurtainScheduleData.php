<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

final readonly class CurtainScheduleData
{
    public const string HIDE_AT_PATTERN = '/^([01]\d|2[0-3]):[0-5]\d$/';

    public function __construct(
        public bool $hideAfterLastEvent,
        public ?string $hideAt,
        public CurtainData $curtain,
    ) {}

    public function isOn(): bool
    {
        return $this->hideAfterLastEvent || $this->hideAt !== null;
    }

    /**
     * @return array{hide_after_last_event: bool, hide_at: string|null, mode: string, headline: string, message: string|null, follow_url: string|null}
     */
    public function auditValues(): array
    {
        return [
            'hide_after_last_event' => $this->hideAfterLastEvent,
            'hide_at' => $this->hideAt,
            'mode' => $this->curtain->mode->value,
            'headline' => $this->curtain->headline,
            'message' => $this->curtain->message,
            'follow_url' => $this->curtain->followUrl,
        ];
    }
}
