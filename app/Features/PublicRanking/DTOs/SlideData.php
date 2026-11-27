<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

final readonly class SlideData
{
    public const int MIN_SECONDS = 5;

    public const int MAX_SECONDS = 120;

    public const int ALT_MAX_LENGTH = 200;

    public const int MAX_CUSTOM_SLIDES = 30;

    public const int UPLOADS_PER_MINUTE = 10;

    public const string DISK = 'local';

    public const string DIRECTORY = 'slides';

    public const string IMAGE_ROUTE = 'slides.image';

    public function __construct(
        public ?string $imageAlt = null,
        public ?int $durationSeconds = null,
        public ?string $image = null,
    ) {}

    public static function fromInput(mixed $imageAlt, mixed $durationSeconds, string $image): self
    {
        $alt = is_string($imageAlt) ? trim($imageAlt) : '';

        return new self(
            imageAlt: $alt === '' ? null : $alt,
            durationSeconds: is_numeric($durationSeconds) ? (int) $durationSeconds : null,
            image: $image === '' ? null : $image,
        );
    }
}
