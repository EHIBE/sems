<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Support;

use App\Shared\Authorization\PasswordChangeAware;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequirePasswordChange
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();
        $panel = Filament::getCurrentPanel();

        if (! $user instanceof PasswordChangeAware || ! $user->mustChangePassword() || $panel === null || ! $request->isMethod('GET')) {
            return $next($request);
        }

        $changePasswordRoute = $panel->generateRouteName('pages.change-password');

        if ($request->routeIs($changePasswordRoute)) {
            return $next($request);
        }

        return redirect()->route($changePasswordRoute);
    }
}
