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
