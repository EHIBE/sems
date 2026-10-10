<?php

declare(strict_types=1);

namespace App\Features\Health\Enums;

enum BackupScope: string
{
    case Full = 'full';
    case Database = 'database';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Database and files',
            self::Database => 'Database only',
        };
    }
}
