<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use Illuminate\Cache\ArrayStore;
use RuntimeException;

final class BrokenCacheStore extends ArrayStore
{
    /**
     * @param  string  $key
     * @param  mixed  $value
     * @param  int  $seconds
     */
    public function put($key, $value, $seconds): bool
    {
        throw new RuntimeException('The cache is unavailable.');
    }
}
