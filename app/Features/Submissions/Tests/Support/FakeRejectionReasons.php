<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Features\Submissions\Contracts\RejectionReasons;

final readonly class FakeRejectionReasons implements RejectionReasons
{
    /**
     * @param  array<int, string>  $reasons
     */
    public function __construct(private array $reasons) {}

    public function forVersions(array $versionIds): array
    {
        return array_intersect_key($this->reasons, array_flip($versionIds));
    }
}
