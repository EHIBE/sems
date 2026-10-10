<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

final readonly class IssuedToken
{
    public function __construct(
        public int $ownerId,
        public string $plainText,
    ) {}
}
