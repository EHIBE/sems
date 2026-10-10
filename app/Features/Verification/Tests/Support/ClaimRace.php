<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use App\Features\Submissions\Contracts\ResultVersions;
use Closure;
use Illuminate\Support\Facades\DB;

final class ClaimRace
{
    private bool $fired = false;

    /**
     * @param  Closure(): mixed  $interleave
     */
    private function __construct(private readonly Closure $interleave) {}

    /**
     * @param  Closure(): mixed  $interleave
     */
    public static function arm(Closure $interleave): self
    {
        $race = new self($interleave);

        app()->instance(ResultVersions::class, new RacingResultVersions(resolve(ResultVersions::class), $race));

        DB::beforeExecuting(static function (string $query) use ($race): void {
            if (preg_match('/^\s*(insert|update|delete)\b/i', $query) === 1) {
                $race->fire();
            }
        });

        return $race;
    }

    public function fire(): void
    {
        if ($this->fired) {
            return;
        }

        $this->fired = true;

        ($this->interleave)();
    }

    public function fired(): bool
    {
        return $this->fired;
    }
}
