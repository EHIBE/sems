<?php

declare(strict_types=1);

namespace App\Shared\Rehearsal;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class CopyOrder
{
    public function __construct(public int $position) {}
}
