<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use Illuminate\Cache\ArrayStore;

final class RecordingCacheStore extends ArrayStore
{
    /**
     * @var list<string>
     */
    public array $written = [];

    /**
     * @param  string  $key
     * @param  mixed  $value
     * @param  int  $seconds
     */
    public function put($key, $value, $seconds): bool
    {
        $this->written[] = $key;

        return parent::put($key, $value, $seconds);
    }
}
