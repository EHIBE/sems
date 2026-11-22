<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class CurtainNotAllowedException extends ProblemException
{
    public static function noPublicEdition(): self
    {
        return new self('There is no public edition. Rehearsal editions are never on the public page.');
    }

    public static function alreadyShown(int $editionId): self
    {
        return new self('The public standings are already shown.', ['edition_id' => $editionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
