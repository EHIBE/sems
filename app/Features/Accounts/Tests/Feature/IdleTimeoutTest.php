<?php

declare(strict_types=1);

use App\Shared\Settings\SettingKey;

it('ends an idle panel session after 120 minutes', function (): void {
    expect(config('session.lifetime'))->toBe(120)
        ->and(SettingKey::AccountsIdleTimeoutMinutes->defaultValue())->toBe(120);
});
