<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

final readonly class MatrixRow
{
    /**
     * @param  array<int, string>  $allowed
     */
    private function __construct(
        public string $kind,
        public string $key,
        public array $allowed,
    ) {}

    /**
     * @param  array<int, string>  $allowed
     */
    public static function ability(string $ability, array $allowed): self
    {
        return new self('ability', $ability, $allowed);
    }

    /**
     * @param  array<int, string>  $allowed
     */
    public static function route(string $routeName, array $allowed): self
    {
        return new self('route', $routeName, $allowed);
    }
}
