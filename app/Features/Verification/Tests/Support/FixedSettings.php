<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

final readonly class FixedSettings implements SettingsReader
{
    /**
     * @param  array<string, int>  $integers  Value of an integer setting keyed by its setting key
     */
    public function __construct(private array $integers = []) {}

    public static function sla(int $minutes): self
    {
        return new self([SettingKey::VerificationSlaMinutes->value => $minutes]);
    }

    public static function claimMinutes(int $minutes): self
    {
        return new self([SettingKey::VerificationClaimMinutes->value => $minutes]);
    }

    public function integer(SettingKey $key, ?int $editionId = null): int
    {
        return $this->integers[$key->value] ?? (int) $key->defaultValue();
    }

    public function boolean(SettingKey $key, ?int $editionId = null): bool
    {
        return (bool) $key->defaultValue();
    }

    public function string(SettingKey $key, ?int $editionId = null): string
    {
        return (string) $key->defaultValue();
    }
}
