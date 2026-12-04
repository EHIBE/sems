<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

it('drops check constraints with syntax that MySQL and MariaDB both accept', function (): void {
    $offenders = array_values(array_map(
        static fn (SplFileInfo $file): string => $file->getFilename(),
        array_filter(File::files(database_path('migrations')), static fn (SplFileInfo $file): bool => preg_match('/\bdrop\s+check\b/i', $file->getContents()) === 1),
    ));

    expect($offenders)->toBe([]);
});

function readsDifferentlyOnMariaDb(string $contents): bool
{
    return preg_match('/JSON_[A-Z_]+\s*\(|\bFIELD\s*\(/', $contents) === 1 || preg_match('/group_concat|on\s+duplicate\s+key/i', $contents) === 1;
}

it('spots SQL that MySQL and MariaDB read differently and lets plain PHP through', function (string $contents, bool $spotted): void {
    expect(readsDifferentlyOnMariaDb($contents))->toBe($spotted);
})->with([
    'json function' => ["DB::raw('JSON_EXTRACT(meta, \"$.a\")')", true],
    'group concat' => ["selectRaw('group_concat(name)')", true],
    'field order' => ["orderByRaw('FIELD(state, ?, ?)')", true],
    'upsert clause' => ["'insert into t values (1) ON DUPLICATE KEY UPDATE a = 1'", true],
    'php json' => ['json_decode($plain, true, 4, JSON_THROW_ON_ERROR)', false],
    'duplicate word' => ["'A volunteer can be assigned only once, duplicate refused'", false],
]);

it('keeps app code and migrations free of SQL that MySQL and MariaDB read differently', function (): void {
    $offenders = [];

    foreach ([...File::allFiles(app_path()), ...File::files(database_path('migrations'))] as $file) {
        if ($file->getExtension() !== 'php' || str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'Tests'.DIRECTORY_SEPARATOR)) {
            continue;
        }

        if (readsDifferentlyOnMariaDb($file->getContents())) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});
