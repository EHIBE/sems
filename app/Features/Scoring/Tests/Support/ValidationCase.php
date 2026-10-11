<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\RankingViolationData;
use App\Features\Scoring\DTOs\ValidateRankingInput;

final readonly class ValidationCase
{
    /**
     * @param  list<array{int|null, string}>  $violations  Entry id and violation value
     */
    public function __construct(
        public ValidateRankingInput $input,
        public array $violations,
    ) {}

    /**
     * @param  list<EntryResultData>  $entries
     * @param  list<array{int|null, string}>  $violations
     */
    public static function of(array $entries, ForfeitPolicy $policy, array $violations = []): self
    {
        return new self(new ValidateRankingInput($entries, $policy), $violations);
    }

    /**
     * @param  list<RankingViolationData>  $found
     * @return list<array{int|null, string}>
     */
    public static function flatten(array $found): array
    {
        $flat = [];

        foreach ($found as $violation) {
            $flat[] = [$violation->entryId, $violation->violation->value];
        }

        return $flat;
    }
}
