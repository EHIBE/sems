<?php

declare(strict_types=1);

namespace App\Features\Accounts\Tests\Support;

use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

final class CountingHasher implements Hasher
{
    public int $made = 0;

    public int $checked = 0;

    public function __construct(private readonly Hasher $inner) {}

    /**
     * @return array<mixed, mixed>
     */
    public function info($hashedValue): array
    {
        return $this->inner->info($hashedValue);
    }

    /**
     * @param  array<mixed, mixed>  $options
     */
    public function make(#[SensitiveParameter] $value, array $options = []): string
    {
        $this->made++;

        return $this->inner->make($value, $options);
    }

    /**
     * @param  array<mixed, mixed>  $options
     */
    public function check(#[SensitiveParameter] $value, $hashedValue, array $options = []): bool
    {
        $this->checked++;

        return $this->inner->check($value, $hashedValue, $options);
    }

    /**
     * @param  array<mixed, mixed>  $options
     */
    public function needsRehash($hashedValue, array $options = []): bool
    {
        return $this->inner->needsRehash($hashedValue, $options);
    }
}
