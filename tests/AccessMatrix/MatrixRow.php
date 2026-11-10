<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

use App\Features\Accounts\Models\User;
use Closure;

final readonly class MatrixRow
{
    /**
     * @param  array<int, string>  $allowed
     * @param  Closure(User): bool  $probe
     */
    private function __construct(
        public string $kind,
        public string $key,
        public array $allowed,
        public Closure $probe,
    ) {}

    /**
     * @param  array<int, string>  $allowed
     * @param  Closure(User): bool  $probe
     */
    public static function ability(string $ability, array $allowed, Closure $probe): self
    {
        return new self('ability', $ability, self::withSuperAdmin($allowed), $probe);
    }

    /**
     * @param  array<int, string>  $allowed
     * @param  Closure(User): bool  $probe
     */
    public static function route(string $routeName, array $allowed, Closure $probe): self
    {
        return new self('route', $routeName, self::withSuperAdmin($allowed), $probe);
    }

    /**
     * @param  array<int, string>  $allowed
     * @return array<int, string>
     */
    private static function withSuperAdmin(array $allowed): array
    {
        if (! in_array('admin', $allowed, true) || in_array('super_admin', $allowed, true)) {
            return $allowed;
        }

        return [...$allowed, 'super_admin'];
    }
}
