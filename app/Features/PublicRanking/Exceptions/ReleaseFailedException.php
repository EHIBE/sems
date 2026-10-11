<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use RuntimeException;

final class ReleaseFailedException extends RuntimeException
{
    public static function noStandings(int $editionId): self
    {
        return new self("The released standings of edition {$editionId} could not be computed.");
    }
}
