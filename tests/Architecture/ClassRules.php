<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Filesystem\Filesystem;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

final class ClassRules
{
    /**
     * @return array<int, string>
     */
    public static function actions(): array
    {
        $violations = [];

        foreach (FeatureClasses::actions() as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isInterface() || $reflection->isEnum() || $reflection->isTrait()) {
                $violations[] = "{$class} is not a class and does not belong in Actions";

                continue;
            }

            if (! str_ends_with($class, 'Action')) {
                $violations[] = "{$class} must end in Action";
            }

            if (! $reflection->isFinal() && ! $reflection->isAbstract()) {
                $violations[] = "{$class} must be final";
            }

            if (! $reflection->isAbstract() && self::publicMethodNames($reflection) !== ['execute']) {
                $violations[] = "{$class} must have exactly one public method, execute";
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function engines(): array
    {
        $violations = [];

        foreach (FeatureClasses::engines() as $class) {
            $reflection = new ReflectionClass($class);

            if (! $reflection->isFinal()) {
                $violations[] = "{$class} must be final";
            }

            if (self::publicMethodNames($reflection) !== ['execute']) {
                $violations[] = "{$class} must have exactly one public method, execute";
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function controllers(): array
    {
        $violations = [];

        foreach (FeatureClasses::in('Api/Controllers') as $class) {
            $reflection = new ReflectionClass($class);

            if (! $reflection->isFinal()) {
                $violations[] = "{$class} must be final";
            }

            if (self::publicMethodNames($reflection) !== ['__invoke']) {
                $violations[] = "{$class} must be invokable and expose no other public method";
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function events(): array
    {
        $violations = [];

        foreach (FeatureClasses::in('Events') as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isInterface() || $reflection->isEnum() || $reflection->isTrait()) {
                continue;
            }

            if (! $reflection->implementsInterface(ShouldDispatchAfterCommit::class)) {
                $violations[] = "{$class} must implement ShouldDispatchAfterCommit";
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function listeners(): array
    {
        $violations = [];

        foreach (FeatureClasses::in('Listeners') as $class) {
            if (! new ReflectionClass($class)->implementsInterface(ShouldQueue::class)) {
                $violations[] = "{$class} must implement ShouldQueue";
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function dataTransferObjects(): array
    {
        $violations = [];

        foreach (FeatureClasses::in('DTOs') as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isInterface() || $reflection->isEnum() || $reflection->isTrait()) {
                $violations[] = "{$class} is not a class and does not belong in DTOs";

                continue;
            }

            if (! $reflection->isFinal()) {
                $violations[] = "{$class} must be final";
            }

            if (! $reflection->isReadOnly() && ! self::everyPropertyIsReadonly($reflection)) {
                $violations[] = "{$class} must be readonly";
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function finalClasses(): array
    {
        $violations = [];

        foreach ([...FeatureClasses::everyFeatureClass(), ...FeatureClasses::everySharedClass()] as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isInterface() || $reflection->isEnum() || $reflection->isTrait() || $reflection->isAbstract()) {
                continue;
            }

            if (! $reflection->isFinal()) {
                $violations[] = "{$class} must be final";
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function unregisteredProviders(): array
    {
        $registered = require dirname(__DIR__, 2).'/bootstrap/providers.php';
        $violations = [];

        if (! is_array($registered)) {
            return ['bootstrap/providers.php must return a list of providers'];
        }

        foreach (FeatureClasses::in('Providers') as $class) {
            if (! in_array($class, $registered, true)) {
                $violations[] = "{$class} is not listed in bootstrap/providers.php";
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function forbiddenGlobalFolders(): array
    {
        $root = dirname(__DIR__, 2);
        $violations = [];

        foreach (['Models', 'Http/Controllers', 'Services', 'Repositories', 'Actions', 'Jobs', 'Policies'] as $folder) {
            $path = $root.'/app/'.$folder;

            if (is_dir($path) && self::phpFilesIn($path) !== []) {
                $violations[] = "app/{$folder} must not hold code: ".implode(', ', self::phpFilesIn($path));
            }
        }

        return $violations;
    }

    /**
     * @return array<int, string>
     */
    public static function testsInDiscoveredPanelFolders(): array
    {
        $root = dirname(__DIR__, 2).'/app/Filament';
        $filesystem = new Filesystem;
        $violations = [];

        $panels = glob($root.'/*', GLOB_ONLYDIR);

        foreach ($panels === false ? [] : $panels as $panel) {
            if (basename($panel) === 'Components') {
                continue;
            }

            foreach (['Resources', 'Pages', 'Widgets', 'Livewire'] as $kind) {
                $folder = $panel.'/'.$kind;

                foreach ($filesystem->isDirectory($folder) ? $filesystem->allFiles($folder) : [] as $file) {
                    if (str_ends_with($file->getFilename(), 'Test.php')) {
                        $violations[] = $file->getFilename().' sits in '.basename($panel).'/'.$kind.', which panel discovery loads';
                    }
                }
            }
        }

        return $violations;
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return array<int, string>
     */
    private static function publicMethodNames(ReflectionClass $reflection): array
    {
        $names = [];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isConstructor() || $method->getDeclaringClass()->getName() !== $reflection->getName()) {
                continue;
            }

            $names[] = $method->getName();
        }

        return $names;
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     */
    private static function everyPropertyIsReadonly(ReflectionClass $reflection): bool
    {
        return array_all($reflection->getProperties(ReflectionProperty::IS_PUBLIC), fn (ReflectionProperty $property): bool => $property->isReadOnly());
    }

    /**
     * @return array<int, string>
     */
    private static function phpFilesIn(string $path): array
    {
        $files = glob($path.'/*.php');

        return $files === false ? [] : array_map(basename(...), $files);
    }
}
