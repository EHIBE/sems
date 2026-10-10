<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use Illuminate\Contracts\Hashing\Hasher;

final readonly class PinIssuer
{
    public const int MAX_ATTEMPTS = 20;

    public function __construct(private Hasher $hasher) {}

    /**
     * @param  list<string>  $otherActiveHashes  The PIN hashes of the other active assignments of the same judge, so that a PIN picks one event only
     */
    public function issue(array $otherActiveHashes): IssuedPin
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $pin = sprintf('%06d', random_int(0, 999999));

            if (! $this->matchesAny($pin, $otherActiveHashes)) {
                return new IssuedPin($pin, $this->hasher->make($pin));
            }
        }

        throw InvalidJudgingActionException::pinCouldNotBeIssued();
    }

    /**
     * @param  list<string>  $hashes
     */
    private function matchesAny(string $pin, array $hashes): bool
    {
        return array_any($hashes, fn (string $hash): bool => $this->hasher->check($pin, $hash));
    }
}
