<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use Illuminate\Support\Facades\DB;
use stdClass;

final class AuditRows
{
    private const string FIRST_ROW_KEY = 'verification.test.audit.first_row';

    public static function ignoreEverythingSoFar(): void
    {
        $last = DB::table('audit_log')->max('id');

        app()->instance(self::FIRST_ROW_KEY, (is_numeric($last) ? (int) $last : 0) + 1);
    }

    /**
     * @return list<array{action: string, actor_type: string, actor_id: int|null, subject_type: string|null, subject_id: int|null, edition_id: int|null, before: array<string, mixed>|null, after: array<string, mixed>|null, reason: string|null}>
     */
    public static function all(?string $action = null): array
    {
        $first = app()->bound(self::FIRST_ROW_KEY) ? app(self::FIRST_ROW_KEY) : 1;
        $query = DB::table('audit_log')->where('id', '>=', is_int($first) ? $first : 1)->orderBy('id');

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
