<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

final class AccessMatrix
{
    public const array ACTORS = ['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge', 'guest'];

    /**
     * @return array<int, string>
     */
    public static function openRoutes(): array
    {
        return [];
    }

    /**
     * @return array<int, MatrixRow>
     */
    public static function rows(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public static function abilities(): array
    {
        return self::keys('ability');
    }

    /**
     * @return array<int, string>
     */
    public static function routes(): array
    {
        return self::keys('route');
    }

    /**
     * @return array<int, string>
     */
    private static function keys(string $kind): array
    {
        $keys = [];

        foreach (self::rows() as $row) {
            if ($row->kind === $kind) {
                $keys[] = $row->key;
            }
        }

        return $keys;
    }
}
