<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use Illuminate\Cache\ArrayStore;

final class RivalProbeCacheStore extends ArrayStore
{
    public const string RIVAL_TOKEN = 'rival-probe-token';

    private ?string $token = null;

    /**
     * @param  string  $key
     * @param  mixed  $value
     * @param  int  $seconds
     */
    public function put($key, $value, $seconds): bool
    {
        $this->token = is_string($value) ? $value : null;

        return parent::put($key, $value, $seconds);
    }

    /**
     * @param  string  $key
     */
    public function get($key): mixed
    {
        if ($this->token !== null) {
            parent::put(str_replace($this->token, self::RIVAL_TOKEN, $key), self::RIVAL_TOKEN, 10);
        }

        return parent::get($key);
    }
}
