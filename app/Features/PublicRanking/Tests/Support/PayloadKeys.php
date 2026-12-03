<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Tests\Support;

final class PayloadKeys
{
    public const array ALLOWED = [
        'schema_version', 'edition', 'name', 'year', 'generated_at', 'version', 'final',
        'standings', 'rank', 'team', 'code', 'squad_name', 'colors', 'fill', 'text', 'outline', 'logo',
        'points', 'score_percent', 'gold', 'silver', 'bronze', 'events_counted', 'tied', 'scoring_method',
        'recent', 'event', 'category', 'ranks', 'released_at', 'corrected', 'previous_ranks',
        'awards', 'award', 'awarded_on',
        'categories', 'color', 'rows',
        'history', 'day',
        'notes',
        'curtain', 'mode', 'headline', 'message', 'reveal_at',
    ];

    public const array ALLOWED_PATHS = ['edition.id'];

    /**
     * @param  array<array-key, mixed>  $payload
     * @return list<string> Every key path that is not on the allow list
     */
    public static function violations(array $payload, string $path = ''): array
    {
        $violations = [];

        foreach ($payload as $key => $value) {
            $here = $path === '' ? (string) $key : $path.'.'.$key;

            if (is_string($key) && ! in_array($key, self::ALLOWED, true) && ! in_array($here, self::ALLOWED_PATHS, true)) {
                $violations[] = $here;
            }

            if (is_array($value)) {
                $violations = [...$violations, ...self::violations($value, $here)];
            }
        }

        return $violations;
    }
}
