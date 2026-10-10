<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class TabulationInput
{
    /**
     * @param  list<int>  $entryIds
     * @param  list<TabulationCriterion>  $criteria
     * @param  list<TabulationSheet>  $sheets  One sheet per judge: the scores of the latest locked revision
     */
    public function __construct(
        public array $entryIds,
        public array $criteria,
        public int $scaleMaxThousandths,
        public array $sheets,
    ) {}
}
