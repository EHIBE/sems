<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use Illuminate\Cache\ArrayStore;

final class UnreadableCacheStore extends ArrayStore
{
    /**
     * @param  string  $key
     */
    public function get($key): mixed
    {
        return null;
    }
}
