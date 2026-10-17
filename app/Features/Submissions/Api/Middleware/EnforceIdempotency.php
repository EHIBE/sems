<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Middleware;

use App\Features\Submissions\Exceptions\IdempotencyKeyReusedException;
use App\Features\Submissions\Exceptions\InvalidIdempotencyKeyException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Support\UuidV4;
use App\Shared\Authorization\Actor;
use App\Shared\Support\Clock;
use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnforceIdempotency
{
    public const int RETENTION_DAYS = 7;

    private const int LOCK_SECONDS = 30;

    public function __construct(
        private Clock $clock,
        private CacheManager $cache,
        private int $lockWaitSeconds = 5,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->keyOf($request);
        $actorId = $this->actorIdOf($request);

        $lock = $this->cache->lock('sems:idempotency:'.$key, self::LOCK_SECONDS);

        try {
            $lock->block($this->lockWaitSeconds);
        } catch (LockTimeoutException) {
            throw VersionConflictException::inProgress();
        }

        try {
            return $this->process($request, $next, $key, $actorId);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    private function process(Request $request, Closure $next, string $key, int $actorId): Response
    {
        $route = $this->routeName($request);
        $hash = $this->fingerprint($request, $route);

        $stored = $this->stored($key);

        if ($stored instanceof IdempotencyKey) {
            return $this->replay($stored, $actorId, $route, $hash);
        }

        $response = $next($request);

        if (! $response instanceof JsonResponse || ! $response->isSuccessful()) {
            return $response;
        }

        return $this->remember($response, $key, $actorId, $route, $hash);
    }

    private function remember(JsonResponse $response, string $key, int $actorId, string $route, string $hash): JsonResponse
    {
        try {
            IdempotencyKey::query()->create([
                'key' => $key,
                'actor_id' => $actorId,
                'route' => $route,
                'request_hash' => $hash,
                'response_status' => $response->getStatusCode(),
                'response_body' => $this->bodyOf($response),
                'expires_at' => $this->clock->now()->utc()->addDays(self::RETENTION_DAYS),
            ]);
        } catch (UniqueConstraintViolationException) {
            $winner = $this->stored($key);

            if ($winner instanceof IdempotencyKey) {
                return $this->replay($winner, $actorId, $route, $hash);
            }
        }

        return $response;
    }

    private function replay(IdempotencyKey $stored, int $actorId, string $route, string $hash): JsonResponse
    {
        if ($stored->actor_id !== $actorId || $stored->route !== $route || $stored->request_hash !== $hash) {
            throw IdempotencyKeyReusedException::withDifferentPayload();
        }

        return new JsonResponse($stored->response_body, Response::HTTP_OK, ['Idempotency-Replayed' => 'true']);
    }

    private function stored(string $key): ?IdempotencyKey
    {
        $stored = IdempotencyKey::query()->where('key', $key)->first();

        if (! $stored instanceof IdempotencyKey) {
            return null;
        }

        if ($stored->expires_at->greaterThan($this->clock->now())) {
            return $stored;
        }

        IdempotencyKey::query()->whereKey($stored->id)->delete();

        return null;
    }

    private function keyOf(Request $request): string
    {
        $key = $request->header(InvalidIdempotencyKeyException::HEADER);

        if (! is_string($key) || $key === '') {
            throw InvalidIdempotencyKeyException::missing();
        }

        if (! UuidV4::matches($key)) {
            throw InvalidIdempotencyKeyException::malformed();
        }

        return Str::lower($key);
    }

    private function actorIdOf(Request $request): int
    {
        $user = $request->user();

        return $user instanceof Actor ? (int) $user->toActorData()->id : 0;
    }

    private function routeName(Request $request): string
    {
        $route = $request->route();
        $name = $route instanceof Route ? $route->getName() : null;

        return is_string($name) ? $name : $request->path();
    }

    private function fingerprint(Request $request, string $route): string
    {
        $parameters = [];
        $current = $request->route();

        foreach ($current instanceof Route ? $current->parameters() : [] as $name => $value) {
            $parameters[(string) $name] = is_scalar($value) ? (string) $value : '';
        }

        ksort($parameters);

        $payload = json_encode(
            ['route' => $route, 'parameters' => $parameters, 'input' => $this->canonical($request->all())],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        return hash('sha256', $payload);
    }

    /**
     * @return array<array-key, mixed>|bool|float|int|string|null
     */
    private function canonical(mixed $value): array|bool|float|int|string|null
    {
        if ($value instanceof UploadedFile) {
            return ['file' => hash_file('sha256', $value->getPathname())];
        }

        if (! is_array($value)) {
            return is_scalar($value) ? $value : null;
        }

        $canonical = array_map($this->canonical(...), $value);

        if (! array_is_list($canonical)) {
            ksort($canonical);
        }

        return $canonical;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function bodyOf(JsonResponse $response): array
    {
        $decoded = json_decode((string) $response->getContent(), true);

        return is_array($decoded) ? $decoded : [];
    }
}
