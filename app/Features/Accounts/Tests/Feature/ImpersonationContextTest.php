<?php

declare(strict_types=1);

use App\Features\Accounts\Support\PluginImpersonationContext;
use App\Shared\Authorization\ImpersonationContext;
use STS\FilamentImpersonate\ImpersonateManager;

it('binds the impersonation context to the plugin session', function (): void {
    expect(resolve(ImpersonationContext::class))->toBeInstanceOf(PluginImpersonationContext::class);
});

it('reads no impersonator outside an impersonation', function (): void {
    expect(resolve(ImpersonationContext::class)->impersonatorId())->toBeNull();
});

it('reads the impersonator id the plugin keeps in the session', function (): void {
    session()->put(ImpersonateManager::SESSION_KEY, '12');

    expect(resolve(ImpersonationContext::class)->impersonatorId())->toBe(12);
});
