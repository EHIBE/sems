<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class SaveScoresData
{
    /**
     * @param  list<ScoreInputData>  $scores
     */
    public function __construct(
        public JudgeContext $context,
        public int $roundId,
        public int $revision,
        public array $scores,
    ) {}
}
