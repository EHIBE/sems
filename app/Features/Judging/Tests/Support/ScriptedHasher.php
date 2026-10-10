<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use Illuminate\Contracts\Hashing\Hasher;

final class ScriptedHasher implements Hasher
{
    /**
     * @var list<string>
     */
    public array $checked = [];

    /**
     * @param  list<bool>  $answers  The answer of each call of check, then false
     */
    public function __construct(private array $answers) {}

    /**
     * @return array<string, mixed>
     */
    public function info($hashedValue): array
    {
        return ['algoName' => 'scripted'];
    }

    /**
     * @param  array<mixed, mixed>  $options
     */
    public function make($value, array $options = []): string
    {
        return 'scripted:'.$value;
    }

    /**
     * @param  array<mixed, mixed>  $options
     */
    public function check($value, $hashedValue, array $options = []): bool
    {
        $this->checked[] = $value;

        return array_shift($this->answers) ?? false;
    }

    /**
     * @param  array<mixed, mixed>  $options
     */
    public function needsRehash($hashedValue, array $options = []): bool
    {
        return false;
    }
}
