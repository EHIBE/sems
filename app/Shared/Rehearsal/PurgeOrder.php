<?php

declare(strict_types=1);

namespace App\Shared\Rehearsal;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PurgeOrder
{
    public function __construct(public int $position) {}
}
