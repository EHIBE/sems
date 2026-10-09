<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Standings\Exceptions\InvalidStandingsInputException;
use Closure;
use Tests\Support\Thrown;

final readonly class InvalidInputCase
{
    /**
     * @param  Closure(): mixed  $attempt
     */
    public function __construct(
        private Closure $attempt,
        public string $rule,
    ) {}

    public function thrown(): InvalidStandingsInputException
    {
        return Thrown::by($this->attempt, InvalidStandingsInputException::class);
    }
}
