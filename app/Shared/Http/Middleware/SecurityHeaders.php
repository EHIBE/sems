<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class SecurityHeaders
{
    private const array PANEL_PATHS = ['admin', 'organizer', 'tabulator', 'publication', 'livewire'];

    public function __construct(private Repository $config) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $this->setUnlessPresent($response, 'X-Content-Type-Options', 'nosniff');
        $this->setUnlessPresent($response, 'Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->setUnlessPresent($response, 'X-Frame-Options', 'DENY');
        $this->setUnlessPresent($response, 'Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $this->setUnlessPresent($response, $this->policyHeaderName(), $this->policyFor($request));

        if ($request->isSecure()) {
            $this->setUnlessPresent(
                $response,
                'Strict-Transport-Security',
                'max-age='.$this->hstsMaxAge().'; includeSubDomains',
            );
        }

        return $response;
    }

    private function setUnlessPresent(Response $response, string $name, string $value): void
    {
        if (! $response->headers->has($name)) {
            $response->headers->set($name, $value);
        }
    }

    private function policyHeaderName(): string
    {
        return $this->config->get('sems.security.csp_report_only') === true
            ? 'Content-Security-Policy-Report-Only'
            : 'Content-Security-Policy';
    }

    private function policyFor(Request $request): string
    {
        $connect = $this->connectSources($request);

        if ($request->is('api/*')) {
            return "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'";
        }

        if ($this->isPanelRequest($request)) {
            return implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self' data:",
                "connect-src $connect",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ]);
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src $connect",
            "worker-src 'self'",
            "manifest-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
    }

    private function isPanelRequest(Request $request): bool
    {
        $segment = $request->segment(1);

        return is_string($segment) && in_array($segment, self::PANEL_PATHS, true);
    }

    private function connectSources(Request $request): string
    {
        $socketScheme = $request->isSecure() ? 'wss' : 'ws';

        return "'self' $socketScheme://{$request->getHost()}".($request->isSecure() ? '' : ':*');
    }

    private function hstsMaxAge(): int
    {
        $maxAge = $this->config->get('sems.security.hsts_max_age');

        return is_int($maxAge) ? $maxAge : 15552000;
    }
}
