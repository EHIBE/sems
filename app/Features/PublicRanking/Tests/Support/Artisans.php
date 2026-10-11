<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Tests\Support;

use Illuminate\Testing\PendingCommand;
use LogicException;

use function Pest\Laravel\artisan;

final class Artisans
{
    public static function run(string $command): PendingCommand
    {
        $pending = artisan($command);

        if (! $pending instanceof PendingCommand) {
            throw new LogicException('The command ran without expectations.');
        }

        return $pending;
    }
}
