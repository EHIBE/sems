<?php

declare(strict_types=1);

namespace App\Shared\Rehearsal;

interface RehearsalCopier
{
    public function execute(RehearsalCopyContext $context): void;
}
