<?php

declare(strict_types=1);

namespace App\Features\Settings\Tests\Support;

final class ViewOnlySettingPolicy
{
    public function view(): bool
    {
        return true;
    }

    public function update(): bool
    {
        return false;
    }
}
