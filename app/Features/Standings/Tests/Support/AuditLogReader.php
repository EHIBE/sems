<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use Illuminate\Support\Facades\DB;

final class AuditLogReader
{
    /**
     * @return array<int, array{action: string, actor_type: string, actor_id: int|null, subject_type: string|null, subject_id: int|null, edition_id: int|null, before: array<string, mixed>|null, after: array<string, mixed>|null, reason: string|null}>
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
                'action' => self::text($row->action),
                'actor_type' => self::text($row->actor_type),
                'actor_id' => is_int($row->actor_id) ? $row->actor_id : null,
                'subject_type' => is_string($row->subject_type) ? $row->subject_type : null,
                'subject_id' => is_int($row->subject_id) ? $row->subject_id : null,
                'edition_id' => is_int($row->edition_id) ? $row->edition_id : null,
                'before' => self::values($row->before),
                'after' => self::values($row->after),
                'reason' => is_string($row->reason) ? $row->reason : null,
            ];
        }

        return $rows;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function values(mixed $json): ?array
    {
        if (! is_string($json)) {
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
