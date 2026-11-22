<?php

declare(strict_types=1);

use App\Filament\Components\Auth\WrongPanelPage;
use App\Http\Middleware\HandleInertiaRequests;
use App\Shared\Core\Problems\ProblemJsonRenderer;
use App\Shared\Http\Middleware\AssignRequestId;
use App\Shared\Http\Middleware\EnsureUsableStaffAccount;
use App\Shared\Http\Middleware\SecurityHeaders;
use Filament\Facades\Filament;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['middleware' => ['web', 'auth:web,sanctum', EnsureUsableStaffAccount::class]],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->append([
            AssignRequestId::class,
            SecurityHeaders::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('staff/*', 'broadcasting/*', 'api/*') ? null : Filament::getDefaultPanel()->getLoginUrl());

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(
            fn (AuthenticationException $exception, Request $request): ?Response => $request->is('staff/*', 'broadcasting/*')
                ? response('Unauthenticated.', 401)
                : null,
        );

        $exceptions->render(
            fn (HttpExceptionInterface $exception, Request $request): ?Response => WrongPanelPage::render($exception, $request),
        );

        $exceptions->render(
            fn (Throwable $exception, Request $request): ?JsonResponse => $request->is('api/*')
                ? app(ProblemJsonRenderer::class)->render($exception, $request)
                : null,
        );
    })->create();
