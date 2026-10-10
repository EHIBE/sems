<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use Illuminate\Support\Facades\DB;

final class QueueRows
{
    public static function waiting(int $availableAt, ?int $reservedAt = null, string $queue = 'default'): void
    {
        DB::table('jobs')->insert([
            'queue' => $queue,
            'payload' => '{}',
            'attempts' => $reservedAt === null ? 0 : 1,
            'reserved_at' => $reservedAt,
            'available_at' => $availableAt,
            'created_at' => $availableAt,
        ]);
    }

    public static function failed(
        string $uuid,
        string $failedAt = '2026-12-14 05:00:00',
        string $displayName = 'App\\Jobs\\SendReminder',
        string $exception = "RuntimeException: The mailer refused the message in /app/Mailer.php:12\nStack trace:\n#0 {main}",
        string $queue = 'default',
        string $connection = 'database',
        string $secret = '',
    ): int {
        $payload = json_encode([
            'uuid' => $uuid,
            'displayName' => $displayName,
            'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
            'maxTries' => null,
            'data' => ['commandName' => $displayName, 'command' => serialize((object) ['value' => $secret])],
        ], JSON_THROW_ON_ERROR);

        return DB::table('failed_jobs')->insertGetId([
            'uuid' => $uuid,
            'connection' => $connection,
            'queue' => $queue,
            'payload' => $payload,
            'exception' => $exception,
            'failed_at' => $failedAt,
        ]);
    }

    public static function jobs(): int
    {
        return DB::table('jobs')->count();
    }

    public static function failures(): int
    {
        return DB::table('failed_jobs')->count();
    }
}
