<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use SensitiveParameter;

final readonly class EnterScoresData
{
    /**
     * @param  list<ScoreInputData>  $scores
     */
    public function __construct(
        public int $assignmentId,
        public int $roundId,
        public array $scores,
        public string $reason,
        #[SensitiveParameter]
        public string $photoBytes,
    ) {}
}
