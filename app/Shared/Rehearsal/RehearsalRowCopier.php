<?php

declare(strict_types=1);

namespace App\Shared\Rehearsal;

use Closure;
use Illuminate\Database\ConnectionInterface;

final readonly class RehearsalRowCopier
{
    private const int CHUNK_SIZE = 500;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * Copies rows into the target edition and remembers the new id of each, so a later copier can remap its foreign keys.
     *
     * @param  iterable<object>  $rows
     * @param  array<string, string>  $remap  Foreign key column to the table whose copied ids replace it
     * @param  list<string>  $skip  Generated columns and columns that must not be copied
     * @param  array<string, mixed>  $set
     * @param  Closure(array<string, mixed>): array<string, mixed>|null  $adjust
     */
    public function copy(RehearsalCopyContext $context, string $table, iterable $rows, array $remap = [], array $skip = [], array $set = [], ?Closure $adjust = null): void
    {
        foreach ($rows as $row) {
            $attributes = $this->attributes($context, $row, $remap, $skip, $set);

            if ($attributes === null) {
                continue;
            }

            $sourceId = get_object_vars($row);
            $copyId = $this->database->table($table)->insertGetId($adjust instanceof Closure ? $adjust($attributes) : $attributes);

            if (is_int($sourceId['id'] ?? null)) {
                $context->remember($table, $sourceId['id'], $copyId);
            }
        }
    }

    /**
     * Copies rows that no later copier points to, in chunks.
     *
     * @param  iterable<object>  $rows
     * @param  array<string, string>  $remap
     * @param  list<string>  $skip
     * @param  array<string, mixed>  $set
     */
    public function copyInBulk(RehearsalCopyContext $context, string $table, iterable $rows, array $remap = [], array $skip = [], array $set = []): void
    {
        $batch = [];

        foreach ($rows as $row) {
            $attributes = $this->attributes($context, $row, $remap, $skip, $set);

            if ($attributes === null) {
                continue;
            }

            $batch[] = $attributes;

            if (count($batch) === self::CHUNK_SIZE) {
                $this->database->table($table)->insert($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            $this->database->table($table)->insert($batch);
        }
    }

    /**
     * @param  array<string, string>  $remap
     * @param  list<string>  $skip
     * @param  array<string, mixed>  $set
     * @return array<string, mixed>|null
     */
    private function attributes(RehearsalCopyContext $context, object $row, array $remap, array $skip, array $set): ?array
    {
        $attributes = array_filter(get_object_vars($row), is_string(...), ARRAY_FILTER_USE_KEY);

        foreach (['id', ...$skip] as $column) {
            unset($attributes[$column]);
        }

        foreach ($remap as $column => $table) {
            $sourceId = $attributes[$column] ?? null;

            if ($sourceId === null) {
                continue;
            }

            $copyId = is_int($sourceId) ? $context->mapped($table, $sourceId) : null;

            if ($copyId === null) {
                return null;
            }

            $attributes[$column] = $copyId;
        }

        foreach (['created_at', 'updated_at'] as $column) {
            if (array_key_exists($column, $attributes)) {
                $attributes[$column] = $context->now;
            }
        }

        return $set + $attributes;
    }
}
