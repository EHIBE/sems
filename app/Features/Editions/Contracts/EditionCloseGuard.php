<?php

declare(strict_types=1);

namespace App\Features\Editions\Contracts;

interface EditionCloseGuard
{
    /**
     * @return int How many approved final rankings of the edition no release has published yet
     */
    public function unpublishedResults(int $editionId): int;
}
