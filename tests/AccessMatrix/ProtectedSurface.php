<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

use App\Shared\Authorization\RequiresAbility;
use FilesystemIterator;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;

final class ProtectedSurface
{
    /**
     * @return array<int, string>
     */
    public static function abilities(string $directory, string $namespace): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $abilities = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1));

            if (str_contains($relative, '/Tests/') || preg_match('/^[A-Z][A-Za-z0-9]*\.php$/', basename($relative)) !== 1) {
                continue;
            }

            $class = $namespace.'\\'.str_replace('/', '\\', substr($relative, 0, -4));

            if (! class_exists($class)) {
                continue;
            }

            foreach (new ReflectionClass($class)->getAttributes(RequiresAbility::class) as $attribute) {
                $abilities[] = $attribute->newInstance()->ability;
            }
        }

        sort($abilities);

        return array_values(array_unique($abilities));
    }

    /**
     * @return array<int, string>
     */
    public static function authenticatedRouteNames(): array
    {
        $names = [];

        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            $name = $route->getName();

            if ($name === null || ! self::requiresAuthentication($route) || self::isCoveredElsewhere($name)) {
                continue;
            }

            $names[] = $name;
        }

        sort($names);

        return array_values(array_unique($names));
    }

    /**
     * @param  array<int, string>  $required
     * @param  array<int, string>  $covered
     * @return array<int, string>
     */
    public static function missing(array $required, array $covered): array
    {
        return array_values(array_diff($required, $covered));
    }

    private static function requiresAuthentication(Route $route): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }

            if (str_starts_with($middleware, 'auth') || str_starts_with($middleware, 'can:') || str_starts_with($middleware, 'abilities:') || str_starts_with($middleware, 'ability:')) {
                return true;
            }
        }

        return false;
    }

    private static function isCoveredElsewhere(string $name): bool
    {
        return str_starts_with($name, 'filament.') || str_starts_with($name, 'livewire.') || in_array($name, AccessMatrix::openRoutes(), true);
    }
}
