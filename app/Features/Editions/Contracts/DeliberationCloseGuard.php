<?php

declare(strict_types=1);

namespace App\Features\Editions\Contracts;

interface DeliberationCloseGuard
{
    public function isDeliberating(int $editionId): bool;
}
