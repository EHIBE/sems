<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

use App\Features\Health\Enums\AlertKind;

final class HealthCacheKeys
{
    public const string HEARTBEAT = 'health:scheduler:heartbeat';

    public const string REVERB_READING = 'health:reverb:reading';

    public const string BACKUP_REQUESTED = 'health:backup:requested';

    public const string SERVICE_PROBE = 'health:service:probe';

    public static function releaseCompleted(int $editionId): string
    {
        return "health:release:completed:{$editionId}";
    }

    public static function standingsRecomputed(int $editionId): string
    {
        return "health:standings:recomputed:{$editionId}";
    }

    public static function alert(AlertKind $kind): string
    {
        return "health:alert:{$kind->value}";
    }

    public static function serviceProbe(string $token): string
    {
        return self::SERVICE_PROBE.':'.$token;
    }
}
