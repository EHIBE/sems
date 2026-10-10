<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class AssignJudgeData
{
    public const int NAME_MAX_LENGTH = 255;

    public const int HANDLE_MAX_LENGTH = 64;

    public function __construct(
        public int $eventId,
        public string $handle,
        public ?string $name,
        public ?string $affiliation,
    ) {}

    /**
     * @param  array<string, mixed>  $form
     */
    public static function fromForm(int $eventId, array $form): self
    {
        $handle = $form['handle'] ?? '';
        $name = $form['name'] ?? null;
        $affiliation = $form['affiliation'] ?? null;

        return new self(
            $eventId,
            is_string($handle) ? $handle : '',
            is_string($name) && trim($name) !== '' ? trim($name) : null,
            is_string($affiliation) && trim($affiliation) !== '' ? trim($affiliation) : null,
        );
    }
}
