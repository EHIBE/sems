<?php

declare(strict_types=1);

namespace App\Features\Accounts\Contracts;

use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\DTOs\VaultedCredentialData;
use App\Shared\Authorization\ActorData;
use SensitiveParameter;

interface CredentialVault
{
    public function put(CredentialKey $key, ActorData $issuer, string $label, #[SensitiveParameter] string $value): void;

    public function read(CredentialKey $key): ?VaultedCredentialData;

    public function forget(CredentialKey $key): void;
}
