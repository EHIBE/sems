<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Shared\Rehearsal\RehearsalPurger;

final class PurgeLog
{
    /**
     * @var list<string>
     */
    public array $calls = [];

    /**
     * @return array<int, RehearsalPurger>
     */
    public function inRegistrationOrder(): array
    {
        return [
            new PurgerThirty($this),
            new PurgerTen($this),
            new PurgerUnordered($this),
            new PurgerTwenty($this),
        ];
    }
}
