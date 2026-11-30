<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\DTOs\VaultedCredentialData;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use JsonException;
use SensitiveParameter;

final readonly class EncryptedCredentialVault implements CredentialVault
{
    public const int TTL_MINUTES = 30;

    public function __construct(
        private Repository $cache,
        private Encrypter $encrypter,
        private Clock $clock,
    ) {}

    public function put(CredentialKey $key, ActorData $issuer, string $label, #[SensitiveParameter] string $value): void
    {
        $panelId = $issuer->role?->panelId();

        if ($issuer->kind !== ActorKind::User || $issuer->id === null || $panelId === null) {
            $this->forget($key);

            return;
        }

        $issuedAt = $this->clock->now();

        $payload = json_encode([
            'issuer_id' => $issuer->id,
            'issuer_panel_id' => $panelId,
            'label' => $label,
            'value' => $value,
            'issued_at' => $issuedAt->toIso8601String(),
            'expires_at' => $issuedAt->addMinutes(self::TTL_MINUTES)->toIso8601String(),
        ], JSON_THROW_ON_ERROR);

        $this->cache->put($key->cacheKey(), $this->encrypter->encrypt($payload, false), self::TTL_MINUTES * 60);
    }

    public function read(CredentialKey $key): ?VaultedCredentialData
    {
        $cipher = $this->cache->get($key->cacheKey());

        if (! is_string($cipher)) {
            return null;
        }

        $credential = $this->decode($cipher);

        return $credential instanceof VaultedCredentialData && $this->clock->now()->lessThan($credential->expiresAt) ? $credential : null;
    }

    public function forget(CredentialKey $key): void
    {
        $this->cache->forget($key->cacheKey());
    }

    private function decode(string $cipher): ?VaultedCredentialData
    {
        try {
            $plain = $this->encrypter->decrypt($cipher, false);
            $payload = is_string($plain) ? json_decode($plain, true, 4, JSON_THROW_ON_ERROR) : null;
        } catch (DecryptException|JsonException) {
            return null;
        }

        if (! is_array($payload)
            || ! is_int($payload['issuer_id'] ?? null)
            || ! is_string($payload['issuer_panel_id'] ?? null)
            || ! is_string($payload['label'] ?? null)
            || ! is_string($payload['value'] ?? null)
            || ! is_string($payload['issued_at'] ?? null)
            || ! is_string($payload['expires_at'] ?? null)) {
            return null;
        }

        return new VaultedCredentialData(
            $payload['issuer_id'],
            $payload['issuer_panel_id'],
            $payload['label'],
            $payload['value'],
            CarbonImmutable::parse($payload['issued_at']),
            CarbonImmutable::parse($payload['expires_at']),
        );
    }
}
