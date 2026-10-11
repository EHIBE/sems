<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

use Laravel\Sanctum\PersonalAccessToken;

interface TokenBearer
{
    /**
     * @return PersonalAccessToken|null
     */
    public function currentAccessToken();
}
