<?php

declare(strict_types=1);

namespace Tests\Stress;

use Illuminate\Support\Facades\Http;
use Pest\Stressless\Result;

final class Stress
{
    public const string HOST = 'https://scoring-and-event-monitoring-system.test';

    public const int SECONDS = 10;

    public const int LIMITED_SECONDS = 5;

    public const int PUBLIC_VIEWERS = 50;

    public const int STORM_CLIENTS = 2;

    public const int STORM_SECONDS = 3;

    public static function measured(Result $result): Result
    {
        $requests = $result->requests();
        $duration = $requests->duration();

        fwrite(STDOUT, sprintf(
            "| `%s` | %d | %.1f s | %d | %.2f/s | %.1f %% | %.0f | %.0f | %.0f | %.0f |\n",
            parse_url($result->url(), PHP_URL_PATH),
            $result->testRun()->concurrency(),
            $result->testRun()->duration() / 1000,
            $requests->count(),
            $requests->rate(),
            (1 - $requests->failed()->rate()) * 100,
            $duration->avg(),
            $duration->med(),
            $duration->p90(),
            $duration->p95(),
        ));

        return $result;
    }

    private static function setting(string $key): string
    {
        $value = config('sems.stress.'.$key);

        return is_string($value) ? $value : '';
    }

    public static function hasVolunteer(): bool
    {
        return self::setting('volunteer') !== '' && self::setting('volunteer_password') !== '';
    }

    public static function hasJudge(): bool
    {
        return self::setting('judge') !== '' && self::setting('judge_pin') !== '';
    }

    /**
     * @return array<string, string>
     */
    public static function signInVolunteer(): array
    {
        return self::signIn('/api/v1/auth/volunteer/login', ['username' => self::setting('volunteer'), 'password' => self::setting('volunteer_password')]);
    }

    /**
     * @return array<string, string>
     */
    public static function signInJudge(): array
    {
        return self::signIn('/api/v1/auth/judge/login', ['handle' => self::setting('judge'), 'pin' => self::setting('judge_pin')]);
    }

    /**
     * @param  array<string, string>  $headers
     */
    public static function signOut(array $headers): void
    {
        Http::withHeaders($headers)->post(self::HOST.'/api/v1/auth/logout');
    }

    /**
     * @param  array<string, string>  $headers
     */
    public static function firstId(string $path, string $key, array $headers): int
    {
        $id = Http::withHeaders($headers)->get(self::HOST.$path)->throw()->json($key);

        return is_int($id) ? $id : 0;
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<array-key, mixed>
     */
    private static function read(string $path, array $headers): array
    {
        $body = Http::withHeaders($headers)->get(self::HOST.$path)->throw()->json();

        return is_array($body) ? $body : [];
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{event: int, round: int|null, entries: list<int>}|null
     */
    public static function openResultScope(array $headers): ?array
    {
        $assignments = Http::withHeaders($headers)->get(self::HOST.'/api/v1/volunteer/assignments')->throw()->collect('data');

        foreach ($assignments->where('locked', false)->pluck('id') as $eventId) {
            $scope = self::firstUnsubmittedScope(self::read('/api/v1/volunteer/events/'.(is_int($eventId) ? $eventId : 0), $headers));

            if ($scope !== null) {
                return $scope;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $headers
     */
    public static function versionOf(array $headers, int $eventId, ?int $roundId): ?int
    {
        $latest = Http::withHeaders($headers)->get(self::HOST.'/api/v1/volunteer/events/'.$eventId)->throw()->collect('latest');
        $version = data_get($latest->firstWhere('round_id', $roundId), 'version_number');

        return is_int($version) ? $version : null;
    }

    /**
     * @param  array<array-key, mixed>  $event
     * @return array{event: int, round: int|null, entries: list<int>}|null
     */
    private static function firstUnsubmittedScope(array $event): ?array
    {
        $submitted = collect(is_array($event['latest'] ?? null) ? $event['latest'] : [])->pluck('round_id')->all();
        $rounds = collect(is_array($event['rounds'] ?? null) ? $event['rounds'] : [])->pluck('id')->whenEmpty(fn ($rounds) => $rounds->push(null));
        $round = $rounds->first(fn (mixed $id): bool => ! in_array($id, $submitted, true), false);
        $entries = array_values(array_filter(collect(is_array($event['entries'] ?? null) ? $event['entries'] : [])->pluck('id')->all(), is_int(...)));

        if ($round === false || ! is_int($event['id'] ?? null) || $entries === []) {
            return null;
        }

        return ['event' => $event['id'], 'round' => is_int($round) ? $round : null, 'entries' => $entries];
    }

    /**
     * @param  array<string, string>  $credentials
     * @return array<string, string>
     */
    private static function signIn(string $path, array $credentials): array
    {
        $token = Http::acceptJson()->post(self::HOST.$path, $credentials)->throw()->json('token');

        return ['Authorization' => 'Bearer '.(is_string($token) ? $token : ''), 'Accept' => 'application/json'];
    }
}
