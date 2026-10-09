<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Authorization\PasswordChangeAware;
use App\Shared\Core\Problems\PasswordChangeRequiredException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePasswordChanged
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof PasswordChangeAware && $user->mustChangePassword()) {
            throw new PasswordChangeRequiredException;
        }

        return $next($request);
    }
}
