<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use Illuminate\Support\Facades\DB;
use stdClass;

final class AuditRows
{
    /**
     * @return list<array{action: string, actor_type: string, actor_id: int|null, subject_type: string|null, subject_id: int|null, edition_id: int|null, before: array<string, mixed>|null, after: array<string, mixed>|null, reason: string|null}>
     */
    public static function all(?string $action = null): array
    {
        $query = DB::table('audit_log')->orderBy('id');

        if ($action !== null) {
            $query->where('action', $action);
        }

        $rows = [];

        foreach ($query->get() as $row) {
            $rows[] = [
                'action' => self::text($row, 'action') ?? '',
                'actor_type' => self::text($row, 'actor_type') ?? '',
                'actor_id' => self::number($row, 'actor_id'),
                'subject_type' => self::text($row, 'subject_type'),
                'subject_id' => self::number($row, 'subject_id'),
                'edition_id' => self::number($row, 'edition_id'),
                'before' => self::decode(self::text($row, 'before')),
                'after' => self::decode(self::text($row, 'after')),
                'reason' => self::text($row, 'reason'),
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public static function actions(): array
    {
        return array_map(static fn (array $row): string => $row['action'], self::all());
    }

    public static function count(string $action): int
    {
        return count(self::all($action));
    }

    public static function dump(): string
    {
        return json_encode(DB::table('audit_log')->get(), JSON_THROW_ON_ERROR);
    }

    private static function text(stdClass $row, string $column): ?string
    {
        $value = $row->{$column} ?? null;

        return is_string($value) ? $value : null;
    }

    private static function number(stdClass $row, string $column): ?int
    {
        $value = $row->{$column} ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function decode(?string $json): ?array
    {
        if ($json === null) {
            return null;
        }

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            return null;
        }

        $values = [];

        foreach ($decoded as $key => $value) {
            $values[(string) $key] = $value;
        }

        return $values;
    }
}
