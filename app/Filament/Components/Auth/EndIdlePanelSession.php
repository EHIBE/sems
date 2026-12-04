<?php

declare(strict_types=1);

namespace App\Filament\Components\Auth;

use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EndIdlePanelSession
{
    public const string LAST_ACTIVITY = 'sems.panel_last_activity';

    public function __construct(private Clock $clock, private SettingsReader $settings) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();
        $now = $this->clock->now()->getTimestamp();
        $lastActivity = $session->get(self::LAST_ACTIVITY);
        $idleLimitSeconds = $this->settings->integer(SettingKey::AccountsIdleTimeoutMinutes) * 60;

        if (is_int($lastActivity) && $now - $lastActivity > $idleLimitSeconds) {
            Filament::auth()->logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->to(Filament::getLoginUrl() ?? '/');
        }

        if ($this->isUserActivity($request)) {
            $session->put(self::LAST_ACTIVITY, $now);
        }

        return $next($request);
    }

    private function isUserActivity(Request $request): bool
    {
        if (! $request->hasHeader('X-Livewire')) {
            return true;
        }

        $components = $request->input('components');

        if (! is_array($components)) {
            return true;
        }

        foreach ($components as $component) {
            if (! is_array($component) || ($component['updates'] ?? []) !== []) {
                return true;
            }

            $calls = $component['calls'] ?? [];

            foreach (is_array($calls) ? $calls : [null] as $call) {
                if (! is_array($call) || ($call['method'] ?? null) !== '$refresh') {
                    return true;
                }
            }
        }

        return false;
    }
}
