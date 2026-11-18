<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Standings\Exceptions\CorruptSnapshotException;
use BackedEnum;

final readonly class SnapshotReader
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    public function __construct(
        private array $data,
        private string $path = 'rows',
    ) {}

    public function int(string $key): int
    {
        $value = $this->data[$key] ?? null;

        return is_int($value) ? $value : throw CorruptSnapshotException::missing($this->at($key));
    }

    public function intOr(string $key, int $default): int
    {
        return array_key_exists($key, $this->data) ? $this->int($key) : $default;
    }

    public function nullableInt(string $key): ?int
    {
        $value = $this->data[$key] ?? null;

        if ($value === null) {
            return null;
        }

        return is_int($value) ? $value : throw CorruptSnapshotException::missing($this->at($key));
    }

    public function string(string $key): string
    {
        $value = $this->data[$key] ?? null;

        return is_string($value) ? $value : throw CorruptSnapshotException::missing($this->at($key));
    }

    public function nullableString(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        if ($value === null) {
            return null;
        }

        return is_string($value) ? $value : throw CorruptSnapshotException::missing($this->at($key));
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  class-string<TEnum>  $enum
     * @return TEnum
     */
    public function enum(string $key, string $enum): BackedEnum
    {
        $value = $this->data[$key] ?? null;
        $case = is_string($value) ? $enum::tryFrom($value) : null;

        return $case ?? throw CorruptSnapshotException::missing($this->at($key));
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  class-string<TEnum>  $enum
     * @return TEnum|null
     */
    public function nullableEnum(string $key, string $enum): ?BackedEnum
    {
        if (($this->data[$key] ?? null) === null) {
            return null;
        }

        return $this->enum($key, $enum);
    }

    public function bool(string $key): bool
    {
        $value = $this->data[$key] ?? null;

        return is_bool($value) ? $value : throw CorruptSnapshotException::missing($this->at($key));
    }

    /**
     * @return list<self>
     */
    public function items(string $key): array
    {
        $value = $this->data[$key] ?? null;

        if (! is_array($value)) {
            throw CorruptSnapshotException::missing($this->at($key));
        }

        $items = [];

        foreach (array_values($value) as $index => $item) {
            if (! is_array($item)) {
                throw CorruptSnapshotException::missing($this->at($key).'['.$index.']');
            }

            $items[] = new self($item, $this->at($key).'['.$index.']');
        }

        return $items;
    }

    /**
     * @return list<self>
     */
    public function itemsOr(string $key): array
    {
        return array_key_exists($key, $this->data) ? $this->items($key) : [];
    }

    private function at(string $key): string
    {
        return $this->path.'.'.$key;
    }
}
