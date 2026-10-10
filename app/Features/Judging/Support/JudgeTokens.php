<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Models\Judge;
use App\Shared\Authorization\TokenAbilities;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class JudgeTokens
{
    public function revokeForEvent(int $judgeId, int $eventId): int
    {
        $ability = TokenAbilities::judgeEvent($eventId);
        $revoked = [];

        $tokens = PersonalAccessToken::query()
            ->where('tokenable_type', new Judge()->getMorphClass())
            ->where('tokenable_id', $judgeId)
            ->get();

        foreach ($tokens as $token) {
            $abilities = $token->getAttribute('abilities');

            if (is_array($abilities) && in_array($ability, $abilities, true)) {
                $revoked[] = $token->getKey();
            }
        }

        if ($revoked === []) {
            return 0;
        }

        /** @var int $deleted */
        $deleted = PersonalAccessToken::query()->whereKey($revoked)->delete();

        return $deleted;
    }
}
