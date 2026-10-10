<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\DTOs\TabulationInput;

final readonly class LoadedTabulation
{
    public function __construct(
        public TabulationInput $input,
        public string $inputsHash,
    ) {}
}
