<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

final readonly class PublicSnapshotSettings
{
    public const int DEFAULT_RECENT_LIMIT = 20;

    public const int DEFAULT_NOTE_HOURS = 24;

    public const string DEFAULT_TIMEZONE = 'Asia/Manila';

    public function __construct(
        public string $path,
        public int $recentLimit = self::DEFAULT_RECENT_LIMIT,
        public int $correctionNoteHours = self::DEFAULT_NOTE_HOURS,
        public string $timezone = self::DEFAULT_TIMEZONE,
    ) {}
}
