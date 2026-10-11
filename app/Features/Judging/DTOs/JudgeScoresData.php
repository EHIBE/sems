<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class JudgeScoresData
{
    /**
     * @param  list<ScoreInputData>  $scores  The judge's own scores of the shown revision
     */
    public function __construct(
        public int $revision,
        public bool $isLocked,
        public array $scores,
    ) {}
}
