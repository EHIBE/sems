<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final readonly class RateLimiters
{
    public const string LOGIN = 'sems-login';

    public const string API_WRITE = 'sems-api-write';

    public const string API_READ = 'sems-api-read';

    public const string EXPORT = 'sems-export';

    public const string STANDINGS_CURTAIN = 'sems-standings-curtain';

    public const int STANDINGS_CURTAIN_PER_MINUTE = 6;

    public const string IMPERSONATION = 'sems-impersonation';

    public const int IMPERSONATION_PER_MINUTE = 10;

    public const string TELEGRAM_WEBHOOK = 'sems-telegram-webhook';

    public const int TELEGRAM_WEBHOOK_PER_MINUTE = 300;

    public const string PUSH_SUBSCRIPTION = 'sems-push-subscription';

    public const int PUSH_SUBSCRIPTION_PER_MINUTE = 10;

    public function __construct(private Repository $config) {}

    public function register(): void
    {
        RateLimiter::for(self::LOGIN, fn (Request $request): array => [
            Limit::perMinute($this->limit('login_per_minute', 5))->by('ip:'.$request->ip()),
            Limit::perMinute($this->limit('login_per_minute', 5))->by('login:'.$this->loginIdentifier($request)),
        ]);

        RateLimiter::for(
            self::API_WRITE,
            fn (Request $request): Limit => Limit::perMinute($this->limit('write_per_minute', 60))
                ->by($this->tokenKey($request)),
        );

        RateLimiter::for(
            self::API_READ,
            fn (Request $request): Limit => Limit::perMinute($this->limit('read_per_minute', 240))
                ->by($this->tokenKey($request)),
        );

        RateLimiter::for(
            self::PUSH_SUBSCRIPTION,
            fn (Request $request): Limit => Limit::perMinute(self::PUSH_SUBSCRIPTION_PER_MINUTE)->by($this->tokenKey($request)),
        );

        RateLimiter::for(
            self::TELEGRAM_WEBHOOK,
            fn (Request $request): Limit => Limit::perMinute(self::TELEGRAM_WEBHOOK_PER_MINUTE)->by('ip:'.$request->ip()),
        );
    }

    private function limit(string $key, int $default): int
    {
        $value = $this->config->get('sems.rate_limits.'.$key);

        return is_int($value) ? $value : $default;
    }

    private function tokenKey(Request $request): string
    {
        $token = $request->bearerToken();

        if ($token === null || $request->user() === null) {
            return 'ip:'.$request->ip();
        }

        return 'token:'.hash('sha256', $token);
    }

    private function loginIdentifier(Request $request): string
    {
        $identifier = $request->input('username', $request->input('handle', ''));

        return is_string($identifier) ? mb_strtolower($identifier) : '';
    }
}
