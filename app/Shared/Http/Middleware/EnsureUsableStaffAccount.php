<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Authorization\ActivityAware;
use App\Shared\Authorization\PasswordChangeAware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class EnsureUsableStaffAccount
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof ActivityAware && ! $user->isActive()) {
            throw new AccessDeniedHttpException('This account is not active.');
        }

        if ($user instanceof PasswordChangeAware && $user->mustChangePassword()) {
            throw new AccessDeniedHttpException('The password must be changed first.');
        }

        return $next($request);
    }
}
