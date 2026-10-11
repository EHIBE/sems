<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

final readonly class FixedSettings implements SettingsReader
{
    /**
     * @param  array<string, int>  $integers  Value of an integer setting keyed by its setting key
     * @param  array<string, bool>  $booleans  Value of a flag keyed by its setting key
     */
    public function __construct(
        private array $integers = [],
        private array $booleans = [],
    ) {}

    public static function threshold(SettingKey $key, int $value): self
    {
        return new self([$key->value => $value]);
    }

    public static function frequentBackups(bool $isOn): self
    {
        return new self([], [SettingKey::FlagFrequentBackups->value => $isOn]);
    }

    public function integer(SettingKey $key, ?int $editionId = null): int
    {
        return $this->integers[$key->value] ?? (int) $key->defaultValue();
    }

    public function boolean(SettingKey $key, ?int $editionId = null): bool
    {
        return $this->booleans[$key->value] ?? (bool) $key->defaultValue();
    }

    public function string(SettingKey $key, ?int $editionId = null): string
    {
        return (string) $key->defaultValue();
    }
}
