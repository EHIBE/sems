<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Standings\DTOs\PageantAwardData;

final readonly class AwardSuggestionSetData
{
    /**
     * @param  list<AwardSuggestionData>  $suggestions  Empty while a linked segment has no approved score
     */
    public function __construct(
        public PageantAwardData $award,
        public array $suggestions,
    ) {}

    public function isReady(): bool
    {
        return $this->suggestions !== [];
    }

    /**
     * @return list<int> The entries the suggestion puts at the place, more than one when they tie
     */
    public function entriesAt(int $place): array
    {
        $atPlace = array_filter($this->suggestions, static fn (AwardSuggestionData $suggestion): bool => $suggestion->rank <= $place);
        $rank = $atPlace === [] ? null : max(array_map(static fn (AwardSuggestionData $suggestion): int => $suggestion->rank, $atPlace));

        return array_values(array_map(
            static fn (AwardSuggestionData $suggestion): int => $suggestion->entryId,
            array_filter($this->suggestions, static fn (AwardSuggestionData $suggestion): bool => $suggestion->rank === $rank),
        ));
    }
}
