<?php

declare(strict_types=1);

namespace App\Shared\Rehearsal;

interface RehearsalPurger
{
    public function execute(int $editionId): void;
}
