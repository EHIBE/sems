<?php

declare(strict_types=1);

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\DTOs\VaultedCredentialData;
use App\Features\Accounts\Support\EncryptedCredentialVault;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

function credentialVault(): CredentialVault
{
    return resolve(CredentialVault::class);
}

function vaultIssuer(Role $role = Role::Tabulator): ActorData
{
    return Support::userWithRole($role)->toActorData();
}

it('binds the vault to the encrypted cache store', function (): void {
    expect(credentialVault())->toBeInstanceOf(EncryptedCredentialVault::class);
});

it('keeps the value with its issuer, panel, label and a 30 minute expiry', function (): void {
    $now = Support::freezeClock();
    $issuer = vaultIssuer();

    credentialVault()->put(CredentialKey::password(7), $issuer, 'vic.reyes', 'Secret-Value-1');

    $credential = credentialVault()->read(CredentialKey::password(7));

    expect($credential)->toBeInstanceOf(VaultedCredentialData::class)
        ->and($credential?->value)->toBe('Secret-Value-1')
        ->and($credential?->label)->toBe('vic.reyes')
        ->and($credential?->issuerId)->toBe($issuer->id)
        ->and($credential?->issuerPanelId)->toBe('tabulator')
        ->and($credential?->issuedAt->equalTo($now))->toBeTrue()
        ->and($credential?->expiresAt->equalTo($now->addMinutes(30)))->toBeTrue()
        ->and(credentialVault()->read(CredentialKey::pin(7)))->toBeNull();
});

it('treats the value as missing from exactly 30 minutes after the issue even while the cache still holds it', function (): void {
    Support::freezeClock('2026-12-01 08:00:00');
    credentialVault()->put(CredentialKey::pin(3), vaultIssuer(Role::Organizer), 'HYS-J01 (Folk dance)', '123456');

    Support::freezeClock('2026-12-01 08:29:59');
    expect(credentialVault()->read(CredentialKey::pin(3))?->value)->toBe('123456');

    Support::freezeClock('2026-12-01 08:30:00');
    expect(resolve(Repository::class)->has(CredentialKey::pin(3)->cacheKey()))->toBeTrue()
        ->and(credentialVault()->read(CredentialKey::pin(3)))->toBeNull();
});

it('replaces the value on a new issue and drops it on forget', function (): void {
    Support::freezeClock();
    $issuer = vaultIssuer();

    credentialVault()->put(CredentialKey::password(9), $issuer, 'cora', 'First-Value');
    credentialVault()->put(CredentialKey::password(9), $issuer, 'cora', 'Second-Value');

    expect(credentialVault()->read(CredentialKey::password(9))?->value)->toBe('Second-Value');

    credentialVault()->forget(CredentialKey::password(9));

    expect(credentialVault()->read(CredentialKey::password(9)))->toBeNull();
});

it('fails closed when the stored entry cannot be decrypted or decoded', function (string $stored): void {
    Support::freezeClock();
    resolve(Repository::class)->put(CredentialKey::password(4)->cacheKey(), $stored, 600);

    expect(credentialVault()->read(CredentialKey::password(4)))->toBeNull();
})->with([
    'not a cipher' => ['tampered'],
    'cipher of another key' => [fn (): string => new Illuminate\Encryption\Encrypter(str_repeat('k', 32), 'aes-256-cbc')->encrypt('{"value":"x"}', false)],
    'cipher of an incomplete payload' => [fn (): string => encrypt('{"value":"x"}', false)],
]);

it('stores nothing for a system issuer and clears the older value', function (): void {
    Support::freezeClock();
    credentialVault()->put(CredentialKey::password(5), vaultIssuer(), 'cora', 'Old-Value');

    credentialVault()->put(CredentialKey::password(5), ActorData::system(), 'cora', 'Cli-Value');

    expect(credentialVault()->read(CredentialKey::password(5)))->toBeNull();
});

it('never writes the plain value to the database cache table', function (): void {
    Support::freezeClock();
    $vault = new EncryptedCredentialVault(Cache::store('database'), resolve(Encrypter::class), resolve(Clock::class));
    $vault->put(CredentialKey::password(6), vaultIssuer(), 'cora', 'Plain-Text-Secret');

    expect($vault->read(CredentialKey::password(6))?->value)->toBe('Plain-Text-Secret')
        ->and(DB::table('cache')->count())->toBe(1)
        ->and(json_encode(DB::table('cache')->get()))->not->toContain('Plain-Text-Secret')
        ->and(json_encode(DB::table('cache')->get()))->not->toContain('cora');
});
