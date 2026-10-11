<?php

declare(strict_types=1);

namespace App\Features\Health\Actions;

use App\Features\Health\DTOs\ServiceHealthData;
use App\Features\Health\Enums\ServiceStatus;
use App\Features\Health\Support\HealthCacheKeys;
use Exception;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\ConnectionInterface;
use Psr\Log\LoggerInterface;

final readonly class CheckServiceHealthAction
{
    private const int PROBE_SECONDS = 10;

    public function __construct(
        private ConnectionInterface $database,
        private Repository $cache,
        private LoggerInterface $logger,
    ) {}

    public function execute(): ServiceHealthData
    {
        $isUp = $this->isDatabaseUp() && $this->isCacheUp();

        return new ServiceHealthData($isUp ? ServiceStatus::Ok : ServiceStatus::Degraded);
    }

    private function isDatabaseUp(): bool
    {
        try {
            $this->database->select('select 1');

            return true;
        } catch (Exception $exception) {
            $this->logger->warning('Health check: the database did not answer.', ['exception' => $exception::class]);

            return false;
        }
    }

    private function isCacheUp(): bool
    {
        $token = bin2hex(random_bytes(8));
        $key = HealthCacheKeys::serviceProbe($token);

        try {
            $this->cache->put($key, $token, self::PROBE_SECONDS);

            $stored = $this->cache->get($key);

            $this->cache->forget($key);

            if ($stored === $token) {
                return true;
            }
        } catch (Exception $exception) {
            $this->logger->warning('Health check: the cache failed.', ['exception' => $exception::class]);

            return false;
        }

        $this->logger->warning('Health check: the cache did not return the value it was given.');

        return false;
    }
}
