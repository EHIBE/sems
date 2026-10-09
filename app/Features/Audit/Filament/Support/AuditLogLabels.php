<?php

declare(strict_types=1);

namespace App\Features\Audit\Filament\Support;

use App\Features\Audit\Models\AuditLogEntry;

final class AuditLogLabels
{
    public static function actor(AuditLogEntry $entry): string
    {
        if ($entry->actor_id === null) {
            return $entry->actor_type->value;
        }

        return $entry->actor_type->value.' #'.$entry->actor_id;
    }

    public static function subject(AuditLogEntry $entry): ?string
    {
        if ($entry->subject_type === null) {
            return null;
        }

        if ($entry->subject_id === null) {
            return $entry->subject_type->value;
        }

        return $entry->subject_type->value.' #'.$entry->subject_id;
    }

    public static function edition(AuditLogEntry $entry): ?string
    {
        if ($entry->edition_id === null) {
            return null;
        }

        return 'Edition #'.$entry->edition_id;
    }

    /**
     * @param  array<array-key, mixed>|null  $values
     * @return array<string, string>
     */
    public static function pairs(?array $values): array
    {
        if ($values === null) {
            return [];
        }

        $pairs = [];

        foreach ($values as $key => $value) {
            $pairs[(string) $key] = self::text($value);
        }

        return $pairs;
    }

    private static function text(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
