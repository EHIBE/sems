<?php

declare(strict_types=1);

namespace App\Features\Settings\Models\Queries;

use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Settings\Models\Setting;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Settings\SettingType;
use InvalidArgumentException;

final class DatabaseSettingsReader implements SettingsReader
{
    /**
     * @var array<string, mixed>
     */
    private array $resolved = [];

    public function integer(SettingKey $key, ?int $editionId = null): int
    {
        $this->assertType($key, SettingType::Integer);

        $value = $this->resolve($key, $editionId);

        return is_int($value) ? $value : (int) $key->defaultValue();
    }

    public function boolean(SettingKey $key, ?int $editionId = null): bool
    {
        $this->assertType($key, SettingType::Boolean);

        $value = $this->resolve($key, $editionId);

        return is_bool($value) ? $value : (bool) $key->defaultValue();
    }

    public function string(SettingKey $key, ?int $editionId = null): string
    {
        if (! $key->type()->isText()) {
            $this->assertType($key, SettingType::String);
        }

        $value = $this->resolve($key, $editionId);

        if (! is_string($value)) {
            return (string) $key->defaultValue();
        }

        if ($key->type() === SettingType::Colour && preg_match(UpdateSettingData::COLOUR_PATTERN, $value) !== 1) {
            return (string) $key->defaultValue();
        }

        return $value;
    }

    public function flush(): void
    {
        $this->resolved = [];
    }

    private function resolve(SettingKey $key, ?int $editionId): mixed
    {
        $cacheKey = $key->value.'|'.($editionId ?? 0);

        if (array_key_exists($cacheKey, $this->resolved)) {
            return $this->resolved[$cacheKey];
        }

        $rows = Setting::query()
            ->where('key', $key->value)
            ->whereIn('edition_scope', [$editionId ?? 0, 0])
            ->get();

        $row = $rows->firstWhere('edition_id', $editionId) ?? $rows->firstWhere('edition_id', null);

        return $this->resolved[$cacheKey] = $row?->value;
    }

    private function assertType(SettingKey $key, SettingType $expected): void
    {
        if ($key->type() !== $expected) {
            throw new InvalidArgumentException("Setting {$key->value} is a {$key->type()->value}, not a {$expected->value}.");
        }
    }
}
