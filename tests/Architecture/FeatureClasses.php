<?php

declare(strict_types=1);

namespace Tests\Architecture;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class FeatureClasses
{
    /**
     * @return array<int, class-string>
     */
    public static function in(string $folder): array
    {
        return self::scan(dirname(__DIR__, 2).'/app/Features', 'App\\Features', '#^[^/]+/'.preg_quote($folder, '#').'/#');
    }

    /**
     * @return array<int, class-string>
     */
    public static function actions(): array
    {
        return array_values(array_filter(
            self::in('Actions'),
            fn (string $class): bool => ! str_contains($class, '\\Actions\\Engines\\'),
        ));
    }

    /**
     * @return array<int, class-string>
     */
    public static function engines(): array
    {
        return self::in('Actions/Engines');
    }

    /**
     * @return array<int, class-string>
     */
    public static function everyFeatureClass(): array
    {
        return self::scan(dirname(__DIR__, 2).'/app/Features', 'App\\Features', '#^#');
    }

    /**
     * @return array<int, class-string>
     */
    public static function everySharedClass(): array
    {
        return self::scan(dirname(__DIR__, 2).'/app/Shared', 'App\\Shared', '#^#');
    }

    /**
     * @return array<int, class-string>
     */
    private static function scan(string $root, string $namespace, string $pattern): array
    {
        if (! is_dir($root)) {
            return [];
        }

        $classes = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

            if (preg_match($pattern, $relative) !== 1 || ! self::isClassFile($relative)) {
                continue;
            }

            $class = $namespace.'\\'.str_replace('/', '\\', substr($relative, 0, -4));

            if (class_exists($class) || interface_exists($class) || enum_exists($class) || trait_exists($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }

    private static function isClassFile(string $relative): bool
    {
        return ! str_contains($relative, '/Tests/')
            && preg_match('/^[A-Z][A-Za-z0-9]*\.php$/', basename($relative)) === 1;
    }
}
