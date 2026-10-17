<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Tests\Support;

use App\Features\PublicRanking\Support\PublicSnapshotSettings;
use App\Features\PublicRanking\Support\SnapshotFile;
use App\Features\PublicRanking\Support\SnapshotJson;
use Closure;
use Illuminate\Support\Facades\File;

final class SnapshotPath
{
    private static ?string $directory = null;

    public static function fresh(int $recentLimit = 20, int $noteHours = 24): string
    {
        self::cleanUp();

        self::$directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sems-board-'.bin2hex(random_bytes(6));

        $path = self::$directory.DIRECTORY_SEPARATOR.'standings.json';

        app()->instance(PublicSnapshotSettings::class, new PublicSnapshotSettings($path, $recentLimit, $noteHours));

        return $path;
    }

    public static function cleanUp(): void
    {
        if (self::$directory !== null && is_dir(self::$directory)) {
            File::deleteDirectory(self::$directory);
        }

        self::$directory = null;
    }

    /**
     * @return list<string>
     */
    public static function leftovers(string $path): array
    {
        $found = glob(dirname($path).DIRECTORY_SEPARATOR.'.*.tmp');

        return $found === false ? [] : $found;
    }

    public static function file(string $path, ?Closure $mover = null, ?Closure $remover = null): SnapshotFile
    {
        return new SnapshotFile(new PublicSnapshotSettings($path), new SnapshotJson, $mover, $remover);
    }

    public static function refusingMover(): Closure
    {
        return static fn (string $from, string $to): bool => false;
    }

    public static function refusingRemover(): Closure
    {
        return static fn (string $path): bool => false;
    }
}
